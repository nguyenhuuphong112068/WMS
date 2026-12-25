<?php
/**
 * Chụp tồn hoá chất hiện tại trên web của các phòng một nhà máy -> JSON (dùng cho file so sánh).
 * DB_DATABASE=<db> php state.php <NM1|NM2> <out.json>
 */
require __DIR__ . '/_common.php';

use App\Support\AccessLegacyCode;
use App\Support\ChemicalStock;
use Illuminate\Support\Facades\DB;

$plant = $argv[1] ?? '';
$out = $argv[2] ?? '';
$p = sync_plant($plant);
$actor = CMS3['actor'];

$cat = DB::table('chemical_categories as c')
    ->leftJoin('chem_names as n', 'n.id', '=', 'c.chem_names_id')
    ->leftJoin('manufacturers as m', 'm.id', '=', 'c.manufacturers_id')
    ->get(['c.id', 'c.code', 'n.name', 'm.short_name as nsx'])->keyBy('id');
$hOf = AccessLegacyCode::byChemicalCategory();

$lots = [];
$rows = [];
foreach ($p['departments'] as $bp => [$dept]) {
    $dc = DB::table('chemical_department_categories as d')->join('units as u', 'u.id', '=', 'd.unit_id')
        ->where('d.department_id', $dept)->get(['d.category_id', 'u.short_name'])->keyBy('category_id');
    foreach ($dc as $cid => $r) {
        $c = $cat[$cid];
        $rows[] = ['bp' => $bp, 'cat' => $c->code, 'name' => $c->name, 'nsx' => $c->nsx, 'unit' => $r->short_name,
            'h' => implode(', ', $hOf[$cid] ?? [])];
    }
    $imports = DB::table('chemical_imports')->where('department_id', $dept)->get(['id', 'code', 'category_id', 'note', 'created_by'])->keyBy('id');
    foreach (ChemicalStock::onHandByLot($dc->keys()->all(), $dept) as $l) {
        $i = $imports[$l->import_id] ?? null;
        if (! $i) {
            continue;
        }
        $key = null;
        if ($i->created_by === $actor && preg_match('/mã XN ([^,]+),/u', (string) $i->note, $m)) {
            $key = $m[1];
        }
        $lots[] = ['bp' => $bp, 'maxn' => $key, 'code' => $i->code, 'cat' => $cat[$i->category_id]->code,
            'unit' => $dc[$i->category_id]->short_name ?? null, 'on_hand' => round((float) $l->on_hand, 4), 'from_cms3' => $i->created_by === $actor];
    }
}
sync_write_json($out, ['db' => DB::getDatabaseName(), 'at' => now()->format('Y-m-d H:i'), 'lots' => $lots, 'rows' => $rows]);
echo DB::getDatabaseName(), ': ', count($lots), " lô web còn tồn, ", count($rows), " dòng DM phòng\n";
