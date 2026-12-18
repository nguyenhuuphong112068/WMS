<?php

namespace App\Http\Controllers\Pages\Statistic;

use App\Http\Controllers\Controller;
use App\Support\StatisticPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * THỐNG KÊ - THỐNG KÊ VPP
 *
 * Trong một khoảng thời gian (mặc định tháng hiện tại), mỗi BỘ PHẬN đã đề nghị / sử dụng những
 * VPP nào, bao nhiêu. Hai tab:
 *
 *  - Đề nghị liên phòng ban: các dòng vpp_transfer_items của phiếu bộ phận đã gửi đi (VPP đến
 *    HC-Kho VPP + Phòng ban khác): bảng ma trận VPP x bộ phận đề nghị, mỗi ô có SL đề nghị +
 *    SL đã nhận, cột cuối là tổng theo mặt hàng. Ngày tính kỳ = ngày gửi phiếu (sent_at; phiếu
 *    cũ chưa có thì lấy ngày lập). Phiếu chưa tới phòng nhận (Lưu tạm / Chờ ký / Đã huỷ) không tính.
 *  - Sử dụng: các dòng vpp_exports type = export (ghi sổ ở tab Sử Dụng VPP, trừ tồn ngay),
 *    bảng ma trận VPP x bộ phận, mỗi ô là SL sử dụng, cột cuối là tổng theo mặt hàng.
 *
 * Chỉ đọc. Phạm vi là các bộ phận cùng công ty với phòng đang chọn ở topNAV; ô Bộ phận để lọc
 * một bộ phận, để trống là tất cả.
 */
class VppStatisticController extends Controller
{
    private const PERMISSION = 'export_vpp_view';

    public const TABS = ['transfer', 'usage'];

    /** Phiếu liên phòng ban chưa tới phòng nhận - không tính vào thống kê đề nghị. */
    private const UNSENT_STATUSES = ['draft', 'pending_sign', 'canceled'];

    public function index(Request $request)
    {
        abort_unless(user_can(self::PERMISSION), 403);

        $period = StatisticPeriod::fromRequest($request);
        $departments = $this->companyDepartments();
        $departmentFilter = (string) $request->query('department', '');
        if (! ctype_digit($departmentFilter) || ! $departments->contains('id', (int) $departmentFilter)) {
            $departmentFilter = '';
        }
        $departmentIds = $departmentFilter !== '' ? [(int) $departmentFilter] : $departments->pluck('id')->all();

        $transferRows = $this->transferRows($period, $departmentIds);
        $usageRows = $this->usageRows($period, $departmentIds);

        session()->put(['title' => 'THỐNG KÊ - THỐNG KÊ VPP']);

        return view('pages.statistic.Vpp.list', [
            'period' => $period,
            'presets' => StatisticPeriod::presets(),
            'departments' => $departments->where('isActive', 1)->values(),
            'departmentFilter' => $departmentFilter,
            'transfer' => $this->transferMatrix($transferRows),
            'usage' => $this->usageMatrix($usageRows),
        ]);
    }

    /* ==========================================================
     |  SỐ LIỆU
     ========================================================== */

    /** Từng dòng VPP trong các phiếu đề nghị liên phòng ban đã gửi trong kỳ. */
    private function transferRows(array $period, array $departmentIds)
    {
        return DB::table('vpp_transfer_items')
            ->join('vpp_transfer_requests', 'vpp_transfer_requests.id', '=', 'vpp_transfer_items.transfer_request_id')
            ->leftJoin('vpp_categories', 'vpp_categories.id', '=', 'vpp_transfer_items.category_id')
            ->leftJoin('vpp_names', 'vpp_names.id', '=', 'vpp_categories.vpp_names_id')
            ->leftJoin('units', 'units.id', '=', 'vpp_categories.unit_id')
            ->select(
                'vpp_transfer_items.category_id',
                'vpp_transfer_items.requested_amount',
                'vpp_transfer_items.requested_unit',
                'vpp_transfer_items.issued_amount',
                'vpp_transfer_items.status',
                'vpp_transfer_requests.department_id',
                'vpp_categories.code as category_code',
                'vpp_names.name as vpp_name',
                'units.short_name as unit_short_name',
                'units.name as unit_name'
            )
            ->where('vpp_transfer_items.active', 1)
            ->whereIn('vpp_transfer_requests.department_id', $departmentIds)
            ->whereNotIn('vpp_transfer_requests.status', self::UNSENT_STATUSES)
            ->whereBetween(DB::raw('COALESCE(vpp_transfer_requests.sent_at, vpp_transfer_requests.created_at)'), StatisticPeriod::bounds($period))
            ->get()
            ->map(function ($row) {
                $row->unit = $row->requested_unit ?: ($row->unit_short_name ?: $row->unit_name);

                return $row;
            });
    }

