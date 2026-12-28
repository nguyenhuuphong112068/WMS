<?php

namespace App\Support;

use App\Support\Concerns\HasDepartmentLocations;
use Illuminate\Support\Facades\DB;

/**
 * CẤU HÌNH VẬT TƯ THEO TỪNG PHÒNG BAN
 *
 * Danh mục vật tư (material_categories) dùng chung toàn công ty vì nó mô tả bản chất của
 * vật tư (kể cả phân loại, bộ phận mua hàng, thời gian đặt hàng). Cách dùng vật tư thì
 * riêng từng phòng, nằm ở bảng material_department_categories: đơn vị tính, ngưỡng tồn
 * tối thiểu, định khu.
 *
 * Lớp này gom lại phần join để tab "Vật Tư Của Phòng" (do MaterialCategoryController dựng)
 * và các thao tác thêm / sửa / khoá (do DepartmentMaterialController xử lý) đọc chung một
 * câu truy vấn, không lệch nhau. Vẫn là Query Builder thuần, không dùng Eloquent.
 *
 * Song song với App\Support\DepartmentChemical / DepartmentStandard. Từ khi có màn Nhập /
 * Sử Dụng / Tồn / Dự Trù vật tư, lớp này cũng gom phần join đơn vị tính của phòng để mọi
 * màn hình hiện đơn vị đi qua một đường (joinUnit / joinUnitOn) - đơn vị nằm ở
 * material_department_categories.unit_id, danh mục chung không còn cột đó.
 */
class DepartmentMaterial
{
    use HasDepartmentLocations;

    public const TABLE = 'material_department_categories';

    /** Các định khu của một dòng vật tư của phòng (28/12/2026: một hoặc nhiều) - xem HasDepartmentLocations. */
    public const LOCATION_TABLE = 'material_department_category_location';

    /** Số định khu tối đa của một dòng vật tư của phòng. */
    public const MAX_LOCATIONS = 20;

    /** Bí danh của chính bảng này khi chỉ nối để lấy đơn vị / ngưỡng tồn - xem joinUnit(). */
    public const UNIT_ALIAS = 'dm_unit';

    /**
     * Nối bảng cấu hình của ĐÚNG một phòng ban vào câu truy vấn đang có (để lấy min_stock,
     * default_location_id...). Điều kiện phòng ban đặt trong mệnh đề JOIN, không đặt ở WHERE:
     * đây là leftJoin, để ở WHERE sẽ loại mất vật tư phòng chưa khai cấu hình.
     *
     * @param  \Illuminate\Database\Query\Builder  $query
     * @param  string  $categoryColumn  Cột chứa category_id, ví dụ 'material_imports.category_id'
     */
    public static function join($query, int $departmentId, string $categoryColumn)
    {
        return $query->leftJoin(self::TABLE, function ($join) use ($departmentId, $categoryColumn) {
            $join->on(self::TABLE.'.category_id', '=', $categoryColumn)
                ->where(self::TABLE.'.department_id', '=', $departmentId)
                ->where(self::TABLE.'.status_id', '=', 1);
        });
    }

    /**
     * Nối ĐƠN VỊ TÍNH của đúng một phòng ban vào câu truy vấn đang có.
     *
     * Không lọc status_id: phòng khoá dòng khai rồi thì phiếu cũ vẫn phải hiện đúng đơn vị
     * đã dùng. Sau khi gọi, select 'units.short_name as unit_short_name' như bình thường.
     *
     * @param  \Illuminate\Database\Query\Builder  $query
     * @param  string  $categoryColumn  Cột chứa category_id, ví dụ 'material_imports.category_id'
     */
    public static function joinUnit($query, int $departmentId, string $categoryColumn)
    {
        return $query
            ->leftJoin(self::TABLE.' as '.self::UNIT_ALIAS, function ($join) use ($departmentId, $categoryColumn) {
                $join->on(self::UNIT_ALIAS.'.category_id', '=', $categoryColumn)
                    ->where(self::UNIT_ALIAS.'.department_id', '=', $departmentId);
            })
            ->leftJoin('units', self::UNIT_ALIAS.'.unit_id', '=', 'units.id');
    }

