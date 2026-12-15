<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cờ "Giữ kho VPP" của phòng ban (Dữ Liệu Gốc > Phòng Ban) - tách khỏi "Bộ phận mua hàng".
 * Phòng có cờ mới được Nhập VPP, lập mua hàng VPP và nhận đề nghị cấp phát VPP (App\Support\VppStore).
 * Gán sẵn cho phòng đang là bộ phận mua hàng Hành Chánh (purchasing_key = admin) để nghiệp vụ không đổi.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('deparments', 'is_vpp_store')) {
            Schema::table('deparments', function (Blueprint $table) {
                $table->boolean('is_vpp_store')->default(false)->after('purchasing_key');
            });

            DB::table('deparments')->where('purchasing_key', 'admin')->update(['is_vpp_store' => 1]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('deparments', 'is_vpp_store')) {
            Schema::table('deparments', function (Blueprint $table) {
                $table->dropColumn('is_vpp_store');
            });
        }
    }
};
