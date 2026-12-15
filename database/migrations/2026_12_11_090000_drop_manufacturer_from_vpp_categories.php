<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Danh mục VPP công ty / VPP của phòng bỏ thông tin Nhà sản xuất (11/12/2026).
 *
 * - vpp_categories.manufacturers_id cho phép NULL: mã mới không khai NSX nữa. Mã cũ giữ nguyên
 *   giá trị đã nạp (không xoá dữ liệu), màn hình danh mục chỉ không hiện / không sửa.
 * - Khoá duy nhất đổi từ (Tên VPP + NSX) sang Tên VPP: mỗi tên một mã.
 *   Có tên trùng (nhiều NSX) thì giữ khoá cũ và báo lỗi để xử lý tay trước.
 */
return new class extends Migration
{
    private const TABLE = 'vpp_categories';

    public function up(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            return;
        }

        DB::statement('ALTER TABLE `vpp_categories` MODIFY `manufacturers_id` BIGINT UNSIGNED NULL');

        if ($this->hasIndex('vpp_categories_vpp_names_id_unique')) {
            return;
        }

        $duplicates = DB::table(self::TABLE)
            ->select('vpp_names_id')
            ->groupBy('vpp_names_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('vpp_names_id');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException('vpp_categories còn tên VPP trùng (vpp_names_id: '
                . $duplicates->implode(', ') . ') - gộp / khoá mã trùng trước khi bỏ Nhà sản xuất.');
        }

        if ($this->hasIndex('material_categories_combo_unique')) {
            DB::statement('ALTER TABLE `vpp_categories` DROP INDEX `material_categories_combo_unique`');
        }

        DB::statement('ALTER TABLE `vpp_categories` ADD UNIQUE `vpp_categories_vpp_names_id_unique` (`vpp_names_id`)');
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            return;
        }

        if ($this->hasIndex('vpp_categories_vpp_names_id_unique')) {
            DB::statement('ALTER TABLE `vpp_categories` DROP INDEX `vpp_categories_vpp_names_id_unique`');
        }

        // Mã tạo sau khi bỏ NSX không có giá trị - không đưa lại NOT NULL được thì chỉ dựng lại khoá cũ
        if (! DB::table(self::TABLE)->whereNull('manufacturers_id')->exists()) {
            DB::statement('ALTER TABLE `vpp_categories` MODIFY `manufacturers_id` BIGINT UNSIGNED NOT NULL');
        }

        if (! $this->hasIndex('material_categories_combo_unique')) {
            DB::statement('ALTER TABLE `vpp_categories` ADD UNIQUE `material_categories_combo_unique` (`vpp_names_id`, `manufacturers_id`)');
        }
    }

    private function hasIndex(string $name): bool
    {
        return collect(DB::select('SHOW INDEX FROM `vpp_categories`'))
            ->contains(fn ($index) => $index->Key_name === $name);
    }
};
