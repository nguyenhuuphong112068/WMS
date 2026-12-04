<?php
/**
 * BƯỚC 9 - TÁCH DANH MỤC HOÁ CHẤT CÔNG TY THEO CSDL CÔNG TY (02/12/2026).
 *
 *   Access chứa danh mục của 4 bộ phận: QC1, QC2, AD (công ty 2 -> DB wms) và QC (NM1 -> DB wms_nm1).
 *   Phân loại mỗi dòng danh mục công ty ở wms theo bộ phận Access đang dùng các mã H gắn với nó
 *   (dmhc_dept.json + lots.json):
 *     - chỉ QC                -> XOÁ khỏi wms (dừng nếu còn tham chiếu nghiệp vụ), CHÉP sang wms_nm1
 *     - chỉ QC1/QC2/AD        -> giữ ở wms, KHÔNG chép
 *     - cả hai                -> giữ ở wms, chép sang wms_nm1
 *     - không bộ phận nào dùng -> giữ ở wms, chép sang wms_nm1
 *     - không từ Access (người dùng tạo trên wms) -> giữ ở wms, không chép
 *   Sau đó đánh lại mã C00001… liên tục theo thứ tự mã cũ ở cả hai DB.
 *   wms: mỗi dòng đổi mã ghi 1 lịch sử "Cập nhật" (mã cũ -> mã mới). wms_nm1: dòng chép có lịch sử "Thêm mới"
 *   ghi đủ mã Access (để cms3_category_of_access_code dùng được cho bước 7/3 trên wms_nm1).
 *   wms_nm1 phải đang RỖNG chemical_categories. Tên hoá chất / NSX / điều kiện bảo quản ánh xạ theo tên.
 *   Khai báo Cổng TTQG không chép (riêng từng công ty).
 * php 9_split_by_company.php <thư mục JSON> [--dry]
 */
require __DIR__ . '/_boot.php';

use Illuminate\Support\Facades\DB;

$dir = rtrim($argv[1] ?? '', '/\\');
$dry = in_array('--dry', $argv, true);
$NM1_DEPTS = ['QC'];
$NM2_DEPTS = ['QC1', 'QC2', 'AD'];
$ACTOR = CMS3['actor'];
$now = now();
$stamp = $now->format('d/m/Y');

config(['database.connections.nm1' => array_merge(config('database.connections.mysql'), ['database' => 'wms_nm1'])]);
$w = DB::connection('mysql');
$n = DB::connection('nm1');
if ($w->getDatabaseName() !== 'wms') {
    throw new RuntimeException('Kết nối mặc định không phải wms: ' . $w->getDatabaseName());
}

$used = [];
foreach (cms3_json("$dir/dmhc_dept.json") as $r) {
    $used[$r['Mahoachat']][$r['Bophan']] = 1;
}
foreach (cms3_json("$dir/lots.json") as $l) {
    $used[$l['Mahoachat']][$l['Dept']] = 1;
}

$catOf = cms3_category_of_access_code();
$hOf = [];
foreach ($catOf as $h => $c) {
    $hOf[$c][] = $h;
}

$cats = $w->table('chemical_categories')->orderBy('code')->get();
$cls = [];
foreach ($cats as $c) {
    $hs = $hOf[$c->id] ?? [];
    $d = [];
    foreach ($hs as $h) {
        $d += $used[$h] ?? [];
    }
    $nm1 = (bool) array_intersect(array_keys($d), $NM1_DEPTS);
    $nm2 = (bool) array_intersect(array_keys($d), $NM2_DEPTS);
    $cls[$c->id] = ! $hs ? 'user' : ($nm1 && $nm2 ? 'both' : ($nm1 ? 'nm1only' : ($nm2 ? 'nm2only' : 'none')));
}
$stats = ['wms_before' => count($cats)] + array_count_values($cls);

/* Tham chiếu nghiệp vụ ở wms - không được xoá dòng đang dùng */
$refTables = ['chemical_department_categories' => 'category_id', 'chemical_imports' => 'category_id',
    'chemical_import_histories' => 'category_id', 'chemical_estimate_items' => 'category_id',
    'chemical_product_list_items' => 'category_id', 'chemical_transfer_items' => 'category_id',
    'chemical_portal_declarations' => 'chemical_category_id'];
