<?php
/**
 * BƯỚC 6 - TÁCH DANH MỤC CHẤT CHUẨN CÔNG TY THEO CSDL CÔNG TY (02/12/2026, cùng khuôn bước 9 của cms3-access-import).
 *
 *   SMS 2.0 chứa danh mục của 4 bộ phận: QC1, QC2, AD (công ty 2 -> DB wms) và QC (NM1 -> DB wms_nm1).
 *   Bộ phận "dùng" một mã Access S… = có dòng trong danh mục phòng (dmhc_dept.json) hoặc còn ống tồn
 *   (nhap.json − xuat_sum.json > 0). Mỗi dòng danh mục công ty ở wms (gộp nhiều mã S) được phân loại:
 *     - chỉ QC                 -> XOÁ khỏi wms (dừng nếu còn tham chiếu nghiệp vụ), CHÉP sang wms_nm1
 *     - chỉ QC1/QC2/AD         -> giữ ở wms, KHÔNG chép
 *     - cả hai / không ai dùng -> giữ ở wms, chép sang wms_nm1
 *     - không từ SMS 2.0 (người dùng tạo trên wms) -> giữ ở wms, không chép
 *   Đánh lại mã S00001… liên tục theo thứ tự mã cũ ở cả hai DB. wms: lịch sử "Cập nhật" mã cũ -> mã mới.
 *   wms_nm1: lịch sử "Thêm mới" chép nguyên ghi chú "Nạp từ SMS 2.0, mã Access: …" (sms2_codes_from_history đọc được).
 *   wms_nm1 phải đang RỖNG standard_categories. Tên chuẩn / NSX / bảo quản ánh xạ theo tên.
 * php 6_split_by_company.php <thư mục JSON> [--dry]
 */
require __DIR__ . '/_boot.php';

use Illuminate\Support\Facades\DB;

$dir = rtrim($argv[1] ?? '', '/\\');
$dry = in_array('--dry', $argv, true);
$NM1_DEPTS = ['QC'];
$NM2_DEPTS = ['QC1', 'QC2', 'AD'];
$ACTOR = SMS2['actor'];
$now = now();
$stamp = $now->format('d/m/Y');

config(['database.connections.nm1' => array_merge(config('database.connections.mysql'), ['database' => 'wms_nm1'])]);
$w = DB::connection('mysql');
$n = DB::connection('nm1');
if ($w->getDatabaseName() !== 'wms') {
    throw new RuntimeException('Kết nối mặc định không phải wms: ' . $w->getDatabaseName());
}

$used = [];
foreach (sms2_json("$dir/dmhc_dept.json") as $r) {
    $used[$r['Machuan']][$r['Bophan']] = 1;
}
$out = [];
foreach (sms2_json("$dir/xuat_sum.json") as $x) {
    $out[$x['Dept'] . '|' . mb_strtolower((string) $x['Maxn'])] = (float) $x['TongXuat'];
}
$tube = [];
foreach (sms2_json("$dir/nhap.json") as $r) {
    $k = $r['Dept'] . '|' . mb_strtolower((string) $r['Maxn']);
    $tube[$k]['m'] = $r['Machuan'];
    $tube[$k]['d'] = $r['Dept'];
    $tube[$k]['in'] = ($tube[$k]['in'] ?? 0) + round((float) $r['Soluongnhap'], 3);
}
foreach ($tube as $k => $t) {
    if ($t['in'] - ($out[$k] ?? 0) > 0.0005) {
        $used[$t['m']][$t['d']] = 1;
    }
}

$catOf = sms2_codes_from_history('standard_category_histories', 'standard_category_id');
$sOf = [];
foreach ($catOf as $s => $c) {
    $sOf[$c][] = $s;
}

$cats = $w->table('standard_categories')->orderBy('code')->get();
$cls = [];
foreach ($cats as $c) {
    $ss = $sOf[$c->id] ?? [];
    $d = [];
    foreach ($ss as $s) {
        $d += $used[$s] ?? [];
    }
    $nm1 = (bool) array_intersect(array_keys($d), $NM1_DEPTS);
    $nm2 = (bool) array_intersect(array_keys($d), $NM2_DEPTS);
    $cls[$c->id] = ! $ss ? 'user' : ($nm1 && $nm2 ? 'both' : ($nm1 ? 'nm1only' : ($nm2 ? 'nm2only' : 'none')));
}
$stats = ['wms_before' => count($cats)] + array_count_values($cls);

