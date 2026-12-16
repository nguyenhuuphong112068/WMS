<?php

use App\Support\DataMasterHistory;
use App\Support\MaterialClassification;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 15/12/2026 Luồng mua hàng VPP theo thực tế (người dùng chốt):
 *
 *   HC lập phiếu mua hàng VPP (từ Tổng hợp đề nghị cấp phát VPP theo tháng)
 *   -> Gửi HC-Kho VPP kiểm tra: kho sửa số lượng theo tồn kho, bấm "Đã kiểm tra"
 *   -> HC trình ký: Quản Lý Bộ Phận HC -> Ban Giám Đốc có phạm vi
 *   -> HC tiếp nhận, xử lý mua hàng
 *   -> HC-Kho VPP nhận hàng, nhập kho VPP, bấm Hoàn thành từng VPP.
 *
 * Việc của migration:
 *  1. vpp_estimates: phòng kho kiểm tra + trạng thái kiểm tra kho + tháng tổng hợp nguồn.
 *     vpp_estimate_item_amounts.proposed_amount: số HC đề xuất trước khi kho sửa.
 *     vpp_estimate_items.fulfilled_by: người kho xác nhận hoàn thành.
 *  2. Bộ phận mua hàng VPP (deparments.purchasing_key = admin) chuyển từ phòng kho "HC-Kho VPP"
 *     sang phòng Hành Chính cùng công ty (phòng tách ra 12/12, mã HC). Cờ Giữ kho VPP không đổi.
 *  3. Phiếu mua hàng VPP đã lập ở phòng kho chuyển sang phòng Hành Chính.
 *  4. Quyền mới estimate_vpp_store_check; quyền estimate_vpp_tracking đổi nghĩa thành kho xác nhận hoàn thành.
 *
 * Chạy lại an toàn.
 */
