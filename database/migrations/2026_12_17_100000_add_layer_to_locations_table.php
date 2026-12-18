<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 17/12/2026 Định khu thêm chiều CAO (z): lớp chồng trong một ô (thùng trên thùng, pallet trên pallet).
 *
 * locations.layer = lớp tính từ mặt tầng lên (1 = sát mặt tầng). Mỗi lớp là một vị trí riêng.
 * Mã vị trí: tầng chỉ 1 lớp giữ mã cũ <tầng>/05.2; tầng khai từ 2 lớp trở lên thì mọi ô có thêm
 * đoạn lớp <tầng>/05.2.1, 05.2.2... Vị trí có sẵn mặc định lớp 1.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('locations', 'layer')) {
            Schema::table('locations', function (Blueprint $table) {
                $table->unsignedSmallInteger('layer')->default(1)->after('depth');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('locations', 'layer')) {
            Schema::table('locations', function (Blueprint $table) {
                $table->dropColumn('layer');
            });
        }
    }
};
