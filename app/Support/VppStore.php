<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * ĐỀ NGHỊ VPP TỪ KHO VPP (văn phòng phẩm) - SỬ DỤNG VPP, tab "Đề nghị VPP".
 *
 * Đề nghị VPP KHÔNG phải một bộ bảng riêng: đó là các đề nghị chuyển VPP liên phòng ban
 * (vpp_transfer_requests) GỬI TỚI PHÒNG HÀNH CHÍNH - phòng giữ kho VPP. Phân loại suy
 * thẳng từ phòng nhận nên đề nghị lập tay, lập từ danh sách VPP cần đề nghị, hay tự sinh
 * từ danh sách đề nghị liên phòng ban theo chu kỳ đều rơi đúng tab mà không cần cột riêng.
 * Các bước sau (Hành Chính cấp phát -> phòng đề nghị nhận hàng) dùng nguyên luồng liên
 * phòng ban của VppExportController.
 *
 * Phòng giữ kho VPP khai ở Dữ Liệu Gốc > Phòng Ban, ô "Giữ kho VPP" (deparments.is_vpp_store) -
 * tách khỏi Bộ phận mua hàng từ 10/12/2026. Chỉ phòng này được Nhập VPP và nhận đề nghị cấp phát VPP.
 * Phiếu mua hàng VPP từ 15/12/2026 do phòng Hành Chính (Bộ phận mua hàng) lập - purchaserDepartmentIds().
 *
 * Đề nghị gửi tới Hành Chính CHỈ gồm VPP có Bộ Phận Mua Hàng = Hành Chánh - VPP Hành
 * Chánh mua cũng là VPP Hành Chánh cấp phát (VppClassification::isAdminPurchased).
 * Chặn ở mọi đường lập phiếu: Đề nghị VPP (lập tay / từ danh sách cần đề nghị / sửa nháp) và
 * danh sách liên phòng ban theo chu kỳ gửi Hành Chính - xem allowedCategoryIds().
 */
class VppStore
{
    /** Tên tab ở màn Sử Dụng VPP (?tab=vpp). */
    public const TAB = 'vpp';

    /** Khoá bộ phận mua hàng của VPP phải đề nghị từ kho VPP. */
    public const PURCHASING_KEY = VppClassification::PURCHASING_ADMIN;

    /**
     * Kỳ gửi đề nghị cấp phát VPP đến HC: từ ngày 20 đến hết ngày 25 hàng tháng (giờ hệ thống).
     * Ngoài kỳ vẫn Lưu tạm được; chỉ người có URGENT_PERMISSION mới gửi được bất cứ lúc nào.
     * Áp cho mọi đường gửi tới kho VPP: modal tạo / điều chỉnh, nút gửi phiếu Lưu tạm, lập từ
     * danh sách VPP cần đề nghị Hành Chính. Đề nghị gửi phòng ban khác không bị giới hạn.
     */
    public const SEND_FROM_DAY = 20;

    public const SEND_TO_DAY = 25;

    /** Quyền "Gửi Đề Nghị VPP Đột Xuất" - quyền con của export_vpp_request. */
    public const URGENT_PERMISSION = 'export_vpp_request_urgent';

    private static ?array $departmentIds = null;

