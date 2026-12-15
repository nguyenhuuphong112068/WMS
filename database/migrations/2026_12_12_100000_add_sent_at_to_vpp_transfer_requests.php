<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Thời điểm GỬI đề nghị chuyển VPP liên phòng ban (12/12/2026).
 *
 * Tab "Tổng hợp đề nghị" ở Sử Dụng VPP › VPP đến HC chia đề nghị theo THÁNG CẤP PHÁT, suy từ
 * ngày gửi (App\Support\VppRequestSummary): gửi từ ngày 20 tháng trước tới hết ngày 19 tháng này
 * là đề nghị của tháng này. created_at là lúc lập phiếu (có thể Lưu tạm từ lâu) nên cần cột riêng,
 * ghi ở VppTransferSignFlow::start() - đường gửi duy nhất của mọi phiếu.
 *
 * Phiếu đã gửi trước đây: lấy lúc tạo bước ký đầu tiên (vpp_transfer_signs), không có thì created_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('vpp_transfer_requests', 'sent_at')) {
            Schema::table('vpp_transfer_requests', function (Blueprint $table) {
                $table->timestamp('sent_at')->nullable()->after('needed_date');
                $table->index('sent_at');
            });
        }

        DB::table('vpp_transfer_requests')
            ->whereNull('sent_at')
            ->whereNotIn('status', ['draft', 'canceled'])
            ->update([
                'sent_at' => DB::raw('COALESCE((SELECT MIN(s.created_at) FROM vpp_transfer_signs s WHERE s.transfer_request_id = vpp_transfer_requests.id), vpp_transfer_requests.created_at)'),
            ]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('vpp_transfer_requests', 'sent_at')) {
            Schema::table('vpp_transfer_requests', function (Blueprint $table) {
                $table->dropIndex(['sent_at']);
                $table->dropColumn('sent_at');
            });
        }
    }
};
