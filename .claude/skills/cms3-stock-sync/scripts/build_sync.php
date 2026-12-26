<?php
/**
 * Sinh file SQL cập nhật lại TỒN ĐẦU hoá chất = tồn CMS 3.0 (Access) tại thời điểm chạy, cho 1 nhà máy.
 *
 *   DB_DATABASE=<db> php build_sync.php <thư mục xuất Access> <NM1|NM2> <out.sql> <access.json>
 *
 * - Đọc lots.json / dmhc_dept.json / ncc.json (export_access.ps1 của skill cms3-access-import).
 * - Mã H -> mã danh mục theo lịch sử danh mục (cms3_category_of_access_code) của DB đang nối (local).
 * - SQL KHÔNG dùng id danh mục / phòng của local: tra theo MÃ danh mục (C…) + id phòng ngay trên DB chạy
 *   (server hoặc local), nên chạy được ở server miễn là danh mục cùng mã.
 * - SQL: kiểm tra (DB đúng nhà máy, mọi mã danh mục có, phòng CHƯA có phiếu xuất / cân đối / cách ly / chuyển,
 *   chưa có phiếu nhập do người dùng tạo) -> thêm dòng DM phòng còn thiếu -> thêm NCC thiếu -> CẬP NHẬT TẠI CHỖ
 *   (giữ mã xuất nhập web, nối lô web <-> lô Access bằng mã XN): sửa số lượng lô đã có, thêm lô mới, xoá hẳn
 *   phiếu web mà Access không còn tồn -> kiểm số lô + tổng tồn -> COMMIT.
 * - access.json: từng lô Access + mã danh mục + quy đổi + lý do không nạp được (cho file so sánh).
 */
require __DIR__ . '/_common.php';

use App\Support\ChemicalCode;
use Illuminate\Support\Facades\DB;

[$_, $dir, $plant, $sqlFile, $jsonFile] = $argv + array_fill(0, 5, null);
$dir = rtrim((string) $dir, '/\\');
$p = sync_plant((string) $plant);
$ACTOR = CMS3['actor'];
$stamp = now()->format('d/m/Y H:i');
$num = fn ($v) => rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.');
$q = fn ($v) => $v === null ? 'NULL' : "'" . str_replace(["\\", "'"], ["\\\\", "''"], (string) $v) . "'";

$DEPT = [];
foreach ($p['departments'] as $bp => [$id]) {
    $DEPT[$bp] = $id;
}
$deptIds = implode(',', $DEPT);

$info = [];
foreach (cms3_json("$dir/dmhc_dept.json") as $r) {
    $info[$r['Bophan'] . '|' . $r['Mahoachat']] = $r;
}
$ncc = [];
foreach (cms3_json("$dir/ncc.json") as $n) {
    $ncc[cms3_clean($n['MaNCC'])] = $n;
}
$h2c = cms3_category_of_access_code();
$catCode = DB::table('chemical_categories')->pluck('code', 'id');
$catStatus = DB::table('chemical_categories')->pluck('status_id', 'id');
$units = DB::table('units')->get(['id', 'short_name'])->mapWithKeys(fn ($u) => [mb_strtolower($u->short_name) => $u->short_name])->all();
$dc = [];
foreach (DB::table('chemical_department_categories as d')->join('units as u', 'u.id', '=', 'd.unit_id')
    ->whereIn('d.department_id', array_values($DEPT))->get(['d.department_id', 'd.category_id', 'd.shelf_life_months', 'u.short_name']) as $r) {
    $dc[$r->department_id . '|' . $r->category_id] = $r;
}