    /** Mọi phòng giữ kho VPP đang hoạt động (có thể nhiều công ty, mỗi công ty một phòng), id tăng dần. */
    public static function departmentIds(): array
    {
        return self::$departmentIds ??= DB::table('deparments')
            ->where('isActive', 1)
            ->where('is_vpp_store', 1)
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public static function isVppDepartment(?int $departmentId): bool
    {
        return $departmentId && in_array((int) $departmentId, self::departmentIds(), true);
    }

    /**
     * MUA HÀNG VPP (15/12/2026): phòng lập phiếu mua hàng VPP, trình ký và tiếp nhận xử lý mua hàng là
     * Bộ phận mua hàng Hành Chánh (deparments.purchasing_key = admin) - phòng Hành Chính, KHÁC phòng giữ
     * kho. Kho (HC-Kho VPP) kiểm tra số lượng theo tồn trước khi trình ký và xác nhận hoàn thành khi
     * nhận hàng - xem VppEstimateController.
     */
    public static function purchaserDepartmentIds(): array
    {
        return MaterialPurchasing::departmentIdsOf(self::PURCHASING_KEY);
    }

    public static function isPurchaserDepartment(?int $departmentId): bool
    {
        return $departmentId && in_array((int) $departmentId, self::purchaserDepartmentIds(), true);
    }

    /** Phòng kho VPP kiểm tra / nhận hàng cho phiếu mua hàng của phòng $purchaserId: cùng công ty, không có thì kho đầu tiên. */
    public static function storeForPurchaser(int $purchaserId): ?int
    {
        return self::sameCompanyOrFirst($purchaserId, self::departmentIds());
    }

    /** Các phòng mua hàng VPP mà kho $storeId phục vụ (cùng công ty; công ty chưa có thì mọi phòng mua hàng VPP). */
    public static function purchasersForStore(int $storeId): array
    {
        $ids = self::purchaserDepartmentIds();
        $companyId = DB::table('deparments')->where('id', $storeId)->value('company_id');

        $same = $companyId
            ? DB::table('deparments')->whereIn('id', $ids)->where('company_id', $companyId)->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all()
            : [];

        return $same ?: $ids;
    }

    private static function sameCompanyOrFirst(int $departmentId, array $ids): ?int
    {
        if (! $ids) {
            return null;
        }

        $companyId = DB::table('deparments')->where('id', $departmentId)->value('company_id');

        $sameCompany = $companyId
            ? DB::table('deparments')->whereIn('id', $ids)->where('company_id', $companyId)->orderBy('id')->value('id')
            : null;

        return (int) ($sameCompany ?: $ids[0]);
    }

    /** Hôm nay có nằm trong kỳ gửi đề nghị VPP đến HC (ngày 20 - 25) không. */
    public static function inSendWindow(): bool
    {
        $day = (int) now()->day;

        return $day >= self::SEND_FROM_DAY && $day <= self::SEND_TO_DAY;
    }

    /** Người đang đăng nhập gửi được đề nghị VPP đến HC lúc này không (trong kỳ, hoặc có quyền đột xuất). */
    public static function canSendNow(): bool
    {
        return self::inSendWindow() || user_can(self::URGENT_PERMISSION);
    }

    /**
     * Câu báo khi chặn gửi ngoài kỳ. $savedCode: phiếu vừa được giữ lại ở trạng thái Lưu tạm
     * (bấm Gửi đề nghị lúc đã hết kỳ - nút trên trang chưa kịp khoá) để người dùng không mất dữ liệu.
     */
    public static function sendWindowMessage(?string $savedCode = null): string
    {
        return 'Chỉ gửi đề nghị cấp phát VPP đến HC từ ngày '.self::SEND_FROM_DAY.' đến ngày '.self::SEND_TO_DAY
            .' hàng tháng (gửi ngoài kỳ cần quyền Gửi Đề Nghị VPP Đột Xuất).'
            .($savedCode ? ' Đề nghị '.$savedCode.' đã được Lưu tạm, vui lòng gửi lại khi tới kỳ.' : '');
    }

    /** Dòng lý do ngắn cạnh nút Gửi đề nghị đang bị khoá. */
    public static function sendWindowLabel(): string
    {
        return 'Chỉ gửi được từ ngày '.self::SEND_FROM_DAY.' đến ngày '.self::SEND_TO_DAY.' hàng tháng';
    }

    /** Tab của màn Sử Dụng VPP chứa một đề nghị liên phòng ban, theo phòng nhận đề nghị. */
    public static function tabFor(?int $toDepartmentId): string
    {
        return self::isVppDepartment($toDepartmentId) ? self::TAB : 'transfer';
    }

    /**
     * Phòng Hành Chính mà phòng $fromDepartmentId gửi đề nghị VPP tới: ưu tiên cùng công ty,
     * công ty chưa có thì lấy phòng Hành Chính đầu tiên. Phòng đang đứng chính là kho VPP
     * (không tự xin kho của mình được) hoặc hệ thống chưa có phòng kho VPP thì trả null.
     * Từ 12/12/2026 kho VPP là phòng riêng "HC-Kho VPP"; phòng Hành Chính là phòng thường, đề nghị như mọi phòng.
     */
    public static function targetDepartmentId(int $fromDepartmentId): ?int
    {
        $ids = self::departmentIds();

        if (! $ids || in_array($fromDepartmentId, $ids, true)) {
            return null;
        }

        $companyId = DB::table('deparments')->where('id', $fromDepartmentId)->value('company_id');

        $sameCompany = $companyId
            ? DB::table('deparments')->whereIn('id', $ids)->where('company_id', $companyId)->orderBy('id')->value('id')
            : null;

        return (int) ($sameCompany ?: $ids[0]);
    }

    /** Trong các category_id gửi lên, những id được phép đề nghị từ kho VPP (Hành Chánh mua). */
    public static function allowedCategoryIds(array $categoryIds): array
    {
        $categoryIds = array_values(array_unique(array_filter(array_map('intval', $categoryIds))));

        if (! $categoryIds) {
            return [];
        }

        return DB::table('vpp_categories')
            ->whereIn('id', $categoryIds)
            ->where('purchasing_department', self::PURCHASING_KEY)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Lỗi validate cho các dòng không phải VPP Hành Chánh mua: [items.i.category_id => thông báo].
     * Dòng đánh số theo thứ tự trên form vì chỉ số items[] do JS sinh có thể nhảy cóc.
     */
    public static function itemErrors(array $items): array
    {
        $allowed = self::allowedCategoryIds(array_column($items, 'category_id'));
        $errors = [];
        $row = 0;

        foreach ($items as $index => $item) {
            $row++;
            $categoryId = (int) ($item['category_id'] ?? 0);

            if ($categoryId && ! in_array($categoryId, $allowed, true)) {
                $errors['items.'.$index.'.category_id'] = 'Dòng '.$row.': VPP không do Hành Chánh mua, không đề nghị từ kho VPP được.';
            }
        }

        return $errors;
    }

    /** Phòng Hành Chính nhận đề nghị VPP của phòng đang đứng (id, name, shortName), null nếu không có. */
    public static function targetDepartment(int $fromDepartmentId): ?object
    {
        $id = self::targetDepartmentId($fromDepartmentId);

        return $id ? DB::table('deparments')->select('id', 'name', 'shortName')->where('id', $id)->first() : null;
    }
}
