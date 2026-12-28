<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 28/12/2026 Hoá chất / Vật tư của phòng khai được MỘT HOẶC NHIỀU định khu, giống VPP
 * (2026_12_16_090000_create_vpp_department_category_location_table).
 *
 * Bảng <loại>_department_category_location: các định khu của một dòng <loại>_department_categories
 * theo thứ tự chọn (sort_order). Cột default_location_id của bảng chính GIỮ LẠI, luôn bằng định khu đầu
 * tiên - xem App\Support\Concerns\HasDepartmentLocations.
 *
 * Chép định khu đang khai (default_location_id) sang bảng mới. Chạy lại an toàn.
 */
return new class extends Migration
{
    /** loại => tiền tố tên index */
    private const KINDS = ['chemical' => 'chem_dept_cat_location', 'material' => 'mat_dept_cat_location'];

    public function up(): void
    {
        $now = now();

        foreach (self::KINDS as $kind => $index) {
            $name = $kind.'_department_category_location';
            $parent = $kind.'_department_categories';

            if (! Schema::hasTable($name)) {
                Schema::create($name, function (Blueprint $table) use ($index) {
                    $table->id();
                    $table->unsignedBigInteger('department_category_id');
                    $table->unsignedBigInteger('location_id');
                    $table->unsignedInteger('sort_order')->default(0);
                    $table->string('created_by')->nullable();
                    $table->timestamps();

                    $table->unique(['department_category_id', 'location_id'], $index.'_unique');
                    $table->index('location_id', $index.'_location_id_index');
                });
            }

            // chunkById: điều kiện whereNotExists thu hẹp dần theo từng lô vừa chép, phân trang offset sẽ bỏ sót
            DB::table($parent)
                ->whereNotNull('default_location_id')
                ->whereNotExists(function ($query) use ($name, $parent) {
                    $query->select(DB::raw(1))
                        ->from($name)
                        ->whereColumn($name.'.department_category_id', $parent.'.id');
                })
                ->select('id', 'default_location_id')
                ->chunkById(500, function ($rows) use ($name, $now) {
                    DB::table($name)->insert($rows->map(fn ($row) => [
                        'department_category_id' => $row->id,
                        'location_id' => $row->default_location_id,
                        'sort_order' => 0,
                        'created_by' => 'Hệ thống',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])->all());
                });
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::KINDS) as $kind) {
            Schema::dropIfExists($kind.'_department_category_location');
        }
    }
};
