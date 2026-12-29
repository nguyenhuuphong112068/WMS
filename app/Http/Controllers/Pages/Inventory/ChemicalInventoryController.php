<?php

namespace App\Http\Controllers\Pages\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pages\AuditTrail\AuditTrialController;
use App\Support\DepartmentChemical;
use App\Support\InventoryChart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * TỒN - TỒN KHO HOÁ CHẤT
 *
 * Tồn kho được TÍNH RA từ các bảng nghiệp vụ đã có, không lưu thành một bảng tồn
 * riêng (tránh số liệu lệch nhau):
 *
 *      Tồn của một mã xuất nhập = imports.amount
 *                           + SUM(inventory_balancings.balancing_amount)
 *                           - SUM(exports.amount)
 *
 * LỌC THEO KỲ: chỉ hiện mã xuất nhập CÓ PHÁT SINH hoặc CÒN TỒN trong kỳ - còn tồn cuối
 * kỳ, hoặc có sử dụng, hoặc có loại bỏ (xem movedInPeriod). Mã đã hết sạch từ kỳ trước,
 * trong kỳ không động tới thì không hiện.
 *
 * KỲ BÁO CÁO: màn hình xét một khoảng "từ ngày - đến ngày" (mặc định là trọn tháng
 * hiện tại), tách công thức trên thành các chỉ số theo mốc thời gian:
 *
 *      Tồn đầu kỳ      = phát sinh TRƯỚC ngày bắt đầu kỳ
 *      Nhập trong kỳ   = imports.imported_date nằm trong kỳ
 *      Cân đối trong kỳ = inventory_balancings.balancing_at nằm trong kỳ
 *      Sử dụng / Huỷ trong kỳ = exports.exported_date nằm trong kỳ, tách theo type
 *      Tồn cuối kỳ     = đầu kỳ + nhập + cân đối - sử dụng - huỷ
 *
 * Lô nhập sau ngày cuối kỳ không hiện trên bảng vì trong kỳ đó chưa tồn tại. Mọi số
 * luỹ kế khác (trạng thái tồn, hạn dùng) cũng tính đến hết ngày cuối kỳ để cả màn
 * hình cùng nói về một thời điểm.
 *
 * Riêng phần phục vụ nút CÂN ĐỐI (*_all) thì KHÔNG cắt theo kỳ - cân đối ghi vào dữ
 * liệu hiện tại nên hạn mức 5% và tồn đối chiếu phải là số của hôm nay.
 *
 * Quy ước tính:
 * - Chỉ tính phiếu nhập còn hiệu lực (imports.status_id = 1). Phiếu nhập đã khoá
 *   coi như không nằm trong kho.
 * - Chỉ trừ phiếu sử dụng còn hiệu lực (exports.status_id = 1), đúng như cách
 *   ChemicalExportController kiểm tra tồn khi ghi phiếu.
 * - Cả 'export' (sử dụng) và 'cancel' (huỷ bỏ) đều trừ tồn, nhưng tách thành hai
 *   cột để thấy phần hao hụt do huỷ.
 * - Số lượng theo đơn vị phòng đã khai cho hoá chất đó (chemical_department_categories.unit_id).
 *
 * Màn hình chỉ đọc phần tồn, riêng CÂN ĐỐI là hành động ghi dữ liệu: phiếu sử dụng
 * được xuất vượt tồn tối đa 5% nên tồn có thể âm ("Âm kho"), nút Cân Đối ghi thêm
 * một dòng inventory_balancings để đưa số lượng nhập về đúng thực tế.
 *
 * Dữ liệu trả về 2 mức:
 * - $datas     : tồn theo TỪNG MÃ XUẤT NHẬP (imports.code) - yêu cầu chính.
 * - $summaries : cộng dồn theo từng hoá chất trong danh mục, để xem tổng còn bao nhiêu.
 */
class ChemicalInventoryController extends Controller
{
    use \App\Http\Controllers\Concerns\ImportExportStockReport;

    /** Hạn dùng còn dưới ngần này ngày là "Sắp hết hạn". */
    private const NEAR_EXPIRY_DAYS = 30;

    /** Hạn áp dụng rơi vào trong ngần này tháng thì vào tab "Cận Hạn Dùng". */
    private const EXPIRING_SOON_MONTHS = 6;

    /**
     * Mốc lọc nhanh trong tab "Cận Hạn Dùng": hạn áp dụng <= hôm nay + mốc (kể cả đã
     * quá hạn). Ngày chặn tính ở server để khớp days_to_effective_expiry.
     */
    private const EXPIRING_FILTERS = [
        '3m' => ['label' => '≤ 3 tháng', 'months' => 3],
        '1m' => ['label' => '≤ 1 tháng', 'months' => 1],
        '2w' => ['label' => '≤ 2 tuần', 'days' => 14],
        '1w' => ['label' => '≤ 1 tuần', 'days' => 7],
    ];

    /** Tồn còn dưới ngần này so với lượng nhập ban đầu là "Sắp hết". */
    private const LOW_STOCK_RATIO = 0.2;

    /** Sai số cho phép khi so tồn với 0 (cột decimal 15,4). */
    /** Loại lưu trữ của định khu mà màn hình này quan tâm - xem locations.item_type. */
    private const LOCATION_TYPE = 'chemical';

    /**
     * Định khu nhanh (khối "Chưa xếp vị trí") không xếp lô đã nhập kho vào các phân loại này:
     * Biệt Trữ dành cho lô chờ kiểm tra, Cách ly / Loại bỏ do luồng Cách ly - Loại bỏ - Huỷ quản lý.
     */
    public const ASSIGN_EXCEPT_ZONES = ['quarantine', 'pending', 'rejected'];

    /** Số mã xuất nhập tối đa của một lượt Định khu nhanh. */
    public const ASSIGN_MAX = 200;

    private const EPSILON = 0.00005;

    /**
     * Tổng số đã cân đối của một mã xuất nhập không được vượt quá ngần này so với
     * SỐ LƯỢNG NHẬP ban đầu (5%), tính theo trị tuyệt đối và cộng dồn mọi lần
     * cân đối - chặn luỹ kế chứ không chặn từng lần, nếu không sẽ lách được
     * bằng cách cân đối nhiều lần nhỏ.
     */
    private const BALANCING_MAX_RATIO = 0.05;

    /** Tên hiển thị của từng trạng thái tồn, dùng chung cho bảng và bộ lọc. */
    public const STATES = [
        'in' => 'Còn hàng',
        'low' => 'Sắp hết',
        'near' => 'Sắp hết hạn',
        'expired' => 'Hết hạn',
        'out' => 'Hết hàng',
        'over' => 'Âm kho',
    ];

    public function index(Request $request)
    {
        $departmentId = $this->departmentId();

        $period = $this->period($request);

        /*
        | Các bảng tồn KHÔNG render ở server nữa: trang chỉ trả khung, số liệu lấy qua
        | data() rồi DataTables tự dựng dòng (deferRender) - render sẵn 1.000+ mã cho
        | 4 tab làm trang nặng tới ~20 MB HTML.
        |
        | Riêng khi form Cân Đối / Hạn Nội Bộ lỗi validate thì vẫn tính tồn tại đây để
        | modal mở lại có sẵn số của dòng cũ (chỉ xảy ra ở lượt redirect đó).
        */
        $errors = session('errors');
        $reopenModal = $errors
            && ($errors->getBag('balancingErrors')->any() || $errors->getBag('internalExpiryErrors')->any());

        session()->put(['title' => 'TỒN - TỒN KHO HOÁ CHẤT']);

        return view('pages.inventory.ChemicalInventory.list', [
            'datas' => $reopenModal ? $this->stockByCode($departmentId, $period['from'], $period['to']) : collect(),
            'earliestImport' => $this->earliestImport($departmentId),
            'balancings' => $this->balancingHistory($departmentId),
            'states' => self::STATES,
            'period' => $period,
            'nearExpiryDays' => self::NEAR_EXPIRY_DAYS,
            'expiringSoonMonths' => self::EXPIRING_SOON_MONTHS,
            'expiringFilters' => $this->expiringFilters(),
            'vsFilter' => in_array($request->input('vs'), ['yes', 'no'], true) ? $request->input('vs') : 'all',
            'lowStockPercent' => (int) round(self::LOW_STOCK_RATIO * 100),
            'balancingMaxPercent' => (int) round(self::BALANCING_MAX_RATIO * 100),
            // Nút [Cách ly] ở tab Theo mã xuất nhập / Cận hạn dùng: định khu Cách Ly Chờ Quyết Định của phòng
            'quarantinePendingLocations' => \App\Http\Controllers\Pages\Export\ChemicalQuarantineController::zoneLocations(
                $departmentId,
                \App\Http\Controllers\Pages\Export\ChemicalQuarantineController::PENDING_ZONE
            ),
            // Cách ly xong quay lại đúng tab vừa bấm; ?tab=threshold từ link cũ "Ngưỡng Tồn Trữ PL IV"
            'activeTab' => array_key_exists((string) $request->input('tab', session('activeTab')), \App\Support\PageTabs::PAGES['inventory_chemical']['tabs'])
                ? (string) $request->input('tab', session('activeTab'))
                : null,
        ]);
    }

    /** Khai báo riêng của Báo cáo nhập xuất tồn - xem Concerns\ImportExportStockReport. */
    private function reportConfig(): array
    {
        return [
            'module' => 'chemical',
            'noun' => 'hoá chất',
            'name' => 'chem_name',
            'count_by' => 'name',
        ];
    }

    /** Mốc lọc của tab "Cận Hạn Dùng" kèm ngày chặn (Y-m-d) tính từ hôm nay. */
    private function expiringFilters(): array
    {
        $today = now()->startOfDay();

        return collect(self::EXPIRING_FILTERS)
            ->map(fn ($filter) => [
                'label' => $filter['label'],
                'until' => isset($filter['months'])
                    ? $today->copy()->addMonthsNoOverflow($filter['months'])->format('Y-m-d')
                    : $today->copy()->addDays($filter['days'])->format('Y-m-d'),
            ])
            ->all();
    }

