<?php

namespace App\Support;

/**
 * Câu báo lỗi tiếng Việt theo mã lỗi HTTP, dùng cho trang lỗi (views/errors) và lỗi trả về dạng JSON.
 */
class HttpErrorMessage
{
    private const MESSAGES = [
        401 => 'Bạn chưa đăng nhập hoặc phiên làm việc đã hết',
        403 => 'Bạn không có quyền thực hiện thao tác này',
        404 => 'Không tìm thấy trang hoặc dữ liệu',
        405 => 'Thao tác không hợp lệ',
        413 => 'Dữ liệu hoặc tệp tải lên quá lớn',
        419 => 'Trang đã hết hạn, vui lòng tải lại trang rồi thực hiện lại',
        429 => 'Thao tác quá nhanh, vui lòng thử lại sau ít phút',
        503 => 'Hệ thống đang bảo trì, vui lòng quay lại sau',
    ];

    public static function for(int $status): string
    {
        return self::MESSAGES[$status]
            ?? ($status >= 500 ? 'Hệ thống gặp lỗi, vui lòng thử lại hoặc báo quản trị viên' : 'Yêu cầu không hợp lệ');
    }

    /** Giữ câu tiếng Việt đã viết sẵn (abort(403, '...')); câu trống hoặc của framework thì thay. */
    public static function translate(int $status, ?string $message): string
    {
        return $message !== null && preg_match('/[^\x00-\x7F]/', $message) ? $message : self::for($status);
    }
}
