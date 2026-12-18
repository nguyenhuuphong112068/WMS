<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * CỜ "IN NHÃN" CỦA PHÒNG BAN (deparments.is_label_print - Dữ Liệu Gốc > Phòng Ban).
 *
 * Thực tế chỉ kho lớn (KTBT, QC, PTPT) có máy in nhãn. Phòng CÓ cờ:
 *   - thấy nút in nhãn ở mọi module (nhập VT / HC / VPP, nhãn cấp phát VT, nhãn cách ly - loại bỏ VT / HC / CC);
 *   - cấp phát vật tư phải quét đúng nhãn mã xuất nhập (MaterialExportController::issueScanError).
 * Phòng KHÔNG có cờ: không in nhãn, cấp phát vật tư không cần quét mã.
 * Phòng xét = phòng đang chọn (phòng đang thao tác).
 */
class LabelPrint
{
    public const MESSAGE = 'Phòng ban này không bật "In nhãn" (Dữ Liệu Gốc > Phòng Ban) nên không in nhãn.';

    /** @var array<int, bool> */
    private static array $cache = [];

    public static function enabled(?int $departmentId = null): bool
    {
        $departmentId ??= (int) (session('user')['selected_department_id'] ?? 0);

        if (! $departmentId) {
            return false;
        }

        return self::$cache[$departmentId] ??= (bool) DB::table('deparments')
            ->where('id', $departmentId)
            ->value('is_label_print');
    }
}