$lots = [];      // cho access.json
// Lô hết hạn KHÔNG nạp (người dùng chốt 26/12/2026): quá hạn sử dụng, hoặc đã mở nắp mà quá hạn dùng nội bộ (HDNB) - tính theo ngày chạy.
// Phiếu web đang nối với lô đó bị xoá hẳn như lô Access đã hết.
$today = now()->format('Y-m-d');
$dmy = fn ($d) => $d ? implode('/', array_reverse(explode('-', substr($d, 0, 10)))) : '';
$ins = [];       // lô sẽ nạp
$newRows = [];   // dòng DM phòng thêm: "dept|cat" => [...]
$suppliers = []; // tên NCC dùng tới => [address, tax, mã]
$expect = [];    // bp => [số lô, tổng]
$seenMaxn = [];
foreach (cms3_json("$dir/lots.json") as $l) {
    $bp = $l['Dept'];
    if (! isset($DEPT[$bp]) || (float) $l['Ton'] <= 0) {
        continue;
    }
    $dept = $DEPT[$bp];
    // 1 mã XN Access = 1 mã xuất nhập web (người dùng chốt 25/12/2026)
    if (isset($seenMaxn["$bp|" . sync_maxn($l['Maxn'])])) {
        throw new RuntimeException("Access có 2 lô cùng mã XN {$l['Maxn']} ở $bp - không nối 1-1 được với mã xuất nhập web, kiểm tra lại CMS 3.0");
    }
    $seenMaxn["$bp|" . sync_maxn($l['Maxn'])] = true;
    $h = $l['Mahoachat'];
    $a = $info["$bp|$h"] ?? [];
    $rec = ['bp' => $bp, 'maxn' => sync_maxn($l['Maxn']), 'h' => $h, 'ten' => cms3_clean($a['TenhoachatTA'] ?? ''), 'dvt_a' => cms3_clean($a['DVT'] ?? ''),
        'ton' => (float) $l['Ton'], 'solo' => $l['Solo'], 'hsd' => $l['Hansudung'], 'ngaynhap' => $l['Ngaynhap'],
        'cat' => null, 'unit' => null, 'amount' => null, 'note' => '', 'loaded' => false, 'expired' => false];
    $cid = $h2c[$h] ?? null;
    $hsd = $l['Hansudung'] ? substr($l['Hansudung'], 0, 10) : null;
    $hdnb = ! empty($l['Monap']) && $l['HDNB'] ? substr($l['HDNB'], 0, 10) : null;
    if (($hsd && $hsd < $today) || ($hdnb && $hdnb < $today)) {
        $rec['cat'] = $cid ? $catCode[$cid] : null;
        $rec['expired'] = true;
        $rec['note'] = 'Không nạp: hết hạn ' . ($hsd && $hsd < $today ? 'sử dụng ' . $dmy($hsd) : 'dùng nội bộ ' . $dmy($hdnb));
        $lots[] = $rec;
        continue;
    }
    if (! $cid) {
        $rec['note'] = 'Không nạp: mã CMS 3.0 chưa có mã danh mục trên WMS (thêm bằng 8_add_new_codes.php của skill cms3-access-import)';
        $lots[] = $rec;
        continue;
    }
    $rec['cat'] = $catCode[$cid];
    $key = "$dept|$cid";
    $row = $dc[$key] ?? null;
    if ($row) {
        $unit = $row->short_name;
        $shelf = $row->shelf_life_months;
    } else {
        $u = sync_unit_key($a['DVT'] ?? '');
        if (! isset($units[$u])) {
            $rec['note'] = 'Không nạp: phòng chưa khai mã này và ĐVT Access "' . ($a['DVT'] ?? '') . '" không có trong Dữ Liệu Gốc Đơn Vị';
            $lots[] = $rec;
            continue;
        }
        $unit = $units[$u];
        $shelf = ((int) ($a['SNHD'] ?? 0)) ?: null;
        $newRows[$key] ??= ['dept' => $dept, 'bp' => $bp, 'cat' => $catCode[$cid], 'unit' => $unit, 'shelf' => $shelf, 'h' => [],
            'dinhkhu' => cms3_clean($a['Dinhkhu'] ?? ''), 'muc' => cms3_clean($a['Mucdichsudung'] ?? '')];
        $newRows[$key]['h'][$h] = true;
        $dc[$key] = (object) ['short_name' => $unit, 'shelf_life_months' => $shelf];
    }
    [$f, $fnote] = sync_factor($a['DVT'] ?? '', $unit);
    $amount = round((float) $l['Ton'] * $f, 4);
    $rec['unit'] = $unit;
    $rec['amount'] = $amount;
    $rec['note'] = trim(($row ? '' : 'Thêm dòng DM phòng (có tồn, chưa khai). ') . $fnote . (! $catStatus[$cid] ? ' Mã danh mục đang khoá.' : ''));
    $rec['loaded'] = true;
    $lots[] = $rec;

    $opened = ! empty($l['Monap']);
    $note = 'Tồn đầu kỳ chuyển từ CMS 3.0 - mã XN ' . $rec['maxn'] . ', SL nhập gốc ' . $num($l['Soluongnhap'])
        . ((float) ($l['SoLuongCanDoi'] ?? 0) != 0 ? ', cân đối ' . $num($l['SoLuongCanDoi']) : '')
        . ', đã xuất ' . $num($l['TongXuat'])
        . ($opened ? ', đã mở nắp' . ($l['NgayMoNap'] ? ' ' . $l['NgayMoNap'] : '') : ', chưa mở nắp')
        . (cms3_nullish($l['Ghichu'] ?? '') ? ', ghi chú: ' . cms3_clean($l['Ghichu']) : '')
        . ($f != 1 ? ', tồn Access ' . $num($l['Ton']) . ' ' . $a['DVT'] . ' quy đổi ×' . $num($f) : '');
    $supName = null;
    $sc = cms3_nullish($l['MaNCC'] ?? null);
    if ($sc !== null && isset($ncc[$sc]) && cms3_clean($ncc[$sc]['TenNCC']) !== '') {
        $supName = mb_substr(cms3_clean($ncc[$sc]['TenNCC']), 0, 240);
        $suppliers[$supName] ??= [cms3_nullish($ncc[$sc]['DiaChi']) ? mb_substr(cms3_clean($ncc[$sc]['DiaChi']), 0, 500) : null,
            cms3_nullish($ncc[$sc]['Masothue']), $sc];
    }
    $ins[] = ['code' => ChemicalCode::build($dept, ChemicalCode::randomTail()), 'maxn' => $rec['maxn'], 'dept' => $dept, 'cat' => $catCode[$cid], 'amount' => $amount,
        'imported_date' => $l['Ngaynhap'] ?: now()->format('Y-m-d'), 'imported_by' => cms3_nullish($l['Nguoinhap'] ?? '') ?? $ACTOR,
        'invoice_number' => cms3_nullish($l['Sohoadon'] ?? '') ? mb_substr(cms3_clean($l['Sohoadon']), 0, 100) : null,
        'invoice_date' => $l['Ngaykyhoadon'] ?: null, 'expired_date' => $l['Hansudung'] ?: null,
        'internal_expired_date' => $opened ? ($l['HDNB'] ?: null) : null,
        'micro' => ! empty($a['HoaChatVS']) ? 1 : 0,
        'batch_no' => cms3_nullish($l['Solo'] ?? '') ? mb_substr(cms3_clean($l['Solo']), 0, 100) : null,
        'supplier' => $supName, 'note' => mb_substr($note, 0, 500)];
    $expect[$bp][0] = ($expect[$bp][0] ?? 0) + 1;
    $expect[$bp][1] = ($expect[$bp][1] ?? 0) + $amount;
}

