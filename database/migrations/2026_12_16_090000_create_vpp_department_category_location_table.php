<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 16/12/2026 VPP của phòng khai được MỘT HOẶC NHIỀU định khu (người dùng yêu cầu).
 *
 * Bảng vpp_department_category_location: các định khu của một dòng vpp_department_categories,
 * theo thứ tự chọn (sort_order). Cột vpp_department_categories.default_location_id GIỮ LẠI và
 * luôn bằng định khu đầu tiên - các chỗ chỉ cần một vị trí (điền sẵn ô vị trí lúc Nhập, Khởi Tạo
 * Dữ Liệu sheet 35, cảnh báo bỏ chia sẻ ô định khu) vẫn đọc được như cũ.
 *
 * Chép định khu đang khai (default_location_id) sang bảng mới. Chạy lại an toàn.
 */
return new class extends Migration
{
    private const TABLE = 'vpp_department_category_location';

    public function up(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            Schema::create(self::TABLE, function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('department_category_id');
                $table->unsignedBigInteger('location_id');
                $table->unsignedInteger('sort_order')->default(0);
                $table->string('created_by')->nullable();
                $table->timestamps();

                $table->unique(['department_category_id', 'location_id'], 'vpp_dept_cat_location_unique');
                $table->index('location_id', 'vpp_dept_cat_location_location_id_index');
            });
        }

        $now = now();

        DB::table('vpp_department_categories')
            ->whereNotNull('default_location_id')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from(self::TABLE)
                    ->whereColumn(self::TABLE.'.department_category_id', 'vpp_department_categories.id');
            })
            ->orderBy('id')
            ->select('id', 'default_location_id')
            ->chunk(500, function ($rows) use ($now) {
                DB::table(self::TABLE)->insert($rows->map(fn ($row) => [
                    'department_category_id' => $row->id,
                    'location_id' => $row->default_location_id,
                    'sort_order' => 0,
                    'created_by' => 'Hệ thống',
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());
            });
    }

    public function down(): void
    {
        Schema::dropIfExists(self::TABLE);
    }
};