$refTables = ['standard_department_categories' => 'category_id', 'standard_imports' => 'category_id',
    'standard_import_histories' => 'category_id', 'standard_estimate_items' => 'category_id',
    'standard_product_list_items' => 'category_id', 'standard_request_items' => 'category_id',
    'standard_transfer_items' => 'category_id'];
$delIds = array_keys(array_filter($cls, fn ($k) => $k === 'nm1only'));
foreach ($refTables as $t => $col) {
    $cnt = 0;
    foreach (array_chunk($delIds, 500) as $chunk) {
        $cnt += $w->table($t)->whereIn($col, $chunk)->count();
    }
    if ($cnt) {
        throw new RuntimeException("Dừng: $cnt dòng $t ở wms còn trỏ tới mã chỉ QC NM1 dùng.");
    }
}
if ($w->table('category_unit_conversions')->where('category_type', 'standard')->whereIn('category_id', $delIds ?: [0])->exists()) {
    throw new RuntimeException('Dừng: quy đổi đơn vị ở wms trỏ tới mã chỉ QC NM1 dùng.');
}
if ($n->table('standard_categories')->exists()) {
    throw new RuntimeException('Dừng: wms_nm1.standard_categories không rỗng.');
}

/* Ánh xạ dữ liệu gốc wms -> wms_nm1 */
$key = fn ($s) => mb_strtolower(trim((string) $s));
$wName = $w->table('standard_names')->get(['id', 'name', 'created_at'])->keyBy('id');
$nmName = [];
$nmNameCreated = [];
foreach ($n->table('standard_names')->get(['id', 'name', 'created_at']) as $r) {
    $nmName[$key($r->name)] = $r->id;
    $nmNameCreated[$r->id] = $r->created_at;
}
$nameNm1 = function ($wid) use ($wName, $nmName, $nmNameCreated, $key) {
    $r = $wName[$wid] ?? null;
    if (! $r) {
        return null;
    }
    return $nmName[$key($r->name)] ?? (($nmNameCreated[$wid] ?? null) === $r->created_at ? $wid : null);
};
$wMfr = $w->table('manufacturers')->get(['id', 'short_name', 'name'])->keyBy('id');
$nmMfr = [];
foreach ($n->table('manufacturers')->get(['id', 'short_name', 'name']) as $m) {
    $nmMfr[$key($m->short_name) . '|' . $key($m->name)] = $m->id;
}
$wSc = $w->table('storage_conditions')->pluck('name', 'id')->all();
$nmSc = $n->table('storage_conditions')->pluck('id', 'name')->mapWithKeys(fn ($id, $nm) => [$key($nm) => $id])->all();

$copy = array_values(array_filter($cats->all(), fn ($c) => in_array($cls[$c->id], ['both', 'nm1only', 'none'], true)));
$missing = [];
foreach ($copy as $c) {
    if (! $nameNm1($c->chem_names_id)) {
        $missing[] = "$c->code: tên chuẩn #$c->chem_names_id chưa có ở wms_nm1";
    }
    $m = $wMfr[$c->manufacturers_id] ?? null;
    if (! $m || ! isset($nmMfr[$key($m->short_name) . '|' . $key($m->name)])) {
        $missing[] = "$c->code: NSX \"" . ($m->short_name ?? '?') . '" chưa có ở wms_nm1';
    }
    if ($c->storage_condition_id && ! isset($nmSc[$key($wSc[$c->storage_condition_id] ?? '')])) {
        $missing[] = "$c->code: điều kiện bảo quản #$c->storage_condition_id chưa có ở wms_nm1";
    }
}
if ($missing) {
    echo implode("\n", array_slice($missing, 0, 50)), "\n";
    throw new RuntimeException('Dừng: thiếu dữ liệu gốc ở wms_nm1 (' . count($missing) . ').');
}

/* Ghi chú lịch sử SMS 2.0 gốc của từng dòng (Thêm mới + gộp thêm mã) - chép sang wms_nm1 */
$srcNotes = [];
foreach ($w->table('standard_category_histories')->whereIn('action', ['Thêm mới', 'Cập nhật'])->orderBy('id')
    ->get(['standard_category_id', 'action', 'change_note']) as $h) {
    $note = (string) $h->change_note;
    if (str_contains($note, 'SMS 2.0') && ($h->action === 'Thêm mới' || str_contains($note, 'SMS 2.0, gộp thêm mã Access'))) {
        $srcNotes[$h->standard_category_id][] = $note;
    }
}

