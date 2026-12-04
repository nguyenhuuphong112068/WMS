<?php
/**
 * Lấy dữ liệu cho file Excel "kiểm tra danh mục" (HC + CC) của 1 DB. Mỗi dòng có 'key' = mã dòng ổn định
 * (HC|cat|<chemical_categories.id>, HC|dept|<department_id>|<category_id> hoặc |A:<mã Access>, tương tự CC|…).
 * DB_DATABASE=wms|wms_nm1 php extract_check.php <cms3 dir> <sms2 dir> <out.json> <BP:id,BP:id...>
 */
require dirname(__DIR__, 2) . '/cms3-access-import/scripts/_boot.php';

use App\Support\ChemicalClassification;
use App\Support\ChemicalStock;
use Illuminate\Support\Facades\DB;

[$_, $cdir, $sdir, $outFile, $deptArg] = $argv;
$depts = [];
foreach (explode(',', $deptArg) as $p) {
    [$bp, $id] = explode(':', $p);
    $depts[$bp] = (int) $id;
}
$deptRow = DB::table('deparments')->whereIn('id', array_values($depts))->get()->keyBy('id');

/* ---------- Access -> mã danh mục ---------- */
$hOf = [];
foreach (cms3_category_of_access_code() as $h => $c) {
    $hOf[$c][] = $h;
}
$catOfS = [];
foreach (DB::table('standard_category_histories')->whereIn('action', ['Thêm mới', 'Cập nhật'])->orderBy('id')
    ->get(['standard_category_id', 'action', 'change_note']) as $h) {
    $note = (string) $h->change_note;
    if (! str_contains($note, 'SMS 2.0') || ($h->action === 'Cập nhật' && ! str_contains($note, 'SMS 2.0, gộp thêm mã Access'))) {
        continue;
    }
    preg_match_all('/\bS\d{4}\b/', $note, $m);
    foreach ($m[0] as $s) {
        $catOfS[$s] = (int) $h->standard_category_id;
    }
}
$sOf = [];
foreach ($catOfS as $s => $c) {
    $sOf[$c][] = $s;
}
$catOfH = cms3_category_of_access_code();
$sortJoin = function (array $a) {
    sort($a);
    return implode(', ', $a);
};
$warnLabels = config('chemical.safety_warnings', []) + config('chemical.safety_warnings_legacy', []);
$stdGroups = config('standard.groups', []);
$num = fn ($v) => $v === null ? null : (float) $v;

/* ---------- Access: danh mục phòng + tồn ---------- */
$readJson = function ($f) {
    $s = file_get_contents($f);
    $s = preg_replace('/^\xEF\xBB\xBF/', '', $s);
    $d = json_decode($s, true);
    return isset($d[0]) || $d === [] ? $d : [$d];
};
$accChem = [];   // [BP][H] => row
foreach ($readJson("$cdir/dmhc_dept.json") as $r) {
    if (isset($depts[$r['Bophan']]) && ! cms3_is_test_row($r)) {
        $accChem[$r['Bophan']][$r['Mahoachat']] = $r;
    }
}
$accChemStock = [];  // [BP][H] => [ton, lots]
foreach ($readJson("$cdir/lots.json") as $l) {
    if (! isset($depts[$l['Dept']]) || (float) $l['Ton'] <= 0) {
        continue;
    }
    $k = &$accChemStock[$l['Dept']][$l['Mahoachat']];
    $k['ton'] = ($k['ton'] ?? 0) + (float) $l['Ton'];
    $k['lots'] = ($k['lots'] ?? 0) + 1;
    unset($k);
}
$accStd = [];
foreach ($readJson("$sdir/dmhc_dept.json") as $r) {
    if (isset($depts[$r['Bophan']])) {
        $accStd[$r['Bophan']][$r['Machuan']] = $r;
    }
}
$xs = [];
foreach ($readJson("$sdir/xuat_sum.json") as $x) {
    $xs[$x['Dept'] . '|' . mb_strtolower((string) $x['Maxn'])] = (float) $x['TongXuat'];
}
$tubes = [];
foreach ($readJson("$sdir/nhap.json") as $r) {
    if (! isset($depts[$r['Dept']])) {
        continue;
    }
    $k = $r['Dept'] . '|' . mb_strtolower((string) $r['Maxn']);
    $tubes[$k]['bp'] = $r['Dept'];
    $tubes[$k]['m'] = $r['Machuan'];
    $tubes[$k]['in'] = ($tubes[$k]['in'] ?? 0) + round((float) $r['Soluongnhap'], 3);
}
$accStdStock = [];
foreach ($tubes as $k => $t) {
    $ton = $t['in'] - ($xs[$k] ?? 0);
    if ($ton > 0.0005) {
        $a = &$accStdStock[$t['bp']][$t['m']];
        $a['ton'] = ($a['ton'] ?? 0) + $ton;
        $a['lots'] = ($a['lots'] ?? 0) + 1;
        unset($a);
    }
}