    /**
     * Như joinUnit() nhưng phòng ban lấy theo MỘT CỘT của câu truy vấn, không phải một số
     * cố định. Dùng cho màn hình đọc dữ liệu của nhiều phòng cùng lúc.
     *
     * @param  \Illuminate\Database\Query\Builder  $query
     * @param  string  $departmentColumn  Cột chứa department_id
     * @param  string  $categoryColumn    Cột chứa category_id
     */
    public static function joinUnitOn($query, string $departmentColumn, string $categoryColumn)
    {
        return $query
            ->leftJoin(self::TABLE.' as '.self::UNIT_ALIAS, function ($join) use ($departmentColumn, $categoryColumn) {
                $join->on(self::UNIT_ALIAS.'.category_id', '=', $categoryColumn)
                    ->on(self::UNIT_ALIAS.'.department_id', '=', $departmentColumn);
            })
            ->leftJoin('units', self::UNIT_ALIAS.'.unit_id', '=', 'units.id');
    }

    /** Ngưỡng tồn tối thiểu của phòng, dùng trong select() sau khi đã gọi join(). */
    public static function minStockColumn(): string
    {
        return self::TABLE.'.min_stock';
    }

    /** Ngưỡng tồn tối đa của phòng, dùng trong select() sau khi đã gọi join(). */
    public static function maxStockColumn(): string
    {
        return self::TABLE.'.max_stock';
    }

    /**
     * Vật tư phòng ĐƯỢC PHÉP nhập / dùng: có dòng khai trong material_department_categories (còn hoạt
     * động) và danh mục chung đã duyệt. Kèm đơn vị của phòng.
     *
     * $exclude là các category_id cần loại khỏi ô chọn (đã nhập rồi trong lần này...).
     */
    public static function importCategoryOptions(int $departmentId, array $exclude = [])
    {
        $query = DB::table(self::TABLE)
            ->join('material_categories', self::TABLE.'.category_id', '=', 'material_categories.id')
            ->leftJoin('material_names', 'material_categories.material_names_id', '=', 'material_names.id')
            ->leftJoin('manufacturers', 'material_categories.manufacturers_id', '=', 'manufacturers.id')
            ->leftJoin('units', self::TABLE.'.unit_id', '=', 'units.id')
            ->select(
                'material_categories.id',
                'material_categories.code',
                'material_categories.technical_specification',
                'material_categories.classification',
                // Phân loại của phòng - cùng với classification ở trên quyết định quy trình
                // trình ký của dòng đề nghị, xem App\Support\MaterialSignFlow
                self::TABLE.'.classification_id',
                'material_categories.purchasing_department',
                'material_categories.lead_time_days',
                'material_names.name as material_name',
                'manufacturers.name as manufacturer_name',
                'manufacturers.short_name as manufacturer_short_name',
                self::TABLE.'.min_stock',
                self::TABLE.'.max_stock',
                // Định khu phòng đã khai cho vật tư này - màn hình Nhập điền sẵn vào ô vị trí
                self::TABLE.'.default_location_id',
                self::TABLE.'.id as department_category_id',
                self::TABLE.'.unit_id',
                'units.short_name as unit_short_name',
                'units.name as unit_name'
            )
            ->where(self::TABLE.'.department_id', $departmentId)
            ->where(self::TABLE.'.status_id', 1)
            ->where('material_categories.status_id', 1)
            ->where('material_categories.app_status', 'approved')
            ->orderBy('material_names.name', 'asc');

        $exclude = array_values(array_filter($exclude));
        if ($exclude) {
            $query->whereNotIn('material_categories.id', $exclude);
        }

        return $query->get();
    }

