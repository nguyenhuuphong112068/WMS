<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cột "Bộ Phận Tạo" ở Danh mục công ty Vật Tư / Hoá Chất / Chất Chuẩn (14/12/2026).
 *
 * Mỗi dòng lịch sử danh mục công ty ghi thêm phòng ban đang chọn lúc thao tác
 * (session selected_department_id). Bộ phận tạo = phòng của dòng "Thêm mới", các bộ phận cập
 * nhật = phòng của các dòng sửa sau đó (App\Support\CategoryDepartmentTrail).
 *
 * Dòng lịch sử cũ để NULL: lịch sử không lưu phòng và tài khoản đã đổi người / đổi phòng nên
 * không suy ngược chính xác được; màn hình ghi "Chưa ghi nhận" hoặc nguồn nạp (CMS 3.0, SMS 2.0).
 */
return new class extends Migration
{
    private const TABLES = [
        'material_category_histories',
        'chemical_category_histories',
        'standard_category_histories',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasColumn($table, 'department_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->unsignedBigInteger('department_id')->nullable()->after('created_by');
                $blueprint->index('department_id');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasColumn($table, 'department_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropIndex(['department_id']);
                $blueprint->dropColumn('department_id');
            });
        }
    }
};