return new class extends Migration
{
    private const ACTOR = 'Hệ thống';

    private const CHECK_PERMISSION = 'estimate_vpp_store_check';

    private const TRACK_PERMISSION = 'estimate_vpp_tracking';

    public function up(): void
    {
        Schema::table('vpp_estimates', function (Blueprint $table) {
            if (! Schema::hasColumn('vpp_estimates', 'store_department_id')) {
                $table->unsignedBigInteger('store_department_id')->nullable()->after('department_id');
            }
            if (! Schema::hasColumn('vpp_estimates', 'source_month')) {
                $table->string('source_month', 7)->nullable()->after('year');
            }
            if (! Schema::hasColumn('vpp_estimates', 'store_check_status')) {
                $table->string('store_check_status', 20)->nullable()->after('app_status');
                $table->string('store_check_sent_by')->nullable()->after('store_check_status');
                $table->dateTime('store_check_sent_at')->nullable()->after('store_check_sent_by');
                $table->string('store_checked_by')->nullable()->after('store_check_sent_at');
                $table->dateTime('store_checked_at')->nullable()->after('store_checked_by');
            }
        });

        Schema::table('vpp_estimate_item_amounts', function (Blueprint $table) {
            if (! Schema::hasColumn('vpp_estimate_item_amounts', 'proposed_amount')) {
                $table->decimal('proposed_amount', 15, 4)->nullable()->after('amount');
            }
        });

        Schema::table('vpp_estimate_items', function (Blueprint $table) {
            if (! Schema::hasColumn('vpp_estimate_items', 'fulfilled_by')) {
                $table->string('fulfilled_by')->nullable()->after('fulfilled_date');
            }
        });

        DB::transaction(function () {
            $this->movePurchaser();
            $this->permissions();
        });
    }

    /** Bộ phận mua hàng VPP: phòng kho -> phòng Hành Chính cùng công ty; phiếu đã lập đi theo. */
    private function movePurchaser(): void
    {
        $stores = DB::table('deparments')->where('is_vpp_store', 1)->get();

        foreach ($stores as $store) {
            $hc = DB::table('deparments')
                ->where('company_id', $store->company_id)
                ->where('id', '!=', $store->id)
                ->where('is_vpp_store', 0)
                ->where('isActive', 1)
                ->where('shortName', 'HC')
                ->orderBy('id')
                ->first();

            if (! $hc) {
                continue;
            }

            if ($store->purchasing_key === 'admin') {
                DB::table('deparments')->where('id', $store->id)->update(['purchasing_key' => null, 'updated_at' => now()]);
                $this->history($store->id, 'Bộ phận mua hàng: Hành Chánh → (trống). Mua hàng VPP chuyển sang phòng '.$hc->name.'; kho chỉ kiểm tra tồn, nhập kho và xác nhận hoàn thành.');
            }

            if ($hc->purchasing_key !== 'admin') {
                DB::table('deparments')->where('id', $hc->id)->update(['purchasing_key' => 'admin', 'updated_at' => now()]);
                $this->history($hc->id, 'Bộ phận mua hàng: '.($hc->purchasing_key ?: '(trống)').' → Hành Chánh. Phòng lập phiếu mua hàng VPP, trình ký và tiếp nhận xử lý mua hàng.');
            }

            // Phiếu đã lập ở phòng kho: chuyển sang phòng Hành Chính, ghi phòng kho kiểm tra
            DB::table('vpp_estimates')->where('department_id', $store->id)->update([
                'department_id' => $hc->id,
                'store_department_id' => $store->id,
            ]);

            DB::table('vpp_estimates')
                ->where('department_id', $hc->id)
                ->whereNull('store_department_id')
                ->update(['store_department_id' => $store->id]);
        }
    }

    private function permissions(): void
    {
        $track = DB::table('permissions')->where('name', self::TRACK_PERMISSION)->first();

        if ($track) {
            DB::table('permissions')->where('id', $track->id)->update([
                'display_name' => 'Xác Nhận Hoàn Thành Mua Hàng VPP',
                'description' => 'HC-Kho VPP xác nhận đã nhận hàng của phiếu mua hàng VPP đã duyệt: nút Hoàn thành / Hoàn tác từng VPP ở trang chi tiết phiếu, mở từ màn Mua Hàng VPP khi đang chọn phòng giữ kho VPP.'
                    ."\nLưu ý: nhập kho vẫn làm ở màn Nhập VPP; bấm Hoàn thành sau khi đã nhận hàng và nhập kho. Ở phòng Hành Chính quyền này dùng để huỷ VPP không mua của phiếu đã duyệt.",
                'updated_at' => now(),
            ]);
        }

        if (DB::table('permissions')->where('name', self::CHECK_PERMISSION)->exists() || ! $track) {
            return;
        }

        $id = DB::table('permissions')->insertGetId([
            'permission_group' => $track->permission_group,
            'parent_id' => null,
            'name' => self::CHECK_PERMISSION,
            'display_name' => 'Kiểm Tra Tồn Phiếu Mua Hàng VPP',
            'description' => 'HC-Kho VPP kiểm tra phiếu mua hàng VPP phòng Hành Chính gửi sang: sửa số lượng từng VPP theo tình hình tồn kho và bấm "Đã kiểm tra" ở trang chi tiết phiếu, mở từ màn Mua Hàng VPP khi đang chọn phòng giữ kho VPP.'
                ."\nLưu ý: phòng Hành Chính chỉ trình ký được phiếu đã được kho kiểm tra. Hành Chính sửa VPP sau khi kho kiểm tra thì phải gửi kho kiểm tra lại.",
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Gán cho các vai trò đang giữ quyền theo dõi giao hàng (Admin, Quản lý / Tổ trưởng kho VPP)
        $roleIds = DB::table('role_permission')->where('permission_id', $track->id)->pluck('role_id');

        foreach ($roleIds as $roleId) {
            DB::table('role_permission')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $id]);
        }
    }

    private function history(int $id, string $note): void
    {
        DataMasterHistory::record('deparments', $id, 'Cập nhật', $note, [
            'company_id' => 'Công ty',
            'shortName' => 'Tên viết tắt',
            'name' => 'Tên phòng ban',
            'is_general' => 'Phòng ban chung',
            'purchasing_key' => 'Bộ phận mua hàng',
            'is_vpp_store' => 'Giữ kho VPP',
        ], [
            'company_id' => DB::table('companies')->pluck('name', 'id')->all(),
            'is_general' => [1 => 'Không', 0 => 'Có'],
            'purchasing_key' => MaterialClassification::PURCHASING_DEPARTMENTS,
            'is_vpp_store' => [0 => 'Không', 1 => 'Có'],
        ], 'Mua hàng VPP chuyển về phòng Hành Chính');

        DB::table('datamaster_histories')
            ->where('table_name', 'deparments')
            ->where('record_id', $id)
            ->where('created_by', 'NA')
            ->update(['created_by' => self::ACTOR]);
    }

    public function down(): void
    {
        // Không tự trả lại: phiếu mới có thể đã phát sinh ở phòng Hành Chính. Khôi phục từ bản sao lưu nếu cần.
    }
};
