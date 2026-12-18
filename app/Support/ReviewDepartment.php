<?php

namespace App\Support;

/**
 * Duyệt Dữ Liệu Gốc / Danh mục công ty theo BỘ PHẬN TẠO.
 *
 * Mỗi lần thêm mới / sửa (bản ghi chuyển về chờ duyệt) ghi cột request_department_id = phòng đang
 * chọn. Đề nghị duyệt (trang chủ, thanh Thông báo) và nút Duyệt / Từ chối chỉ dành cho người có
 * quyền duyệt TẠI bộ phận đó - theo phân quyền hiện tại: Quản Lý Bộ Phận (Dữ Liệu Gốc + Danh mục),
 * Tổ Trưởng phụ trách module (Dữ Liệu Gốc của module mình). Admin luôn duyệt được.
 * Bản ghi chưa có bộ phận (tạo trước 18/12/2026, nạp dữ liệu) giữ cách cũ: có quyền duyệt ở phòng
 * đang chọn là duyệt được.
 */
class ReviewDepartment
{
    /** Phòng đang chọn - ghi vào request_department_id khi bản ghi chuyển về chờ duyệt. */
    public static function current(): ?int
    {
        return user_current_department_id();
    }

    /** Cột ghi kèm mỗi lần bản ghi chuyển về chờ duyệt. */
    public static function stamp(): array
    {
        return ['request_department_id' => self::current()];
    }

    /** Người đang đăng nhập duyệt được bản ghi của bộ phận $departmentId với quyền $permission. */
    public static function canReview(string $permission, $departmentId, $userId = null): bool
    {
        $userId ??= session('user')['userId'] ?? 0;
        $departmentId = (int) $departmentId;

        if (! $userId) {
            return false;
        }

        if ($departmentId <= 0) {
            return isset(user_permission_names($userId)[$permission]);
        }

        return user_can_access_department($userId, $departmentId)
            && isset(user_permission_names($userId, $departmentId)[$permission]);
    }

    /** Câu báo lỗi khi người không thuộc bộ phận tạo bấm Duyệt / Từ chối. */
    public static function deniedMessage($departmentId): string
    {
        $name = \Illuminate\Support\Facades\DB::table('deparments')->where('id', (int) $departmentId)->value('shortName');

        return 'Bản ghi do bộ phận ' . ($name ?: 'khác') . ' tạo - chỉ Quản lý bộ phận hoặc Tổ trưởng phụ trách của bộ phận đó được duyệt.';
    }
}
