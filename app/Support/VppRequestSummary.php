<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * TỔNG HỢP ĐỀ NGHỊ CẤP PHÁT VPP THEO THÁNG - tab con "Tổng hợp đề nghị" của card "Đề nghị cấp phát
 * VPP các phòng gửi đến" (Sử Dụng VPP › VPP đến HC), chỉ phòng giữ kho VPP thấy.
 *
 * Mục đích: từ đề nghị của mọi phòng trong một THÁNG CẤP PHÁT, so với tồn kho VPP để ra số cần mua.
 *
 * Tháng cấp phát suy từ ngày GỬI (vpp_transfer_requests.sent_at, ghi ở VppTransferSignFlow::start):
 * các phòng gửi đề nghị ngày 20 - 25 tháng trước (VppStore::SEND_FROM_DAY) để HC cấp phát tháng sau,
 * nên tháng M = phiếu gửi từ 00:00 ngày 20 tháng M-1 tới trước 00:00 ngày 20 tháng M (gửi đột xuất
 * ngày 1 - 19 tháng M cũng tính vào tháng M).
 *
 * Phiếu tính: đã gửi và chưa bị từ chối / huỷ (Chờ ký, Chờ cấp phát, Cấp một phần, Đã cấp đủ).
 * Mục bị từ chối khi ký (duyệt một phần) không tính.
 *  - Đề nghị     = requested_amount.
 *  - Đã cấp      = issued_amount của mục đã cấp (Chờ nhận / Đã nhận). Phòng từ chối nhận thì hàng
 *                  về lại kho - không tính đã cấp, cũng không còn phải cấp.
 *  - Còn phải cấp = mục chưa cấp (Chờ ký / Chờ cấp phát).
 *  - Tồn khả dụng = tồn các lô còn hạn của kho VPP trừ phần đang giữ (VppPicking::lots, available).
 *  - Cần mua     = max(0, Còn phải cấp + Tồn tối thiểu của kho - Tồn khả dụng).
 */
class VppRequestSummary
{
    /** Tham số tháng trên URL (?vsum_month=YYYY-MM). */
    public const MONTH_PARAM = 'vsum_month';

    /** Tham số giữ tab con trên URL (?vsub_recv=summary). */
    public const SUB_VALUE = 'summary';

    private const COUNTED_STATUSES = ['pending_sign', 'pending', 'partial', 'completed'];

    private const ISSUED_ITEM_STATUSES = ['issued', 'received'];

    private const OPEN_ITEM_STATUSES = ['draft', 'pending'];

    /** Tháng mặc định: từ ngày 20 (đang / đã qua kỳ gửi) là tháng sau, trước đó là tháng này. */
    public static function defaultMonth(): Carbon
    {
        $today = now();

        return $today->day >= VppStore::SEND_FROM_DAY
            ? $today->copy()->startOfMonth()->addMonthNoOverflow()
            : $today->copy()->startOfMonth();
    }

    /** Tháng đang xem từ ?vsum_month=YYYY-MM, sai định dạng thì lấy tháng mặc định. */
    public static function monthOf(?string $value): Carbon
    {
        if ($value && preg_match('/^(\d{4})-(\d{2})$/', $value, $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12) {
            return Carbon::create((int) $m[1], (int) $m[2], 1)->startOfDay();
        }

        return self::defaultMonth();
    }

    /** Khoảng ngày gửi của tháng cấp phát: [từ, tới) - tới là 00:00 ngày 20 tháng đó. */
    public static function sendRange(Carbon $month): array
    {
        $to = $month->copy()->startOfMonth()->day(VppStore::SEND_FROM_DAY)->startOfDay();

        return [$to->copy()->subMonthNoOverflow(), $to];
    }

    /**
     * Dữ liệu tổng hợp của kho VPP $storeId trong tháng $month.
     *
     * @return array{month: Carbon, from: Carbon, to: Carbon, rows: \Illuminate\Support\Collection,
     *               departmentCount: int, requestCount: int, buyCount: int}
     */
    public static function build(int $storeId, Carbon $month): array
    {
        [$from, $to] = self::sendRange($month);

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
            ->where('reqs.sent_at', '>=', $from)
            ->where('reqs.sent_at', '<', $to)
            ->where('items.active', 1)
            ->where('items.status', '<>', 'rejected')
            ->orderBy('reqs.sent_at')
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

        $rows = $items->groupBy('category_id')->map(function ($group, $categoryId) use ($categories, $stock) {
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
                'signing' => $rows->contains('request_status', 'pending_sign'),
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
            ];
        })
            // Mã cần mua lên đầu, rồi theo tên VPP
            ->sortBy([fn ($a, $b) => ($b->buy > 0) <=> ($a->buy > 0), fn ($a, $b) => strnatcasecmp($a->name, $b->name)])
            ->values();

        return [
            'month' => $month,
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'departmentCount' => $items->unique('department_id')->count(),
            'requestCount' => $items->unique('request_id')->count(),
            'buyCount' => $rows->filter(fn ($row) => $row->buy > 0)->count(),
        ];
    }
}
