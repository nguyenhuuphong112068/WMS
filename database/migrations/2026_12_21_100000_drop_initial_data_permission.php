<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 21/12/2026 bỏ chức năng "Khởi Tạo Dữ Liệu" (màn Dữ Liệu Gốc › Quản trị › Khởi Tạo Dữ Liệu + lệnh
 * wms:initial-data): xoá quyền materData_initialData_upload cùng mọi gán quyền của vai trò / người dùng.
 * Bảng initial_data_files / initial_data_task_skips / initial_data_deadlines và file đã nộp ở
 * storage GIỮ NGUYÊN (dữ liệu cũ), chỉ không còn màn hình nào dùng. down() chỉ tạo lại quyền, không gán lại.
 */
return new class extends Migration
{
    private const NAME = 'materData_initialData_upload';

    public function up(): void
    {
        $ids = DB::table('permissions')->where('name', self::NAME)->pluck('id');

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
        if (DB::table('permissions')->where('name', self::NAME)->exists()) {
            return;
        }

        $group = DB::table('permissions')->where('name', 'like', 'materData\_%')->value('permission_group');

        DB::table('permissions')->insert([
            'permission_group' => $group,
            'parent_id' => null,
            'name' => self::NAME,
            'display_name' => 'Đính Kèm File Khởi Tạo Dữ Liệu',
            'description' => 'Xem màn hình Khởi Tạo Dữ Liệu, tải file mẫu của phòng mình và đính kèm file đã điền',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