$cols = ['chem_names_id', 'cas_no', 'manufacturers_id', 'density', 'storage_condition_id', 'version', 'groups',
    'shelf_life_months', 'doc_no', 'note', 'app_status', 'status_id', 'lead_time_days'];
$report = [];
$w->beginTransaction();
$n->beginTransaction();
try {
    /* --- wms: xoá mã chỉ QC NM1 dùng --- */
    foreach (array_chunk($delIds, 500) as $chunk) {
        $w->table('standard_category_histories')->whereIn('standard_category_id', $chunk)->delete();
        $w->table('standard_categories')->whereIn('id', $chunk)->delete();
    }

    /* --- wms: đánh lại mã --- */
    $keep = $w->table('standard_categories')->orderBy('code')->get();
    $w->table('standard_categories')->update(['code' => DB::raw("CONCAT('TMP', id)")]);
    $newW = [];
    $i = 0;
    foreach ($keep as $c) {
        $new = 'S' . str_pad((string) ++$i, 5, '0', STR_PAD_LEFT);
        $newW[$c->id] = $new;
        $w->table('standard_categories')->where('id', $c->id)->update(['code' => $new]);
        if ($new !== $c->code) {
            $w->table('standard_category_histories')->insert(['standard_category_id' => $c->id, 'action' => 'Cập nhật', 'code' => $new]
                + array_intersect_key((array) $c, array_flip($cols))
                + ['change_note' => "Đánh lại mã danh mục khi tách CSDL theo công ty ($stamp): mã cũ {$c->code} → mã mới $new.",
                    'created_by' => $ACTOR, 'created_at' => $now]);
            $stats['wms_renumbered'] = ($stats['wms_renumbered'] ?? 0) + 1;
        }
    }
    $stats['wms_after'] = count($keep);

    /* --- wms_nm1: chép --- */
    $newN = [];
    $i = 0;
    foreach ($copy as $c) {
        $code = 'S' . str_pad((string) ++$i, 5, '0', STR_PAD_LEFT);
        $m = $wMfr[$c->manufacturers_id];
        $row = ['code' => $code] + array_intersect_key((array) $c, array_flip($cols));
        $row['chem_names_id'] = $nameNm1($c->chem_names_id);
        $row['manufacturers_id'] = $nmMfr[$key($m->short_name) . '|' . $key($m->name)];
        $row['storage_condition_id'] = $c->storage_condition_id ? $nmSc[$key($wSc[$c->storage_condition_id])] : null;
        $id = $n->table('standard_categories')->insertGetId($row + ['lead_time_pending' => 0, 'created_by' => $ACTOR,
            'approved_by' => $c->approved_by, 'approved_at' => $c->approved_at, 'created_at' => $c->created_at, 'updated_at' => $now]);
        $notes = $srcNotes[$c->id] ?? ['Nạp từ SMS 2.0, mã Access: ' . implode(', ', $sOf[$c->id]) . '.'];
        $n->table('standard_category_histories')->insert(['standard_category_id' => $id, 'action' => 'Thêm mới'] + $row
            + ['change_note' => implode("\n", $notes) . "\n(Chép từ danh mục công ty wms mã {$c->code} khi tách CSDL theo công ty $stamp.)",
                'created_by' => $ACTOR, 'created_at' => $now]);
        $newN[$c->id] = $code;
    }
    $stats['nm1_after'] = count($copy);

    foreach ($cats as $c) {
        $ss = $sOf[$c->id] ?? [];
        sort($ss);
        $report[] = [$c->code, implode(', ', $ss), $wName[$c->chem_names_id]->name ?? '', $cls[$c->id],
            $cls[$c->id] === 'nm1only' ? 'Xoá khỏi wms' : 'Giữ ở wms', $newW[$c->id] ?? '', $newN[$c->id] ?? ''];
    }

    if ($dry) {
        $w->rollBack();
        $n->rollBack();
    } else {
        $w->commit();
        $n->commit();
    }
} catch (Throwable $e) {
    $w->rollBack();
    $n->rollBack();
    throw $e;
}

sms2_write_csv("$dir/6_split_by_company_report.csv",
    ['Mã cũ (wms)', 'Mã Access', 'Tên chuẩn', 'Bộ phận dùng', 'Xử lý', 'Mã mới wms', 'Mã mới wms_nm1'], $report);
$stats['mode'] = $dry ? 'DRY-RUN (rollback)' : 'COMMITTED';
print_r($stats);