    /**
     * Định khu của đúng phòng ban đang chọn, kèm đường dẫn Kho / Kệ-Tủ / Cột / Tầng.
     *
     * Lọc theo locations.item_type để không xếp nhầm hàng vào ô của loại khác;
     * ô chưa khai loại được coi là dùng chung nên vẫn chọn được.
     *
     * $quarantineOnly = true: chỉ lấy vị trí zone_type = 'quarantine' (Biệt Trữ/Chờ
     * kiểm tra) - dùng cho modal Nhập vật tư, vì lô mới nhập chỉ được định khu tạm vào
     * đây, chờ "Xác nhận kiểm tra" mới định khu lại vị trí thật.
     */
    public static function locationOptions(int $departmentId, bool $quarantineOnly = false)
    {
        return DB::table('locations')
            ->leftJoin('warehouses', 'locations.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('shelves', 'locations.shelf_id', '=', 'shelves.id')
            ->leftJoin('columns', 'locations.column_id', '=', 'columns.id')
            ->leftJoin('tiers', 'locations.tier_id', '=', 'tiers.id')
            ->select(
                'locations.id',
                'locations.code',
                'locations.zone_type',
                'warehouses.name as warehouse_name',
                'shelves.name as shelf_name',
                'columns.name as column_name',
                'tiers.name as tier_name'
            )
            ->where(fn ($q) => \App\Support\LocationShare::scope($q, $departmentId))
            ->where('locations.status_id', 1)
            // Chỉ những ô khai loại vật tư, cộng thêm ô chưa khai loại (dùng chung)
            ->where(fn ($query) => $query->whereNull('locations.item_type')
                ->orWhere('locations.item_type', 'material'))
            ->when($quarantineOnly, fn ($query) => $query->where('locations.zone_type', 'quarantine'))
            ->orderBy('warehouses.name', 'asc')
            ->orderBy('shelves.name', 'asc')
            ->orderBy('columns.name', 'asc')
            ->orderBy('tiers.name', 'asc')
            ->orderBy('locations.code', 'asc')
            ->get();
    }

    /**
     * Cấu hình vật tư của ĐÚNG một phòng ban, kèm phần mô tả lấy từ danh mục chung.
     */
    public static function rowsOfDepartment(int $departmentId)
    {
        return self::attachLocations(DB::table(self::TABLE)
            ->leftJoin('material_categories', self::TABLE.'.category_id', '=', 'material_categories.id')
            ->leftJoin('material_names', 'material_categories.material_names_id', '=', 'material_names.id')
            ->leftJoin('manufacturers', 'material_categories.manufacturers_id', '=', 'manufacturers.id')
            ->leftJoin('units', self::TABLE.'.unit_id', '=', 'units.id')
            // Phân loại riêng của phòng (dữ liệu gốc department_classification)
            ->leftJoin('department_classification', self::TABLE.'.classification_id', '=', 'department_classification.id')
            // Định khu phòng đã khai cho vật tư, kèm đường dẫn Kho / Kệ-Tủ / Cột / Tầng
            ->leftJoin('locations', self::TABLE.'.default_location_id', '=', 'locations.id')
            ->leftJoin('warehouses', 'locations.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('shelves', 'locations.shelf_id', '=', 'shelves.id')
            ->leftJoin('columns', 'locations.column_id', '=', 'columns.id')
            ->leftJoin('tiers', 'locations.tier_id', '=', 'tiers.id')
            ->select(
                self::TABLE.'.*',
                'material_categories.code as category_code',
                'material_categories.technical_specification as category_technical_specification',
                'material_categories.part_number as category_part_number',
                'material_categories.classification as category_classification',
                'material_categories.purchasing_department as category_purchasing_department',
                'material_names.name as material_name',
                'manufacturers.name as manufacturer_name',
                'manufacturers.short_name as manufacturer_short_name',
                'units.short_name as unit_short_name',
                'units.name as unit_name',
                'department_classification.name as classification_name',
                'locations.code as location_code',
                'locations.zone_type as location_zone_type',
                'warehouses.name as warehouse_name',
                'shelves.name as shelf_name',
                'columns.name as column_name',
                'tiers.name as tier_name'
            )
            ->where(self::TABLE.'.department_id', $departmentId)
            ->orderBy('material_names.name', 'asc')
            ->get());
    }

    /**
     * Vật tư được phép khai: đã duyệt và còn hoạt động trong danh mục chung.
     *
     * $exclude là các category_id phòng đã khai rồi - loại khỏi ô chọn của modal Thêm mới
     * để không đụng ràng buộc unique(department_id, category_id).
     */
    public static function categoryOptions(array $exclude = [])
    {
        $query = DB::table('material_categories')
            ->leftJoin('material_names', 'material_categories.material_names_id', '=', 'material_names.id')
            ->leftJoin('manufacturers', 'material_categories.manufacturers_id', '=', 'manufacturers.id')
            ->select(
                'material_categories.id',
                'material_categories.code',
                'material_categories.technical_specification',
                'material_categories.classification',
                'material_categories.part_number',
                'material_categories.purchasing_department',
                'material_categories.lead_time_days',
                'material_names.name as material_name',
                'manufacturers.name as manufacturer_name',
                'manufacturers.short_name as manufacturer_short_name'
            )
            ->where('material_categories.status_id', 1)
            ->where('material_categories.app_status', 'approved')
            ->orderBy('material_names.name', 'asc');

        $exclude = array_values(array_filter($exclude));

        if ($exclude) {
            $query->whereNotIn('material_categories.id', $exclude);
        }

        $categories = $query->get();
        $suggested = self::suggestedUnits($categories->pluck('id')->all());

        foreach ($categories as $category) {
            $category->suggested_unit_id = $suggested[$category->id] ?? null;
        }

        return $categories;
    }

    /**
     * Đơn vị tính gợi ý khi phòng khai một vật tư: đơn vị được các phòng ĐÃ khai vật tư đó
     * dùng nhiều nhất (hoà thì lấy đơn vị của lần khai gần nhất). Vật tư chưa phòng nào
     * khai thì không có gợi ý.
     *
     * @return array<int, int> category_id => unit_id
     */
    public static function suggestedUnits(array $categoryIds): array
    {
        if (! $categoryIds) {
            return [];
        }

        $rows = DB::table(self::TABLE)
            ->select('category_id', 'unit_id', DB::raw('COUNT(*) as uses'), DB::raw('MAX(id) as last_id'))
            ->whereIn('category_id', $categoryIds)
            ->whereNotNull('unit_id')
            ->groupBy('category_id', 'unit_id')
            ->orderByDesc('uses')
            ->orderByDesc('last_id')
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $result[$row->category_id] ??= (int) $row->unit_id;
        }

        return $result;
    }

    /**
     * Đơn vị tính cho ô chọn của phòng ban.
     *
     * Giữ lại những đơn vị phòng đang dùng dù chúng đã bị khoá / chưa duyệt, nếu không
     * màn hình cập nhật sẽ làm mất đơn vị cũ của dòng đang sửa.
     */
    public static function unitOptions(array $usedIds = [])
    {
        $usedIds = array_values(array_filter($usedIds));

        return DB::table('units')
            ->select('id', 'name', 'short_name')
            ->where(function ($query) use ($usedIds) {
                $query->where(function ($sub) {
                    $sub->where('status_id', 1)->where('app_status', 'approved');
                });

                if ($usedIds) {
                    $query->orWhereIn('id', $usedIds);
                }
            })
            ->orderBy('name', 'asc')
            ->get();
    }

    /**
     * Phân loại riêng của phòng cho ô chọn (dữ liệu gốc department_classification).
     *
     * Giữ lại những phân loại dòng đang sửa đã dùng dù chúng đã bị khoá, nếu không màn
     * hình cập nhật sẽ làm mất giá trị cũ.
     */
    public static function classificationOptions(int $departmentId, array $usedIds = [])
    {
        $usedIds = array_values(array_filter($usedIds));

        return DB::table('department_classification')
            ->select('id', 'name')
            ->where('department_id', $departmentId)
            ->where(function ($query) use ($usedIds) {
                $query->where('status_id', 1);

                if ($usedIds) {
                    $query->orWhereIn('id', $usedIds);
                }
            })
            ->orderBy('name', 'asc')
            ->get();
    }

    /**
     * Các phòng ban đang dùng từng vật tư: [category_id => [{id, name, shortName}]].
     *
     * Một câu truy vấn cho cả bảng danh mục, tránh hỏi lại theo từng dòng.
     */
    public static function departmentsByCategory()
    {
        return DB::table(self::TABLE)
            ->leftJoin('deparments', self::TABLE.'.department_id', '=', 'deparments.id')
            ->select(
                self::TABLE.'.category_id',
                'deparments.id',
                'deparments.name',
                'deparments.shortName'
            )
            ->where(self::TABLE.'.status_id', 1)
            ->orderBy('deparments.shortName', 'asc')
            ->get()
            ->groupBy('category_id');
    }
}