$delIds = array_keys(array_filter($cls, fn ($k) => $k === 'nm1only'));
foreach ($refTables as $t => $col) {
    $cnt = $w->table($t)->whereIn($col, $delIds)->count();
    if ($cnt) {
        throw new RuntimeException("Dừng: $cnt dòng $t ở wms còn trỏ tới mã chỉ QC NM1 dùng.");
    }
}
$cnt = $w->table('category_unit_conversions')->where('category_type', 'chemical')->whereIn('category_id', $delIds)->count();
if ($cnt) {
    throw new RuntimeException("Dừng: $cnt quy đổi đơn vị ở wms trỏ tới mã chỉ QC NM1 dùng.");
}
if ($n->table('chemical_categories')->exists()) {
    throw new RuntimeException('Dừng: wms_nm1.chemical_categories không rỗng.');
}

/* Ánh xạ id dữ liệu gốc wms -> wms_nm1 theo tên */
$key = fn ($s) => mb_strtolower(trim((string) $s));
$nmChem = $n->table('chem_names')->pluck('id', 'name')->mapWithKeys(fn ($id, $nm) => [$key($nm) => $id])->all();
$nmMfr = [];
foreach ($n->table('manufacturers')->get(['id', 'short_name', 'name']) as $m) {
    $nmMfr[$key($m->short_name) . '|' . $key($m->name)] = $m->id;
}
$nmSc = $n->table('storage_conditions')->pluck('id', 'name')->mapWithKeys(fn ($id, $nm) => [$key($nm) => $id])->all();
$wChem = $w->table('chem_names')->pluck('name', 'id')->all();
/* Tên đã sửa ở một DB (vd. id 7136 Methenamine/Methanamid): cùng id + cùng created_at coi là cùng bản ghi */
$nmChemSame = [];
$nmCreated = $n->table('chem_names')->pluck('created_at', 'id')->all();
foreach ($w->table('chem_names')->get(['id', 'created_at']) as $r) {
    if (isset($nmCreated[$r->id]) && $nmCreated[$r->id] === $r->created_at) {
        $nmChemSame[$r->id] = $r->id;
    }
}
$chemNm1 = fn ($wid) => $nmChem[$key($wChem[$wid] ?? '')] ?? $nmChemSame[$wid] ?? null;
$wMfr = $w->table('manufacturers')->get(['id', 'short_name', 'name'])->keyBy('id');
$wSc = $w->table('storage_conditions')->pluck('name', 'id')->all();

