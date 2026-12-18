<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * TỔNG HỢP ĐỀ NGHỊ CẤP PHÁT VPP - tab "Tổng hợp đề nghị" của trang Mua hàng VPP (phòng Hành Chính -
 * bộ phận mua hàng VPP, VppStore::isPurchaserDepartment), thay tab "Danh sách VPP cần mua hàng" từ
 * 17/12/2026 (trước đó là tab con ở Sử Dụng VPP › VPP đến HC của kho VPP).
 *
 * Mục đích: gộp đề nghị cấp phát VPP các phòng gửi kho VPP theo từng VPP, so với tồn kho để ra số
 * cần mua; Hành Chính tick chọn VPP rồi lập nhanh một phiếu mua hàng (VppEstimateController::summaryEstimateStore).
 *
 * Lọc theo NGÀY DUYỆT của đề nghị (từ ngày - đến ngày, gồm cả 2 ngày): thời điểm ký bước cuối
 * (quản lý bộ phận phòng cấp phát - kho VPP) ở vpp_transfer_signs; phiếu không qua ký thì lấy ngày
 * gửi (sent_at), không có nữa thì ngày lập. Mặc định = kỳ cấp phát hiện tại: ngày 20 tháng trước tới
 * ngày 19 tháng này (từ ngày 20 là kỳ tháng sau) - các phòng gửi đề nghị ngày 20 - 25 (VppStore).
 *
 * Phiếu tính: đã duyệt và chưa bị từ chối / huỷ (Chờ cấp phát, Cấp một phần, Đã cấp đủ).
 * Mục bị từ chối khi ký (duyệt một phần) / khi cấp phát không tính.
 *  - Đề nghị     = requested_amount.
 *  - Đã cấp      = issued_amount của mục đã cấp (Chờ nhận / Đã nhận). Phòng từ chối nhận thì hàng
 *                  về lại kho - không tính đã cấp, cũng không còn phải cấp.
 *  - Còn phải cấp = mục chưa cấp (Chờ cấp phát).
 *  - Tồn khả dụng = tồn các lô còn hạn của kho VPP trừ phần đang giữ (VppPicking::lots, available).
 *  - Cần mua     = max(0, Còn phải cấp + Tồn tối thiểu của kho - Tồn khả dụng).
 *  - Phiếu mua hàng đang mở có VPP này (chưa huỷ, mục chưa hoàn thành): ghi kèm, không lập trùng.
 */
class VppRequestSummary
{
    /** Tham số khoảng ngày duyệt trên URL (?vsum_from=YYYY-MM-DD&vsum_to=YYYY-MM-DD). */
    public const FROM_PARAM = 'vsum_from';

    public const TO_PARAM = 'vsum_to';

    private const COUNTED_STATUSES = ['pending', 'partial', 'completed'];

    private const ISSUED_ITEM_STATUSES = ['issued', 'received'];

    private const OPEN_ITEM_STATUSES = ['draft', 'pending'];

    /** Tháng cấp phát kỳ hiện tại: từ ngày 20 (đang / đã qua kỳ gửi) là tháng sau, trước đó là tháng này. */
    public static function defaultMonth(): Carbon
    {
        $today = now();

        return $today->day >= VppStore::SEND_FROM_DAY
            ? $today->copy()->startOfMonth()->addMonthNoOverflow()
            : $today->copy()->startOfMonth();
    }

    /** Kỳ cấp phát của tháng $month: [ngày 20 tháng trước, ngày 19 tháng $month] (gồm cả 2 ngày). */
    public static function periodOf(Carbon $month): array
    {
        $to = $month->copy()->startOfMonth()->day(VppStore::SEND_FROM_DAY - 1)->startOfDay();

        return [$to->copy()->subMonthNoOverflow()->addDay(), $to];
    }

    /** Khoảng ngày duyệt đang xem từ URL; thiếu / sai thì lấy kỳ cấp phát hiện tại, đảo lại nếu từ > đến. */
    public static function rangeOf(?string $from, ?string $to): array
    {
        [$defaultFrom, $defaultTo] = self::periodOf(self::defaultMonth());
        $parse = function (?string $value, Carbon $fallback) {
            if ($value && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                try {
                    return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
                } catch (\Throwable) {
                }
            }

            return $fallback;
        };

        $fromDate = $parse($from, $defaultFrom);
        $toDate = $parse($to, $defaultTo);

        return $fromDate->gt($toDate) ? [$toDate, $fromDate] : [$fromDate, $toDate];
    }

    /** Biểu thức SQL ngày duyệt của phiếu (alias reqs): ký bước cuối, không qua ký thì ngày gửi / lập. */
    public static function approvedAtSql(): string
    {
        return 'COALESCE((SELECT MAX(s.signed_at) FROM '.VppTransferSignFlow::SIGN_TABLE.' s'
            .' WHERE s.transfer_request_id = reqs.id AND s.active = 1 AND s.status = \'signed\'), reqs.sent_at, reqs.created_at)';
    }

    /**
     * Dữ liệu tổng hợp của kho VPP $storeId, đề nghị duyệt từ ngày $from tới hết ngày $to.
     *
     * @return array{from: Carbon, to: Carbon, rows: \Illuminate\Support\Collection,
     *               departmentCount: int, requestCount: int, buyCount: int}
     */
    public static function build(int $storeId, Carbon $from, Carbon $to): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->startOfDay();
        $approvedAt = self::approvedAtSql();

