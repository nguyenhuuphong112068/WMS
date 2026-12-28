<?php

namespace App\Http\Controllers\Pages\Category;

use App\Http\Controllers\Controller;
use App\Support\CategoryLookup;
use App\Support\ChemicalCompatibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * TRA CỨU DỮ LIỆU GỐC CHO Ô CHỌN (AJAX) - DÙNG CHUNG 3 TRANG DANH MỤC
 *
 * Ô chọn Tên vật tư / Tên hoá chất / Tên chất chuẩn và Định khu không nhúng cả danh mục vào trang
 * nữa mà gọi các action này khi gõ tìm - xem App\Support\CategoryLookup.
 */
class CategoryLookupController extends Controller
{
    /** ?source=material|vpp|chemical|standard&q=&page= : tên dữ liệu gốc đã duyệt, đang hoạt động */
    public function names(Request $request)
    {
        $source = (string) $request->source;

        if (! isset(CategoryLookup::NAME_TABLES[$source])) {
            return response()->json(CategoryLookup::emptyResponse(), 422);
        }

        return response()->json(
            CategoryLookup::searchNames($source, (string) $request->q, (int) $request->page)
        );
    }

    /** ?q=&page= : tên sản phẩm đang hoạt động (Dữ Liệu Gốc), id chính là tên vì nơi dùng lưu dạng chữ */
    public function productNames(Request $request)
    {
        return response()->json(CategoryLookup::searchProductNames((string) $request->q, (int) $request->page));
    }

    /**
     * ?type=material|chemical|standard|all&q=&page= : định khu của phòng ban đang chọn.
     * type=all không lọc loại hàng; only_zone=quarantine chỉ lấy khu Biệt Trữ (modal Nhập).
     */
    public function locations(Request $request)
    {
        $type = (string) $request->type;
        $departmentId = (int) (session('user')['selected_department_id'] ?? 0);

        if ((! in_array($type, CategoryLookup::ITEM_TYPES, true) && $type !== 'all') || ! $departmentId) {
            return response()->json(CategoryLookup::emptyResponse(), 422);
        }

        // zone_filter: chip lọc nhanh theo phân loại định khu ('__none' = chưa phân loại)
        $zone = $request->filled('zone_filter') ? (string) $request->zone_filter : null;
        $zone = $zone === '__none' ? '' : $zone;
        $onlyZone = $request->filled('only_zone') ? (string) $request->only_zone : null;
        // except_zone=quarantine,pending,rejected: bỏ các phân loại không nhận hàng ở bước đang làm
        $exceptZones = array_filter(explode(',', (string) $request->input('except_zone', '')));

        // shelves=1: chỉ trả hàng chip "Kệ/Tủ" (kệ có vị trí khớp cùng điều kiện, kèm số vị trí) - layout/js
        if ($request->boolean('shelves')) {
            return response()->json(['shelves' => CategoryLookup::locationShelves($type, $departmentId, $zone, $onlyZone, $exceptZones)]);
        }

        // grid=1: lưới kệ/tủ cho modal "Chọn định khu trên 3D" (pages.shared.locationPicker3d). Kèm category_id
        // (hoá chất đang chọn) thì ô cùng tầng với hoá chất tương kỵ mang câu cảnh báo (vẫn chọn được).
        if ($request->boolean('grid')) {
            $grid = CategoryLookup::locationGrid($type, $departmentId, $onlyZone, $exceptZones);
            $categoryId = (int) $request->category_id;

            if ($categoryId > 0 && in_array($type, ['chemical', 'all'], true) && $grid['locations']) {
                $okItems = array_values(array_filter($grid['locations'], fn ($loc) => $loc['ok']));
                $warn = [];
                foreach (ChemicalCompatibility::annotateLocationOptions($okItems, $categoryId) as $item) {
                    if (! empty($item['warning'])) {
                        $warn[$item['id']] = $item['warning'];
                    }
                }
                foreach ($grid['locations'] as &$loc) {
                    $loc['warning'] = $warn[$loc['id']] ?? null;
                }
                unset($loc);
            }

            return response()->json($grid);
        }

        // shelf_filter: chip "Kệ/Tủ" đang chọn (shelves.id, '__none' = chưa gán kệ/tủ)
        $shelf = $request->filled('shelf_filter') ? (string) $request->shelf_filter : null;

        $result = CategoryLookup::searchLocations($type, $departmentId, (string) $request->q, (int) $request->page, $zone, $onlyZone, $exceptZones, $shelf);

        // label=code: chỉ hiện mã vị trí (modal "Khai Hoá Chất Cho Phòng"), vẫn tìm theo cả đường dẫn
        if ($request->label === 'code') {
            $result['results'] = array_map(fn ($item) => ['text' => $item['code']] + $item, $result['results']);
        }

        // Ô Định khu của modal "Khai Hoá Chất Cho Phòng" (type=chemical) và Xác nhận kiểm tra lô hoá chất
        // (type=all) gửi kèm hoá chất: định khu nằm
        // cùng tầng với hoá chất tương kỵ kèm câu cảnh báo (vẫn chọn được, không chặn).
        if (in_array($type, ['chemical', 'all'], true) && (int) $request->category_id > 0) {
            $result['results'] = ChemicalCompatibility::annotateLocationOptions($result['results'], (int) $request->category_id);
        }

        // Định khu nhanh nhiều mã cùng lúc (Tồn Kho Hoá Chất) gửi category_ids[]: chỗ tương kỵ với BẤT KỲ
        // hoá chất nào đang xếp đều có cảnh báo, gộp lý do của từng hoá chất (vẫn chọn được)
        $categoryIds = array_slice(array_values(array_unique(array_filter(
            array_map('intval', (array) $request->input('category_ids', []))
        ))), 0, 20);

        if ($type === 'chemical' && $categoryIds) {
            $results = $result['results'];

            foreach ($categoryIds as $categoryId) {
                foreach (ChemicalCompatibility::annotateLocationOptions($result['results'], $categoryId) as $i => $item) {
                    // Nhiều hoá chất cùng vướng một chỗ y hệt nhau thì chỉ ghi một lần
                    if (empty($item['warning']) || str_contains($results[$i]['warning'] ?? '', $item['warning'])) {
                        continue;
                    }

                    $results[$i]['warning'] = isset($results[$i]['warning'])
                        ? $results[$i]['warning'].' | '.$item['warning']
                        : $item['warning'];
                }
            }

            $result['results'] = $results;
        }

        return response()->json($result);
    }

