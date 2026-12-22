<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Thông tin kỹ thuật của Danh Mục Vật Tư Công Ty tăng từ 100 lên 255 ký tự (theo CSDL server NM2 đã
 * nới sẵn material_categories.technical_specification = varchar(255), có mã dài hơn 100 ký tự).
 * Nới cả bảng lịch sử để bản sao lịch sử không bị cắt. Chỉ nới, không rút lại ở down() vì dữ liệu
 * dài hơn 100 ký tự sẽ lỗi.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['material_categories', 'material_category_histories'] as $table) {
            DB::statement("ALTER TABLE `{$table}` MODIFY `technical_specification` varchar(255) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL");
        }
    }

    public function down(): void
    {
        // Không rút về varchar(100): dữ liệu đã nhập dài hơn sẽ bị lỗi / cắt.
    }
};