    /**
     * JSON cho toàn bộ các tab của màn hình tồn, theo đúng kỳ báo cáo đang xem.
     *
     * Một lần gọi trả đủ dòng theo mã xuất nhập + dòng cộng dồn theo hoá chất; các tab
     * Theo định khu / Hạn dùng / Chưa có hạn nội bộ chỉ là tập con của các dòng đó nên
     * trình duyệt tự lọc, không gọi thêm. Chỉ gửi các trường bảng thực sự hiển thị.
     */
    public function data(Request $request)
    {
        $departmentId = $this->departmentId();
        $period = $this->period($request);

        $datas = $this->stockByCode($departmentId, $period['from'], $period['to']);

        // Nhóm NĐ 24/2026 suy tự động theo mã danh mục (thay cột classification đã bỏ)
        $codes = \App\Support\ChemicalClassification::codesByCategory();
        $files = $this->attachmentsFor($datas->pluck('id'));

        $classOf = fn ($categoryId) => $codes[$categoryId] ?? [];

        // TẠM THỜI: mã hoá chất + mã xuất nhập bên CMS 3.0 để đối chiếu (App\Support\AccessLegacyCode)
        $accessCodes = \App\Support\AccessLegacyCode::byChemicalCategory();
        $access = fn ($row) => implode(' · ', array_filter([
            implode(', ', $accessCodes[$row->category_id] ?? []),
            ($lot = \App\Support\AccessLegacyCode::chemicalLot($row->note)) ? 'XN '.$lot : null,
        ]));

        // Khoá "cùng chất": sơ đồ Theo định khu không xét tương kỵ giữa hai mã chỉ khác nguồn
        $substances = \App\Support\ChemicalCompatibility::substanceKeys($datas->pluck('category_id')->all());

        return response()->json([
            'rows' => $datas->map(fn ($row) => $this->rowPayload($row, $classOf($row->category_id), $files->get($row->id))
                + ['access' => $access($row), 'substance' => $substances[$row->category_id] ?? null])
                ->values(),
            'summaries' => $this->stockByChemical($datas)
                ->map(fn ($sum) => $this->summaryPayload($sum, $classOf($sum->category_id))
                    + ['access' => implode(', ', $accessCodes[$sum->category_id] ?? [])])
                ->values(),
            // Cộng dồn tách theo cờ Hoá chất VS cho bộ lọc VS: một hoá chất có cả mã VS lẫn
            // không VS thì ra hai dòng, mỗi dòng chỉ cộng đúng phần mã của nó
            'summaries_vs' => $datas
                ->groupBy(fn ($row) => (int) $row->is_microbiological_chemicals)
                ->flatMap(fn ($rows, $vs) => $this->stockByChemical($rows)->map(function ($sum) use ($vs) {
                    $sum->vs = (int) $vs;

                    return $sum;
                }))
                ->map(fn ($sum) => $this->summaryPayload($sum, $classOf($sum->category_id))
                    + ['access' => implode(', ', $accessCodes[$sum->category_id] ?? [])])
                ->values(),
        ]);
    }

    /** JSON 5 cấp định khu cho bộ lọc tab Theo định khu - chỉ tải khi mở tab đó. */
    public function zones()
    {
        return response()->json($this->zoneOptions($this->departmentId()));
    }

    /** Một dòng tồn theo mã xuất nhập, gọn lại đúng các trường các bảng dùng. */
    private function rowPayload($row, array $classification, $files): array
    {
        return [
            'id' => (int) $row->id,
            'code' => $row->code,
            'category_id' => (int) $row->category_id,
            'category_code' => $row->category_code,
            'category_type' => $row->category_type,
            // Nhóm cảnh báo GHS - sơ đồ Theo định khu tự đối chiếu tương kỵ giữa các lô cùng tầng
            'sw' => \App\Support\ChemicalCompatibility::comparableCodes(
                \App\Support\ChemicalCompatibility::decode($row->safety_warning ?? null)
            ),
            'chem_name' => $row->chem_name,
            // Hoá chất VS (vi sinh) - cờ của phiếu nhập, dùng cho bộ lọc VS
            'vs' => (int) $row->is_microbiological_chemicals,
            'batch_no' => $row->batch_no,
            'supplier_name' => $row->supplier_name,
            'unit' => $row->unit_short_name ?: $row->unit_name,
            'cls' => implode(',', $classification),
            'special' => \App\Support\ChemicalClassification::isSpecialControl($classification),

            // Định khu thực tế của lô: mã + phân loại để tô màu, 5 cấp id để lọc dây chuyền
            'location_id' => $row->location_id ? (int) $row->location_id : null,
            'location_code' => $row->location_code,
            'location_zone_type' => $row->location_zone_type,
            'location_order' => $row->location_code
                ? $row->warehouse_name.'/'.$row->shelf_name.'/'.$row->column_name.'/'.$row->tier_name.'/'.$row->location_code
                : 'zzz',
            'warehouse_id' => $row->warehouse_id ? (int) $row->warehouse_id : null,
            'shelf_id' => $row->shelf_id ? (int) $row->shelf_id : null,
            'column_id' => $row->column_id ? (int) $row->column_id : null,
            'tier_id' => $row->tier_id ? (int) $row->tier_id : null,
            // Tên 4 cấp: sơ đồ thẻ vá lại nhánh của vị trí đã ngừng hoạt động mà còn hàng
            'warehouse_name' => $row->warehouse_name,
            'shelf_name' => $row->shelf_name,
            'column_name' => $row->column_name,
            'tier_name' => $row->tier_name,

            // Chỉ số của kỳ
            'opening' => $row->opening,
            'period_imported' => $row->period_imported,
            'imported_date' => $row->imported_date ? substr((string) $row->imported_date, 0, 10) : null,
            'period_balanced' => $row->period_balanced,
            'period_balancing_times' => $row->period_balancing_times,
            'period_used' => $row->period_used,
            'period_export_times' => $row->period_export_times,
            'period_cancelled' => $row->period_cancelled,
            'gap' => $row->gap,
            'remaining' => $row->remaining,
            'used_percent' => $row->used_percent,
            'used_total' => $row->used + $row->cancelled,
            'state' => $row->state,

            'batch_remaining' => $row->batch_remaining,
            'batch_codes' => $row->batch_codes,
            'category_remaining' => $row->category_remaining,
            'category_batches' => $row->category_batches,
            'category_codes' => $row->category_codes,

            // Hạn dùng
            'expired_date' => $row->expired_date,
            'days_to_expiry' => $row->days_to_expiry,
            'internal_expired_date' => $row->internal_expired_date,
            'shelf_life_months' => $row->shelf_life_months,
            'effective_expired_date' => $row->effective_expired_date,
            'days_to_effective_expiry' => $row->days_to_effective_expiry,
            'is_expiring_soon' => (bool) $row->is_expiring_soon,

            // Nút Cân Đối ghi vào dữ liệu hiện tại nên dùng số KHÔNG cắt theo kỳ
            'imported' => $row->imported,
            'balanced_all' => $row->balanced_all,
            'gap_all' => $row->gap_all,
            'balancing_limit' => $row->balancing_limit,
            'balancing_min_input' => $row->balancing_min_input,
            'balancing_max_input' => $row->balancing_max_input,
            'balancing_times' => $row->balancing_times,

            // File đính kèm của phiếu nhập; URL tải do JS ghép theo id
            'files' => collect($files ?? [])->map(fn ($file) => [
                'id' => (int) $file->id,
                'file_name' => $file->file_name,
                'created_by' => $file->created_by ?: '—',
                'created_at' => $file->created_at
                    ? \Carbon\Carbon::parse($file->created_at)->format('d/m/Y H:i')
                    : '—',
                'is_active' => ! isset($file->is_active) || $file->is_active ? 1 : 0,
            ])->values(),
        ];
    }

    /** Một dòng cộng dồn theo hoá chất, kèm nhóm phân loại cho bộ lọc Phụ lục. */
    private function summaryPayload($sum, array $classification): array
    {
        return [
            'category_id' => $sum->category_id,
            'category_code' => $sum->category_code,
            'chem_name' => $sum->chem_name,
            'unit' => $sum->unit,
            'opening' => $sum->opening,
            'period_imported' => $sum->period_imported,
            'period_balanced' => $sum->period_balanced,
            'period_used' => $sum->period_used,
            'period_cancelled' => $sum->period_cancelled,
            'closing' => $sum->closing,
            'code_count' => $sum->code_count,
            'in_stock_count' => $sum->in_stock_count,
            'nearest_expiry' => $sum->nearest_expiry,
            'cls' => implode(',', $classification),
            'special' => \App\Support\ChemicalClassification::isSpecialControl($classification),
            'vs' => (int) ($sum->vs ?? 0),
        ];
    }

    /**
     * Ngày nhập xa nhất của phòng - mốc "Toàn bộ" của kỳ báo cáo. Truy vấn riêng một
     * MIN() thay vì tính cả bảng tồn chỉ để lấy một ngày.
     */
    private function earliestImport(int $departmentId): ?string
    {
        $date = DB::table('chemical_imports')
            ->where('department_id', $departmentId)
            ->where('status_id', 1)
            ->where('is_checked', 1)
            ->min('imported_date');

        return $date ? substr((string) $date, 0, 10) : null;
    }

