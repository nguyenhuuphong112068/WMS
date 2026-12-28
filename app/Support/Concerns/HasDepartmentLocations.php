<?php

namespace App\Support\Concerns;

use App\Support\CategoryLookup;
use App\Support\LocationShare;
use Illuminate\Support\Facades\DB;

/**
 * MỘT DÒNG KHAI CỦA PHÒNG ĐẶT Ở MỘT HOẶC NHIỀU ĐỊNH KHU - dùng chung cho VPP (16/12/2026), Hoá Chất và
 * Vật Tư (28/12/2026): App\Support\DepartmentVpp / DepartmentChemical / DepartmentMaterial.
 *
 * Các định khu nằm ở bảng LOCATION_TABLE (department_category_id, location_id, sort_order) theo thứ tự
 * chọn. Cột default_location_id của bảng chính GIỮ LẠI và luôn bằng định khu đầu tiên (syncLocations()),
 * để những chỗ chỉ cần một vị trí vẫn đọc được. Đây là chỗ DỰ KIẾN để hàng; vị trí thực tế của từng lô
 * nằm ở <loại>_imports.location_id.
 *
 * Lớp dùng trait phải khai hằng TABLE, LOCATION_TABLE, MAX_LOCATIONS.
 */
trait HasDepartmentLocations
{
    /**
     * ĐỊNH KHU CỦA NHIỀU DÒNG KHAI CỦA PHÒNG: [department_category_id => [định khu, ...]] theo thứ tự
     * đã chọn. Mỗi định khu là object id, code, zone_type, warehouse_name, shelf_name, column_name,
     * tier_name, label ("Kho / Kệ / Cột / Tầng / mã").
     *
     * $defaults = [department_category_id => default_location_id]: dòng chưa có trong bảng định khu
     * (ghi thẳng cột default_location_id, ví dụ script nạp từ Access) lấy default_location_id làm định khu duy nhất.
     */
    public static function locationsOf(array $departmentCategoryIds, array $defaults = []): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $departmentCategoryIds))));

        if (! $ids) {
            return [];
        }

        $out = [];

        foreach (array_chunk($ids, 1000) as $chunk) {
            $rows = DB::table(self::LOCATION_TABLE)
                ->join('locations', self::LOCATION_TABLE.'.location_id', '=', 'locations.id')
                ->leftJoin('warehouses', 'locations.warehouse_id', '=', 'warehouses.id')
                ->leftJoin('shelves', 'locations.shelf_id', '=', 'shelves.id')
                ->leftJoin('columns', 'locations.column_id', '=', 'columns.id')
                ->leftJoin('tiers', 'locations.tier_id', '=', 'tiers.id')
                ->whereIn(self::LOCATION_TABLE.'.department_category_id', $chunk)
                ->select(
                    self::LOCATION_TABLE.'.department_category_id',
                    'locations.id',
                    'locations.code',
                    'locations.zone_type',
                    'warehouses.name as warehouse_name',
                    'shelves.name as shelf_name',
                    'columns.name as column_name',
                    'tiers.name as tier_name'
                )
                ->orderBy(self::LOCATION_TABLE.'.sort_order')
                ->orderBy(self::LOCATION_TABLE.'.id')
                ->get();

            foreach ($rows as $row) {
                $row->label = CategoryLookup::locationLabel($row);
                $out[(int) $row->department_category_id][] = $row;
            }
        }

        // Dòng chưa có trong bảng định khu: dùng default_location_id (một định khu)
        $fallback = [];
        foreach ($defaults as $dcId => $locationId) {
            if ($locationId && empty($out[(int) $dcId])) {
                $fallback[(int) $dcId] = (int) $locationId;
            }
        }

        if ($fallback) {
            $locations = CategoryLookup::locationsByIds(array_values($fallback))->keyBy('id');

            foreach ($fallback as $dcId => $locationId) {
                if ($location = $locations->get($locationId)) {
                    $location = clone $location;
                    $location->department_category_id = $dcId;
                    $location->label = CategoryLookup::locationLabel($location);
                    $out[$dcId] = [$location];
                }
            }
        }

        return $out;
    }

    /**
     * Định khu của các mã phòng ĐƯỢC PHÉP nhập (importCategoryOptions): [category_id => [location_id, ...]]
     * theo thứ tự đã chọn - modal Xác nhận kiểm tra lô điền sẵn vị trí lưu trữ từ đây.
     */
    public static function locationIdsByCategory($categoryOptions): array
    {
        $rows = collect($categoryOptions);
        $locations = self::locationsOf(
            $rows->pluck('department_category_id')->all(),
            $rows->pluck('default_location_id', 'department_category_id')->all()
        );

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row->id] = array_map(fn ($location) => (int) $location->id, $locations[(int) $row->department_category_id] ?? []);
        }

        return $out;
    }

    /**
     * Ghi lại định khu của một dòng khai của phòng theo đúng thứ tự $locationIds (bỏ trùng, bỏ rỗng),
     * đồng thời đặt default_location_id = định khu đầu tiên (null khi bỏ hết). Gọi trong transaction.
     */
    public static function syncLocations(int $departmentCategoryId, array $locationIds, string $actor): void
    {
        $locationIds = array_values(array_unique(array_filter(array_map('intval', $locationIds))));
        $now = now();

        DB::table(self::LOCATION_TABLE)->where('department_category_id', $departmentCategoryId)->delete();

        if ($locationIds) {
            DB::table(self::LOCATION_TABLE)->insert(array_map(fn ($locationId, $order) => [
                'department_category_id' => $departmentCategoryId,
                'location_id' => $locationId,
                'sort_order' => $order,
                'created_by' => $actor,
                'created_at' => $now,
                'updated_at' => $now,
            ], $locationIds, array_keys($locationIds)));
        }

        DB::table(self::TABLE)->where('id', $departmentCategoryId)->update([
            'default_location_id' => $locationIds[0] ?? null,
        ]);
    }

    /**
     * Như locationIdsByCategory() nhưng kèm nhãn - cho ô chọn tìm qua AJAX (chưa có sẵn option):
     * [category_id => [{id, text, zone}, ...]].
     */
    public static function locationChoicesByCategory($categoryOptions): array
    {
        $rows = collect($categoryOptions);
        $locations = self::locationsOf(
            $rows->pluck('department_category_id')->all(),
            $rows->pluck('default_location_id', 'department_category_id')->all()
        );

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row->id] = array_map(fn ($location) => [
                'id' => (int) $location->id,
                'text' => $location->label,
                'zone' => $location->zone_type ?? '',
            ], $locations[(int) $row->department_category_id] ?? []);
        }

        return $out;
    }

    /** Gắn $row->locations (locationsOf()) cho các dòng của rowsOfDepartment(). */
    public static function attachLocations($rows)
    {
        $locations = self::locationsOf($rows->pluck('id')->all(), $rows->pluck('default_location_id', 'id')->all());

        foreach ($rows as $row) {
            $row->locations = $locations[(int) $row->id] ?? [];
        }

        return $rows;
    }

    /** Định khu đang khai của một dòng (object của bảng chính): [location_id, ...] theo thứ tự đã chọn. */
    public static function locationIdsOf($row): array
    {
        return array_map(
            fn ($location) => (int) $location->id,
            self::locationsOf([$row->id], [$row->id => $row->default_location_id])[$row->id] ?? []
        );
    }

    /** Định khu gửi từ form (ô chọn nhiều default_location_ids[]) theo đúng thứ tự, bỏ trùng / rỗng. */
    public static function locationIdsFromInput(array $input): array
    {
        return array_values(array_unique(array_filter(array_map('intval', (array) ($input['default_location_ids'] ?? [])))));
    }

    /**
     * Rules của ô Định Khu: mỗi định khu phải là ô phòng đang chọn được cất hàng - ô của phòng (chưa
     * giao đi) hoặc ô phòng khác giao cho (LocationShare).
     */
    public static function locationRules(int $departmentId): array
    {
        return [
            'default_location_ids' => ['nullable', 'array', 'max:'.self::MAX_LOCATIONS],
            'default_location_ids.*' => ['nullable', 'integer', LocationShare::rule($departmentId)],
        ];
    }

    /** $word: tên loại hàng trong câu báo lỗi ('hoá chất', 'vật tư'...). */
    public static function locationMessages(string $word): array
    {
        return [
            'default_location_ids.array' => 'Định khu không hợp lệ.',
            'default_location_ids.max' => 'Chỉ khai tối đa '.self::MAX_LOCATIONS.' định khu cho một '.$word.'.',
            'default_location_ids.*.integer' => 'Định khu không hợp lệ.',
            'default_location_ids.*.exists' => 'Định khu không thuộc phòng ban đang chọn.',
        ];
    }
}