/* ------------------------------------------------------------------ SQL
 * Cập nhật TẠI CHỖ, giữ mã xuất nhập web: lô web <-> lô Access nối bằng (phòng + "mã XN <Maxn>," trong ghi chú
 * phiếu "Tồn đầu kỳ chuyển từ CMS 3.0"). So khớp chuỗi giữa bảng tạm và bảng thật luôn dùng BINARY để không
 * vướng khác collation giữa local (MariaDB) và server (MySQL 8).
 */
$codes = array_values(array_unique(array_merge(array_column($ins, 'cat'), array_column($newRows, 'cat'))));
$L = [];
$w = function ($s) use (&$L) { $L[] = $s; };
$file = basename((string) $sqlFile);
$A = $q($ACTOR);
$sumTxt = [];
foreach ($DEPT as $bp => $d) {
    $sumTxt[] = sprintf('--   %s (phòng id %d %s): %d lô, tổng %s', $bp, $d, $p['departments'][$bp][1], $expect[$bp][0] ?? 0, $num($expect[$bp][1] ?? 0));
}
$notLoaded = count(array_filter($lots, fn ($x) => ! $x['loaded'] && ! $x['expired']));
$nExpired = count(array_filter($lots, fn ($x) => $x['expired']));
$MAXN = "SUBSTRING_INDEX(SUBSTRING_INDEX(i.note, 'mã XN ', -1), ',', 1)";
$w("-- =====================================================================
-- CẬP NHẬT TỒN ĐẦU HOÁ CHẤT = TỒN CMS 3.0 (Access) LÚC $stamp - $plant (DB " . $p['db'] . ")
-- Sinh bởi skill cms3-stock-sync. Cập nhật tại chỗ, GIỮ mã xuất nhập web:
--   * lô Access còn tồn đã có trên web (nối bằng mã XN Access) -> sửa số lượng / hạn dùng / số lô nếu khác;
--   * lô Access còn tồn chưa có trên web -> thêm phiếu nhập mới;
--   * phiếu web có mã XN mà Access không còn tồn -> xoá hẳn (cả lịch sử).
" . implode("\n", $sumTxt) . "
--   Thêm " . count($newRows) . " dòng DM phòng (có tồn, chưa khai); " . count($suppliers) . " NCC dùng tới (thêm nếu chưa có); $notLoaded lô Access không nạp được, $nExpired lô hết hạn không nạp (xem file so sánh).
-- Tự kiểm tra trước khi ghi: DB đúng nhà máy, đủ mã danh mục, các phòng CHƯA dùng web cho hoá chất
--   (không phiếu xuất / cân đối / cách ly / huỷ / chuyển, không phiếu nhập do người dùng tạo). Sai là dừng, không ghi gì.
-- Chạy: mysql -u root -p --default-character-set=utf8mb4 " . $p['db'] . " < $file   (BACKUP trước)
-- =====================================================================
SET NAMES utf8mb4;
DROP PROCEDURE IF EXISTS _sync_guard;
DROP PROCEDURE IF EXISTS _sync_verify;
DROP TEMPORARY TABLE IF EXISTS _sync;
SET @sync_at = NOW();
DELIMITER //
CREATE PROCEDURE _sync_guard()
BEGIN
  DECLARE n INT;");
foreach ($p['departments'] as $bp => [$id, $short]) {
    $w("  SELECT COUNT(*) INTO n FROM deparments WHERE id=$id AND shortName=" . $q($short) . ";
  IF n <> 1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sai DB: khong co phong $short (id $id)'; END IF;");
}
foreach (array_chunk($codes, 400) as $chunk) {
    $w("  SELECT COUNT(DISTINCT code) INTO n FROM chemical_categories WHERE code IN (" . implode(',', array_map($q, $chunk)) . ");
  IF n <> " . count($chunk) . " THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Thieu ma danh muc hoa chat tren DB nay'; END IF;");
}
foreach (['chemical_exports', 'chemical_export_drafts', 'chemical_balancings', 'chemical_quarantines', 'chemical_disposals'] as $t) {
    $w("  SELECT COUNT(*) INTO n FROM $t WHERE department_id IN ($deptIds);
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phong da co du lieu $t - web da dung cho hoa chat, khong cap nhat ton dau'; END IF;");
}
$w("  SELECT COUNT(*) INTO n FROM chemical_transfer_items t JOIN chemical_imports i ON i.id IN (t.import_id, t.new_import_id) WHERE i.department_id IN ($deptIds);
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phong da co phieu chuyen hoa chat - khong cap nhat ton dau'; END IF;
  SELECT COUNT(*) INTO n FROM chemical_imports WHERE department_id IN ($deptIds) AND created_by <> $A;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phong da co phieu nhap do nguoi dung tao - khong cap nhat ton dau'; END IF;
END //
CREATE PROCEDURE _sync_verify()
BEGIN
  DECLARE n INT;
  DECLARE s DECIMAL(20,4);
  SELECT COUNT(*) INTO n FROM chemical_imports i WHERE i.department_id IN ($deptIds) AND i.created_by = $A
    AND NOT EXISTS (SELECT 1 FROM _sync x WHERE x.dept = i.department_id AND BINARY x.maxn = BINARY $MAXN);
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Con phieu ton dau khong khop lo Access nao'; END IF;
  SELECT COUNT(*) INTO n FROM (SELECT i.department_id, $MAXN AS k FROM chemical_imports i WHERE i.department_id IN ($deptIds) AND i.created_by = $A
    GROUP BY i.department_id, k HAVING COUNT(*) > 1) d;
  IF n > 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '1 ma XN Access dang ung voi nhieu ma xuat nhap web'; END IF;");
foreach ($DEPT as $bp => $d) {
    $w(sprintf("  SELECT COUNT(*), ROUND(COALESCE(SUM(amount),0),4) INTO n, s FROM chemical_imports WHERE department_id=%d AND created_by=%s;
  IF n <> %d OR ABS(s - %s) > 0.0001 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kiem tra sau khi cap nhat sai so lo / tong ton %s'; END IF;",
        $d, $A, $expect[$bp][0] ?? 0, $num($expect[$bp][1] ?? 0), $bp));
}
$w("END //
DELIMITER ;
CALL _sync_guard();
CREATE TEMPORARY TABLE _sync (
  dept BIGINT UNSIGNED NOT NULL, maxn VARCHAR(60) NOT NULL, cat VARCHAR(50) NOT NULL, amount DECIMAL(15,4) NOT NULL,
  imported_date DATE NOT NULL, imported_by VARCHAR(255) NULL, invoice_number VARCHAR(100) NULL, invoice_date DATE NULL,
  expired_date DATE NULL, internal_expired_date DATE NULL, micro TINYINT NOT NULL, batch_no VARCHAR(100) NULL,
  supplier VARCHAR(255) NULL, note VARCHAR(500) NULL, code VARCHAR(50) NOT NULL,
  import_id BIGINT UNSIGNED NULL, old_amount DECIMAL(15,4) NULL, old_cat BIGINT UNSIGNED NULL, cat_id BIGINT UNSIGNED NULL,
  KEY (dept, maxn)
) DEFAULT CHARSET=utf8mb4;");
foreach (array_chunk($ins, 200) as $chunk) {
    $vals = [];
    foreach ($chunk as $r) {
        $vals[] = sprintf('(%d,%s,%s,%s,%s,%s,%s,%s,%s,%s,%d,%s,%s,%s,%s)', $r['dept'], $q($r['maxn']), $q($r['cat']), $num($r['amount']),
            $q($r['imported_date']), $q($r['imported_by']), $q($r['invoice_number']), $q($r['invoice_date']), $q($r['expired_date']),
            $q($r['internal_expired_date']), $r['micro'], $q($r['batch_no']), $q($r['supplier']), $q($r['note']), $q($r['code']));
    }
    $w("INSERT INTO _sync (dept,maxn,cat,amount,imported_date,imported_by,invoice_number,invoice_date,expired_date,internal_expired_date,micro,batch_no,supplier,note,code) VALUES\n" . implode(",\n", $vals) . ';');
}
$w("UPDATE _sync s JOIN chemical_categories c ON BINARY c.code = BINARY s.cat SET s.cat_id = c.id;
UPDATE _sync s JOIN chemical_imports i ON i.department_id = s.dept AND i.created_by = $A AND BINARY $MAXN = BINARY s.maxn
  SET s.import_id = i.id, s.old_amount = i.amount, s.old_cat = i.category_id;

START TRANSACTION;");
$w("\n-- 1. Dòng DM phòng còn thiếu (CMS 3.0 có tồn, phòng chưa khai)");
foreach ($newRows as $r) {
    $note = 'CMS 3.0: ' . implode(', ', array_keys($r['h'])) . ', định khu cũ ' . $r['dinhkhu'] . ', ' . $r['muc'] . '. Thêm ' . $stamp . ' khi cập nhật tồn đầu CMS 3.0 (có tồn, chưa khai trên WMS).';
    $w(sprintf("INSERT INTO chemical_department_categories (department_id,category_id,unit_id,pack_weight_kg,shelf_life_months,default_location_id,storage_condition_id,min_stock,max_stock,note,status_id,created_by,created_at,updated_at)
  SELECT %d, c.id, (SELECT id FROM units WHERE short_name=%s ORDER BY id LIMIT 1), NULL, %s, NULL, NULL, NULL, NULL, %s, 1, 'Quản trị hệ thống (Admin)', @sync_at, @sync_at
  FROM chemical_categories c WHERE c.code=%s AND NOT EXISTS (SELECT 1 FROM chemical_department_categories x WHERE x.department_id=%d AND x.category_id=c.id);",
        $r['dept'], $q($r['unit']), $r['shelf'] === null ? 'NULL' : (int) $r['shelf'], $q(mb_substr($note, 0, 500)), $q($r['cat']), $r['dept']));
}
$w("\n-- 2. Nhà cung cấp chưa có (cho lô mới)");
foreach ($suppliers as $name => [$addr, $tax, $sc]) {
    $w(sprintf("INSERT INTO suppliers (name,address,tax_no,note,app_status,status_id,created_by,approved_by,approved_at,created_at,updated_at)
  SELECT %s,%s,%s,%s,'approved',1,%s,%s,@sync_at,@sync_at,@sync_at FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM suppliers WHERE name=%s);",
        $q($name), $q($addr), $q($tax), $q('Mã NCC CMS 3.0: ' . $sc), $A, $A, $q($name)));
}
$hcols = 'code,category_id,amount,imported_date,imported_by,invoice_number,invoice_date,expired_date,internal_expired_date,is_microbiological_chemicals,batch_no,supplier_id,location_id,note,status_id,is_checked,check_result,checked_by,checked_at,check_note';
$icols = implode(',', array_map(fn ($c) => 'i.' . $c, explode(',', $hcols)));
$fmt = fn ($x) => "TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM CAST($x AS CHAR)))";
$w("
-- 3. Phiếu web có mã XN mà Access không còn tồn -> xoá hẳn
DELETE h FROM chemical_import_histories h JOIN chemical_imports i ON i.id = h.import_id
  WHERE i.department_id IN ($deptIds) AND i.created_by = $A AND i.id NOT IN (SELECT import_id FROM _sync WHERE import_id IS NOT NULL);
DELETE i FROM chemical_imports i
  WHERE i.department_id IN ($deptIds) AND i.created_by = $A AND i.id NOT IN (SELECT import_id FROM _sync WHERE import_id IS NOT NULL);
SET @n_del = ROW_COUNT();

-- 4. Lô đã có trên web: sửa số lượng (+ mã danh mục / hạn dùng / hạn dùng nội bộ / số lô) nếu khác, GIỮ mã xuất nhập + định khu
UPDATE chemical_imports i JOIN _sync s ON s.import_id = i.id
  SET i.amount = s.amount, i.category_id = s.cat_id, i.expired_date = s.expired_date, i.internal_expired_date = s.internal_expired_date,
      i.batch_no = s.batch_no, i.note = s.note, i.updated_by = $A, i.updated_at = @sync_at
  WHERE NOT (i.amount <=> s.amount AND i.category_id <=> s.cat_id AND i.expired_date <=> s.expired_date
             AND i.internal_expired_date <=> s.internal_expired_date AND BINARY COALESCE(i.batch_no,'') = BINARY COALESCE(s.batch_no,''));
SET @n_upd = ROW_COUNT();
INSERT INTO chemical_import_histories (import_id,action,$hcols,change_note,reason,created_by,created_at)
  SELECT i.id,'Cập nhật',$icols,
    CONCAT('Cập nhật theo tồn CMS 3.0 lúc $stamp (mã XN ', s.maxn, '): số lượng ', " . $fmt('s.old_amount') . ", ' -> ', " . $fmt('s.amount') . ",
           IF(s.old_cat <> s.cat_id, CONCAT(', mã danh mục -> ', s.cat), ''), '.'),
    'Cập nhật tồn đầu theo CMS 3.0', $A, @sync_at
  FROM chemical_imports i JOIN _sync s ON s.import_id = i.id WHERE i.updated_at = @sync_at;

-- 5. Lô Access mới -> phiếu nhập mới (định khu = định khu mặc định của dòng DM phòng)
INSERT INTO chemical_imports (code,department_id,category_id,amount,imported_date,imported_by,invoice_number,invoice_date,expired_date,internal_expired_date,is_microbiological_chemicals,batch_no,supplier_id,source_export_id,transfer_item_id,is_partial_lot,location_id,note,status_id,is_checked,check_result,checked_by,checked_at,check_note,created_by,created_at,updated_at)
  SELECT s.code, s.dept, s.cat_id, s.amount, s.imported_date, s.imported_by, s.invoice_number, s.invoice_date, s.expired_date, s.internal_expired_date, s.micro, s.batch_no,
    (SELECT sp.id FROM suppliers sp WHERE BINARY sp.name = BINARY s.supplier ORDER BY sp.id LIMIT 1), NULL, NULL, 0, d.default_location_id, s.note,
    1, 1, 'passed', $A, @sync_at, 'Tồn đầu kỳ chuyển từ CMS 3.0', $A, @sync_at, @sync_at
  FROM _sync s JOIN chemical_department_categories d ON d.category_id = s.cat_id AND d.department_id = s.dept
  WHERE s.import_id IS NULL;
SET @n_new = ROW_COUNT();
INSERT INTO chemical_import_histories (import_id,action,$hcols,change_note,reason,created_by,created_at)
  SELECT i.id,'Thêm mới',$icols, CONCAT('Tồn đầu kỳ chuyển từ CMS 3.0 (cập nhật $stamp, mã XN ', s.maxn, '), mã xuất nhập ', i.code, '.'), NULL, $A, @sync_at
  FROM chemical_imports i JOIN _sync s ON BINARY s.code = BINARY i.code AND s.import_id IS NULL;

INSERT INTO audittriallog (userName,action,table_Audit,record_Id_AuditTrial,old_values,new_values,ip_address,created_at)
  VALUES ($A,'Cập nhật','chemical_imports','0','NA',
    CONCAT(" . $q("Cập nhật tồn đầu CMS 3.0 lúc $stamp ($plant): ") . ", 'sửa ', @n_upd, ' lô, thêm ', @n_new, ' lô, xoá ', @n_del, ' lô'),NULL,@sync_at);

CALL _sync_verify();
COMMIT;
DROP TEMPORARY TABLE IF EXISTS _sync;
DROP PROCEDURE IF EXISTS _sync_guard;
DROP PROCEDURE IF EXISTS _sync_verify;
SELECT 'XONG' AS ket_qua, @n_upd AS lo_sua_so_luong, @n_new AS lo_them_moi, @n_del AS lo_xoa" . implode('', array_map(fn ($bp) => ", '" . ($expect[$bp][0] ?? 0) . ' lô / ' . $num($expect[$bp][1] ?? 0) . "' AS $bp", array_keys($DEPT))) . ';');
file_put_contents((string) $sqlFile, implode("\n", $L) . "\n");
sync_write_json((string) $jsonFile, ['plant' => $plant, 'at' => $stamp, 'lots' => $lots, 'new_rows' => array_values(array_map(fn ($r) => [$r['bp'], $r['cat'], implode(', ', array_keys($r['h'])), $r['unit']], $newRows)), 'expect' => $expect]);
foreach ($DEPT as $bp => $d) {
    echo "$bp: ", $expect[$bp][0] ?? 0, ' lô / ', $num($expect[$bp][1] ?? 0), "\n";
}
echo 'Thêm dòng DM phòng: ', count($newRows), '; lô không nạp được: ', $notLoaded, '; lô hết hạn không nạp: ', $nExpired, "\n";
