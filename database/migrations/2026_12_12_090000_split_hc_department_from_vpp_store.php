<?php

use App\Support\DataMasterHistory;
use App\Support\DepartmentVpp;
use App\Support\MaterialClassification;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tách phòng Hành Chính khỏi kho VPP (12/12/2026).
 *
 * Phòng giữ kho VPP (deparments.is_vpp_store = 1) là KHO CHÍNH, chỉ nhập / cấp phát VPP cho các
 * phòng, không tự lấy hàng ra sử dụng. Phòng Hành Chính cần VPP để dùng thì phải đề nghị cấp phát
 * như mọi phòng khác, nên:
 *  - phòng kho hiện tại đổi tên thành "HC-Kho VPP" (giữ nguyên id + toàn bộ dữ liệu, cờ kho, bộ phận mua hàng);
 *  - tạo phòng Hành Chính mới mang tên / mã cũ, là phòng thường (không cờ kho, không bộ phận mua hàng);
 *  - user có phạm vi ở phòng kho được thêm phạm vi ở phòng mới (chép user_role cùng vai trò);
 *  - chép tổ (groups) + thành viên tổ, nhóm phân loại "Giá trị cao", danh mục VPP của phòng.
 *
 * Chạy lại an toàn: phòng kho đã mang tên "HC-Kho VPP" thì bỏ qua.
 */
return new class extends Migration
{
    private const STORE_NAME = 'HC-Kho VPP';

    private const STORE_SHORT = 'HC-VPP';

    private const ACTOR = 'Hệ thống';

    public function up(): void
    {
        $stores = DB::table('deparments')->where('is_vpp_store', 1)->where('name', '!=', self::STORE_NAME)->get();

        foreach ($stores as $store) {
            DB::transaction(fn () => $this->split($store));
        }

        if ($stores->isNotEmpty()) {
            DepartmentVpp::syncRows(null, self::ACTOR);
        }
    }

    private function split(object $store): void
    {
        $now = now();

        // Đổi phòng kho trước để mã / tên cũ được trả lại cho phòng Hành Chính mới (duy nhất trong công ty)
        DB::table('deparments')->where('id', $store->id)->update([
            'name' => self::STORE_NAME,
            'shortName' => self::STORE_SHORT,
            'EngshortName' => $store->EngshortName ? $store->EngshortName.'-VPP' : null,
            'updated_at' => $now,
        ]);

        $newId = DB::table('deparments')->insertGetId([
            'company_id' => $store->company_id,
            'name' => $store->name,
            'shortName' => $store->shortName,
            'EngshortName' => $store->EngshortName,
            'prepareBy' => self::ACTOR,
            'isActive' => 1,
            'is_general' => $store->is_general,
            'purchasing_key' => null,
            'is_vpp_store' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->history($store->id, 'Cập nhật', 'Đổi tên phòng giữ kho VPP: '.$store->name.' ('.$store->shortName.') → '.self::STORE_NAME.' ('.self::STORE_SHORT.'). Kho chính chỉ nhập và cấp phát VPP, không sử dụng trực tiếp.');
        $this->history($newId, 'Thêm mới', 'Khai báo mới phòng ban: '.$store->name.' - tách từ phòng giữ kho VPP, đề nghị cấp phát VPP như các phòng khác.');

        // Phạm vi làm việc: mọi vai trò gắn phòng kho được gắn thêm cho phòng mới
        $roles = DB::table('user_role')->where('department_id', $store->id)->get(['user_id', 'role_id']);
        foreach ($roles as $role) {
            $exists = DB::table('user_role')
                ->where('user_id', $role->user_id)
                ->where('role_id', $role->role_id)
                ->where('department_id', $newId)
                ->exists();

            if (! $exists) {
                DB::table('user_role')->insert([
                    'user_id' => $role->user_id,
                    'role_id' => $role->role_id,
                    'department_id' => $newId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Tổ của phòng (Hành chánh, GMP, Nhà giặt...) + thành viên
        $groups = DB::table('groups')->where('department_id', $store->id)->get();
        foreach ($groups as $group) {
            $groupId = DB::table('groups')->insertGetId([
                'name' => $group->name,
                'department_id' => $newId,
                'status_id' => $group->status_id,
                'created_by' => self::ACTOR,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $members = DB::table('user_group')->where('group_id', $group->id)->pluck('user_id');
            foreach ($members as $userId) {
                DB::table('user_group')->insert([
                    'user_id' => $userId,
                    'group_id' => $groupId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Nhóm phân loại mặc định mọi phòng đều có
        $valueGroups = DB::table('department_classification')
            ->where('department_id', $store->id)
            ->where('name', 'Giá trị cao')
            ->get();
        foreach ($valueGroups as $row) {
            DB::table('department_classification')->insert([
                'name' => $row->name,
                'department_id' => $newId,
                'status_id' => $row->status_id,
                'created_by' => self::ACTOR,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /** Lịch sử thay đổi ở DL gốc Phòng Ban - cùng cột / cách hiển thị như DepartmentController. */
    private function history(int $id, string $action, string $note): void
    {
        DataMasterHistory::record('deparments', $id, $action, $note, [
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
        ], 'Tách phòng Hành Chính khỏi kho VPP');

        // Chạy bằng artisan không có phiên đăng nhập nên Signer::actor() ghi 'NA'
        DB::table('datamaster_histories')
            ->where('table_name', 'deparments')
            ->where('record_id', $id)
            ->where('created_by', 'NA')
            ->update(['created_by' => self::ACTOR]);
    }

    public function down(): void
    {
        // Không tự gộp lại: phòng mới có thể đã phát sinh đề nghị / tồn kho. Khôi phục từ bản sao lưu nếu cần.
    }
};