$locLabel = function ($r) {
    if (! $r->location_code) {
        return '';
    }
    return implode(' / ', [$r->warehouse_name ?: '—', $r->shelf_name ?: '—', $r->column_name ?: '—', $r->tier_name ?: '—', $r->location_code]);
};
$locJoin = function ($q, $table) {
    return $q->leftJoin('locations', "$table.default_location_id", '=', 'locations.id')
        ->leftJoin('warehouses', 'locations.warehouse_id', '=', 'warehouses.id')
        ->leftJoin('shelves', 'locations.shelf_id', '=', 'shelves.id')
        ->leftJoin('columns', 'locations.column_id', '=', 'columns.id')
        ->leftJoin('tiers', 'locations.tier_id', '=', 'tiers.id');
};
$locCols = ['locations.code as location_code', 'warehouses.name as warehouse_name', 'shelves.name as shelf_name',
    'columns.name as column_name', 'tiers.name as tier_name'];
$bpName = fn ($bp) => $deptRow[$depts[$bp]]->shortName ?? $bp;

/* ================= HOÁ CHẤT ================= */
$cats = DB::table('chemical_categories as c')
    ->leftJoin('chem_names as n', 'n.id', '=', 'c.chem_names_id')
    ->leftJoin('manufacturers as m', 'm.id', '=', 'c.manufacturers_id')
    ->leftJoin('storage_conditions as sc', 'sc.id', '=', 'c.storage_condition_id')
    ->orderBy('c.code')
    ->get(['c.*', 'n.name as chem_name', 'n.is_banned', 'm.short_name as mfr_short', 'm.name as mfr_name', 'sc.name as storage']);
$comp = [];
foreach (DB::table('chem_name_active_ingredient as p')->join('active_ingredients as a', 'a.id', '=', 'p.active_ingredients_id')
    ->whereIn('p.chem_names_id', $cats->pluck('chem_names_id')->unique()->all())
    ->orderBy('a.name')->get(['p.chem_names_id', 'a.name', 'a.cas_no', 'p.content_percent']) as $p) {
    $comp[$p->chem_names_id]['names'][] = $p->name . ($p->content_percent !== null ? ' (' . rtrim(rtrim((string) $p->content_percent, '0'), '.') . '%)' : '');
    if ($p->cas_no) {
        $comp[$p->chem_names_id]['cas'][] = $p->cas_no;
    }
}
$groups = ChemicalClassification::groupsByCategory();
$catById = $cats->keyBy('id');

// Phòng dùng: DB (danh mục phòng) hoặc Access (khi DB chưa có danh mục phòng)
$usedByCat = [];
foreach (DB::table('chemical_department_categories')->whereIn('department_id', array_values($depts))->get(['department_id', 'category_id']) as $r) {
    $usedByCat[$r->category_id][array_search($r->department_id, $depts)] = 1;
}
foreach ($accChem as $bp => $rows) {
    foreach ($rows as $h => $_) {
        if (isset($catOfH[$h]) && isset($catById[$catOfH[$h]])) {
            $usedByCat[$catOfH[$h]][$bp] = 1;
        }
    }
}