    /**
     * ?category_id=&location_ids[]= : đối chiếu tương kỵ khi đặt một hoá chất vào một hoặc nhiều định khu
     * (Sơ đồ lưu trữ GHS) - cho khung cảnh báo dưới ô Định khu. Chỉ tra định khu phòng đang chọn được cất hàng.
     */
    public function chemicalCompatibility(Request $request)
    {
        $departmentId = (int) (session('user')['selected_department_id'] ?? 0);
        $categoryId = (int) $request->category_id;
        $asked = array_slice(array_filter(array_map('intval', (array) $request->location_ids)), 0, \App\Support\DepartmentChemical::MAX_LOCATIONS);

        $locationIds = $asked ? DB::table('locations')
            ->whereIn('id', $asked)
            ->where(fn ($q) => \App\Support\LocationShare::scope($q, $departmentId, 'locations'))
            ->pluck('id')
            ->all() : [];

        // Không đủ dữ liệu để xét thì trả "chưa xét" để khung cảnh báo tự ẩn, không báo lỗi
        if (! $locationIds || ! $categoryId) {
            return response()->json(['checked' => false]);
        }

        return response()->json([
            'checked' => true,
            'placements' => ChemicalCompatibility::checkPlacements($categoryId, $locationIds),
        ]);
    }

    /** ?q=&page= : hoạt chất đã duyệt cho ô chọn nhiều của modal Tên Hoá Chất */
    public function activeIngredients(Request $request)
    {
        return response()->json(
            CategoryLookup::searchActiveIngredients((string) $request->q, (int) $request->page)
        );
    }

    /** ?scope=import|undeclared|approved&q=&page= : mã hoá chất theo phòng ban đang chọn */
    public function chemicalCategories(Request $request)
    {
        $scope = (string) $request->scope;
        $departmentId = (int) (session('user')['selected_department_id'] ?? 0);

        if (! in_array($scope, CategoryLookup::CHEMICAL_SCOPES, true) || ! $departmentId) {
            return response()->json(CategoryLookup::emptyResponse(), 422);
        }

        return response()->json(
            CategoryLookup::searchChemicalCategories($scope, $departmentId, (string) $request->q, (int) $request->page)
        );
    }

    /** ?scope=department|all&q=&page= : mã chất chuẩn kèm đơn vị phòng ban đang chọn (đề nghị cấp phát chuẩn) */
    public function standardCategories(Request $request)
    {
        $scope = (string) $request->scope;
        $departmentId = (int) (session('user')['selected_department_id'] ?? 0);

        if (! in_array($scope, CategoryLookup::STANDARD_SCOPES, true) || ! $departmentId) {
            return response()->json(CategoryLookup::emptyResponse(), 422);
        }

        return response()->json(
            CategoryLookup::searchStandardCategories($scope, $departmentId, (string) $request->q, (int) $request->page)
        );
    }

    /** Toàn bộ tên hoá chất cho bảng "Chọn Tên Hoá Chất Từ Dữ Liệu Gốc" - nạp khi mở bảng lần đầu */
    public function chemicalNames()
    {
        return response()->json(['rows' => CategoryLookup::chemicalPickerRows()]);
    }
}
