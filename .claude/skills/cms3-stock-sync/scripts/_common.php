<?php
/**
 * Dùng chung cho skill cms3-stock-sync. Boot Laravel + hàm cms3_* của skill cms3-access-import.
 * DB đích lấy theo biến môi trường DB_DATABASE (wms = NM2, wms_nm1 = NM1).
 */
require dirname(__DIR__, 2) . '/cms3-access-import/scripts/_boot.php';

use Illuminate\Support\Facades\DB;

/** Bộ phận CMS 3.0 của từng nhà máy => [id phòng WMS, shortName phải khớp trên DB]. */
const SYNC_PLANTS = [
    'NM2' => ['db' => 'wms', 'departments' => ['QC1' => [20, 'QC-B1'], 'QC2' => [9, 'QC-B2'], 'AD' => [10, 'PTPT']]],
    'NM1' => ['db' => 'wms_nm1', 'departments' => ['QC' => [15, 'KTCL']]],
];

/** Quy đổi ĐVT Access -> ĐVT dòng DM phòng (khoá viết thường). Cặp khác nhau mà không có ở đây: nạp nguyên số + cảnh báo. */
const SYNC_UNIT_FACTOR = [
    'g|mg' => 1000, 'kg|g' => 1000, 'kg|mg' => 1000000, 'l|ml' => 1000,
    'mg|g' => 0.001, 'g|kg' => 0.001, 'ml|l' => 0.001,
];

function sync_plant(string $plant): array
{
    if (! isset(SYNC_PLANTS[$plant])) {
        throw new InvalidArgumentException('Nhà máy phải là NM1 hoặc NM2');
    }
    $p = SYNC_PLANTS[$plant];
    // DB đang nối phải có đúng các phòng của nhà máy này (chặn chạy nhầm DB)
    foreach ($p['departments'] as $bp => [$id, $short]) {
        $real = DB::table('deparments')->where('id', $id)->value('shortName');
        if ($real !== $short) {
            throw new RuntimeException("DB " . DB::getDatabaseName() . " không phải $plant: phòng id $id là '" . ($real ?? 'không có') . "', cần '$short'");
        }
    }
    return $p;
}

/** Khoá lô Access = phòng + mã XN, viết giống ghi chú 3_stock.php ("mã XN <Maxn>,"). */
function sync_maxn($v): string
{
    return (string) $v;
}

function sync_unit_key(?string $u): string
{
    $u = mb_strtolower(cms3_clean((string) $u));
    return CMS3['unit_aliases'][$u] ?? $u;
}

function sync_factor(?string $from, ?string $to): array
{
    $a = sync_unit_key($from);
    $b = sync_unit_key($to);
    if ($a === '' || $b === '' || $a === $b) {
        return [1, ''];
    }
    if (isset(SYNC_UNIT_FACTOR["$a|$b"])) {
        $f = SYNC_UNIT_FACTOR["$a|$b"];
        return [$f, "Quy đổi $from → $to ×" . rtrim(rtrim(number_format($f, 6, '.', ''), '0'), '.')];
    }
    return [1, "ĐVT Access \"$from\" khác ĐVT phòng \"$to\" - chưa quy đổi được, nạp nguyên số"];
}

function sync_write_json(string $file, $data): void
{
    file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}
