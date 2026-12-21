<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Code nhà sản xuất của từng lô nhập hoá chất (Nhập > Nhập Hoá Chất).
 * Bắt buộc khi lập / điều chỉnh phiếu, chỉ chọn trong các Code NSX đã khai báo Cổng TTQG ở
 * Danh Mục Hoá Chất Công Ty (bảng chemical_portal_declarations). Lô nhận chuyển liên phòng ban
 * chép lại Code NSX của lô nguồn. Phiếu cũ để NULL.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['chemical_imports', 'chemical_import_histories'] as $table) {
            if (! Schema::hasColumn($table, 'manufacturer_code')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->string('manufacturer_code', 100)->nullable()->after('supplier_id');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['chemical_imports', 'chemical_import_histories'] as $table) {
            if (Schema::hasColumn($table, 'manufacturer_code')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->dropColumn('manufacturer_code');
                });
            }
        }
    }
};