$chemCompany = [];
foreach ($cats as $c) {
    $w = json_decode((string) $c->safety_warning, true) ?: [];
    $chemCompany[] = [
        'key' => 'HC|cat|' . $c->id, 'code' => $c->code, 'access' => $sortJoin($hOf[$c->id] ?? []), 'name' => $c->chem_name,
        'components' => implode('; ', $comp[$c->chem_names_id]['names'] ?? []),
        'cas' => implode(', ', array_unique($comp[$c->chem_names_id]['cas'] ?? [])),
        'type' => $c->type, 'mfr' => $c->mfr_short, 'mfr_name' => $c->mfr_name,
        'groups' => implode(', ', array_map(fn ($g) => ChemicalClassification::shortLabel($g), $groups[$c->id] ?? [])),
        'banned' => $c->is_banned ? 'Có' : '',
        'warnings' => implode(', ', array_map(fn ($k) => $warnLabels[$k] ?? $k, $w)),
        'storage' => $c->storage, 'density' => $num($c->density),
        'status' => ($c->app_status === 'approved' ? '' : 'Chờ duyệt - ') . ($c->status_id ? 'Hoạt động' : 'Ngừng'),
        'used_by' => implode(', ', array_map($bpName, array_keys($usedByCat[$c->id] ?? []))),
    ];
}

$chemDepts = [];
foreach ($depts as $bp => $deptId) {
    $q = DB::table('chemical_department_categories as d')
        ->join('chemical_categories as c', 'c.id', '=', 'd.category_id')
        ->leftJoin('chem_names as n', 'n.id', '=', 'c.chem_names_id')
        ->leftJoin('manufacturers as m', 'm.id', '=', 'c.manufacturers_id')
        ->leftJoin('units as u', 'u.id', '=', 'd.unit_id');
    $rows = $locJoin($q, 'd')->where('d.department_id', $deptId)->orderBy('c.code')
        ->get(array_merge(['d.*', 'c.code', 'c.type', 'n.name as chem_name', 'm.short_name as mfr', 'u.short_name as unit'], $locCols));
    $stock = ChemicalStock::onHandByDepartmentCategory($rows->pluck('category_id')->all(), $deptId);
    $lotCnt = [];
    foreach (ChemicalStock::onHandByLot($rows->pluck('category_id')->all(), $deptId) as $l) {
        if ($l->on_hand > 0.0000001) {
            $lotCnt[$l->category_id] = ($lotCnt[$l->category_id] ?? 0) + 1;
        }
    }
    $out = [];
    $inWms = [];
    foreach ($rows as $r) {
        $inWms[$r->category_id] = 1;
        $out[] = ['key' => "HC|dept|$deptId|" . $r->category_id, 'src' => 'WMS', 'code' => $r->code, 'access' => $sortJoin(array_values(array_intersect($hOf[$r->category_id] ?? [], array_keys($accChem[$bp] ?? [])))),
            'name' => $r->chem_name, 'type' => $r->type, 'mfr' => $r->mfr, 'unit' => $r->unit,
            'shelf_life' => $r->shelf_life_months, 'location' => $locLabel($r),
            'min' => $num($r->min_stock), 'max' => $num($r->max_stock),
            'stock' => round($stock[$deptId . '-' . $r->category_id] ?? 0, 4), 'lots' => $lotCnt[$r->category_id] ?? 0,
            'note' => $r->note, 'status' => $r->status_id ? 'Hoạt động' : 'Khoá', 'remark' => ''];
    }
    // Mã Access phòng đang dùng mà danh mục phòng trên WMS chưa có
    foreach ($accChem[$bp] ?? [] as $h => $a) {
        $cid = $catOfH[$h] ?? null;
        if ($cid && isset($inWms[$cid])) {
            continue;
        }
        $cat = $cid ? ($catById[$cid] ?? null) : null;
        $st = $accChemStock[$bp][$h] ?? ['ton' => 0, 'lots' => 0];
        $out[] = ['key' => "HC|dept|$deptId|A:$h", 'src' => 'Access', 'code' => $cat->code ?? '', 'access' => $h,
            'name' => $cat->chem_name ?? cms3_clean($a['TenhoachatTA']), 'type' => $cat ? $cat->type : cms3_nullish($a['Loai']),
            'mfr' => $cat->mfr_short ?? cms3_clean($a['NSX']), 'unit' => cms3_clean($a['DVT']),
            'shelf_life' => (int) $a['SNHD'] ?: null, 'location' => cms3_nullish($a['Dinhkhu']) ? 'CMS 3.0: ' . cms3_clean($a['Dinhkhu']) : '',
            'min' => null, 'max' => null, 'stock' => round($st['ton'], 4), 'lots' => $st['lots'], 'note' => '', 'status' => '',
            'remark' => $cat ? 'Chưa khai ở danh mục phòng trên WMS (lấy từ CMS 3.0)' : 'Chưa có mã danh mục công ty (mã CMS 3.0 mới)'];
    }
    usort($out, fn ($a, $b) => [$a['code'] === '' ? 1 : 0, $a['code'], $a['access']] <=> [$b['code'] === '' ? 1 : 0, $b['code'], $b['access']]);
    $chemDepts[] = ['dept_id' => $deptId, 'bp' => $bp, 'short' => $bpName($bp), 'name' => $deptRow[$deptId]->name ?? $bp, 'rows' => $out];
}

