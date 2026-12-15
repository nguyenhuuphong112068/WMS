<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 10/12/2026 Đề nghị cấp phát VPP đến HC chỉ gửi được từ ngày 20 đến ngày 25 hàng tháng
 * (App\Support\VppStore::canSendNow). Thêm quyền "Gửi Đề Nghị VPP Đột Xuất" để gửi bất cứ lúc nào -
 * quyền con của export_vpp_request (Tạo Đề Nghị VPP Liên Phòng Ban / Đến HC), nhóm Sử Dụng.
 * Chỉ gán sẵn cho nhóm quyền Admin (đang giữ toàn bộ quyền); vai trò khác do người quản trị tick ở Nhóm Quyền.
 */
return new class extends Migration
{
    private const NAME = 'export_vpp_request_urgent';

    private const PARENT = 'export_vpp_request';

    public function up(): void
    {
        $parent = DB::table('permissions')->where('name', self::PARENT)->first();

        if (! $parent || DB::table('permissions')->where('name', self::NAME)->exists()) {
            return;
        }

        $id = DB::table('permissions')->insertGetId([
            'permission_group' => $parent->permission_group,
            'parent_id' => $parent->id,
            'name' => self::NAME,
            'display_name' => 'Gửi Đề Nghị VPP Đột Xuất',
            'description' => 'Gửi đề nghị cấp phát VPP đến HC vào bất kỳ ngày nào trong tháng: nút Gửi đề nghị ở modal tạo / điều chỉnh đề nghị, nút gửi phiếu Lưu tạm ở tab VPP đến HC và modal lập đề nghị từ Danh sách VPP cần đề nghị Hành Chính.'
                ."\nLưu ý: không có quyền này thì chỉ gửi được từ ngày 20 đến ngày 25 hàng tháng, ngoài kỳ vẫn Lưu tạm được. Lần gửi ngoài kỳ được ghi \"gửi đột xuất\" vào Audit Trail. Đề nghị gửi phòng ban khác không giới hạn ngày.",
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $adminIds = DB::table('roles')->where('name', 'Admin')->pluck('id');

        foreach ($adminIds as $roleId) {
            DB::table('role_permission')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $id]);
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->where('name', self::NAME)->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
        DB::table('user_permission')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
