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
 *
 * Kèm các tiện ích của trang in nhãn gộp nhiều mã xuất nhập (ids(), logItems()).
 */
class LabelPrint
{
    public const MESSAGE = 'Phòng ban này không bật "In nhãn" (Dữ Liệu Gốc > Phòng Ban) nên không in nhãn.';

    /** Số mã xuất nhập tối đa của một lần in nhãn gộp (trang in nhãn nhập VT / HC). */
    public const MAX_BATCH = 100;

    /** @var array<int, bool> */
    private static array $cache = [];

    /**
     * Danh sách id phiếu nhập cần in nhãn: ?ids=1,2,3 (in gộp từ Sổ nhập) hoặc ?id=1 (nút in
     * từng dòng). Giữ đúng thứ tự, bỏ trùng, tối đa MAX_BATCH mã.
     *
     * @return int[]
     */
    public static function ids(\Illuminate\Http\Request $request): array
    {
        $raw = $request->input('ids', $request->input('id', ''));
        $raw = is_array($raw) ? $raw : explode(',', (string) $raw);

        $ids = array_values(array_unique(array_filter(array_map('intval', $raw), fn ($id) => $id > 0)));

        return array_slice($ids, 0, self::MAX_BATCH);
    }

    /**
     * Các lô trình duyệt báo đã in (ghi audit log): items[i][id] + items[i][copies] khi in
     * gộp, hoặc id + copies kiểu cũ. Số nhãn kẹp trong 1..$max.
     *
     * @return array<int, int> id => số nhãn
     */
    public static function logItems(\Illuminate\Http\Request $request, int $max): array
    {
        $items = $request->input('items');
        $items = is_array($items) ? $items : [['id' => $request->input('id'), 'copies' => $request->input('copies', 1)]];

        $result = [];
        foreach (array_slice($items, 0, self::MAX_BATCH) as $item) {
            $id = (int) ($item['id'] ?? 0);
            if ($id > 0) {
                $result[$id] = max(1, min($max, (int) ($item['copies'] ?? 1)));
            }
        }

        return $result;
    }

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
