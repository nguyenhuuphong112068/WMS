<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * TỦ XẾP CHỒNG TRÊN MẶT BẰNG KHO/PHÒNG
 *
 * shelves.layout_below_id = kệ/tủ nằm ngay bên dưới (null = đặt trên sàn). Các tủ trong một chồng cùng tâm và cùng
 * hướng; tủ trên có bề ngang / bề sâu NHỎ HƠN HOẶC BẰNG tủ ngay dưới (tủ nhỏ đặt giữa nóc tủ lớn, 17/12/2026 - trước đó
 * phải cùng kích thước). Chiều cao từng tủ khai riêng (layout_height, trống = số tầng × TIER_METRE).
 * Tủ bên dưới bị khoá, gỡ khỏi mặt bằng hoặc chuyển kho thì tủ trên tự hạ xuống - tính lúc đọc, không sửa dữ liệu.
 */
class ShelfStack
{
    /** Chiều cao một tầng (m) khi chưa khai chiều cao kệ - cùng số với 3D Mặt bằng (TIER_METRE / tierMetre). */
    public const TIER_METRE = 0.4;

    private const COLUMNS = ['id', 'warehouse_id', 'status_id', 'layout_x', 'layout_y', 'layout_width', 'layout_depth', 'layout_height', 'layout_rotation', 'layout_below_id'];

    /** Gắn `layout_base` (độ cao đáy kệ so với sàn, m) vào từng dòng kệ - dùng cho sơ đồ Tồn Kho, Tra cứu công khai. */
    public static function attach($shelves)
    {
        $shelves = collect($shelves);
        $ids = $shelves->pluck('id')->all();

        $warehouses = $ids ? DB::table('shelves')->whereIn('id', $ids)->whereNotNull('layout_below_id')
            ->distinct()->pluck('warehouse_id')->filter()->all() : [];

        $bases = $warehouses ? self::bases(self::rows($warehouses)) : [];

        return $shelves->map(function ($shelf) use ($bases) {
            $shelf->layout_base = $bases[(int) $shelf->id] ?? 0;

            return $shelf;
        });
    }

    /** Mọi kệ (kể cả đã khoá) của các kho/phòng, đủ cột để tính xếp chồng. */
    public static function rows(array $warehouseIds)
    {
        return DB::table('shelves')->whereIn('warehouse_id', $warehouseIds)->get(self::COLUMNS);
    }

    /**
     * Tủ nằm ngay bên dưới, sau khi bỏ qua tủ đã khoá: [id kệ đang dùng => id kệ dưới | null].
     * $rows = rows() của một hay nhiều kho/phòng.
     */
    public static function below($rows): array
    {
        $rows = collect($rows)->keyBy(fn ($row) => (int) $row->id)->sortKeys();
        $out = [];

        foreach ($rows as $id => $row) {
            if ((int) $row->status_id !== 1 || $row->layout_x === null) {
                continue;
            }

            $seen = [$id => true];
            $below = $rows->get((int) $row->layout_below_id);

            while ($below && ! isset($seen[(int) $below->id]) && (int) $below->status_id !== 1) {
                $seen[(int) $below->id] = true;
                $below = $rows->get((int) $below->layout_below_id);
            }

            $fits = $below && ! isset($seen[(int) $below->id])
                && (int) $below->warehouse_id === (int) $row->warehouse_id && self::fitsOn($row, $below);
            $out[$id] = $fits ? (int) $below->id : null;
        }

        // Hai tủ cùng nằm trên một tủ (một tủ vừa được mở khoá lại): tủ sau lên đỉnh chồng.
        $on = [];
        foreach ($out as $id => $below) {
            if ($below === null) {
                continue;
            }
            $seen = [$id => true];
            while (isset($on[$below]) && ! isset($seen[$on[$below]])) {
                $below = $on[$below];
                $seen[$below] = true;
            }
            $on[$below] = $id;
            $out[$id] = $below;
        }

        return $out;
    }

    /** Độ cao đáy (m) của từng kệ đang nằm trên kệ khác: [id => mét]. */
    public static function bases($rows): array
    {
        $below = self::below($rows);

        if (! array_filter($below)) {
            return [];
        }

        $rows = collect($rows)->keyBy(fn ($row) => (int) $row->id);
        $auto = self::autoHeights(array_keys($below));
        $out = [];

        foreach ($below as $id => $under) {
            $base = 0.0;
            $seen = [$id => true];

            while ($under !== null && ! isset($seen[$under])) {
                $seen[$under] = true;
                $base += self::height($rows->get($under), $auto);
                $under = $below[$under] ?? null;
            }

            if ($base > 0) {
                $out[$id] = round($base, 2);
            }
        }

        return $out;
    }

    /** Chiều cao thật (m) của một kệ: số đã khai, chưa khai thì số tầng × TIER_METRE. */
    public static function height($row, array $auto): float
    {
        $height = (float) ($row->layout_height ?? 0);

        return $height > 0 ? $height : ($auto[(int) $row->id] ?? self::TIER_METRE);
    }

    /** Chiều cao tự tính theo số tầng cao nhất của kệ: [id => mét]. */
    public static function autoHeights(array $ids): array
    {
        return DB::table('tiers')
            ->join('columns', 'tiers.column_id', '=', 'columns.id')
            ->whereIn('columns.shelf_id', $ids)
            ->where('columns.status_id', 1)
            ->where('tiers.status_id', 1)
            ->whereNotNull('columns.position')
            ->whereNotNull('tiers.position')
            ->groupBy('columns.shelf_id')
            ->select('columns.shelf_id', DB::raw('MAX(tiers.position) as levels'))
            ->pluck('levels', 'shelf_id')
            ->map(fn ($levels) => round(max(1, (int) $levels) * self::TIER_METRE, 2))
            ->all();
    }

    /** Kệ $top đặt được trên kệ $below: cùng tâm, cùng hướng, bề ngang và bề sâu không lớn hơn kệ dưới. */
    public static function fitsOn($top, $below): bool
    {
        $top = (array) $top;
        $below = (array) $below;

        foreach (['layout_x', 'layout_y', 'layout_width', 'layout_depth', 'layout_rotation'] as $column) {
            if ($top[$column] === null || $below[$column] === null) {
                return false;
            }
        }

        foreach (['layout_x', 'layout_y', 'layout_rotation'] as $column) {
            if (abs((float) $top[$column] - (float) $below[$column]) > 0.001) {
                return false;
            }
        }

        return (float) $top['layout_width'] <= (float) $below['layout_width'] + 0.001
            && (float) $top['layout_depth'] <= (float) $below['layout_depth'] + 0.001;
    }
}
