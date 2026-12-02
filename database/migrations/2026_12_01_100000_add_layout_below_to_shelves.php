<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mặt bằng kho/phòng: tủ xếp chồng - layout_below_id = kệ/tủ nằm ngay bên dưới (null = đặt trên sàn).
 * Độ cao đáy không lưu, tính từ chiều cao các tủ bên dưới (App\Support\ShelfStack).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('shelves', 'layout_below_id')) {
            Schema::table('shelves', function (Blueprint $table) {
                $table->unsignedBigInteger('layout_below_id')->nullable()->after('layout_rotation');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('shelves', 'layout_below_id')) {
            Schema::table('shelves', function (Blueprint $table) {
                $table->dropColumn('layout_below_id');
            });
        }
    }
};
