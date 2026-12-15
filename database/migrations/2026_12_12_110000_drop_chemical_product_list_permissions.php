<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 12/12/2026 bỏ chức năng "Danh sách hoá chất theo sản phẩm" (tab ở Danh Mục › Hoá Chất + Cách 3
 * ở modal Sử Dụng Hoá Chất): xoá quyền xem tab category_chemical_tab_product, quyền thao tác
 * category_chemical_product_manage cùng mọi gán quyền của vai trò / người dùng.
 * Bảng chemical_product_lists / _items GIỮ NGUYÊN (dữ liệu cũ), chỉ không còn màn hình nào dùng.
 * "Danh sách chất chuẩn theo sản phẩm" không đổi. down() chỉ tạo lại quyền, không gán lại.
 */
return new class extends Migration
{
    private const NAMES = ['category_chemical_tab_product', 'category_chemical_product_manage'];

    public function up(): void
    {
        $ids = DB::table('permissions')->whereIn('name', self::NAMES)->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        foreach (['role_permission', 'user_permission'] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->whereIn('permission_id', $ids)->delete();
            }
        }

        DB::table('permissions')->whereIn('id', $ids)->delete();
    }

    public function down(): void
    {
        $view = DB::table('permissions')->where('name', 'category_chemical_view')->first();

        if (! $view) {
            return;
        }

        $rows = [
            'category_chemical_tab_product' => [
                'parent_id' => $view->id,
                'display_name' => 'Tab Danh sách hoá chất theo sản phẩm',
                'description' => 'Xem tab Danh sách hoá chất theo sản phẩm: các gói Sản phẩm + Chỉ tiêu và hoá chất cần dùng của phòng (dùng ở Cách 3 khi ghi phiếu Sử Dụng Hoá Chất)',
            ],
            'category_chemical_product_manage' => [
                'parent_id' => null,
                'display_name' => 'Quản lý danh sách hoá chất theo sản phẩm',
                'description' => 'Thêm, sửa, khoá gói Sản phẩm + Chỉ tiêu và danh sách hoá chất cần dùng (kèm lượng dùng gợi ý)',
            ],
        ];

        foreach ($rows as $name => $row) {
            if (DB::table('permissions')->where('name', $name)->exists()) {
                continue;
            }

            DB::table('permissions')->insert($row + [
                'permission_group' => $view->permission_group,
                'name' => $name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