$copy = array_values(array_filter($cats->all(), fn ($c) => in_array($cls[$c->id], ['both', 'nm1only', 'none'], true)));
$missing = [];
foreach ($copy as $c) {
    if (! $chemNm1($c->chem_names_id)) {
        $missing[] = "$c->code: tên hoá chất \"" . ($wChem[$c->chem_names_id] ?? '?') . '" chưa có ở wms_nm1';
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
    echo implode("\n", $missing), "\n";
    throw new RuntimeException('Dừng: thiếu dữ liệu gốc ở wms_nm1 (' . count($missing) . ').');
}

$report = [];
$w->beginTransaction();
$n->beginTransaction();
try {
    /* --- wms: xoá mã chỉ QC NM1 dùng --- */
    $codeOf = $cats->pluck('code', 'id')->all();
    foreach (array_chunk($delIds, 500) as $chunk) {
        $w->table('chemical_category_histories')->whereIn('chemical_category_id', $chunk)->delete();
        $w->table('chemical_categories')->whereIn('id', $chunk)->delete();
    }
    foreach ($delIds as $id) {
        $report[] = [$codeOf[$id], implode(', ', $hOf[$id]), $wChem[$cats->firstWhere('id', $id)->chem_names_id] ?? '', 'nm1only', 'Xoá khỏi wms', '', 'chép wms_nm1'];
    }

    /* --- wms: đánh lại mã --- */
    $keep = $w->table('chemical_categories')->orderBy('code')->get();
    $w->table('chemical_categories')->update(['code' => DB::raw("CONCAT('TMP', id)")]);
    $newW = [];
    $i = 0;
    foreach ($keep as $c) {
        $new = 'C' . str_pad((string) ++$i, 5, '0', STR_PAD_LEFT);
        $newW[$c->id] = $new;
        $w->table('chemical_categories')->where('id', $c->id)->update(['code' => $new]);
        if ($new !== $c->code) {
            $w->table('chemical_category_histories')->insert(['chemical_category_id' => $c->id, 'action' => 'Cập nhật',
                'code' => $new, 'type' => $c->type, 'chem_names_id' => $c->chem_names_id, 'manufacturers_id' => $c->manufacturers_id,
                'density' => $c->density, 'ai_content_percent' => $c->ai_content_percent, 'shelf_life_months' => $c->shelf_life_months,
                'storage_condition_id' => $c->storage_condition_id, 'doc_no' => $c->doc_no, 'safety_warning' => $c->safety_warning,
                'app_status' => $c->app_status, 'status_id' => $c->status_id, 'lead_time_days' => $c->lead_time_days,
                'national_portal_declared' => $c->national_portal_declared,
                'national_portal_declaration_no' => $c->national_portal_declaration_no,
                'national_portal_manufacturer_code' => $c->national_portal_manufacturer_code,
                'change_note' => "Đánh lại mã danh mục khi tách CSDL theo công ty ($stamp): mã cũ {$c->code} → mã mới $new.",
                'created_by' => $ACTOR, 'created_at' => $now]);
            $stats['wms_renumbered'] = ($stats['wms_renumbered'] ?? 0) + 1;
        }
    }
    $stats['wms_after'] = count($keep);

    /* --- wms_nm1: chép --- */
    $newN = [];
    $i = 0;
    foreach ($copy as $c) {
        $code = 'C' . str_pad((string) ++$i, 5, '0', STR_PAD_LEFT);
        $m = $wMfr[$c->manufacturers_id];
        $row = ['code' => $code, 'type' => $c->type, 'chem_names_id' => $chemNm1($c->chem_names_id),
            'manufacturers_id' => $nmMfr[$key($m->short_name) . '|' . $key($m->name)], 'density' => $c->density,
            'ai_content_percent' => $c->ai_content_percent, 'shelf_life_months' => $c->shelf_life_months,
            'storage_condition_id' => $c->storage_condition_id ? $nmSc[$key($wSc[$c->storage_condition_id])] : null,
            'doc_no' => $c->doc_no, 'safety_warning' => $c->safety_warning, 'app_status' => 'approved', 'status_id' => $c->status_id,
            'created_by' => $ACTOR, 'approved_by' => $ACTOR, 'approved_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            'lead_time_days' => $c->lead_time_days, 'lead_time_pending' => 0, 'national_portal_declared' => 0];
        $id = $n->table('chemical_categories')->insertGetId($row);
        $hs = $hOf[$c->id];
        sort($hs);
        $n->table('chemical_category_histories')->insert(['chemical_category_id' => $id, 'action' => 'Thêm mới'] + array_intersect_key($row,
            array_flip(['code', 'type', 'chem_names_id', 'manufacturers_id', 'density', 'ai_content_percent', 'shelf_life_months',
                'storage_condition_id', 'doc_no', 'safety_warning', 'app_status', 'status_id', 'lead_time_days', 'national_portal_declared']))
            + ['change_note' => 'Nạp từ CMS 3.0, mã cũ: ' . implode(', ', $hs) . ". (Chép từ danh mục công ty wms mã {$c->code} khi tách CSDL theo công ty $stamp.)",
                'created_by' => $ACTOR, 'created_at' => $now]);
        $newN[$c->id] = $code;
    }
    $stats['nm1_after'] = count($copy);

    foreach ($keep as $c) {
        $report[] = [$c->code, implode(', ', $hOf[$c->id] ?? []), $wChem[$c->chem_names_id] ?? '', $cls[$c->id], 'Giữ ở wms', $newW[$c->id], $newN[$c->id] ?? ''];
    }
    foreach ($report as &$r) {
        if ($r[4] === 'Xoá khỏi wms') {
            $old = array_values(array_filter($copy, fn ($c) => $c->code === $r[0]))[0];
            $r[6] = $newN[$old->id];
        }
    }
    unset($r);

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

usort($report, fn ($a, $b) => strcmp($a[0], $b[0]));
cms3_write_csv("$dir/9_split_by_company_report.csv",
    ['Mã cũ (wms)', 'Mã Access', 'Tên hoá chất', 'Bộ phận dùng', 'Xử lý', 'Mã mới wms', 'Mã mới wms_nm1'], $report);
$stats['mode'] = $dry ? 'DRY-RUN (rollback)' : 'COMMITTED';
print_r($stats);