        $items = DB::table(VppTransferRequest::ITEM_TABLE.' as items')
            ->join(VppTransferRequest::TABLE.' as reqs', 'items.transfer_request_id', '=', 'reqs.id')
            ->leftJoin('deparments', 'reqs.department_id', '=', 'deparments.id')
            ->select(
                'items.category_id',
                'items.requested_amount',
                'items.issued_amount',
                'items.status as item_status',
                'reqs.id as request_id',
                'reqs.code as request_code',
                'reqs.status as request_status',
                'reqs.department_id',
                'deparments.name as department_name',
                'deparments.shortName as department_short'
            )
            ->where('reqs.to_department_id', $storeId)
            ->whereIn('reqs.status', self::COUNTED_STATUSES)
            ->whereRaw($approvedAt.' >= ?', [$from->toDateTimeString()])
            ->whereRaw($approvedAt.' < ?', [$to->copy()->addDay()->toDateTimeString()])
            ->where('items.active', 1)
            ->where('items.status', '<>', 'rejected')
            ->orderBy('reqs.id')
            ->get();

        $categoryIds = $items->pluck('category_id')->unique()->values()->all();

        $categories = $categoryIds
            ? DB::table('vpp_categories')
                ->leftJoin('vpp_names', 'vpp_categories.vpp_names_id', '=', 'vpp_names.id')
                ->leftJoin('units', 'vpp_categories.unit_id', '=', 'units.id')
                ->tap(fn ($query) => DepartmentVpp::join($query, $storeId, 'vpp_categories.id'))
                ->select(
                    'vpp_categories.id',
                    'vpp_categories.code',
                    'vpp_names.name',
                    'units.short_name as unit_short_name',
                    DepartmentVpp::minStockColumn().' as min_stock'
                )
                ->whereIn('vpp_categories.id', $categoryIds)
                ->get()
                ->keyBy('id')
            : collect();

        // Tồn khả dụng của kho: lô còn hạn, trừ phần đang giữ cho đợt cấp phát / cách ly / hiệu chuẩn
        $stock = $categoryIds
            ? VppPicking::lots($storeId)
                ->whereIn('category_id', $categoryIds)
                ->where('suggestable', true)
                ->groupBy('category_id')
                ->map(fn ($lots) => (float) $lots->sum('available'))
            : collect();

        // Phiếu mua hàng VPP đang mở có VPP này (của kho + phòng Hành Chính lập thay kho)
        $purchasing = collect(VppWatchlist::inProgress($storeId)['cat'] ?? [])
            ->map(fn ($refs) => collect($refs)->where('type', 'estimate')->values())
            ->filter(fn ($refs) => $refs->isNotEmpty());

        $rows = $items->groupBy('category_id')->map(function ($group, $categoryId) use ($categories, $stock, $purchasing) {
            $category = $categories->get($categoryId);
            $requested = (float) $group->sum('requested_amount');
            $issued = (float) $group->whereIn('item_status', self::ISSUED_ITEM_STATUSES)->sum('issued_amount');
            $open = (float) $group->whereIn('item_status', self::OPEN_ITEM_STATUSES)->sum('requested_amount');
            $onHand = (float) ($stock[$categoryId] ?? 0);
            $minStock = (float) ($category->min_stock ?? 0);

            // Chi tiết từng phòng: số đề nghị + phần còn phải cấp + các mã phiếu
            $departments = $group->groupBy('department_id')->map(fn ($rows) => (object) [
                'id' => (int) $rows->first()->department_id,
                'name' => (string) $rows->first()->department_name,
                'short' => (string) ($rows->first()->department_short ?: $rows->first()->department_name),
                'requested' => (float) $rows->sum('requested_amount'),
                'open' => (float) $rows->whereIn('item_status', self::OPEN_ITEM_STATUSES)->sum('requested_amount'),
                'codes' => $rows->pluck('request_code')->unique()->values()->all(),
            ])->sortBy('short', SORT_NATURAL | SORT_FLAG_CASE)->values();

            return (object) [
                'category_id' => (int) $categoryId,
                'code' => (string) ($category->code ?? ''),
                'name' => (string) ($category->name ?? ''),
                'unit' => (string) ($category->unit_short_name ?? ''),
                'requested' => $requested,
                'issued' => $issued,
                'open' => $open,
                'stock' => $onHand,
                'min_stock' => $minStock,
                'buy' => max(0, $open + $minStock - $onHand),
                'departments' => $departments,
                // Phiếu mua hàng đang mở có VPP này: [['code' =>, 'status' =>], ...]
                'purchasing' => $purchasing->get((int) $categoryId, collect())->all(),
            ];
        })
            // Mã cần mua lên đầu, rồi theo tên VPP
            ->sortBy([fn ($a, $b) => ($b->buy > 0) <=> ($a->buy > 0), fn ($a, $b) => strnatcasecmp($a->name, $b->name)])
            ->values();

        return [
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'departmentCount' => $items->unique('department_id')->count(),
            'requestCount' => $items->unique('request_id')->count(),
            'buyCount' => $rows->filter(fn ($row) => $row->buy > 0)->count(),
        ];
    }
}
