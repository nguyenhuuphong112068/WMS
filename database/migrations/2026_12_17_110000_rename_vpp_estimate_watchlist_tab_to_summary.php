<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 17/12/2026 Mua hàng VPP: tab "Danh sách VPP cần mua hàng" thay bằng tab "Tổng hợp đề nghị" (chuyển từ
 * Sử Dụng VPP › VPP đến HC). Khoá tab vẫn là 'watchlist' nên giữ nguyên quyền con estimate_vpp_tab_watchlist
 * và phân quyền đang có - chỉ đổi tên + diễn giải. Bản cho server: database/update_20261217_vpp_summary_tab.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->where('name', 'estimate_vpp_tab_watchlist')->update([
            'display_name' => 'Tab Tổng Hợp Đề Nghị',
            'description' => 'Xem tab Tổng hợp đề nghị ở Mua hàng VPP: đề nghị cấp phát VPP các phòng gửi kho VPP, '
                .'gộp theo VPP và lọc theo ngày duyệt, so với tồn kho để ra số cần mua; tick chọn một hoặc nhiều VPP '
                .'để lập nhanh phiếu mua hàng, xuất Excel. Lưu ý: chỉ phòng Hành Chính (bộ phận mua hàng VPP) thấy tab này.',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', 'estimate_vpp_tab_watchlist')->update([
            'display_name' => 'Tab Danh Sách VPP Cần Mua Hàng',
            'description' => 'Xem tab Danh sách VPP cần mua hàng: VPP dưới ngưỡng tồn tối thiểu, hoặc do người dùng đề nghị; tick chọn để lập phiếu mua hàng nhanh.',
            'updated_at' => now(),
        ]);
    }
};