/* ================= CHẤT CHUẨN ================= */
$scats = DB::table('standard_categories as c')
    ->leftJoin('standard_names as n', 'n.id', '=', 'c.chem_names_id')
    ->leftJoin('manufacturers as m', 'm.id', '=', 'c.manufacturers_id')
    ->leftJoin('storage_conditions as sc', 'sc.id', '=', 'c.storage_condition_id')
    ->orderBy('c.code')
    ->get(['c.*', 'n.name as std_name', 'm.short_name as mfr_short', 'm.name as mfr_name', 'sc.name as storage']);
$scatById = $scats->keyBy('id');
$grpLabel = function ($g) use ($stdGroups) {
    $a = json_decode((string) $g, true);
    $a = is_array($a) ? $a : array_filter(array_map('trim', explode(',', (string) $g)));
    return implode(', ', array_map(fn ($k) => $stdGroups[$k]['short'] ?? $k, $a));
};
$susedByCat = [];
foreach (DB::table('standard_department_categories')->whereIn('department_id', array_values($depts))->get(['department_id', 'category_id']) as $r) {
    $susedByCat[$r->category_id][array_search($r->department_id, $depts)] = 1;
}
foreach ($accStd as $bp => $rows) {
    foreach ($rows as $s => $_) {
        if (isset($catOfS[$s]) && isset($scatById[$catOfS[$s]])) {
            $susedByCat[$catOfS[$s]][$bp] = 1;
        }
    }
}
$stdCompany = [];
foreach ($scats as $c) {
    $stdCompany[] = [
        'key' => 'CC|cat|' . $c->id, 'code' => $c->code, 'access' => $sortJoin($sOf[$c->id] ?? []), 'name' => $c->std_name, 'cas' => $c->cas_no,
        'mfr' => $c->mfr_short, 'mfr_name' => $c->mfr_name, 'version' => $c->version, 'groups' => $grpLabel($c->groups),
        'storage' => $c->storage, 'note' => $c->note, 'density' => $num($c->density),
        'status' => ($c->app_status === 'approved' ? '' : 'Chờ duyệt - ') . ($c->status_id ? 'Hoạt động' : 'Ngừng'),
        'used_by' => implode(', ', array_map($bpName, array_keys($susedByCat[$c->id] ?? []))),
    ];
}
$stdDepts = [];
foreach ($depts as $bp => $deptId) {
    $q = DB::table('standard_department_categories as d')
        ->join('standard_categories as c', 'c.id', '=', 'd.category_id')
        ->leftJoin('standard_names as n', 'n.id', '=', 'c.chem_names_id')
        ->leftJoin('manufacturers as m', 'm.id', '=', 'c.manufacturers_id')
        ->leftJoin('units as u', 'u.id', '=', 'd.unit_id');
    $rows = $locJoin($q, 'd')->where('d.department_id', $deptId)->orderBy('c.code')
        ->get(array_merge(['d.*', 'c.code', 'c.version', 'n.name as std_name', 'm.short_name as mfr', 'u.short_name as unit'], $locCols));
    // Tồn từng ống = nhập + cân đối - sử dụng/huỷ
    $tub = DB::table('standard_imports as i')->where('i.department_id', $deptId)->where('i.status_id', 1)
        ->select('i.id', 'i.category_id', 'i.amount',
            DB::raw('(SELECT COALESCE(SUM(b.balancing_amount),0) FROM standard_balancings b WHERE b.import_id = i.id AND b.status_id = 1) as bal'),
            DB::raw('(SELECT COALESCE(SUM(e.amount),0) FROM standard_exports e WHERE e.import_id = i.id) as used'))
        ->get();
    $sst = [];
    foreach ($tub as $t) {
        $on = (float) $t->amount + (float) $t->bal - (float) $t->used;
        if ($on > 0.0000001) {
            $sst[$t->category_id]['ton'] = ($sst[$t->category_id]['ton'] ?? 0) + $on;
            $sst[$t->category_id]['lots'] = ($sst[$t->category_id]['lots'] ?? 0) + 1;
        }
    }
    $out = [];
    $inWms = [];
    foreach ($rows as $r) {
        $inWms[$r->category_id] = 1;
        $out[] = ['key' => "CC|dept|$deptId|" . $r->category_id, 'src' => 'WMS', 'code' => $r->code, 'access' => $sortJoin(array_values(array_intersect($sOf[$r->category_id] ?? [], array_keys($accStd[$bp] ?? [])))),
            'name' => $r->std_name, 'mfr' => $r->mfr, 'version' => $r->version, 'unit' => $r->unit,
            'shelf_life' => $r->shelf_life_months, 'location' => $locLabel($r),
            'min' => $num($r->min_stock), 'max' => $num($r->max_stock),
            'stock' => round($sst[$r->category_id]['ton'] ?? 0, 4), 'lots' => $sst[$r->category_id]['lots'] ?? 0,
            'note' => $r->note, 'status' => $r->status_id ? 'Hoạt động' : 'Khoá', 'remark' => ''];
    }
    foreach ($accStd[$bp] ?? [] as $s => $a) {
        $cid = $catOfS[$s] ?? null;
        if ($cid && isset($inWms[$cid])) {
            continue;
        }
        $cat = $cid ? ($scatById[$cid] ?? null) : null;
        $st = $accStdStock[$bp][$s] ?? ['ton' => 0, 'lots' => 0];
        $gc = trim((string) $a['GhiChu']);
        $out[] = ['key' => "CC|dept|$deptId|A:$s", 'src' => 'Access', 'code' => $cat->code ?? '', 'access' => $s,
            'name' => $cat->std_name ?? trim(preg_replace('/\s+/u', ' ', (string) $a['Tenchuan'])),
            'mfr' => $cat->mfr_short ?? trim((string) $a['Nguongoc']), 'version' => $cat ? $cat->version : (int) $a['Ver'],
            'unit' => trim((string) $a['DVT']), 'shelf_life' => (int) $a['STHDNB'] ?: null,
            'location' => trim((string) $a['DinhKhu']) !== '' && strtoupper(trim((string) $a['DinhKhu'])) !== 'NA' ? 'SMS 2.0: ' . trim((string) $a['DinhKhu']) : '',
            'min' => null, 'max' => null, 'stock' => round($st['ton'], 4), 'lots' => $st['lots'],
            'note' => in_array(strtoupper($gc), ['', 'NA', '0', 'TEST'], true) ? '' : $gc, 'status' => '',
            'remark' => $cat ? 'Chưa khai ở danh mục phòng trên WMS (lấy từ SMS 2.0)' : 'Chưa có mã danh mục công ty (mã SMS 2.0 mới)'];
    }
    usort($out, fn ($a, $b) => [$a['code'] === '' ? 1 : 0, $a['code'], $a['access']] <=> [$b['code'] === '' ? 1 : 0, $b['code'], $b['access']]);
    $stdDepts[] = ['dept_id' => $deptId, 'bp' => $bp, 'short' => $bpName($bp), 'name' => $deptRow[$deptId]->name ?? $bp, 'rows' => $out];
}

$company = DB::table('companies')->where('id', $deptRow->first()->company_id ?? 0)->first();
file_put_contents($outFile, json_encode([
    'db' => config('database.connections.mysql.database'),
    'company' => $company ? ($company->short_name ?: $company->name) : '',
    'chem' => ['company' => $chemCompany, 'depts' => $chemDepts],
    'std' => ['company' => $stdCompany, 'depts' => $stdDepts],
], JSON_UNESCAPED_UNICODE));
echo config('database.connections.mysql.database'), ': HC ', count($chemCompany), ' / ',
    implode(', ', array_map(fn ($d) => $d['short'] . ' ' . count($d['rows']) . ' (Access ' . count(array_filter($d['rows'], fn ($r) => $r['src'] === 'Access')) . ')', $chemDepts)),
    ' | CC ', count($stdCompany), ' / ',
    implode(', ', array_map(fn ($d) => $d['short'] . ' ' . count($d['rows']) . ' (Access ' . count(array_filter($d['rows'], fn ($r) => $r['src'] === 'Access')) . ')', $stdDepts)), "\n";
