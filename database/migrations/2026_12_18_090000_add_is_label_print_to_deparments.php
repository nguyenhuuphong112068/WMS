<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cờ "In nhãn" của phòng ban (Dữ Liệu Gốc > Phòng Ban) - App\Support\LabelPrint.
 * Chỉ phòng có cờ (kho lớn có máy in nhãn: KTBT, QC, PTPT) mới in nhãn ở mọi module
 * (nhập, cấp phát, cách ly / loại bỏ...) và phải quét mã xác nhận khi cấp phát vật tư.
 * Gán sẵn cho phòng KTBT, PTPT và các phòng QC (KTCL, QC-*).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('deparments', 'is_label_print')) {
            Schema::table('deparments', function (Blueprint $table) {
                $table->boolean('is_label_print')->default(false)->after('is_vpp_store');
            });

            DB::table('deparments')
                ->where(function ($q) {
                    $q->whereIn('shortName', ['KTBT', 'PTPT', 'KTCL', 'QC'])
                        ->orWhere('shortName', 'like', 'QC-%');
                })
                ->update(['is_label_print' => 1]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('deparments', 'is_label_print')) {
            Schema::table('deparments', function (Blueprint $table) {
                $table->dropColumn('is_label_print');
            });
        }
    }
};
