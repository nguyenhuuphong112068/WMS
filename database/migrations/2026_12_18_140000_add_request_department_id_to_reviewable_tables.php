<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bộ phận tạo / sửa gần nhất của bản ghi Dữ Liệu Gốc và Danh mục công ty đang chờ duyệt
 * (App\Support\ReviewDepartment). Đề nghị duyệt chỉ báo cho người có quyền duyệt TẠI bộ phận
 * đó: Quản Lý Bộ Phận (Dữ Liệu Gốc + Danh mục) hoặc Tổ Trưởng phụ trách module (Dữ Liệu Gốc).
 * Danh mục đang chờ duyệt lấy lại bộ phận từ dòng lịch sử gần nhất (*_category_histories.department_id,
 * có từ 14/12/2026); Dữ Liệu Gốc cũ không lưu phòng nên để trống (ai có quyền duyệt cũng thấy như trước).
 */
return new class extends Migration
{
    public const TABLES = [
        'chem_names', 'active_ingredients', 'standard_names', 'material_names', 'vpp_names',
        'manufacturers', 'suppliers', 'packaging_specifications', 'units', 'storage_conditions',
        'chemical_categories', 'standard_categories', 'material_categories',
    ];

    private const CATEGORY_HISTORIES = [
        'chemical_categories' => ['chemical_category_histories', 'chemical_category_id'],
        'standard_categories' => ['standard_category_histories', 'standard_category_id'],
        'material_categories' => ['material_category_histories', 'material_category_id'],
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'request_department_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) {
                $t->unsignedBigInteger('request_department_id')->nullable()->after('app_status')->index();
            });

            if (! isset(self::CATEGORY_HISTORIES[$table])) {
                continue;
            }

            [$history, $fk] = self::CATEGORY_HISTORIES[$table];

            if (! Schema::hasColumn($history, 'department_id')) {
                continue;
            }

            DB::statement(
                "UPDATE `{$table}` c SET c.request_department_id = (
                    SELECT h.department_id FROM `{$history}` h
                    WHERE h.`{$fk}` = c.id AND h.department_id IS NOT NULL
                    ORDER BY h.id DESC LIMIT 1
                ) WHERE c.app_status = 'pending'"
            );
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'request_department_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropIndex([ 'request_department_id' ]);
                    $t->dropColumn('request_department_id');
                });
            }
        }
    }
};