    /**
     * KỲ BÁO CÁO - khoảng "từ ngày - đến ngày" mà cả màn hình tồn đang xét.
     *
     * Mặc định là TRỌN THÁNG HIỆN TẠI (ngày 1 đến ngày cuối tháng). Ngày cuối tháng
     * còn ở tương lai thì cũng chưa có phát sinh nào, nên "Tồn cuối kỳ" vẫn đúng bằng
     * tồn thực tế đang có trong kho.
     *
     * Ngày gửi lên không đọc được thì bỏ qua và lấy mặc định; chọn ngược ngày
     * (từ > đến) thì đảo lại cho đúng thứ tự thay vì báo lỗi.
     */
    private function period(Request $request): array
    {
        $parse = function ($value) {
            if (! is_string($value) || trim($value) === '') {
                return null;
            }

            try {
                return \Carbon\Carbon::parse($value)->startOfDay();
            } catch (\Throwable $e) {
                return null;
            }
        };

        $today = now()->startOfDay();

        $from = $parse($request->query('from_date')) ?: $today->copy()->startOfMonth();
        $to = $parse($request->query('to_date')) ?: $today->copy()->endOfMonth();

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'days' => (int) $from->diffInDays($to) + 1,
            // Kỳ còn bao hôm nay: chưa có phát sinh nào sau đó nên tồn cuối kỳ = tồn hiện tại
            'is_current' => $to->gte($today),
        ];
    }

    /**
     * CÂN ĐỐI SỐ LƯỢNG NHẬP - ghi thêm một dòng inventory_balancings.
     *
     * balancing_amount là SỐ ĐIỀU CHỈNH (dương = nhập thiếu nên cộng thêm, âm = nhập
     * dư nên trừ bớt), không phải số lượng nhập mới. Các lần cân đối cộng dồn; ghi sai
     * thì cân đối ngược lại chứ không sửa bản ghi cũ, để giữ vết cho Audit Trail.
     */
    public function balancing(Request $request)
    {
        $departmentId = $this->departmentId();

        $import = DB::table('chemical_imports')
            ->where('id', $request->import_id)
            ->where('department_id', $departmentId)
            ->where('status_id', 1)
            ->first();

        if (! $import) {
            return redirect()->back()->with('error', 'Không tìm thấy mã xuất nhập cần cân đối!');
        }

        // Lô nhận lẻ từ phòng ban khác: phòng gửi đã cân chia sẵn nên số lượng là con số
        // đã chốt, không còn hao hụt cân đong để cân đối. Lệch thì phải từ chối nhận từ đầu.
        if ($import->is_partial_lot) {
            return redirect()->back()->with(
                'error',
                'Mã '.$import->code.' là lô nhận lẻ từ phòng ban khác nên không cân đối được. '
                .'Số lượng do phòng gửi cân chia, lệch thì phải làm việc lại với phòng gửi.'
            );
        }

        $validator = Validator::make($request->all(), [
            'import_id' => ['required', 'exists:chemical_imports,id'],
            'balancing_amount' => ['required', 'numeric', 'not_in:0'],
            'balancing_at' => ['required', 'date'],
        ], [
            'import_id.required' => 'Vui lòng chọn mã xuất nhập cần cân đối.',
            'import_id.exists' => 'Mã xuất nhập cần cân đối không tồn tại.',
            'balancing_amount.required' => 'Vui lòng nhập số lượng cân đối.',
            'balancing_amount.numeric' => 'Số lượng cân đối phải là số.',
            'balancing_amount.not_in' => 'Số lượng cân đối phải khác 0.',
            'balancing_at.required' => 'Vui lòng chọn thời điểm cân đối.',
            'balancing_at.date' => 'Thời điểm cân đối không hợp lệ.',
        ]);

        // Cân đối là để đưa tồn về đúng thực tế, không được làm tồn âm thêm
        $gap = $this->gapOf($import);

        // Tổng đã cân đối trước đó và hạn mức 5% tính trên số lượng nhập ban đầu
        $balanced = $this->balancedOf($import);
        $limit = max(1, abs((float) $import->amount) * self::BALANCING_MAX_RATIO);

        $validator->after(function ($validator) use ($request, $gap, $balanced, $limit) {
            if (! is_numeric($request->balancing_amount)) {
                return;
            }

            $amount = (float) $request->balancing_amount;

            // not_in:0 chỉ chặn đúng chuỗi "0", còn "0.0" hay "-0" thì lọt
            if (abs($amount) < self::EPSILON) {
                $validator->errors()->add('balancing_amount', 'Số lượng cân đối phải khác 0.');

                return;
            }

            // Chặn luỹ kế: tổng các lần cân đối của mã xuất nhập không vượt 5% lượng nhập
            if (abs($balanced + $amount) > $limit + self::EPSILON) {
                $validator->errors()->add(
                    'balancing_amount',
                    'Chỉ được cân đối tối đa '.(int) round(self::BALANCING_MAX_RATIO * 100).'% số lượng nhập, tức ±'
                    .$this->number($limit).'. Mã xuất nhập này đã cân đối '.$this->number($balanced)
                    .', lần này chỉ được nhập trong khoảng từ '.$this->number(-$limit - $balanced)
                    .' đến '.$this->number($limit - $balanced).'.'
                );

                return;
            }

            if ($gap + $amount < -self::EPSILON) {
                $validator->errors()->add(
                    'balancing_amount',
                    'Tồn hiện tại là '.$this->number($gap).', cân đối xong tồn không được âm. Vui lòng nhập từ '
                    .$this->number(-$gap).' trở lên.'
                );
            }
        });

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator, 'balancingErrors')->withInput();
        }

        $amount = (float) $request->balancing_amount;

        $id = DB::table('chemical_balancings')->insertGetId([
            'code' => $import->code,
            'import_id' => (int) $import->id,
            'department_id' => $departmentId,
            'balancing_amount' => $amount,
            'balancing_by' => $this->actor(),
            // Ô datetime-local gửi lên dạng "Y-m-dTH:i", đưa về đúng định dạng của MySQL
            'balancing_at' => \Carbon\Carbon::parse($request->balancing_at)->format('Y-m-d H:i:s'),
            'status_id' => 1,
            'created_by' => $this->actor(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditTrialController::log(
            'Cân đối',
            'chemical_balancings',
            $id,
            'Tồn: '.$this->number($gap),
            'Cân đối '.($amount > 0 ? '+' : '').$this->number($amount).' -> tồn: '.$this->number($gap + $amount)
        );

        return redirect()->back()->with(
            'success',
            'Đã cân đối mã xuất nhập '.$import->code.' ('.($amount > 0 ? '+' : '').$this->number($amount).'), tồn còn lại '.$this->number($gap + $amount).'.'
        );
    }

    /**
     * XÁC ĐỊNH HẠN DÙNG NỘI BỘ - ghi imports.internal_expired_date.
     *
     * Hạn dùng nội bộ = ngày xác định + chemical_categories.shelf_life_months (tháng).
     * Nếu kết quả vượt quá hạn dùng của nhà sản xuất (imports.expired_date) thì lấy
     * chính imports.expired_date - hạn nội bộ không bao giờ dài hơn hạn ghi trên bao bì.
     *
     * Chỉ áp dụng cho hoá chất có shelf_life_months > 0. Xác định lại được nhiều lần,
     * mỗi lần đều ghi Audit Trail kèm ngày xác định và giá trị cũ.
     */
    public function internalExpiry(Request $request)
    {
        $departmentId = $this->departmentId();

        // Hạn dùng nội bộ lấy theo cấu hình của PHÒNG BAN, thiếu thì theo mặc định danh mục
        $query = DB::table('chemical_imports')
            ->leftJoin('chemical_categories', 'chemical_imports.category_id', '=', 'chemical_categories.id');

        $import = DepartmentChemical::join($query, $departmentId, 'chemical_imports.category_id')
            ->select(
                'chemical_imports.id',
                'chemical_imports.code',
                'chemical_imports.expired_date',
                'chemical_imports.internal_expired_date',
                DepartmentChemical::shelfLifeColumn()
            )
            ->where('chemical_imports.id', $request->import_id)
            ->where('chemical_imports.department_id', $departmentId)
            ->where('chemical_imports.status_id', 1)
            ->first();

        if (! $import) {
            return redirect()->back()->with('error', 'Không tìm thấy mã xuất nhập cần xác định hạn dùng nội bộ!');
        }

        $months = (int) ($import->shelf_life_months ?? 0);

        if ($months <= 0) {
            return redirect()->back()->with(
                'error',
                'Hoá chất của mã xuất nhập '.$import->code.' chưa khai báo hạn dùng mặc định trong Danh Mục nên không xác định được hạn dùng nội bộ!'
            );
        }

        $validator = Validator::make($request->all(), [
            'import_id' => ['required', 'exists:chemical_imports,id'],
            'determined_date' => ['required', 'date'],
        ], [
            'import_id.required' => 'Vui lòng chọn mã xuất nhập cần xác định.',
            'import_id.exists' => 'Mã xuất nhập cần xác định không tồn tại.',
            'determined_date.required' => 'Vui lòng chọn ngày xác định.',
            'determined_date.date' => 'Ngày xác định không hợp lệ.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator, 'internalExpiryErrors')->withInput();
        }

        $determined = \Carbon\Carbon::parse($request->determined_date)->startOfDay();
        $internal = $determined->copy()->addMonthsNoOverflow($months);
        $capped = false;

        // Hạn nội bộ không được vượt hạn của nhà sản xuất
        if ($import->expired_date) {
            $manufacturer = \Carbon\Carbon::parse($import->expired_date)->startOfDay();

            if ($internal->gt($manufacturer)) {
                $internal = $manufacturer;
                $capped = true;
            }
        }

        DB::table('chemical_imports')->where('id', $import->id)->update([
            'internal_expired_date' => $internal->format('Y-m-d'),
            'updated_by' => $this->actor(),
            'updated_at' => now(),
        ]);

        AuditTrialController::log(
            'Xác định hạn dùng nội bộ',
            'chemical_imports',
            $import->id,
            $import->internal_expired_date
                ? \Carbon\Carbon::parse($import->internal_expired_date)->format('d/m/Y')
                : 'Chưa xác định',
            'Ngày xác định '.$determined->format('d/m/Y').' + '.$months.' tháng -> '
                .$internal->format('d/m/Y').($capped ? ' (lấy theo hạn nhà sản xuất)' : '')
        );

        return redirect()->back()->with(
            'success',
            'Đã xác định hạn dùng nội bộ của mã xuất nhập '.$import->code.' là '.$internal->format('d/m/Y')
                .($capped ? ', lấy theo hạn dùng của nhà sản xuất vì cộng đủ '.$months.' tháng sẽ vượt hạn.' : '.')
        );
    }

    /**
     * ĐỊNH KHU NHANH - khối "Chưa xếp vị trí" ở tab Theo định khu (AJAX, trả JSON).
     *
     * Xếp một hoặc nhiều mã xuất nhập CHƯA CÓ định khu vào cùng một vị trí lưu trữ:
     *   - chỉ nhận lô đã kiểm tra Đạt, còn hiệu lực, thuộc phòng ban đang chọn và đang trống định khu
     *     (đổi chỗ lô đã có định khu thì Điều chỉnh phiếu nhập, bắt buộc ghi lý do);
     *   - vị trí phải thuộc phòng ban, đang hoạt động, loại lưu trữ Hoá chất / Dùng chung và KHÔNG thuộc
     *     ASSIGN_EXCEPT_ZONES;
     *   - tương kỵ (Sơ đồ lưu trữ GHS, xét cùng tầng) KHÔNG chặn: xếp xong mới đối chiếu, trả thêm
     *     'warning' khi tầng đó có hoá chất tương kỵ (tính cả các mã vừa xếp cùng lượt).
     * Mỗi mã ghi một dòng lịch sử phiếu nhập ("Định khu") và Audit Trail.
     */
    public function assignLocation(Request $request)
    {
        if (! user_can('inventory_chemical_location')) {
            return response()->json(['message' => 'Bạn chưa được cấp quyền Định Khu Nhanh Hoá Chất.'], 403);
        }

        $departmentId = $this->departmentId();

        $validator = Validator::make($request->all(), [
            'import_ids' => ['required', 'array', 'min:1', 'max:'.self::ASSIGN_MAX],
            'import_ids.*' => ['integer'],
            'location_id' => $this->assignTargetRule($departmentId),
        ], $this->assignMessages());

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $ids = array_values(array_unique(array_map('intval', $request->input('import_ids', []))));
        $locationId = (int) $request->location_id;
        $imports = $this->assignImports($ids, $departmentId);

        if ($imports->count() !== count($ids)) {
            return response()->json([
                'message' => 'Có mã xuất nhập đã bị khoá, chưa kiểm tra Đạt hoặc không thuộc phòng ban đang chọn - vui lòng tải lại trang.',
            ], 422);
        }

        $placed = $imports->filter(fn ($import) => $import->location_id);

        if ($placed->isNotEmpty()) {
            return response()->json([
                'message' => 'Mã xuất nhập đã có định khu: '
                    .$placed->map(fn ($import) => $import->code.' ('.($import->location_code ?: '—').')')->implode(', ')
                    .'. Muốn đổi chỗ vui lòng dùng Đổi vị trí (ghi lý do), hoặc tải lại trang.',
            ], 422);
        }

        $location = $this->assignLocationRow($locationId);
        $note = 'Vị trí lưu trữ: — -> '.$location->code.' (Định khu nhanh ở Tồn Kho Hoá Chất)';
        $conflict = null;

        try {
            DB::transaction(function () use ($imports, $locationId, $note, &$conflict) {
                foreach ($imports as $import) {
                    // whereNull: hai người cùng định khu một mã thì chỉ lượt đầu được ghi
                    $updated = DB::table('chemical_imports')
                        ->where('id', $import->id)
                        ->whereNull('location_id')
                        ->update([
                            'location_id' => $locationId,
                            'updated_by' => $this->actor(),
                            'updated_at' => now(),
                        ]);

                    if (! $updated) {
                        $conflict = 'Mã xuất nhập '.$import->code.' vừa được người khác định khu - vui lòng tải lại trang.';

                        throw new \RuntimeException($conflict);
                    }

                    \App\Http\Controllers\Pages\Import\ChemicalImportController::recordHistory((int) $import->id, 'Định khu', $note);
                }
            });
        } catch (\RuntimeException $e) {
            if ($conflict === null) {
                throw $e;
            }

            return response()->json(['message' => $conflict], 422);
        }

        foreach ($imports as $import) {
            AuditTrialController::log('Định khu', 'chemical_imports', $import->id, $import->code, $import->code.' | '.$note);
        }

        return $this->assignResponse([[$imports, $location]], 'Đã định khu');
    }

    /**
     * ĐỔI VỊ TRÍ - chuyển một hoặc nhiều mã xuất nhập ĐANG CÓ định khu sang vị trí khác (AJAX, trả JSON).
     *
     * Mở từ hộp chi tiết vị trí (chọn mã -> Đổi vị trí) hoặc kéo ô có hàng thả sang ô khác ở sơ đồ Thẻ tab
     * Theo định khu. Cùng quyền inventory_chemical_location với Định khu nhanh nhưng BẮT BUỘC lý do (ghi lịch sử
     * phiếu nhập + Audit Trail):
     *   - mã nguồn đang có vị trí, không nằm ở khu ASSIGN_EXCEPT_ZONES (lô cách ly / loại bỏ đi theo luồng Cách ly);
     *   - vị trí đích cùng điều kiện với Định khu nhanh và khác vị trí hiện tại;
     *   - tương kỵ cùng tầng không chặn, chỉ trả 'warning'.
     * Hai kiểu gửi lên: `location_id` = gộp mọi mã vào một vị trí; `location_ids[]` (song song import_ids) = mỗi mã
     * một vị trí đích - "Dời nguyên khối" khi Shift + quét chọn nhiều ô rồi kéo thả. Cả lượt chung một transaction.
     */
    public function moveLocation(Request $request)
    {
        if (! user_can('inventory_chemical_location')) {
            return response()->json(['message' => 'Bạn chưa được cấp quyền Định Khu Hoá Chất.'], 403);
        }

        $departmentId = $this->departmentId();
        $batch = is_array($request->input('location_ids'));

        $validator = Validator::make($request->all(), [
            'import_ids' => ['required', 'array', 'min:1', 'max:'.self::ASSIGN_MAX],
            'import_ids.*' => ['integer'],
            'location_id' => $batch ? ['nullable'] : $this->assignTargetRule($departmentId),
            'location_ids' => $batch ? ['array', 'size:'.count((array) $request->input('import_ids', []))] : ['nullable'],
            'location_ids.*' => $batch ? $this->assignTargetRule($departmentId) : ['nullable'],
            'reason' => ['required', 'string', 'max:255'],
        ], $this->assignMessages() + [
            'location_ids.size' => 'Danh sách vị trí mới không khớp số mã xuất nhập - vui lòng tải lại trang.',
            'location_ids.*.required' => 'Vui lòng chọn vị trí lưu trữ.',
            'location_ids.*.exists' => 'Có vị trí mới không còn hoạt động, không thuộc phòng ban đang chọn, hoặc là khu Biệt Trữ / Cách Ly Chờ Quyết Định / Loại Bỏ.',
            'reason.required' => 'Vui lòng nhập lý do đổi vị trí.',
            'reason.max' => 'Lý do đổi vị trí tối đa 255 ký tự.',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        // Vị trí đích của từng mã
        $rawIds = array_map('intval', $request->input('import_ids', []));
        $targetOf = $batch
            ? array_combine($rawIds, array_map('intval', $request->input('location_ids', [])))
            : array_fill_keys($rawIds, (int) $request->location_id);
        $ids = array_keys($targetOf);
        $reason = trim((string) $request->reason);
        $imports = $this->assignImports($ids, $departmentId);

        if ($imports->count() !== count($ids)) {
            return response()->json([
                'message' => 'Có mã xuất nhập đã bị khoá, chưa kiểm tra Đạt hoặc không thuộc phòng ban đang chọn - vui lòng tải lại trang.',
            ], 422);
        }

        $unplaced = $imports->filter(fn ($import) => ! $import->location_id);
        if ($unplaced->isNotEmpty()) {
            return response()->json([
                'message' => 'Mã xuất nhập chưa có định khu: '.$unplaced->pluck('code')->implode(', ').' - vui lòng dùng Định khu / Thêm hoá chất.',
            ], 422);
        }

        $locked = $imports->filter(fn ($import) => in_array($import->location_zone_type, self::ASSIGN_EXCEPT_ZONES, true));
        if ($locked->isNotEmpty()) {
            return response()->json([
                'message' => 'Mã xuất nhập đang ở khu Biệt Trữ / Cách Ly Chờ Quyết Định / Loại Bỏ: '.$locked->pluck('code')->implode(', ')
                    .' - xử lý theo luồng Cách ly ở Sử Dụng Hoá Chất.',
            ], 422);
        }

        $same = $imports->filter(fn ($import) => (int) $import->location_id === $targetOf[(int) $import->id]);
        if ($same->isNotEmpty()) {
            return response()->json([
                'message' => 'Mã xuất nhập đã nằm ở vị trí này: '.$same->pluck('code')->implode(', ').'.',
            ], 422);
        }

        $locations = collect(array_unique(array_values($targetOf)))
            ->mapWithKeys(fn ($id) => [$id => $this->assignLocationRow($id)]);
        $notes = [];
        $conflict = null;

        try {
            DB::transaction(function () use ($imports, $targetOf, $locations, $reason, &$notes, &$conflict) {
                foreach ($imports as $import) {
                    $location = $locations[$targetOf[(int) $import->id]];
                    // where location_id cũ: người khác vừa đổi chỗ mã này thì huỷ cả lượt
                    $updated = DB::table('chemical_imports')
                        ->where('id', $import->id)
                        ->where('location_id', $import->location_id)
                        ->update([
                            'location_id' => $location->id,
                            'updated_by' => $this->actor(),
                            'updated_at' => now(),
                        ]);

                    if (! $updated) {
                        $conflict = 'Mã xuất nhập '.$import->code.' vừa được người khác đổi vị trí - vui lòng tải lại trang.';

                        throw new \RuntimeException($conflict);
                    }

                    $notes[$import->id] = 'Vị trí lưu trữ: '.($import->location_code ?: '—').' -> '.$location->code
                        .' (Đổi vị trí ở Tồn Kho Hoá Chất) - Lý do: '.$reason;
                    \App\Http\Controllers\Pages\Import\ChemicalImportController::recordHistory((int) $import->id, 'Đổi vị trí', $notes[$import->id]);
                }
            });
        } catch (\RuntimeException $e) {
            if ($conflict === null) {
                throw $e;
            }

            return response()->json(['message' => $conflict], 422);
        }

        foreach ($imports as $import) {
            AuditTrialController::log('Đổi vị trí', 'chemical_imports', $import->id, $import->location_code, $import->code.' | '.$notes[$import->id]);
        }

        return $this->assignResponse(
            $imports->groupBy(fn ($import) => $targetOf[(int) $import->id])
                ->map(fn ($group, $locationId) => [$group, $locations[$locationId]])
                ->values()->all(),
            'Đã chuyển'
        );
    }

    /** Vị trí đích của Định khu nhanh / Đổi vị trí: thuộc phòng, đang mở, lưu Hoá chất / Dùng chung, không phải khu cách ly. */
    private function assignTargetRule(int $departmentId): array
    {
        return [
            'required',
            Rule::exists('locations', 'id')
                ->where(fn ($q) => \App\Support\LocationShare::scope($q, $departmentId, ''))
                ->where('status_id', 1)
                ->where(fn ($query) => $query->whereNull('item_type')->orWhere('item_type', self::LOCATION_TYPE))
                ->where(fn ($query) => $query->whereNull('zone_type')->orWhereNotIn('zone_type', self::ASSIGN_EXCEPT_ZONES)),
        ];
    }

    private function assignMessages(): array
    {
        return [
            'import_ids.required' => 'Vui lòng chọn mã xuất nhập cần định khu.',
            'import_ids.min' => 'Vui lòng chọn mã xuất nhập cần định khu.',
            'import_ids.max' => 'Mỗi lần định khu tối đa '.self::ASSIGN_MAX.' mã xuất nhập.',
            'location_id.required' => 'Vui lòng chọn vị trí lưu trữ.',
            'location_id.exists' => 'Vị trí được chọn không còn hoạt động, không thuộc phòng ban đang chọn, hoặc là khu Biệt Trữ / Cách Ly Chờ Quyết Định / Loại Bỏ.',
        ];
    }

    /** Mã xuất nhập xếp / đổi chỗ được (đang mở, đã kiểm tra Đạt, thuộc phòng) kèm vị trí hiện tại. */
    private function assignImports(array $ids, int $departmentId)
    {
        return DB::table('chemical_imports')
            ->leftJoin('locations', 'chemical_imports.location_id', '=', 'locations.id')
            ->select(
                'chemical_imports.id',
                'chemical_imports.code',
                'chemical_imports.category_id',
                'chemical_imports.location_id',
                'locations.code as location_code',
                'locations.zone_type as location_zone_type'
            )
            ->whereIn('chemical_imports.id', $ids)
            ->where('chemical_imports.department_id', $departmentId)
            ->where('chemical_imports.status_id', 1)
            ->where('chemical_imports.is_checked', 1)
            ->orderBy('chemical_imports.code', 'asc')
            ->get();
    }

    private function assignLocationRow(int $locationId)
    {
        return DB::table('locations')
            ->leftJoin('warehouses', 'locations.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('shelves', 'locations.shelf_id', '=', 'shelves.id')
            ->leftJoin('columns', 'locations.column_id', '=', 'columns.id')
            ->leftJoin('tiers', 'locations.tier_id', '=', 'tiers.id')
            ->select(
                'locations.id',
                'locations.code',
                'locations.zone_type',
                'locations.warehouse_id',
                'locations.shelf_id',
                'locations.column_id',
                'locations.tier_id',
                'warehouses.name as warehouse_name',
                'shelves.name as shelf_name',
                'columns.name as column_name',
                'tiers.name as tier_name'
            )
            ->where('locations.id', $locationId)
            ->first();
    }

    /** JSON chung của Định khu nhanh / Đổi vị trí: thông báo, cảnh báo tương kỵ, vị trí mới để trình duyệt vá dòng tồn. */
    /**
     * JSON chung của Định khu nhanh / Đổi vị trí. $groups = [[mã xuất nhập (collection), vị trí đích], ...]:
     * thông báo, cảnh báo tương kỵ, và `groups` [{import_ids, location}] để trình duyệt vá dòng tồn rồi dựng lại sơ đồ
     * (import_ids / location ở gốc = nhóm đầu, giữ cho trang cũ).
     */
    private function assignResponse(array $groups, string $verb)
    {
        $payloads = [];
        $warnings = [];
        $count = 0;

        foreach ($groups as [$imports, $location]) {
            $count += $imports->count();
            // Tương kỵ không chặn: xếp xong mới đối chiếu với các hoá chất đang nằm trên cùng tầng (tính cả các mã
            // vừa xếp cùng lượt), mỗi hoá chất một câu cảnh báo
            $warnings = array_merge($warnings, \App\Support\ChemicalCompatibility::placementWarnings($imports->unique('category_id')
                ->map(fn ($import) => [(int) $import->category_id, (int) $location->id, 'Mã xuất nhập '.$import->code])
                ->values()->all()));
            $payloads[] = [
                'import_ids' => $imports->pluck('id')->map(fn ($id) => (int) $id)->values(),
                // Cùng tên trường với rowPayload() để trình duyệt vá thẳng vào dòng tồn
                'location' => [
                    'location_id' => (int) $location->id,
                    'location_code' => $location->code,
                    'location_zone_type' => $location->zone_type,
                    'location_order' => $location->warehouse_name.'/'.$location->shelf_name.'/'.$location->column_name.'/'.$location->tier_name.'/'.$location->code,
                    'warehouse_id' => $location->warehouse_id ? (int) $location->warehouse_id : null,
                    'shelf_id' => $location->shelf_id ? (int) $location->shelf_id : null,
                    'column_id' => $location->column_id ? (int) $location->column_id : null,
                    'tier_id' => $location->tier_id ? (int) $location->tier_id : null,
                    'warehouse_name' => $location->warehouse_name,
                    'shelf_name' => $location->shelf_name,
                    'column_name' => $location->column_name,
                    'tier_name' => $location->tier_name,
                ],
            ];
        }

        [$firstImports, $firstLocation] = $groups[0];
        $message = count($groups) === 1
            ? $verb.' '.($count === 1 ? 'mã xuất nhập '.$firstImports->first()->code : $count.' mã xuất nhập')
                .' vào '.(\App\Support\CategoryLookup::locationLabel($firstLocation) ?: (string) $firstLocation->code).'.'
            : $verb.' '.$count.' mã xuất nhập sang '.count($groups).' vị trí mới.';

        return response()->json([
            'success' => true,
            'warning' => $warnings ? 'Cảnh báo tương kỵ: '.implode(' | ', array_unique($warnings)) : null,
            'message' => $message,
            'groups' => $payloads,
            'import_ids' => $payloads[0]['import_ids'],
            'location' => $payloads[0]['location'],
        ]);
    }

    /**
     * BIỂU ĐỒ NHẬP - XUẤT - TỒN CỦA MỘT HOÁ CHẤT (trả JSON cho modal).
     *
     * Mở bằng nút biểu đồ trên bảng "Tồn Cộng Dồn Theo Hoá Chất". Kỳ báo cáo đọc lại
     * đúng $period của màn hình (from_date / to_date trên thanh Kỳ Báo Cáo) nên số liệu
     * trong biểu đồ luôn khớp với con số đang hiện trên bảng.
     *
     * Kỳ được chia thành các MỐC theo độ dài để trục ngang luôn đọc được:
     * <= 31 ngày thì từng ngày, <= 6 tháng thì từng tuần, dài hơn thì từng tháng.
     *
     * Mỗi mốc có: nhập, cân đối, sử dụng, huỷ (cột) và TỒN CUỐI MỐC (đường), trong đó
     * tồn cuối mốc cộng dồn từ tồn đầu kỳ:
     *
     *      tồn cuối mốc = tồn cuối mốc trước + nhập + cân đối - sử dụng - huỷ
     *
     * Chỉ hỏi DB 3 câu cho toàn kỳ rồi chia mốc trong PHP, không hỏi lại theo từng mốc.
     */
    public function chart(Request $request)
    {
        $departmentId = $this->departmentId();
        $period = $this->period($request);

        $query = DB::table('chemical_categories')
            ->leftJoin('chem_names', 'chemical_categories.chem_names_id', '=', 'chem_names.id');

        // Đơn vị tính và ngưỡng tồn tối thiểu lấy theo khai báo của phòng ban đang chọn
        $category = DepartmentChemical::join($query, $departmentId, 'chemical_categories.id')
            ->leftJoin('units', DepartmentChemical::TABLE.'.unit_id', '=', 'units.id')
            ->select(
                'chemical_categories.id',
                'chemical_categories.code',
                'chem_names.name as chem_name',
                DepartmentChemical::minStockColumn(),
                'units.short_name as unit_short_name',
                'units.name as unit_name'
            )
            ->where('chemical_categories.id', (int) $request->query('category_id'))
            ->first();

        if (! $category) {
            return response()->json(['message' => 'Không tìm thấy hoá chất cần xem biểu đồ.'], 404);
        }

        // Phần chia mốc và cộng dồn tồn dùng chung với màn hình Tồn Kho Vật Tư
        $series = InventoryChart::series(
            $period,
            $this->chartImports($departmentId, $category->id, $period['to']),
            $this->chartExports($departmentId, $category->id, $period['to']),
            $this->chartBalancings($departmentId, $category->id, $period['to'])
        );

        return response()->json($series + [
            'category_code' => $category->code,
            'chem_name' => $category->chem_name,
            'unit' => $category->unit_short_name ?: $category->unit_name,
            'period' => $period + [
                'label' => \Carbon\Carbon::parse($period['from'])->format('d/m/Y')
                    .' - '.\Carbon\Carbon::parse($period['to'])->format('d/m/Y'),
            ],
            // Ngưỡng tồn tối thiểu của phòng, vẽ thành đường kẻ đứt để thấy lúc nào chạm đáy
            'min_stock' => $category->min_stock === null ? null : (float) $category->min_stock,
        ]);
    }

    /**
     * CHI TIẾT PHÁT SINH CỦA MỘT CON SỐ TRÊN BẢNG TỒN (trả JSON cho modal).
     *
     * Mỗi cột theo kỳ (Tồn Đầu Kỳ / Nhập / Cân Đối / Sử Dụng / Huỷ / Tồn Cuối Kỳ) và
     * hai cột Tổng Tồn chỉ là con số tổng. Endpoint liệt kê đúng các bản ghi cộng lại
     * thành con số đó, cắt kỳ y hệt stockByCode():
     *
     *      - Nhập  : chemical_imports.imported_date  (date)
     *      - Cân đối: chemical_balancings.balancing_at (datetime)
     *      - Sử dụng / Huỷ: chemical_exports.exported_date (date), type export / cancel
     *
     *      scope = import  : một mã xuất nhập  (id = chemical_imports.id)
     *      scope = category: gộp mọi lô cùng hoá chất (id = chemical_categories.id),
     *                        có batch = <batch_no> để xem "Tổng tồn theo lô".
     */
    public function movements(Request $request)
    {
        $departmentId = $this->departmentId();
        $period = $this->period($request);
        $from = $period['from'];
        $to = $period['to'];

        $scope = $request->query('scope') === 'category' ? 'category' : 'import';
        $id = (int) $request->query('id');
        $batchNo = $request->has('batch') ? (string) $request->query('batch') : null;

        $query = DB::table('chemical_imports')
            ->leftJoin('chemical_categories', 'chemical_imports.category_id', '=', 'chemical_categories.id')
            ->leftJoin('chem_names', 'chemical_categories.chem_names_id', '=', 'chem_names.id');

        $imports = DepartmentChemical::join($query, $departmentId, 'chemical_imports.category_id')
            ->leftJoin('units', DepartmentChemical::TABLE.'.unit_id', '=', 'units.id')
            ->leftJoin('suppliers', 'chemical_imports.supplier_id', '=', 'suppliers.id')
            ->where('chemical_imports.department_id', $departmentId)
            ->where('chemical_imports.status_id', 1)
            ->where('chemical_imports.is_checked', 1)
            ->whereDate('chemical_imports.imported_date', '<=', $to)
            ->when($scope === 'category',
                fn ($q) => $q->where('chemical_imports.category_id', $id),
                fn ($q) => $q->where('chemical_imports.id', $id))
            ->orderBy('chemical_imports.code')
            ->get([
                'chemical_imports.id',
                'chemical_imports.code',
                'chemical_imports.category_id',
                'chemical_imports.amount',
                'chemical_imports.imported_date',
                'chemical_imports.imported_by',
                'chemical_imports.expired_date',
                'chemical_imports.batch_no',
                'chemical_categories.code as category_code',
                'chem_names.name as chem_name',
                'suppliers.name as supplier_name',
                'units.short_name as unit_short_name',
                'units.name as unit_name',
            ]);

        if ($imports->isEmpty()) {
            return response()->json(['message' => 'Không tìm thấy dữ liệu phát sinh cho mục đã chọn.'], 404);
        }

        $first = $imports->first();
        $unit = $first->unit_short_name ?: $first->unit_name;
        $ids = $imports->pluck('id')->all();
        $codeById = $imports->pluck('code', 'id');

        // Thông tin kỹ thuật của lô hoá chất: số lô · nhà cung cấp
        $specOf = fn ($import) => trim(implode(' · ', array_filter([
            $import->batch_no ? 'Lô '.$import->batch_no : null,
            $import->supplier_name ?: null,
        ]))) ?: '';

        $balancings = DB::table('chemical_balancings')
            ->whereIn('import_id', $ids)
            ->where('status_id', 1)
            ->orderBy('balancing_at')
            ->get(['import_id', 'balancing_amount', 'balancing_at', 'balancing_by']);

        $exports = DB::table('chemical_exports')
            ->whereIn('import_id', $ids)
            ->where('status_id', 1)
            // 'return' = trả Acetonitril / Methanol về kho (số lượng âm, cộng lại tồn)
            ->whereIn('type', ['export', 'cancel', 'return'])
            ->orderBy('exported_date')
            ->get(['import_id', 'amount', 'type', 'exported_date', 'purpose', 'test_report_no', 'exported_by']);

        $dayLabel = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('d/m/Y') : '';
        $timeLabel = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('d/m/Y H:i') : '';
        $stamp = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('Y-m-d H:i:s') : '';

        $events = [];

        foreach ($imports as $import) {
            $day = substr((string) $import->imported_date, 0, 10);
            $spec = $specOf($import);
            $events[] = [
                'lot_id' => $import->id, 'metric' => 'in',
                'datetime' => false, 'at' => $day.' 00:00:00',
                'signed' => (float) $import->amount,
                'fields' => [
                    'kind' => 'Nhập kho',
                    'at_label' => $dayLabel($import->imported_date),
                    'code' => $import->code,
                    'spec' => $spec,
                    'by' => $import->imported_by ?: '',
                    'detail' => $spec,
                ],
            ];
        }

        foreach ($balancings as $balancing) {
            $amount = (float) $balancing->balancing_amount;
            $events[] = [
                'lot_id' => $balancing->import_id, 'metric' => 'balanced',
                'datetime' => true, 'at' => $stamp($balancing->balancing_at),
                'signed' => $amount,
                'fields' => [
                    'kind' => 'Cân đối',
                    'at_label' => $timeLabel($balancing->balancing_at),
                    'code' => $codeById[$balancing->import_id] ?? '',
                    'by' => trim((string) $balancing->balancing_by),
                    'detail' => 'Điều chỉnh '.($amount > 0 ? '+' : '').$this->number($amount),
                ],
            ];
        }

        foreach ($exports as $export) {
            $isCancel = $export->type === 'cancel';
            $isReturn = $export->type === 'return';
            $day = substr((string) $export->exported_date, 0, 10);
            $events[] = [
                'lot_id' => $export->import_id,
                'metric' => $isCancel ? 'cancelled' : 'used',
                'reverse' => $isReturn,
                'datetime' => false, 'at' => $day.' 00:00:00',
                'signed' => $isReturn ? abs((float) $export->amount) : -abs((float) $export->amount),
                'fields' => [
                    'kind' => $isCancel ? 'Huỷ bỏ' : ($isReturn ? 'Trả về kho' : 'Sử dụng'),
                    'at_label' => $dayLabel($export->exported_date),
                    'code' => $codeById[$export->import_id] ?? '',
                    'by' => $export->exported_by ?: '',
                    'purpose' => $export->purpose ?: '',
                    'reason' => $export->purpose ?: '',
                    'coa' => $export->test_report_no ?: '',
                    'detail' => trim(implode(' · ', array_filter([
                        $export->purpose ?: null,
                        $export->test_report_no ? 'KN '.$export->test_report_no : null,
                    ]))),
                ],
            ];
        }

        $lots = [];
        foreach ($imports as $import) {
            $lots[$import->id] = [
                'batch_no' => (string) ($import->batch_no ?? ''),
                'fields' => [
                    'code' => $import->code,
                    'spec' => $specOf($import) ?: 'Chưa có số lô',
                    'imported_at' => $dayLabel($import->imported_date),
                    'expired_at' => $dayLabel($import->expired_date),
                ],
            ];
        }

        $want = ['opening', 'period_in', 'period_balanced', 'period_used', 'period_cancelled', 'closing'];
        if ($scope === 'category') {
            $want[] = 'stock_category';
        }
        if ($batchNo !== null) {
            $want[] = 'stock_batch';
        }

        $metrics = \App\Support\InventoryMovements::metrics($events, $from, $to, [
            'unit' => $unit,
            'want' => $want,
            'lots' => $lots,
            'batch_no' => $batchNo,
            'columns' => \App\Support\InventoryMovements::columns('chemical'),
            // Cột "Nhập Trong Kỳ" của màn hoá chất chỉ là số nhập, cân đối có cột riêng
            'period_in_groups' => ['in'],
        ]);

        return response()->json([
            'meta' => [
                'scope' => $scope,
                'name' => $first->chem_name ?: '—',
                'code' => $scope === 'category' ? null : $first->code,
                'category_code' => $first->category_code,
                'unit' => $unit,
                'lots' => count($ids),
                'period' => $period + [
                    'label' => \Carbon\Carbon::parse($from)->format('d/m/Y').' - '.\Carbon\Carbon::parse($to)->format('d/m/Y'),
                ],
            ],
            'metrics' => $metrics,
        ]);
    }

    /**
     * Tồn theo từng mã xuất nhập của phòng ban đang chọn.
     *
     * Lấy phiếu nhập và số lượng đã xuất bằng hai câu truy vấn rồi ghép trong PHP:
     * gọn hơn một câu join có SUM kèm điều kiện, và số liệu khớp đúng cách
     * ChemicalExportController đang kiểm tra tồn.
     */
    private function stockByCode(int $departmentId, string $from, string $to, bool $movedOnly = true)
    {
        $used = $this->usedByImport($departmentId, $from, $to);
        $balanced = $this->balancedByImport($departmentId, $from, $to);
        $today = now()->startOfDay();

        $query = DB::table('chemical_imports')
            ->leftJoin('chemical_categories', 'chemical_imports.category_id', '=', 'chemical_categories.id')
            ->leftJoin('chem_names', 'chemical_categories.chem_names_id', '=', 'chem_names.id')
            ->leftJoin('suppliers', 'chemical_imports.supplier_id', '=', 'suppliers.id')
            // Định khu THỰC TẾ của lô: locations giữ sẵn id của cả 3 cấp trên nên
            // chỉ cần imports.location_id là dựng lại đủ Kho -> Phòng -> Kệ -> Vị trí
            ->leftJoin('locations', 'chemical_imports.location_id', '=', 'locations.id')
            ->leftJoin('warehouses', 'locations.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('shelves', 'locations.shelf_id', '=', 'shelves.id')
            ->leftJoin('columns', 'locations.column_id', '=', 'columns.id')
            ->leftJoin('tiers', 'locations.tier_id', '=', 'tiers.id');

        // Hạn dùng nội bộ, ngưỡng tồn tối thiểu và đơn vị tính lấy theo cấu hình riêng
        // của phòng ban
        return DepartmentChemical::join($query, $departmentId, 'chemical_imports.category_id')
            ->leftJoin('units', DepartmentChemical::TABLE.'.unit_id', '=', 'units.id')
            ->select(
                'chemical_imports.id',
                'chemical_imports.code',
                'chemical_imports.category_id',
                'chemical_imports.amount',
                'chemical_imports.imported_date',
                'chemical_imports.expired_date',
                'chemical_imports.internal_expired_date',
                'chemical_imports.batch_no',
                'chemical_imports.invoice_number',
                'chemical_imports.is_microbiological_chemicals',
                'chemical_imports.note',
                'chemical_categories.code as category_code',
                'chemical_categories.type as category_type',
                'chemical_categories.safety_warning',
                DepartmentChemical::shelfLifeColumn(),
                DepartmentChemical::minStockColumn(),
                'chem_names.name as chem_name',
                'units.short_name as unit_short_name',
                'units.name as unit_name',
                'suppliers.name as supplier_name',
                'chemical_imports.location_id',
                'locations.code as location_code',
                'locations.zone_type as location_zone_type',
                'locations.warehouse_id',
                'locations.shelf_id',
                'locations.column_id',
                'locations.tier_id',
                'warehouses.name as warehouse_name',
                'shelves.name as shelf_name',
                'columns.name as column_name',
                'tiers.name as tier_name'
            )
            ->where('chemical_imports.department_id', $departmentId)
            ->where('chemical_imports.status_id', 1)
            // Lô đang "Chờ kiểm tra" (is_checked = 0) chưa được cộng vào tồn kho
            ->where('chemical_imports.is_checked', 1)
            // Lô nhập sau ngày cuối kỳ thì trong kỳ này chưa tồn tại -> không đưa vào bảng
            ->whereDate('chemical_imports.imported_date', '<=', $to)
            ->orderBy('chemical_imports.code', 'asc')
            ->get()
            ->map(function ($row) use ($used, $balanced, $from, $to, $today) {
                $out = $used[$row->id] ?? null;
                $bal = $balanced[$row->id] ?? null;

                // Cột date của MySQL trả về chuỗi 'Y-m-d', so sánh chuỗi là đúng thứ tự ngày
                $importedDate = substr((string) $row->imported_date, 0, 10);

                /*
                | SỐ LUỸ KẾ TÍNH ĐẾN HẾT NGÀY CUỐI KỲ.
                |
                | Đây là mốc để xét trạng thái tồn, vạch tiến độ đã dùng và các tab phụ,
                | nhờ vậy khi chọn một kỳ trong quá khứ thì cả màn hình cùng nói về một
                | thời điểm chứ không lẫn số của hôm nay.
                */
                $row->imported = (float) $row->amount;
                $row->balanced = (float) ($bal->balanced_to ?? 0);
                $row->used = (float) ($out->used_to ?? 0);
                $row->cancelled = (float) ($out->cancelled_to ?? 0);

                $row->last_balancing_at = $bal->last_balancing_at ?? null;
                $row->balancing_times = (int) ($bal->times ?? 0);
                $row->last_exported_date = $out->last_exported_date ?? null;
                $row->export_times = (int) ($out->times ?? 0);
                $row->period_export_times = (int) ($out->times_in ?? 0);

                /*
                | CÁC CHỈ SỐ CỦA KỲ
                |
                | - Tồn đầu kỳ      : mọi phát sinh TRƯỚC ngày bắt đầu kỳ (nhập + cân đối - xuất).
                | - Nhập trong kỳ   : phiếu nhập có ngày nhập nằm trong kỳ.
                | - Cân đối trong kỳ: giữ riêng một cột như bảng tồn hoá chất vẫn làm.
                | - Sử dụng / Huỷ   : phiếu sử dụng có ngày sử dụng nằm trong kỳ, tách theo type.
                | - Tồn cuối kỳ     : đầu kỳ + nhập + cân đối - sử dụng - huỷ.
                |
                | Cộng lại đúng bằng phần luỹ kế đến hết kỳ ở trên, nên Tồn Cuối Kỳ luôn
                | khớp công thức tồn cũ (nhập + cân đối - đã dùng - đã huỷ).
                */
                $row->opening = ($importedDate < $from ? $row->imported : 0)
                    + (float) ($bal->balanced_before ?? 0)
                    - (float) ($out->used_before ?? 0)
                    - (float) ($out->cancelled_before ?? 0);

                $row->period_imported = $importedDate >= $from && $importedDate <= $to ? $row->imported : 0;
                $row->period_balanced = (float) ($bal->balanced_in ?? 0);
                $row->period_balancing_times = (int) ($bal->times_in ?? 0);
                $row->period_in = $row->period_imported + $row->period_balanced;
                $row->period_used = (float) ($out->used_in ?? 0);
                $row->period_cancelled = (float) ($out->cancelled_in ?? 0);

                // Lô mới nhập trong kỳ: đầu kỳ chưa có gì, dùng để ghi chú trên bảng
                $row->is_new_in_period = $row->period_imported > 0;

                // Lượng nhập thực tế sau khi cân đối, tính đến hết kỳ
                $row->effective = $row->imported + $row->balanced;

                /*
                | SỐ CỦA HÔM NAY, KHÔNG CẮT THEO KỲ.
                |
                | Nút Cân Đối ghi vào dữ liệu hiện tại nên hạn mức 5% và tồn đối chiếu
                | phải lấy toàn bộ lịch sử, kỳ đang xem không được làm sai hai số này.
                */
                $row->balanced_all = (float) ($bal->balanced_all ?? 0);
                $row->used_all = (float) ($out->used_all ?? 0);
                $row->cancelled_all = (float) ($out->cancelled_all ?? 0);
                $row->gap_all = $row->imported + $row->balanced_all - $row->used_all - $row->cancelled_all;

                $row->balancing_limit = max(1, abs($row->imported) * self::BALANCING_MAX_RATIO);
                $row->balancing_min_input = -$row->balancing_limit - $row->balanced_all;
                $row->balancing_max_input = $row->balancing_limit - $row->balanced_all;

                // Phiếu sử dụng được xuất vượt tồn tối đa 5% nên chênh lệch có thể âm.
                // Giữ số âm ở $gap để nhận ra mã cần cân đối, còn $remaining không âm.
                $row->closing = $row->opening + $row->period_in - $row->period_used - $row->period_cancelled;
                $row->gap = $row->closing;
                $row->remaining = max($row->gap, 0);
                $row->used_percent = $row->effective > 0
                    ? (int) min(round(($row->used + $row->cancelled) / $row->effective * 100), 100)
                    : 0;

                $row->days_to_expiry = $row->expired_date
                    ? (int) $today->diffInDays(\Carbon\Carbon::parse($row->expired_date)->startOfDay(), false)
                    : null;

                // Ngưỡng tồn tối thiểu riêng của phòng, null = chưa khai, dùng tỉ lệ mặc định
                $row->min_stock = $row->min_stock !== null ? (float) $row->min_stock : null;

                // Chỉ hoá chất có khai báo hạn dùng mặc định mới xác định được hạn dùng nội bộ
                $row->shelf_life_months = (int) ($row->shelf_life_months ?? 0);
                $row->can_internal_expiry = $row->shelf_life_months > 0;

                /*
                | Hạn ÁP DỤNG: hạn nội bộ nếu đã xác định, không thì hạn nhà sản xuất.
                | Hạn nội bộ luôn <= hạn nhà sản xuất (xem internalExpiry) nên đây là
                | ngày thực sự chặn việc sử dụng.
                */
                $row->effective_expired_date = $row->internal_expired_date ?: $row->expired_date;
                $row->days_to_effective_expiry = $row->effective_expired_date
                    ? (int) $today->diffInDays(\Carbon\Carbon::parse($row->effective_expired_date)->startOfDay(), false)
                    : null;

                // Còn tồn và hạn áp dụng rơi vào trong 6 tháng tới (kể cả đã quá hạn)
                $row->is_expiring_soon = $row->effective_expired_date
                    && $row->remaining > self::EPSILON
                    && \Carbon\Carbon::parse($row->effective_expired_date)->startOfDay()
                        ->lt($today->copy()->addMonthsNoOverflow(self::EXPIRING_SOON_MONTHS));

                $row->state = $this->stateOf($row);
                $row->state_label = self::STATES[$row->state];

                return $row;
            })
            ->filter(fn ($row) => ! $movedOnly || $this->movedInPeriod($row))
            ->values()
            ->pipe(fn ($rows) => $this->withGroupTotals($rows));
    }

    /**
     * LỌC THEO KỲ - một mã xuất nhập chỉ hiện trên màn hình tồn khi trong kỳ đang xem
     * có ít nhất một trong ba dấu hiệu:
     *
     *      - còn tồn cuối kỳ  (closing khác 0)
     *      - có sử dụng       (period_used > 0)
     *      - có loại bỏ       (period_cancelled > 0)
     *
     * Mã đã dùng hết từ những kỳ trước, trong kỳ này không nhập - không xuất - không loại bỏ
     * (mọi cột đều bằng 0) thì không hiện ra nữa. Mã nhập mới trong kỳ luôn thoả điều kiện
     * "còn tồn cuối kỳ" hoặc "có sử dụng" nên vẫn hiện bình thường. Riêng mã ÂM KHO
     * (closing < 0) vẫn giữ lại để sai lệch số liệu không bị giấu đi.
     */
    private function movedInPeriod($row): bool
    {
        return abs($row->closing) > self::EPSILON
            || $row->period_used > self::EPSILON
            || $row->period_cancelled > self::EPSILON;
    }

    /**
     * Gắn thêm hai mức tồn cộng dồn cho mỗi mã xuất nhập:
     *
     * - batch_remaining    : tổng tồn của các mã CÙNG hoá chất (chemical_categories.code)
     *                        và CÙNG số lô (imports.batch_no) - "Tổng tồn theo lô".
     * - category_remaining : tổng tồn của các mã CÙNG hoá chất, không phân biệt lô
     *                        - "Tổng tồn các lô".
     *
     * Cộng trong PHP trên chính danh sách vừa tính chứ không truy vấn thêm, để hai cột
     * này luôn khớp với cột Tồn Còn Lại của từng dòng.
     *
     * Mã chưa khai số lô gom chung vào một nhóm "không có lô" - vẫn cộng được với nhau
     * và không lẫn sang lô có tên.
     */
    private function withGroupTotals($rows)
    {
        $byBatch = $rows->groupBy(fn ($row) => $row->category_id.'|'.($row->batch_no ?? ''))
            ->map(fn ($group) => [
                'remaining' => (float) $group->sum('remaining'),
                'codes' => $group->count(),
            ]);

        $byCategory = $rows->groupBy('category_id')
            ->map(fn ($group) => [
                'remaining' => (float) $group->sum('remaining'),
                'codes' => $group->count(),
                'batches' => $group->pluck('batch_no')->unique()->count(),
            ]);

        return $rows->map(function ($row) use ($byBatch, $byCategory) {
            $batch = $byBatch[$row->category_id.'|'.($row->batch_no ?? '')];
            $category = $byCategory[$row->category_id];

            $row->batch_remaining = $batch['remaining'];
            $row->batch_codes = $batch['codes'];

            $row->category_remaining = $category['remaining'];
            $row->category_codes = $category['codes'];
            $row->category_batches = $category['batches'];

            return $row;
        });
    }

    /**
     * Số lượng đã xuất của từng phiếu nhập, CẮT THEO KỲ:
     *
     *      [import_id => {used_before, cancelled_before,   -> trước ngày bắt đầu kỳ
     *                     used_in, cancelled_in, times_in, -> trong kỳ
     *                     used_to, cancelled_to,           -> luỹ kế đến hết kỳ
     *                     used_all, cancelled_all,         -> toàn bộ, cho nút Cân Đối
     *                     times, last_exported_date}]
     *
     * Gom mọi mốc trong MỘT câu truy vấn bằng SUM(CASE WHEN ...) để không phải quét
     * bảng phiếu sử dụng nhiều lần. Ngày kỳ đưa vào bằng binding, không ghép chuỗi.
     * exports.exported_date là cột date nên so thẳng với chuỗi 'Y-m-d'.
     */
    private function usedByImport(int $departmentId, string $from, string $to)
    {
        return DB::table('chemical_exports')
            ->select('import_id')
            ->selectRaw("SUM(CASE WHEN type IN ('export', 'return') AND exported_date < ? THEN amount ELSE 0 END) as used_before", [$from])
            ->selectRaw("SUM(CASE WHEN type = 'cancel' AND exported_date < ? THEN amount ELSE 0 END) as cancelled_before", [$from])
            ->selectRaw("SUM(CASE WHEN type IN ('export', 'return') AND exported_date BETWEEN ? AND ? THEN amount ELSE 0 END) as used_in", [$from, $to])
            ->selectRaw("SUM(CASE WHEN type = 'cancel' AND exported_date BETWEEN ? AND ? THEN amount ELSE 0 END) as cancelled_in", [$from, $to])
            ->selectRaw("SUM(CASE WHEN type IN ('export', 'return') AND exported_date <= ? THEN amount ELSE 0 END) as used_to", [$to])
            ->selectRaw("SUM(CASE WHEN type = 'cancel' AND exported_date <= ? THEN amount ELSE 0 END) as cancelled_to", [$to])
            ->selectRaw("SUM(CASE WHEN type IN ('export', 'return') THEN amount ELSE 0 END) as used_all")
            ->selectRaw("SUM(CASE WHEN type = 'cancel' THEN amount ELSE 0 END) as cancelled_all")
            ->selectRaw('SUM(CASE WHEN exported_date BETWEEN ? AND ? THEN 1 ELSE 0 END) as times_in', [$from, $to])
            ->selectRaw('SUM(CASE WHEN exported_date <= ? THEN 1 ELSE 0 END) as times', [$to])
            ->selectRaw('MAX(CASE WHEN exported_date <= ? THEN exported_date END) as last_exported_date', [$to])
            ->where('department_id', $departmentId)
            ->where('status_id', 1)
            ->groupBy('import_id')
            ->get()
            ->keyBy('import_id');
    }

    /**
     * Số đã cân đối của từng phiếu nhập, CẮT THEO KỲ:
     * [import_id => {balanced_before, balanced_in, balanced_to, balanced_all, times_in, times, last_balancing_at}].
     *
     * balancing_at là datetime nên mốc kỳ phải mở rộng ra cả ngày: từ 00:00:00 của
     * ngày bắt đầu đến 23:59:59 của ngày kết thúc.
     *
     * balanced_all là tổng KHÔNG cắt theo kỳ - hạn mức cân đối 5% xét trên toàn bộ
     * lịch sử nên không được để kỳ đang xem làm sai hạn mức đó.
     */
    private function balancedByImport(int $departmentId, string $from, string $to)
    {
        $start = $from.' 00:00:00';
        $end = $to.' 23:59:59';

        return DB::table('chemical_balancings')
            ->select('import_id')
            ->selectRaw('SUM(CASE WHEN balancing_at < ? THEN balancing_amount ELSE 0 END) as balanced_before', [$start])
            ->selectRaw('SUM(CASE WHEN balancing_at BETWEEN ? AND ? THEN balancing_amount ELSE 0 END) as balanced_in', [$start, $end])
            ->selectRaw('SUM(CASE WHEN balancing_at <= ? THEN balancing_amount ELSE 0 END) as balanced_to', [$end])
            ->selectRaw('SUM(balancing_amount) as balanced_all')
            ->selectRaw('SUM(CASE WHEN balancing_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as times_in', [$start, $end])
            ->selectRaw('SUM(CASE WHEN balancing_at <= ? THEN 1 ELSE 0 END) as times', [$end])
            ->selectRaw('MAX(balancing_at) as last_balancing_at')
            ->where('department_id', $departmentId)
            ->where('status_id', 1)
            ->groupBy('import_id')
            ->get()
            ->keyBy('import_id');
    }

    /** Lịch sử cân đối để hiện trong modal, gom theo mã xuất nhập. */
    private function balancingHistory(int $departmentId)
    {
        return DB::table('chemical_balancings')
            ->select('import_id', 'balancing_amount', 'balancing_by', 'balancing_at')
            ->where('department_id', $departmentId)
            ->where('status_id', 1)
            ->orderBy('balancing_at', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->groupBy('import_id');
    }

    /** Tổng số đã cân đối của một phiếu nhập - tính lại từ DB lúc ghi. */
    private function balancedOf($import): float
    {
        return (float) DB::table('chemical_balancings')
            ->where('import_id', $import->id)
            ->where('status_id', 1)
            ->sum('balancing_amount');
    }

    /**
     * Chênh lệch tồn hiện tại của một phiếu nhập (có thể âm khi đã xuất vượt).
     *
     * Dùng lúc ghi cân đối - tính lại từ DB thay vì tin số trên form.
     */
    private function gapOf($import): float
    {
        $out = (float) DB::table('chemical_exports')
            ->where('import_id', $import->id)
            ->where('status_id', 1)
            ->sum('amount');

        return (float) $import->amount + $this->balancedOf($import) - $out;
    }

    /**
     * Năm cấp định khu của phòng ban, cho bộ lọc Kho/Phòng -> Kệ/Tủ -> Cột -> Tầng -> Vị Trí.
     *
     * Mỗi cấp mang sẵn id của các cấp trên nên phần lọc dây chuyền làm được hoàn toàn
     * ở trình duyệt, không phải tải lại trang mỗi lần đổi lựa chọn.
     */
    private function zoneOptions(int $departmentId): array
    {
        $of = fn (string $table, array $columns) => DB::table($table)
            ->select($columns)
            ->where('department_id', $departmentId)
            ->where('status_id', 1)
            ->orderBy('name', 'asc')
            ->get();

        // Ô giao cho bộ phận khác (kèm hàng của họ, chỉ xem) + ô phòng khác giao cho phòng này (LocationShare)
        return \App\Support\LocationShare::extendZones([
            'warehouses' => \App\Support\RoomLayout::attach($of('warehouses', ['id', 'code', 'name', 'layout_width', 'layout_depth', 'layout_polygon', 'layout_door_wall', 'layout_door_offset', 'layout_door'])),
            'shelves' => $of('shelves', ['id', 'code', 'name', 'warehouse_id', 'tier_order', 'layout_x', 'layout_y', 'layout_width', 'layout_depth', 'layout_height', 'layout_rotation']),
            'columns' => $of('columns', ['id', 'code', 'name', 'warehouse_id', 'shelf_id', 'position']),
            'tiers' => $of('tiers', ['id', 'code', 'name', 'warehouse_id', 'shelf_id', 'column_id', 'position']),
            'locations' => $this->locationOptions($departmentId),
            'foreign' => \App\Support\RoomLayout::foreign($departmentId, self::LOCATION_TYPE),
        ], $departmentId, self::LOCATION_TYPE);
    }

    /**
     * Chỉ lấy các ô đã khai loại lưu trữ là HOÁ CHẤT. Ô chưa khai loại là "Dùng chung"
     * nên vẫn lấy - định khu cũ chưa phân loại không bị biến mất khỏi màn hình này.
     */
    private function locationOptions(int $departmentId)
    {
        return DB::table('locations')
            ->select(['id', 'code', 'warehouse_id', 'shelf_id', 'column_id', 'tier_id', 'position', 'depth', 'layer', 'item_type', 'zone_type', 'color'])
            ->where('department_id', $departmentId)
            ->where('status_id', 1)
            ->where(fn ($query) => $query->whereNull('item_type')->orWhere('item_type', self::LOCATION_TYPE))
            ->orderBy('code', 'asc')
            ->get()
            // Màu dải đầu thẻ vị trí trên sơ đồ tab Theo định khu (inventory/shared/zoneGrid)
            ->map(function ($loc) {
                $loc->badge = \App\Support\ZoneType::badge($loc->id, $loc->zone_type, $loc->color);

                return $loc;
            });
    }

    /** Cộng dồn tồn của các mã xuất nhập về từng hoá chất trong danh mục. */
    private function stockByChemical($datas)
    {
        return $datas
            ->groupBy('category_id')
            ->map(function ($rows) {
                $first = $rows->first();
                $inStock = $rows->filter(fn ($row) => $row->remaining > self::EPSILON);

                return (object) [
                    // Khoá của dòng cộng dồn, nút Biểu Đồ gửi lên chart() theo id này
                    'category_id' => (int) $first->category_id,
                    'category_code' => $first->category_code,
                    'chem_name' => $first->chem_name,
                    'unit' => $first->unit_short_name ?: $first->unit_name,
                    'imported' => (float) $rows->sum('imported'),
                    'balanced' => (float) $rows->sum('balanced'),
                    'used' => (float) $rows->sum('used'),
                    'cancelled' => (float) $rows->sum('cancelled'),
                    'remaining' => (float) $rows->sum('remaining'),
                    // Chỉ số của kỳ, cộng thẳng từ các mã xuất nhập nên luôn khớp bảng theo mã
                    'opening' => (float) $rows->sum('opening'),
                    'period_imported' => (float) $rows->sum('period_imported'),
                    'period_balanced' => (float) $rows->sum('period_balanced'),
                    'period_used' => (float) $rows->sum('period_used'),
                    'period_cancelled' => (float) $rows->sum('period_cancelled'),
                    'closing' => (float) $rows->sum('closing'),
                    'code_count' => $rows->count(),
                    'in_stock_count' => $inStock->count(),
                    // Hạn dùng gần nhất trong các phiếu còn tồn - phần cần dùng trước
                    'nearest_expiry' => $inStock->whereNotNull('expired_date')->min('expired_date'),
                    'alert_count' => $rows->whereIn('state', ['low', 'near', 'expired', 'over'])->count(),
                ];
            })
            ->sortBy('chem_name')
            ->values();
    }

    /**
     * Trạng thái tồn của một mã xuất nhập, xét theo thứ tự ưu tiên:
     * âm kho -> hết hàng -> hết hạn -> sắp hết hạn -> sắp hết -> còn hàng.
     */
    private function stateOf($row): string
    {
        // Đã xuất vượt lượng nhập (được phép tối đa 5%) - cần cân đối lại
        if ($row->gap < -self::EPSILON) {
            return 'over';
        }

        if ($row->remaining <= self::EPSILON) {
            return 'out';
        }

        if ($row->days_to_expiry !== null) {
            if ($row->days_to_expiry < 0) {
                return 'expired';
            }

            if ($row->days_to_expiry <= self::NEAR_EXPIRY_DAYS) {
                return 'near';
            }
        }

        /*
        | "Sắp hết" ưu tiên ngưỡng tồn tối thiểu do PHÒNG BAN khai trong chemical_department_categories:
        | 20% của 1000 lít khác hẳn 20% của 100 ml. Phòng chưa khai thì giữ nguyên cách cũ
        | là tính theo tỉ lệ, nên hành vi không đổi cho tới khi có người khai ngưỡng.
        */
        if ($row->min_stock !== null) {
            return $row->remaining <= $row->min_stock ? 'low' : 'in';
        }

        if ($row->effective > 0 && $row->remaining <= $row->effective * self::LOW_STOCK_RATIO) {
            return 'low';
        }

        return 'in';
    }

    /** Các lần NHẬP của một hoá chất, tính đến hết ngày cuối kỳ (kể cả trước kỳ, để tính tồn đầu kỳ). */
    private function chartImports(int $departmentId, int $categoryId, string $to)
    {
        return DB::table('chemical_imports')
            ->select('imported_date as at', 'amount')
            ->where('department_id', $departmentId)
            ->where('category_id', $categoryId)
            ->where('status_id', 1)
            ->where('is_checked', 1)
            ->whereDate('imported_date', '<=', $to)
            ->get();
    }

    /**
     * Các lần SỬ DỤNG / HUỶ của một hoá chất, tính đến hết ngày cuối kỳ.
     *
     * Phiếu sử dụng chỉ trỏ tới mã xuất nhập nên phải join ngược về chemical_imports
     * mới biết nó thuộc hoá chất nào; phiếu nhập đã khoá thì phần đã xuất của nó cũng
     * không tính, đúng như cách stockByCode() bỏ qua các phiếu nhập status_id = 0.
     */
    private function chartExports(int $departmentId, int $categoryId, string $to)
    {
        return DB::table('chemical_exports')
            ->join('chemical_imports', 'chemical_exports.import_id', '=', 'chemical_imports.id')
            ->select(
                'chemical_exports.exported_date as at',
                'chemical_exports.amount',
                'chemical_exports.type'
            )
            ->where('chemical_exports.department_id', $departmentId)
            ->where('chemical_exports.status_id', 1)
            ->where('chemical_imports.category_id', $categoryId)
            ->where('chemical_imports.status_id', 1)
            ->where('chemical_imports.is_checked', 1)
            ->whereDate('chemical_exports.exported_date', '<=', $to)
            ->get();
    }

    /** Các lần CÂN ĐỐI của một hoá chất, tính đến hết ngày cuối kỳ. */
    private function chartBalancings(int $departmentId, int $categoryId, string $to)
    {
        return DB::table('chemical_balancings')
            ->join('chemical_imports', 'chemical_balancings.import_id', '=', 'chemical_imports.id')
            ->select(
                'chemical_balancings.balancing_at as at',
                'chemical_balancings.balancing_amount as amount'
            )
            ->where('chemical_balancings.department_id', $departmentId)
            ->where('chemical_balancings.status_id', 1)
            ->where('chemical_imports.category_id', $categoryId)
            ->where('chemical_imports.status_id', 1)
            ->where('chemical_imports.is_checked', 1)
            ->whereDate('chemical_balancings.balancing_at', '<=', $to)
            ->get();
    }

    /* ==================================================================
     | FILE ĐÍNH KÈM PHIẾU NHẬP - xem / đổi trạng thái ngay trên màn hình tồn kho.
     | Bảng chung với màn hình Nhập Hoá Chất (chemical_import_attachments); ở đây chỉ
     | cho xem và đổi trạng thái Đang sử dụng / Ngưng sử dụng, không upload / xoá.
     ================================================================== */

    /** [chemical_import_id => collection file] cho các mã xuất nhập đang hiển thị. */
    private function attachmentsFor($importIds)
    {
        return DB::table('chemical_import_attachments')
            ->whereIn('chemical_import_id', $importIds)
            ->orderBy('id')
            ->get()
            ->groupBy('chemical_import_id');
    }

    public function downloadAttachment($id)
    {
        $attachment = DB::table('chemical_import_attachments')
            ->join('chemical_imports', 'chemical_import_attachments.chemical_import_id', '=', 'chemical_imports.id')
            ->where('chemical_import_attachments.id', $id)
            ->where('chemical_imports.department_id', $this->departmentId())
            ->select('chemical_import_attachments.*')
            ->first();

        if (! $attachment) {
            abort(404, 'Không tìm thấy file đính kèm.');
        }

        if (! Storage::exists($attachment->file_path)) {
            abort(404, 'File không tồn tại trên hệ thống lưu trữ.');
        }

        return Storage::response($attachment->file_path, $attachment->file_name, [
            'Content-Disposition' => 'inline; filename="'.$attachment->file_name.'"',
        ]);
    }

    public function toggleAttachmentStatus(Request $request)
    {
        $attachment = DB::table('chemical_import_attachments')
            ->join('chemical_imports', 'chemical_import_attachments.chemical_import_id', '=', 'chemical_imports.id')
            ->where('chemical_import_attachments.id', $request->id)
            ->where('chemical_imports.department_id', $this->departmentId())
            ->select('chemical_import_attachments.*', 'chemical_imports.code as import_code')
            ->first();

        if (! $attachment) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy file đính kèm.'], 404);
        }

        $wasActive = ! isset($attachment->is_active) || $attachment->is_active;
        $newActive = $wasActive ? 0 : 1;

        DB::table('chemical_import_attachments')->where('id', $attachment->id)->update([
            'is_active' => $newActive,
            'status_changed_by' => $this->actor(),
            'status_changed_at' => now(),
            'updated_at' => now(),
        ]);

        AuditTrialController::log(
            'Đổi trạng thái tài liệu',
            'chemical_imports',
            $attachment->chemical_import_id,
            $attachment->import_code,
            'File "'.$attachment->file_name.'": '
                .($wasActive ? 'Đang sử dụng' : 'Ngưng sử dụng').' -> '
                .($newActive ? 'Đang sử dụng' : 'Ngưng sử dụng')
        );

        return response()->json(['success' => true, 'is_active' => $newActive]);
    }

    private function departmentId(): int
    {
        return (int) (session('user')['selected_department_id'] ?? 0);
    }

    private function actor(): string
    {
        return \App\Support\Signer::actor();
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 4, '.', ','), '0'), '.');
    }

    public function uploadAttachment(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'id' => 'required|integer',
            'attachments' => 'required|array',
            'attachments.*' => 'file|max:20480',
        ]);

        $departmentId = $this->departmentId();
        $import = \Illuminate\Support\Facades\DB::table('chemical_imports')
            ->where('id', $request->id)
            ->where('department_id', $departmentId)
            ->first();

        if (! $import) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy phiếu nhập.']);
        }

        $newFiles = [];

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                if ($file->isValid()) {
                    $originalName = $file->getClientOriginalName();
                    $fileSize = $file->getSize();
                    $fileType = $file->getClientMimeType() ?: $file->getClientOriginalExtension();
                    $path = $file->store('public/chemical_imports');
                    \App\Support\AttachmentBackup::copy($path, 'chemical_imports');

                    $attachmentId = \Illuminate\Support\Facades\DB::table('chemical_import_attachments')->insertGetId([
                        'chemical_import_id' => $import->id,
                        'file_name' => $originalName,
                        'file_path' => $path,
                        'file_size' => $fileSize,
                        'file_type' => $fileType,
                        'created_by' => $this->actor(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $newFiles[] = [
                        'id' => $attachmentId,
                        'file_name' => $originalName,
                        'created_by' => $this->actor(),
                        'created_at' => now()->format('d/m/Y H:i'),
                        'is_active' => 1,
                        'url' => route('pages.inventory.chemicalInventory.downloadAttachment', ['id' => $attachmentId]),
                    ];
                }
            }
        }

        if (empty($newFiles)) {
            return response()->json(['success' => false, 'message' => 'Không có file nào được tải lên.']);
        }

        if (method_exists($this, 'writeHistory')) {
            $this->writeHistory((int) $import->id, 'Điều chỉnh', 'Đã đính kèm thêm ' . count($newFiles) . ' file.');
        }

        \App\Http\Controllers\Pages\AuditTrail\AuditTrialController::log(
            'Điều chỉnh',
            'chemical_imports',
            $import->id,
            $import->code,
            'Đính kèm thêm ' . count($newFiles) . ' file'
        );

        return response()->json(['success' => true, 'files' => $newFiles]);
    }
}