    /** Từng lần ghi sổ Sử dụng VPP trong kỳ. */
    private function usageRows(array $period, array $departmentIds)
    {
        return DB::table('vpp_exports')
            ->join('vpp_imports', 'vpp_imports.id', '=', 'vpp_exports.import_id')
            ->leftJoin('vpp_categories', 'vpp_categories.id', '=', 'vpp_imports.category_id')
            ->leftJoin('vpp_names', 'vpp_names.id', '=', 'vpp_categories.vpp_names_id')
            ->leftJoin('units', 'units.id', '=', 'vpp_categories.unit_id')
            ->select(
                'vpp_exports.amount',
                'vpp_exports.department_id',
                'vpp_imports.category_id',
                'vpp_categories.code as category_code',
                'vpp_names.name as vpp_name',
                'units.short_name as unit_short_name',
                'units.name as unit_name'
            )
            ->whereIn('vpp_exports.department_id', $departmentIds)
            ->where('vpp_exports.type', 'export')
            ->where('vpp_exports.status_id', 1)
            ->whereBetween('vpp_exports.created_at', StatisticPeriod::bounds($period))
            ->get()
            ->map(function ($row) {
                $row->unit = $row->unit_short_name ?: $row->unit_name;

                return $row;
            });
    }

    /**
     * Ma trận đề nghị: mỗi dòng một VPP (+ đơn vị đề nghị), mỗi bộ phận đề nghị một cụm cột
     * SL đề nghị / SL đã nhận, cột cuối là tổng của mặt hàng.
     */
    private function transferMatrix($rows): array
    {
        return $this->matrix($rows, fn ($row) => [
            'requested' => (float) $row->requested_amount,
            'received' => $row->status === 'received' ? (float) $row->issued_amount : 0.0,
        ]);
    }

    /** Ma trận sử dụng: mỗi dòng một VPP, mỗi bộ phận một cột SL sử dụng, cột cuối là tổng. */
    private function usageMatrix($rows): array
    {
        return $this->matrix($rows, fn ($row) => ['amount' => (float) $row->amount]);
    }

    /**
     * Khung ma trận chung: dòng = VPP (mã danh mục + đơn vị, khác đơn vị không cộng được),
     * cột = bộ phận có số liệu trong kỳ (xếp theo tên viết tắt). $values trả về các số của một dòng
     * dữ liệu, được cộng vào ô (bộ phận, VPP) và ô tổng của VPP. VPP xếp theo tên.
     */
    private function matrix($rows, callable $values): array
    {
        $departments = DB::table('deparments')
            ->whereIn('id', $rows->pluck('department_id')->unique())
            ->orderBy('shortName')
            ->get(['id', 'name', 'shortName'])
            ->keyBy('id')
            ->all();
        $items = [];

        foreach ($rows as $row) {
            $item = &$items[$row->category_id.'|'.$row->unit];
            $item ??= ['name' => $row->vpp_name ?: 'NA', 'code' => $row->category_code, 'unit' => $row->unit, 'cells' => [], 'total' => []];

            foreach ($values($row) as $key => $value) {
                $item['cells'][$row->department_id][$key] = ($item['cells'][$row->department_id][$key] ?? 0) + $value;
                $item['total'][$key] = ($item['total'][$key] ?? 0) + $value;
            }

            unset($item);
        }

        uasort($items, fn ($a, $b) => strcmp($a['name'], $b['name']) ?: strcmp((string) $a['code'], (string) $b['code']));

        return ['departments' => $departments, 'items' => array_values($items)];
    }

    /** Các bộ phận cùng công ty với phòng đang chọn ở topNAV. */
    private function companyDepartments()
    {
        $selectedId = (int) (session('user')['selected_department_id'] ?? 0);
        $companyId = DB::table('deparments')->where('id', $selectedId)->value('company_id');

        return DB::table('deparments')
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->orderBy('name')
            ->get(['id', 'name', 'shortName', 'isActive']);
    }
}
