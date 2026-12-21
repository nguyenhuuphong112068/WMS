<?php

namespace App\Http\Controllers\Pages\Export;

use App\Http\Controllers\Concerns\TransferSigning;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Pages\AuditTrail\AuditTrialController;
use App\Support\AttachmentBackup;
use App\Support\DepartmentStandard;
use App\Support\ListRange;
use App\Support\ProductList;
use App\Support\StandardCode;
use App\Support\StandardTransferSignFlow;
use App\Support\TitleSuggestions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * SỬ DỤNG - SỬ DỤNG CHẤT CHUẨN
 *
 * Ghi nhận từng lần lấy chất chuẩn ra khỏi kho từ một ống chuẩn cụ thể để sử dụng cho
 * phép thử (type = export). Chất chuẩn hỏng / hết hạn KHÔNG lập phiếu "Loại bỏ" ở đây nữa
 * mà đi quy trình Cách ly -> Loại bỏ - Chờ huỷ -> Huỷ (StandardQuarantineController): dòng
 * type = cancel trong sổ là dòng trừ tồn do phiếu cách ly sinh ra (quarantine_id) hoặc dữ liệu cũ.
 *
 * Mã ống chuẩn không sinh mới - lấy đúng mã của phiếu nhập được xuất ra.
 * Phiếu chỉ khoá (deActive) chứ không xoá cứng; phiếu đã khoá không trừ tồn.
 *
 * Ba quy tắc của nghiệp vụ xuất chất chuẩn:
 * - Chỉ được CHỌN ống còn hạn sử dụng và còn tồn > 0.
 * - Chất chuẩn có khai hạn dùng mặc định thì phải xác định HẠN DÙNG NỘI BỘ (hạn sau
 *   khi mở ống) ở màn hình Tồn Kho trước khi dùng.
 * - Được XUẤT VƯỢT tồn tối đa 5% để bù sai số cân đong. Phần vượt làm tồn bị âm,
 *   xử lý bằng chức năng Cân Đối ở màn hình Tồn Kho Chất Chuẩn.
 */
class StandardExportController extends Controller
{
    use TransferSigning;

    private const TABLE = 'standard_exports';

    private const HISTORY_TABLE = 'standard_export_histories';

    private const TRANSFER_REQUEST_TABLE = 'standard_transfer_requests';

    private const TRANSFER_ITEM_TABLE = 'standard_transfer_items';

    private const LABEL = 'phiếu sử dụng chất chuẩn';

    /** Quyền sửa một dòng đã ghi ở tab Sổ sử dụng chất chuẩn (nút Sửa + chặn ở update()). */
    public const UPDATE_PERMISSION = 'export_standard_update';

    /** Các trường được theo dõi thay đổi, dùng làm nhãn trong lịch sử điều chỉnh. */
    private const FIELDS = [
        'code' => 'Mã ống chuẩn',
        'group_id' => 'Tổ',
        'amount' => 'Số lượng',
        'type' => 'Loại phiếu',
        'product_name' => 'Tên sản phẩm',
        'batch_no' => 'Số lô',
        'testing' => 'Chỉ tiêu',
        'reason' => 'Lý do loại bỏ',
    ];

    /** Sai số cho phép khi so số lượng xuất với tồn (cột decimal 15,4). */
    private const EPSILON = 0.00005;

    /** Được xuất vượt tồn còn lại tối đa ngần này (5%). */
    private const OVER_ISSUE_RATIO = 0.05;

    public const TYPES = [
        'export' => 'Sử dụng',
        'cancel' => 'Loại bỏ',
    ];

    /** Loại phiếu được chọn ở form Sử Dụng - "Loại bỏ" chỉ còn sinh từ phiếu cách ly chất chuẩn hỏng. */
    private const FORM_TYPES = ['export'];

    /**
     * Trạng thái đề nghị chuyển liên phòng ban còn DỞ DANG - bộ lọc khoảng ngày luôn
     * giữ lại các đề nghị này dù đã ngoài khoảng lọc.
     */
    private const TRANSFER_PENDING_STATUSES = ['draft', 'pending_sign', 'pending', 'partial'];

    /** Trạng thái phiếu liên phòng ban CHƯA tới phòng nhận - ẩn khỏi danh sách "gửi đến". */
    private const TRANSFER_UNSENT_STATUSES = ['draft', 'pending_sign', 'canceled'];

    /** Trạng thái phiếu liên phòng ban phòng nhận CÒN PHẢI cấp phát - tab con "Chờ xử lý" của card gửi đến. */
    private const TRANSFER_ISSUE_STATUSES = ['pending', 'partial'];

    /** Đề nghị cấp phát chuẩn của Tổ còn DỞ DANG. */
    private const REQ_PENDING_STATUSES = ['pending', 'partial'];

    public function index(Request $request)
    {
        $departmentId = $this->departmentId();

        // Sổ sử dụng chỉ lấy đúng một trang trong khoảng ngày đang lọc (mặc định 30 ngày
        // gần nhất), không nạp toàn bộ phiếu sử dụng của phòng như trước.
        $bookRange = ListRange::of($request, 'book_');
        $bookKeyword = ListRange::keyword($request, 'book_');
        $bookPerPage = ListRange::perPage($request, 'book_');

        $datas = DB::table(self::TABLE)
            ->leftJoin('standard_imports', self::TABLE.'.import_id', '=', 'standard_imports.id')
            ->leftJoin('standard_categories', 'standard_imports.category_id', '=', 'standard_categories.id')
            ->leftJoin('standard_names', 'standard_categories.chem_names_id', '=', 'standard_names.id')
            // Đơn vị tính khai ở danh mục chất chuẩn CỦA PHÒNG, không còn ở danh mục chung
            ->tap(fn ($query) => DepartmentStandard::joinUnit($query, $departmentId, 'standard_imports.category_id'))
            ->leftJoin('groups', self::TABLE.'.group_id', '=', 'groups.id')
            ->select(
                self::TABLE.'.*',
                'standard_categories.code as category_code',
                'standard_categories.version as category_version',
                'standard_categories.groups',
                'standard_names.name as standard_name',
                'units.short_name as unit_short_name',
                'units.name as unit_name',
                'standard_imports.amount as import_amount',
                'standard_imports.batch_no as standard_batch_no',
                'standard_imports.expired_date',
                'standard_imports.group_code',
                'groups.name as group_name',
                'quarantines.code as quarantine_code',
                'quarantines.app_status as quarantine_status'
            )
            ->leftJoin(StandardQuarantineController::TABLE.' as quarantines', self::TABLE.'.quarantine_id', '=', 'quarantines.id')
            ->where(self::TABLE.'.department_id', $departmentId)
            ->tap(ListRange::dateFilter(self::TABLE.'.created_at', $bookRange))
            ->tap(ListRange::search([
                self::TABLE.'.code',
                'standard_categories.code',
                'standard_names.name',
                self::TABLE.'.product_name',
                self::TABLE.'.batch_no',
                self::TABLE.'.testing',
            ], $bookKeyword))
            ->orderBy(self::TABLE.'.created_at', 'desc')
            ->orderBy(self::TABLE.'.id', 'desc')
            ->paginate($bookPerPage, ['*'], ListRange::pageName('book_'))
            ->withQueryString();

        /*
        | Đề nghị cấp phát chuẩn của các Tổ - 3 tab con, mỗi tab một paginator riêng:
        | - Chưa gửi  (Lưu tạm)                    : luôn hiện đủ, không lọc ngày (rdraft_).
        | - Chờ xử lý (Chờ cấp phát / Cấp một phần): luôn hiện đủ, không lọc ngày (rpend_).
        | - Đã xử lý  (Đã cấp đủ / Từ chối / Đã huỷ): lọc theo ngày lập (req_).
        | Tab con đang mở giữ trên URL (rsub = draft | done, trống = Chờ xử lý).
        */
        $reqRange = ListRange::of($request, 'req_');
        $reqPerPage = ListRange::perPage($request, 'req_');

        $reqBase = fn () => DB::table('standard_request_lists')
            ->leftJoin('groups', 'standard_request_lists.group_id', '=', 'groups.id')
            ->select(
                'standard_request_lists.*',
                'groups.name as group_name'
            )
            ->where('standard_request_lists.department_id', $departmentId)
            ->orderBy('standard_request_lists.created_at', 'desc');

        $reqDraft = $reqBase()
            ->where('standard_request_lists.status', 'draft')
            ->paginate(ListRange::perPage($request, 'rdraft_'), ['*'], ListRange::pageName('rdraft_'))
            ->withQueryString();

        $reqPending = $reqBase()
            ->whereIn('standard_request_lists.status', self::REQ_PENDING_STATUSES)
            ->paginate(ListRange::perPage($request, 'rpend_'), ['*'], ListRange::pageName('rpend_'))
            ->withQueryString();

        $reqDone = $reqBase()
            ->whereNotIn('standard_request_lists.status', array_merge(['draft'], self::REQ_PENDING_STATUSES))
            ->tap(ListRange::dateFilter('standard_request_lists.created_at', $reqRange))
            ->paginate($reqPerPage, ['*'], ListRange::pageName('req_'))
            ->withQueryString();

        // Modal chi tiết / sửa dựng cho mọi phiếu đang hiện ở cả 3 tab con
        $requests = collect($reqDraft->items())
            ->merge($reqPending->items())
            ->merge($reqDone->items());

        $requestItems = DB::table('standard_request_items')
            ->leftJoin('standard_request_lists', 'standard_request_items.request_list_id', '=', 'standard_request_lists.id')
            ->leftJoin('standard_categories', 'standard_request_items.category_id', '=', 'standard_categories.id')
            ->leftJoin('standard_names', 'standard_categories.chem_names_id', '=', 'standard_names.id')
            ->leftJoin('standard_imports', 'standard_request_items.import_id', '=', 'standard_imports.id')
            ->leftJoin('locations', 'standard_imports.location_id', '=', 'locations.id')
            ->leftJoin('user_management', 'standard_request_items.analyst_id', '=', 'user_management.id')
            ->leftJoin('purposes', 'standard_request_items.purpose_id', '=', 'purposes.id')
            ->leftJoin('suppliers', 'standard_request_items.supplier_id', '=', 'suppliers.id')
            ->leftJoin('manufacturers', 'standard_categories.manufacturers_id', '=', 'manufacturers.id')
            ->where('standard_request_items.active', 1)
            ->select(
                'standard_request_items.*',
                'standard_names.name as standard_name',
                'standard_categories.code as category_code',
                'standard_categories.version as category_version',
                'standard_imports.batch_no',
                'standard_imports.expired_date as import_expired_date',
                'locations.code as location_code',
                'locations.zone_type as location_zone_type',
                DB::raw("CONCAT(user_management.fullName, ' (', user_management.userName, ')') as analyst_name"),
                'purposes.name as purpose_name',
                DB::raw('COALESCE(suppliers.name, manufacturers.name) as supplier_name')
            )
            // Chỉ lấy dòng của đúng những đề nghị đang hiển thị trên trang (đã phân trang
            // ở trên), không kéo toàn bộ lịch sử của phòng ban về nữa.
            ->whereIn('standard_request_items.request_list_id', $requests->pluck('id'))
            ->get();

        $usedExports = DB::table(self::TABLE)
            ->whereIn('request_item_id', $requestItems->pluck('id'))
            ->where('type', 'export')
            ->select('id', 'request_item_id', 'amount', 'created_by', 'created_at')
            ->get()
            ->keyBy('request_item_id');

        $requestItems = $requestItems->map(function ($item) use ($usedExports) {
            $exp = $usedExports->get($item->id);
            $item->is_used = ($item->status === 'used') || ($exp !== null);
            $item->used_by = $exp ? $exp->created_by : null;
            $item->used_at = $exp ? $exp->created_at : null;
            $item->used_amount = $exp ? (float) $exp->amount : null;
            return $item;
        })->groupBy('request_list_id');

        $groups = DB::table('groups')
            ->where('department_id', $departmentId)
            ->where('status_id', 1)
            ->orderBy('name')
            ->get();

        $productNames = DB::table('product_names')
            ->where('status_id', 1)
            ->orderBy('name')
            ->get();

        $analysts = $this->analystOptions($departmentId);

        $packagingSpecs = DB::table('packaging_specifications')
            ->where('status_id', 1)
            ->orderBy('name')
            ->get();

        $purposes = DB::table('purposes')
            ->where('status_id', 1)
            ->orderBy('name')
            ->get();

        $suppliers = DB::table('suppliers')
            ->where('status_id', 1)
            ->orderBy('name')
            ->get();

        $units = DB::table('units')
            ->where('status_id', 1)
            ->orderBy('name')
            ->get();

        // Chất chuẩn phòng mình đã khai ở tab "Chất Chuẩn Của Phòng": phạm vi của picker bên dưới,
        // và dùng để cảnh báo trên bảng liên phòng ban khi có mục "chờ nhận" mà phòng chưa khai.
        $declaredCategoryIds = $this->declaredCategoryIds($departmentId);

        $standardCategories = DB::table('standard_categories')
            ->leftJoin('standard_names', 'standard_categories.chem_names_id', '=', 'standard_names.id')
            ->leftJoin('manufacturers', 'standard_categories.manufacturers_id', '=', 'manufacturers.id')
            ->tap(fn ($query) => DepartmentStandard::joinUnit($query, $departmentId, 'standard_categories.id'))
            ->select(
                'standard_categories.id',
                'standard_categories.code',
                'standard_categories.version',
                'standard_categories.manufacturers_id',
                'standard_names.name as standard_name',
                'manufacturers.name as manufacturer_name',
                'units.short_name as unit_short_name',
                'units.name as unit_name'
            )
            ->where('standard_categories.status_id', 1)
            // "Danh mục chuẩn tồn của phòng" chỉ gồm chuẩn phòng đã khai ở Chất Chuẩn Của Phòng
            ->whereIn('standard_categories.id', $declaredCategoryIds)
            ->orderBy('standard_names.name')
            ->get();

        $availableImports = $this->importOptions($departmentId);

        // Tính tồn kho theo từng chất chuẩn từ $availableImports (chuẩn xác 100% như màn hình Tồn kho)
        $inventoryByCategory = $availableImports->groupBy('category_id')
            ->map(function ($group) {
                return [
                    'total_remaining' => (float) $group->sum('remaining'),
                    'total_tubes' => (int) $group->where('remaining', '>', 0.00005)->count(),
                    'latest_import' => $group->first(),
                ];
            });

        // Tên chỉ tiêu tra một lần cho cả danh mục (trước đây mỗi chất chuẩn còn tồn một truy vấn)
        $purposeNames = DB::table('purposes')->pluck('name', 'id');

        $departmentStandardInventory = $standardCategories->map(function ($cat) use ($inventoryByCategory, $purposeNames) {
            $inv = $inventoryByCategory[$cat->id] ?? null;
            $latest = $inv['latest_import'] ?? null;
            $unitName = $cat->unit_short_name ?: $cat->unit_name;

            $spec = '—';
            $purId = null;
            $purName = '—';
            $criteriaNames = [];

            if ($latest) {
                if (!empty($latest->amount)) {
                    $spec = (float) $latest->amount . ' ' . $unitName;
                }
                if (!empty($latest->purpose_id)) {
                    $pVal = $latest->purpose_id;
                    $ids = is_array($pVal) ? $pVal : json_decode((string) $pVal, true);
                    if (!is_array($ids)) {
                        $ids = is_numeric($pVal) ? [(int) $pVal] : [];
                    }
                    if (!empty($ids)) {
                        $purId = (int) $ids[0];
                        $criteriaNames = collect($ids)->map(fn ($id) => $purposeNames[$id] ?? null)
                            ->filter()->unique()->values()->all();
                        $purName = implode(', ', $criteriaNames);
                    }
                }
            }

            $cat->specification = $spec;
            $cat->manufacturer_id = $cat->manufacturers_id ?? null;
            $cat->purpose_id = $purId;
            $cat->purpose_name = $purName;
            $cat->criteria_names = $criteriaNames;
            $cat->total_remaining = $inv['total_remaining'] ?? 0;
            $cat->total_tubes = $inv['total_tubes'] ?? 0;

            return $cat;
        });

        // Đề nghị cấp phát chuẩn LIÊN PHÒNG BAN: đã gửi đi (mình là A) / cần cấp phát (mình là B)
        $transfer = $this->transferRequestsData($departmentId, $request);

        // Vị trí lưu CỦA CHÍNH PHÒNG MÌNH, dùng khi mình là A bấm Nhận (bước 3) - khác B
        // chọn hộ vị trí như cơ chế cũ, giờ luôn là phòng đang đăng nhập tự chọn cho mình.
        $transferOwnLocations = DepartmentStandard::locationOptions($departmentId);

        session()->put(['title' => 'SỬ DỤNG - SỬ DỤNG CHẤT CHUẨN']);

        // Chất chuẩn hỏng: tab "Cách ly - Loại bỏ - Huỷ" (StandardQuarantineController)
        $quarantine = StandardQuarantineController::paneData($departmentId, $request);

        // Không có ?tab= thì mở lại tab vừa thao tác (các action trả về ->with('activeTab', ...))
        $activeTab = $request->input('tab', session('activeTab'));
        if (!in_array($activeTab, ['use', 'book', 'request', 'transfer', 'quarantine'])) {
            $activeTab = 'use';
        }

        return view('pages.export.StandardExport.list', [
            'datas' => $datas,
            'requests' => $requests,
            'reqDraft' => $reqDraft,
            'reqPending' => $reqPending,
            'reqDone' => $reqDone,
            'requestItems' => $requestItems,
            'groups' => $groups,
            'productNames' => $productNames,
            'analysts' => $analysts,
            'packagingSpecs' => $packagingSpecs,
            'departmentStandardInventory' => $departmentStandardInventory,
            'availableImports' => $availableImports,
            'imports' => $availableImports,
            'purposes' => $purposes,
            // Gói Sản phẩm - Chỉ tiêu (Danh Mục Chất Chuẩn): thêm sẵn các dòng đề nghị cấp phát chuẩn nội bộ
            'productLists' => ProductList::rowsOfDepartment(ProductList::STANDARD, $departmentId, true),
            // Cột "Tồn" của modal Thêm Theo Sản Phẩm - Chỉ Tiêu: tồn phòng theo chất chuẩn (cùng nguồn Danh Mục Chuẩn Tồn)
            'productKitStock' => $inventoryByCategory->map(fn ($inv) => [
                'remaining' => $inv['total_remaining'],
                'tubes' => $inv['total_tubes'],
            ]),
            'suppliers' => $suppliers,
            'units' => $units,
            'checkers' => $this->checkerOptions($departmentId),
            'types' => self::TYPES,
            'standardGroups' => config('standard.groups'),
            'overIssuePercent' => (int) round(self::OVER_ISSUE_RATIO * 100),
            'adjustCounts' => $this->adjustCounts($departmentId),
            'activeTab' => $activeTab,
            // Tab "Sử dụng chuẩn": ống đã cấp cho các Tổ, chưa lập phiếu sử dụng
            'issuedStandards' => $this->issuedStandards($departmentId),
            'transferSent' => $transfer['sent'],
            'transferReceived' => $transfer['received'],
            'transferItems' => $transfer['items'],
            'transferSigns' => $transfer['signs'],
            'transferSignable' => $transfer['signable'],
            'transferBadgeCount' => $transfer['badgeCount'],
            'transferSentDone' => $transfer['sentDone'],
            'transferSentDoneRange' => $transfer['sentDoneRange'],
            'transferSentDonePerPage' => $transfer['sentDonePerPage'],
            'transferDone' => $transfer['done'],
            'transferDoneRange' => $transfer['doneRange'],
            'transferDonePerPage' => $transfer['donePerPage'],
            'transferDepartments' => $this->transferDepartmentOptions($departmentId),
            'transferTitles' => TitleSuggestions::recent(self::TRANSFER_REQUEST_TABLE, $departmentId),
            'transferOwnLocations' => $transferOwnLocations,
            'declaredCategoryIds' => $declaredCategoryIds,
            'currentDepartmentId' => $departmentId,
            'bookRange' => $bookRange,
            'bookKeyword' => $bookKeyword,
            'bookPerPage' => $bookPerPage,
            'reqRange' => $reqRange,
            'reqPerPage' => $reqPerPage,
            'quarantineRows' => $quarantine['rows'],
            'quarantineRange' => $quarantine['range'],
            'quarantineKeyword' => $quarantine['keyword'],
            'quarantinePerPage' => $quarantine['perPage'],
            'quarantineStatus' => $quarantine['status'],
            'quarantineCounts' => $quarantine['counts'],
            'quarantineBadge' => $quarantine['badge'],
            'quarantinePendingLocations' => $quarantine['pendingLocations'],
            'quarantineRejectedLocations' => $quarantine['rejectedLocations'],
            'quarantineReturnLocations' => $quarantine['returnLocations'],
        ]);
    }

    /**
     * TRA ỐNG THEO MÃ ỐNG CHUẨN - quét mã vạch trên nhãn hoặc gõ tay mã.
     *
     * Trả về đúng ống của phòng ban đang đứng kèm cờ có xuất được hay không. Điều kiện
     * xuất được lấy nguyên từ importOptions() - cùng một nguồn với ô chọn phiếu nhập
     * trên form, để quét mã và chọn tay không bao giờ cho hai kết quả khác nhau.
     */
    public function lookup(Request $request)
    {
        $code = trim((string) $request->code);

        if ($code === '') {
            return response()->json(['ok' => false, 'reason' => 'Vui lòng quét mã vạch trên nhãn hoặc nhập mã ống chuẩn.']);
        }

        $import = $this->importOptions($this->departmentId())->firstWhere('code', $code);

        if (! $import) {
            return response()->json([
                'ok' => false,
                'reason' => 'Không tìm thấy mã ống chuẩn "'.$code.'" trong kho của phòng ban này, '
                    .'hoặc phiếu nhập đã bị khoá.',
            ]);
        }

        return response()->json([
            'ok' => (bool) $import->selectable,
            'id' => $import->id,
            'code' => $import->code,
            // Khoá chem_name giữ đúng tên mà pages/export/shared/assets.blade.php đang đọc,
            // để phần quét mã dùng chung một đoạn JS với màn Sử Dụng Hoá Chất.
            'chem_name' => $import->standard_name ?: '—',
            'category_code' => $import->category_code ?: '—',
            'batch_no' => $import->batch_no ?: '—',
            'remaining' => $this->number($import->remaining).' '.($import->unit_short_name ?: ''),
            'expired_date' => $import->expired_date
                ? \Carbon\Carbon::parse($import->expired_date)->format('d/m/Y')
                : '—',
            'reason' => $import->selectable ? null : $this->notSelectableReason($import),
        ]);
    }

    /** Vì sao một ống không xuất được, viết đúng cách xử lý tiếp theo cho người dùng. */
    private function notSelectableReason($import): string
    {
        if ($import->expired) {
            return 'Ống chuẩn '.$import->code.' đã hết hạn sử dụng ngày '
                .\Carbon\Carbon::parse($import->expired_date)->format('d/m/Y')
                .' nên không xuất ra sử dụng được.';
        }

        if ($import->waiting_internal) {
            return 'Ống chuẩn '.$import->code.' chưa xác định hạn dùng nội bộ. Vào màn hình Tồn Kho Chất Chuẩn, '
                .'tab "Chưa Xác Định Hạn Nội Bộ" để xác định trước.';
        }

        return 'Ống chuẩn '.$import->code.' đã hết tồn, vui lòng quét ống khác.';
    }

    /**
     * LẤY DANH SÁCH CHUẨN ĐÃ ĐƯỢC CẤP PHÁT CHO MỘT TỔ (AJAX)
     *
     * Nhân viên thuộc tổ chỉ được nhìn thấy và sử dụng chuẩn đã được cấp phát cho tổ mình.
     */
    public function getIssuedStandards(Request $request)
    {
        $groupId = (int) $request->group_id;

        if (!$groupId) {
            return response()->json(['standards' => []]);
        }

        return response()->json(['standards' => $this->issuedStandards($this->departmentId(), $groupId)]);
    }

    /**
     * Ống chuẩn kho đã cấp phát cho các Tổ của phòng mà CHƯA lập phiếu sử dụng - nguồn của
     * tab "Sử dụng chuẩn" (mọi tổ, $groupId = null) và của getIssuedStandards (một tổ).
     */
    private function issuedStandards(int $departmentId, ?int $groupId = null)
    {
        $issuedItems = DB::table('standard_request_items')
            ->join('standard_request_lists', 'standard_request_items.request_list_id', '=', 'standard_request_lists.id')
            ->leftJoin('groups', 'standard_request_lists.group_id', '=', 'groups.id')
            ->leftJoin('standard_imports', 'standard_request_items.import_id', '=', 'standard_imports.id')
            ->leftJoin('locations', 'standard_imports.location_id', '=', 'locations.id')
            ->leftJoin('standard_categories', 'standard_request_items.category_id', '=', 'standard_categories.id')
            ->leftJoin('standard_names', 'standard_categories.chem_names_id', '=', 'standard_names.id')
            ->tap(fn ($query) => DepartmentStandard::joinUnit($query, $departmentId, 'standard_request_items.category_id'))
            ->leftJoin('user_management', 'standard_request_items.analyst_id', '=', 'user_management.id')
            ->leftJoin('purposes', 'standard_request_items.purpose_id', '=', 'purposes.id')
            ->leftJoin('suppliers', 'standard_request_items.supplier_id', '=', 'suppliers.id')
            ->leftJoin('manufacturers', 'standard_categories.manufacturers_id', '=', 'manufacturers.id')
            ->where('standard_request_items.active', 1)
            ->select(
                'standard_request_items.*',
                'standard_imports.amount as import_amount',
                'standard_imports.potency',
                'standard_imports.moisture',
                'standard_imports.standard_form',
                'standard_imports.expiry_type',
                'standard_imports.weight_controlled',
                'standard_imports.gross_weight_before',
                'standard_categories.code as category_code',
                'standard_categories.version as category_version',
                'standard_names.name as standard_name',
                'units.short_name as unit_short_name',
                'units.name as unit_name',
                'units.unit_group',
                'standard_imports.batch_no',
                'standard_imports.expired_date as import_expired_date',
                'locations.code as location_code',
                'locations.zone_type as location_zone_type',
                DB::raw("CONCAT(user_management.fullName, ' (', user_management.userName, ')') as analyst_name"),
                'purposes.name as purpose_name',
                DB::raw('COALESCE(suppliers.name, manufacturers.name) as supplier_name'),
                'standard_request_lists.code as request_code',
                'standard_request_lists.group_id',
                'groups.name as group_name'
            )
            ->where('standard_request_lists.department_id', $departmentId)
            ->when($groupId, fn ($query) => $query->where('standard_request_lists.group_id', $groupId))
            ->where('standard_request_items.active', 1)
            ->where('standard_request_items.status', 'issued')
            ->whereNotNull('standard_request_items.import_id')
            // Ẩn ống chuẩn đã được lập phiếu sử dụng: mỗi ống cấp phát cho tổ chỉ dùng
            // một lần, tránh người sau chọn lại đúng ống người trước đã xuất.
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from(self::TABLE)
                    ->whereColumn(self::TABLE.'.request_item_id', 'standard_request_items.id')
                    ->where(self::TABLE.'.type', 'export');
            })
            ->orderBy('standard_request_items.issued_at', 'desc')
            ->get();

        $importIds = $issuedItems->pluck('import_id')->filter()->unique();
        $attachments = DB::table('standard_import_attachments')
            ->whereIn('standard_import_id', $importIds)
            ->select('id', 'standard_import_id', 'file_name')
            ->get()
            ->groupBy('standard_import_id');

        $used = $this->sumByImport(self::TABLE, 'amount', $departmentId);
        $balanced = $this->sumByImport('standard_balancings', 'balancing_amount', $departmentId);

        // Ống chuẩn đã từng có phiếu SỬ DỤNG: dùng để nhận ra lần sử dụng đầu tiên,
        // lúc đó ống kiểm soát khối lượng mới phải cân "Bì + Chuẩn".
        $everUsed = DB::table(self::TABLE)
            ->where('department_id', $departmentId)
            ->where('type', 'export')
            ->whereIn('import_id', $importIds)
            ->distinct()
            ->pluck('import_id')
            ->flip();

        $issuedItems->transform(function ($item) use ($attachments, $used, $balanced, $everUsed) {
            $item->attachments = $attachments->get($item->import_id, collect())->values();
            
            $amount = (float) $item->import_amount;
            $itemUsed = (float) ($used[$item->import_id] ?? 0);
            $itemBalanced = (float) ($balanced[$item->import_id] ?? 0);
            $item->actual_remaining = max($amount + $itemBalanced - $itemUsed, 0);

            // Chỉ hỏi khối lượng "Bì + Chuẩn" một lần: ống chưa từng xuất và chưa có số cân
            $item->is_first_use = ! $everUsed->has($item->import_id) && $item->gross_weight_before === null;
            // Cân luôn ra khối lượng: ĐVT thể tích / đếm thì số cân ghi theo mg (App\Support\StandardWeight)
            $item->weight_unit = \App\Support\StandardWeight::weightUnit($item->unit_group, $item->unit_short_name);

            return $item;
        });

        return $issuedItems;
    }

    /**
     * LẤY THÔNG TIN CATEGORY (QUI CÁCH, NSX, MỤC ĐÍCH)
     */
    /**
     * XUẤT EXCEL MỘT PHIẾU ĐỀ NGHỊ CẤP PHÁT CHUẨN NỘI BỘ
     *
     * Nút "Xuất Excel" ở chân modal chi tiết phiếu (requestDetailModal). Chỉ phiếu của phòng đang chọn.
     * File gồm thông tin phiếu và các dòng đề nghị (chất chuẩn, SL đề nghị / cấp phát, mã ống, sản phẩm,
     * chỉ tiêu, KNV, trạng thái, người / ngày cấp).
     */
    public function requestExport(Request $request)
    {
        $departmentId = $this->departmentId();

        $req = DB::table('standard_request_lists')
            ->leftJoin('groups', 'standard_request_lists.group_id', '=', 'groups.id')
            ->leftJoin('deparments', 'standard_request_lists.department_id', '=', 'deparments.id')
            ->where('standard_request_lists.id', (int) $request->query('id'))
            ->where('standard_request_lists.department_id', $departmentId)
            ->select('standard_request_lists.*', 'groups.name as group_name', 'deparments.name as department_name')
            ->first();

        if (! $req) {
            return redirect()->back()->with('error', 'Không tìm thấy phiếu đề nghị cấp phát chuẩn của phòng đang chọn!');
        }

        $items = DB::table('standard_request_items')
            ->leftJoin('standard_categories', 'standard_request_items.category_id', '=', 'standard_categories.id')
            ->leftJoin('standard_names', 'standard_categories.chem_names_id', '=', 'standard_names.id')
            ->leftJoin('standard_imports', 'standard_request_items.import_id', '=', 'standard_imports.id')
            ->leftJoin('user_management', 'standard_request_items.analyst_id', '=', 'user_management.id')
            ->leftJoin('purposes', 'standard_request_items.purpose_id', '=', 'purposes.id')
            ->leftJoin('suppliers', 'standard_request_items.supplier_id', '=', 'suppliers.id')
            ->leftJoin('manufacturers', 'standard_categories.manufacturers_id', '=', 'manufacturers.id')
            ->where('standard_request_items.active', 1)
            ->where('standard_request_items.request_list_id', $req->id)
            ->orderBy('standard_request_items.id')
            ->select(
                'standard_request_items.*',
                'standard_names.name as standard_name',
                'standard_categories.code as category_code',
                'standard_imports.batch_no',
                DB::raw("CONCAT(user_management.fullName, ' (', user_management.userName, ')') as analyst_name"),
                'purposes.name as purpose_name',
                DB::raw('COALESCE(suppliers.name, manufacturers.name) as supplier_name')
            )
            ->get();

        $statusLabels = [
            'draft' => 'Lưu tạm', 'pending' => 'Chờ cấp phát', 'partial' => 'Cấp một phần', 'completed' => 'Đã cấp đủ',
            'rejected' => 'Từ chối', 'issued' => 'Đã cấp', 'used' => 'Đã sử dụng', 'unused' => 'Không sử dụng',
        ];
        $date = fn ($value, $format = 'd/m/Y') => $value ? \Carbon\Carbon::parse($value)->format($format) : '';
        $text = \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING;

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
        $spreadsheet->getDefaultStyle()->getFont()->setName('Arimo')->setSize(11);
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Phiếu đề nghị');

        $headers = ['STT', 'Mã DM', 'Chất Chuẩn', 'Qui Cách', 'Nhà Sản Xuất', 'Mục Đích', 'SL Đề Nghị', 'SL Cấp Phát',
            'ĐVT', 'Mã Ống Chuẩn', 'Số Lô', 'Trả Chuẩn', 'Tên Sản Phẩm', 'Chỉ Tiêu', 'KNV', 'Trạng Thái',
            'Người Cấp', 'Ngày Cấp', 'Ghi Chú'];
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));

        $sheet->setCellValue('A1', 'PHIẾU ĐỀ NGHỊ CẤP PHÁT CHUẨN');
        $sheet->mergeCells('A1:'.$lastCol.'1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $info = [
            ['Mã phiếu:', $req->code, 'Trạng thái:', $statusLabels[$req->status] ?? $req->status],
            ['Phòng ban:', $req->department_name, 'Người lập:', $req->updated_by ?: $req->created_by],
            ['Tổ đề nghị:', $req->group_name, 'Ngày lập:', $date($req->created_at)],
            ['Ngày mong muốn:', $date($req->needed_date), '', ''],
        ];

        if ($req->note) {
            $info[] = ['Ghi chú:', $req->note, '', ''];
        }

        $r = 3;

        foreach ($info as [$label1, $value1, $label2, $value2]) {
            $sheet->setCellValue('A'.$r, $label1);
            $sheet->mergeCells('A'.$r.':B'.$r);
            $sheet->setCellValueExplicit('C'.$r, (string) $value1, $text);
            $sheet->mergeCells('C'.$r.':F'.$r);
            $sheet->setCellValue('G'.$r, $label2);
            $sheet->mergeCells('G'.$r.':H'.$r);
            $sheet->setCellValueExplicit('I'.$r, (string) $value2, $text);
            $sheet->mergeCells('I'.$r.':L'.$r);
            $sheet->getStyle('A'.$r)->getFont()->setBold(true);
            $sheet->getStyle('G'.$r)->getFont()->setBold(true);
            $r++;
        }

        $headRow = $r + 1;
        $sheet->fromArray($headers, null, 'A'.$headRow);
        $r = $headRow + 1;

        foreach ($items as $i => $item) {
            $sheet->fromArray([
                $i + 1,
                $item->category_code,
                $item->standard_name,
                $item->specification,
                $item->supplier_name,
                $item->purpose_name,
                $item->requested_amount !== null ? (float) $item->requested_amount : null,
                $item->issued_amount !== null ? (float) $item->issued_amount : null,
                $item->issued_unit ?: $item->requested_unit,
                null,
                null,
                $item->return_standard ? 'Có' : '',
                $item->product_name,
                $item->test_criteria,
                $item->analyst_name,
                $statusLabels[$item->status] ?? $item->status,
                $item->issued_by,
                $date($item->issued_at, 'd/m/Y H:i'),
                $item->note,
            ], null, 'A'.$r, true);
            // Mã ống / số lô giữ dạng chữ (tránh Excel đổi số 0 đầu hoặc thành số mũ)
            $sheet->setCellValueExplicit('J'.$r, (string) $item->import_code, $text);
            $sheet->setCellValueExplicit('K'.$r, (string) $item->batch_no, $text);
            $r++;
        }

        $lastRow = max($r - 1, $headRow);
        $headStyle = $sheet->getStyle('A'.$headRow.':'.$lastCol.$headRow);
        $headStyle->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $headStyle->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('2E7BC4');
        $headStyle->getAlignment()->setHorizontal('center')->setVertical('center')->setWrapText(true);
        $sheet->getRowDimension($headRow)->setRowHeight(32);
        $sheet->getStyle('A'.$headRow.':'.$lastCol.$lastRow)->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)->getColor()->setRGB('B7C9DB');

        if ($lastRow > $headRow) {
            $first = $headRow + 1;
            $body = $sheet->getStyle('A'.$first.':'.$lastCol.$lastRow)->getAlignment();
            $body->setVertical('center')->setWrapText(true);
            $sheet->getStyle('G'.$first.':H'.$lastRow)->getNumberFormat()->setFormatCode('#,##0.####');

            foreach (['A', 'B', 'D', 'I', 'L', 'P', 'R'] as $col) {
                $sheet->getStyle($col.$first.':'.$col.$lastRow)->getAlignment()->setHorizontal('center');
            }
        }

        $r = $lastRow + 2;
        $sheet->setCellValue('A'.$r, 'Xuất lúc '.now()->format('d/m/Y H:i').' bởi '.$this->actor());
        $sheet->mergeCells('A'.$r.':'.$lastCol.$r);
        $sheet->getStyle('A'.$r)->getFont()->setItalic(true)->setSize(10);

        foreach (['A' => 6, 'B' => 11, 'C' => 40, 'D' => 11, 'E' => 24, 'F' => 18, 'G' => 11, 'H' => 11,
            'I' => 8, 'J' => 18, 'K' => 14, 'L' => 9, 'M' => 28, 'N' => 22, 'O' => 24, 'P' => 14,
            'Q' => 20, 'R' => 16, 'S' => 28] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->freezePane('A'.($headRow + 1));
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToWidth(1)->setFitToHeight(0);

        AuditTrialController::log('Xuất Excel', 'standard_request_lists', $req->id, null,
            'Xuất Excel phiếu đề nghị cấp phát chuẩn '.$req->code.' ('.$items->count().' chất chuẩn)');

        $fileName = 'DeNghiChuan_'.preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) $req->code).'_'.now()->format('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        }, $fileName, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function getCategoryInfo(Request $request)
    {
        $categoryId = (int) $request->category_id;
        $departmentId = $this->departmentId();

        $category = DB::table('standard_categories')
            ->leftJoin('manufacturers', 'standard_categories.manufacturers_id', '=', 'manufacturers.id')
            ->tap(fn ($query) => DepartmentStandard::joinUnit($query, $departmentId, 'standard_categories.id'))
            ->select(
                'standard_categories.*',
                'manufacturers.name as manufacturer_name',
                'units.short_name as unit_short_name',
                'units.name as unit_name'
            )
            ->where('standard_categories.id', $categoryId)
            ->first();

        if (!$category) {
            return response()->json([]);
        }

        $latestImport = DB::table('standard_imports')
            ->leftJoin('suppliers', 'standard_imports.supplier_id', '=', 'suppliers.id')
            ->select('standard_imports.*', 'suppliers.name as supplier_name')
            ->where('standard_imports.category_id', $categoryId)
            ->where('standard_imports.department_id', $departmentId)
            ->orderBy('standard_imports.id', 'desc')
            ->first();

        $unitName = $category->unit_short_name ?: $category->unit_name;
        $specification = '';
        $purposeId = null;
        $purposeName = '';

        if ($latestImport) {
            if ($latestImport->amount) {
                $specification = (float)$latestImport->amount . ' ' . $unitName;
            }

            if ($latestImport->purpose_id) {
                $pVal = $latestImport->purpose_id;
                $ids = is_array($pVal) ? $pVal : json_decode((string)$pVal, true);
                if (!is_array($ids)) {
                    $ids = is_numeric($pVal) ? [(int)$pVal] : [];
                }
                if (!empty($ids)) {
                    $purposeId = (int)$ids[0];
                    $purposeName = DB::table('purposes')->whereIn('id', $ids)->pluck('name')->implode(', ');
                }
            }
        }

        // NSX/Nguồn gốc: lấy từ nhà sản xuất trong danh mục hoặc nhà cung cấp ở phiếu nhập
        $supplierName = ($latestImport && $latestImport->supplier_name) ? $latestImport->supplier_name : ($category->manufacturer_name ?: '—');
        $supplierId = ($latestImport && $latestImport->supplier_id) ? $latestImport->supplier_id : $category->manufacturers_id;

        return response()->json([
            'supplier_id' => $supplierId,
            'supplier_name' => $supplierName,
            'purpose_id' => $purposeId,
            'purpose_name' => $purposeName ?: '—',
            'specification' => $specification ?: '—',
            'unit' => $unitName ?: '—',
        ]);
    }

    /**
     * TỔ TẠO ĐỀ NGHỊ CẤP PHÁT CHUẨN
     */
    public function requestStore(Request $request)
    {
        $departmentId = $this->departmentId();

        $validator = Validator::make($request->all(), [
            'group_id' => ['required', 'exists:groups,id'],
            'items' => ['required', 'array', 'min:1'],
            // Chỉ chuẩn phòng đã khai: chuẩn chưa khai thì kho phòng không có ống nào để cấp
            'items.*.category_id' => ['required', 'exists:standard_categories,id', Rule::in($this->declaredCategoryIds($departmentId))],
            'items.*.import_id' => ['nullable'],
            'items.*.specification' => ['nullable', 'string', 'max:100'],
            'items.*.supplier_id' => ['nullable'],
            'items.*.requested_amount' => ['required', 'numeric', 'min:0.0001'],
            'items.*.requested_unit' => ['nullable', 'string', 'max:50'],
            'items.*.purpose_id' => ['nullable'],
            'items.*.product_name' => ['nullable', 'string', 'max:255'],
            'items.*.test_criteria' => ['nullable'],
            'items.*.analyst_id' => ['nullable', Rule::in($this->analystOptions($departmentId)->pluck('id')->all())],
            'items.*.note' => ['nullable', 'string', 'max:500'],
            'needed_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'group_id.required' => 'Vui lòng chọn Tổ đề nghị.',
            'group_id.exists' => 'Tổ được chọn không tồn tại.',
            'items.required' => 'Vui lòng thêm ít nhất một chất chuẩn đề nghị.',
            'items.min' => 'Vui lòng thêm ít nhất một chất chuẩn đề nghị.',
            'items.*.category_id.required' => 'Vui lòng chọn chất chuẩn.',
            'items.*.requested_amount.required' => 'Vui lòng nhập số lượng đề nghị.',
            'items.*.requested_amount.min' => 'Số lượng đề nghị phải lớn hơn 0.',
            'items.*.analyst_id.in' => 'Kiểm nghiệm viên phải là người thuộc bộ phận.',
            'items.*.category_id.in' => 'Chất chuẩn chưa được khai ở Danh Mục › Chất Chuẩn Của Phòng.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator, 'requestCreateErrors')
                ->with('error', $validator->errors()->first())
                ->withInput()
                ->with('activeTab', 'request');
        }

        $actionType = $request->input('action_type', 'send');
        $isDraft = $actionType === 'draft';
        $status = $isDraft ? 'draft' : 'pending';

        $deptStr = str_pad($departmentId, 2, '0', STR_PAD_LEFT);
        $groupStr = str_pad($request->group_id, 2, '0', STR_PAD_LEFT);
        $dateStr = date('dmy');
        $prefix = $deptStr . $groupStr . $dateStr . '_';

        $latestCode = DB::table('standard_request_lists')
            ->where('code', 'LIKE', $prefix . '%')
            ->orderBy('id', 'desc')
            ->value('code');

        $seq = 1;
        if ($latestCode) {
            $parts = explode('_', $latestCode);
            $seq = (int) end($parts) + 1;
        }

        $code = $prefix . str_pad($seq, 2, '0', STR_PAD_LEFT);

        $listId = DB::table('standard_request_lists')->insertGetId([
            'code' => $code,
            'department_id' => $departmentId,
            'group_id' => (int) $request->group_id,
            'status' => $status,
            'note' => $this->nullIfBlank($request->note),
            'needed_date' => $this->nullIfBlank($request->needed_date),
            'created_by' => $this->actor(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($request->items as $item) {
            DB::table('standard_request_items')->insert([
                'request_list_id' => $listId,
                'category_id' => (int) $item['category_id'],
                'import_id' => !empty($item['import_id']) ? (int) $item['import_id'] : null,
                'import_code' => !empty($item['import_id']) ? DB::table('standard_imports')->where('id', $item['import_id'])->value('code') : null,
                'specification' => $this->nullIfBlank($item['specification'] ?? null),
                'supplier_id' => !empty($item['supplier_id']) ? (int) $item['supplier_id'] : null,
                'requested_amount' => (float) $item['requested_amount'],
                'requested_unit' => $this->nullIfBlank($item['requested_unit'] ?? null),
                'purpose_id' => !empty($item['purpose_id']) ? (int) $item['purpose_id'] : null,
                'product_name' => $this->nullIfBlank($item['product_name'] ?? null),
                'test_criteria' => is_array($item['test_criteria'] ?? null) ? implode(', ', array_filter($item['test_criteria'])) : $this->nullIfBlank($item['test_criteria'] ?? null),
                'analyst_id' => !empty($item['analyst_id']) ? (int) $item['analyst_id'] : null,
                'status' => $status,
                'note' => $this->nullIfBlank($item['note'] ?? null),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $groupName = DB::table('groups')->where('id', $request->group_id)->value('name') ?: 'Tổ';

        AuditTrialController::log(
            $isDraft ? 'Lưu tạm đề nghị cấp phát chuẩn' : 'Tạo đề nghị cấp phát chuẩn',
            'standard_request_lists',
            $listId,
            'NA',
            ($isDraft ? 'Lưu tạm đề nghị ' : 'Tạo đề nghị cấp phát ') . $code . ' cho ' . $groupName . ' (' . count($request->items) . ' mục)'
        );

        $msg = $isDraft
            ? 'Đã lưu tạm đề nghị cấp phát chuẩn ' . $code . '! Bạn có thể gửi đề nghị khi sẵn sàng.'
            : 'Đã gửi đề nghị cấp phát chuẩn ' . $code . ' thành công!';

        // Lưu tạm mở tab con "Chưa gửi", gửi luôn mở "Chờ xử lý"
        return redirect()->route('pages.export.standardExport.list', ['tab' => 'request', 'rsub' => $isDraft ? 'draft' : null])
            ->with('success', $msg);
    }

    /**
     * CẬP NHẬT / ĐIỀU CHỈNH ĐỀ NGHỊ ĐÃ LƯU TẠM
     */
    public function requestUpdate(Request $request)
    {
        $departmentId = $this->departmentId();
        $listId = (int) $request->request_list_id;

        $req = DB::table('standard_request_lists')
            ->where('id', $listId)
            ->where('department_id', $departmentId)
            ->first();

        if (!$req || $req->status !== 'draft') {
            return redirect()->back()->with('error', 'Chỉ có thể điều chỉnh phiếu đề nghị đang ở trạng thái Lưu tạm!');
        }

        // KNV đã chọn từ trước (nay đã chuyển bộ phận) vẫn được giữ nguyên khi lưu lại phiếu
        $analystIds = $this->analystOptions($departmentId)->pluck('id')
            ->merge(DB::table('standard_request_items')
                ->where('request_list_id', $req->id)
                ->where('active', 1)
                ->whereNotNull('analyst_id')
                ->pluck('analyst_id'))
            ->unique()
            ->all();

        // Như KNV: chất chuẩn phiếu nháp đã chọn từ trước (nay phòng đã bỏ khai) vẫn lưu lại được
        $categoryIds = collect($this->declaredCategoryIds($departmentId))
            ->merge(DB::table('standard_request_items')
                ->where('request_list_id', $req->id)
                ->where('active', 1)
                ->pluck('category_id'))
            ->unique()
            ->all();

        $validator = Validator::make($request->all(), [
            'request_list_id' => ['required', 'exists:standard_request_lists,id'],
            'group_id' => ['required', 'exists:groups,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.category_id' => ['required', 'exists:standard_categories,id', Rule::in($categoryIds)],
            'items.*.import_id' => ['nullable'],
            'items.*.specification' => ['nullable', 'string', 'max:100'],
            'items.*.supplier_id' => ['nullable'],
            'items.*.requested_amount' => ['required', 'numeric', 'min:0.0001'],
            'items.*.requested_unit' => ['nullable', 'string', 'max:50'],
            'items.*.purpose_id' => ['nullable'],
            'items.*.product_name' => ['nullable', 'string', 'max:255'],
            'items.*.test_criteria' => ['nullable'],
            'items.*.analyst_id' => ['nullable', Rule::in($analystIds)],
            'items.*.note' => ['nullable', 'string', 'max:500'],
            'needed_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'group_id.required' => 'Vui lòng chọn Tổ đề nghị.',
            'group_id.exists' => 'Tổ được chọn không tồn tại.',
            'items.required' => 'Vui lòng thêm ít nhất một chất chuẩn đề nghị.',
            'items.min' => 'Vui lòng thêm ít nhất một chất chuẩn đề nghị.',
            'items.*.category_id.required' => 'Vui lòng chọn chất chuẩn.',
            'items.*.requested_amount.required' => 'Vui lòng nhập số lượng đề nghị.',
            'items.*.requested_amount.min' => 'Số lượng đề nghị phải lớn hơn 0.',
            'items.*.analyst_id.in' => 'Kiểm nghiệm viên phải là người thuộc bộ phận.',
            'items.*.category_id.in' => 'Chất chuẩn chưa được khai ở Danh Mục › Chất Chuẩn Của Phòng.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator, 'requestCreateErrors')
                ->with('error', $validator->errors()->first())
                ->withInput()
                ->with('activeTab', 'request');
        }

        $actionType = $request->input('action_type', 'draft');
        $isDraft = $actionType === 'draft';
        $status = $isDraft ? 'draft' : 'pending';

        DB::table('standard_request_lists')->where('id', $req->id)->update([
            'group_id' => (int) $request->group_id,
            'status' => $status,
            'note' => $this->nullIfBlank($request->note),
            'needed_date' => $this->nullIfBlank($request->needed_date),
            'updated_by' => $this->actor(),
            'updated_at' => now(),
        ]);

        // Recreate items
        // Không xoá cứng: bỏ hiệu lực các mục cũ (active = 0).
        DB::table('standard_request_items')->where('request_list_id', $req->id)->update([
            'active' => 0,
            'updated_at' => now(),
        ]);

        foreach ($request->items as $item) {
            DB::table('standard_request_items')->insert([
                'request_list_id' => $req->id,
                'category_id' => (int) $item['category_id'],
                'import_id' => !empty($item['import_id']) ? (int) $item['import_id'] : null,
                'import_code' => !empty($item['import_id']) ? DB::table('standard_imports')->where('id', $item['import_id'])->value('code') : null,
                'specification' => $this->nullIfBlank($item['specification'] ?? null),
                'supplier_id' => !empty($item['supplier_id']) ? (int) $item['supplier_id'] : null,
                'requested_amount' => (float) $item['requested_amount'],
                'requested_unit' => $this->nullIfBlank($item['requested_unit'] ?? null),
                'purpose_id' => !empty($item['purpose_id']) ? (int) $item['purpose_id'] : null,
                'product_name' => $this->nullIfBlank($item['product_name'] ?? null),
                'test_criteria' => is_array($item['test_criteria'] ?? null) ? implode(', ', array_filter($item['test_criteria'])) : $this->nullIfBlank($item['test_criteria'] ?? null),
                'analyst_id' => !empty($item['analyst_id']) ? (int) $item['analyst_id'] : null,
                'status' => $status,
                'note' => $this->nullIfBlank($item['note'] ?? null),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $groupName = DB::table('groups')->where('id', $request->group_id)->value('name') ?: 'Tổ';

        AuditTrialController::log(
            $isDraft ? 'Cập nhật đề nghị cấp phát chuẩn' : 'Gửi đề nghị cấp phát chuẩn sau cập nhật',
            'standard_request_lists',
            $req->id,
            'draft',
            ($isDraft ? 'Cập nhật đề nghị ' : 'Gửi đề nghị ') . $req->code . ' cho ' . $groupName . ' (' . count($request->items) . ' mục)'
        );

        $msg = $isDraft
            ? 'Đã cập nhật lưu tạm đề nghị ' . $req->code . ' thành công!'
            : 'Đã cập nhật và gửi đề nghị ' . $req->code . ' thành công!';

        return redirect()->route('pages.export.standardExport.list', ['tab' => 'request', 'rsub' => $isDraft ? 'draft' : null])
            ->with('success', $msg);
    }

    /**
     * GỬI ĐỀ NGHỊ ĐÃ LƯU TẠM
     */
    public function requestSend(Request $request)
    {
        $listId = (int) $request->request_list_id;
        $req = DB::table('standard_request_lists')
            ->where('id', $listId)
            ->where('department_id', $this->departmentId())
            ->first();

        if (!$req || $req->status !== 'draft') {
            return redirect()->back()->with('error', 'Không tìm thấy phiếu đề nghị lưu tạm cần gửi!');
        }

        DB::table('standard_request_lists')->where('id', $req->id)->update([
            'status' => 'pending',
            'updated_by' => $this->actor(),
            'updated_at' => now(),
        ]);

        DB::table('standard_request_items')->where('request_list_id', $req->id)->where('status', 'draft')->update([
            'status' => 'pending',
            'updated_at' => now(),
        ]);

        AuditTrialController::log(
            'Gửi đề nghị cấp phát chuẩn',
            'standard_request_lists',
            $req->id,
            'draft',
            'Gửi đề nghị cấp phát: ' . $req->code
        );

        return redirect()->route('pages.export.standardExport.list', ['tab' => 'request'])
            ->with('success', 'Đã gửi đề nghị cấp phát mã ' . $req->code . ' thành công!');
    }

    /**
     * THỦ KHO / QUẢN LÝ KHO CẤP PHÁT CHUẨN CHO TỔ
     */
    public function issueStore(Request $request)
    {
        $departmentId = $this->departmentId();

        $validator = Validator::make($request->all(), [
            'item_id' => ['required', 'exists:standard_request_items,id'],
            'import_id' => ['required', 'exists:standard_imports,id'],
            'issued_amount' => ['required', 'numeric', 'min:0.0001'],
            'issued_unit' => ['nullable', 'string', 'max:50'],
            'return_standard' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'item_id.required' => 'Không tìm thấy mục đề nghị cần cấp phát.',
            'import_id.required' => 'Vui lòng chọn ống chuẩn trong kho để cấp phát.',
            'issued_amount.required' => 'Vui lòng nhập số lượng cấp phát.',
            'issued_amount.min' => 'Số lượng cấp phát phải lớn hơn 0.',
        ]);

        if ($validator->fails()) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
            }
            return redirect()->back()
                ->withErrors($validator, 'issueErrors')
                ->withInput()
                ->with('activeTab', 'request');
        }

        $item = DB::table('standard_request_items')->where('id', $request->item_id)->where('active', 1)->first();
        if (!$item) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy mục đề nghị!']);
            }
            return redirect()->back()->with('error', 'Không tìm thấy mục đề nghị!');
        }

        // Cấp phát chạy ngầm trong modal: chặn bấm lại trên dòng đã được người khác xử lý
        if ($item->status !== 'pending') {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Mục này đã được xử lý, vui lòng tải lại trang!']);
            }
            return redirect()->back()->with('error', 'Mục này đã được xử lý, vui lòng tải lại trang!');
        }

        // findImport kèm shelf_life_months theo phòng để kiểm tra hạn dùng nội bộ bên dưới
        $import = $this->findImport($request->import_id, $departmentId);
        if (!$import) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy ống chuẩn trong kho phòng ban này!']);
            }
            return redirect()->back()->with('error', 'Không tìm thấy ống chuẩn trong kho phòng ban này!');
        }

        // Cùng đơn vị với ống chuẩn thì SL cấp phát không được vượt tồn còn lại của ống
        $issuedUnit = $this->nullIfBlank($request->issued_unit ?? $item->requested_unit);
        $tubeUnit = DepartmentStandard::joinUnit(DB::table('standard_imports'), $departmentId, 'standard_imports.category_id')
            ->where('standard_imports.id', $import->id)
            ->select('units.short_name', 'units.name')
            ->first();
        $sameUnit = $issuedUnit !== null && $tubeUnit && collect([$tubeUnit->short_name, $tubeUnit->name])
            ->filter()
            ->contains(fn ($unit) => mb_strtolower(trim($unit)) === mb_strtolower(trim($issuedUnit)));
        $remaining = $this->remaining($import);

        if ($sameUnit && (float) $request->issued_amount > $remaining + self::EPSILON) {
            $message = 'Ống chuẩn ' . $import->code . ' chỉ còn ' . $this->number($remaining) . ' ' . $issuedUnit
                . ', không đủ để cấp phát ' . $this->number((float) $request->issued_amount) . ' ' . $issuedUnit . '!';
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $message]);
            }
            return redirect()->back()->with('error', $message);
        }

        // Thời điểm cấp phát luôn là lúc bấm Cấp Phát, không nhận giá trị từ form
        $issuedAt = now();

        $waitingInternal = (int) ($import->shelf_life_months ?? 0) > 0 && ! $import->internal_expired_date;
        if ($waitingInternal) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Ống chuẩn chưa xác định hạn dùng nội bộ, không được cấp phát!']);
            }
            return redirect()->back()->with('error', 'Ống chuẩn chưa xác định hạn dùng nội bộ, không được cấp phát!');
        }

        $isExpired = $import->expired_date && now()->startOfDay()->gt(\Carbon\Carbon::parse($import->expired_date));
        if ($isExpired) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Ống chuẩn đã hết hạn sử dụng, không được cấp phát!']);
            }
            return redirect()->back()->with('error', 'Ống chuẩn đã hết hạn sử dụng, không được cấp phát!');
        }

        DB::table('standard_request_items')->where('id', $item->id)->update([
            'import_id' => (int) $import->id,
            'import_code' => $import->code,
            'issued_amount' => (float) $request->issued_amount,
            'issued_unit' => $this->nullIfBlank($request->issued_unit ?? $item->requested_unit),
            'issued_by' => $this->actor(),
            'issued_at' => $issuedAt,
            'return_standard' => $request->boolean('return_standard', false),
            'status' => 'issued',
            'note' => $this->nullIfBlank($request->note ?? $item->note),
            'updated_at' => now(),
        ]);

        // Cập nhật trạng thái phiếu đề nghị tổng (completed nếu đã cấp hết, partial nếu cấp 1 phần)
        $allItems = DB::table('standard_request_items')->where('request_list_id', $item->request_list_id)->where('active', 1)->get();
        $pendingCount = $allItems->where('status', 'pending')->count();
        $issuedCount = $allItems->where('status', 'issued')->count();

        $newListStatus = $pendingCount === 0 ? 'completed' : ($issuedCount > 0 ? 'partial' : 'pending');

        DB::table('standard_request_lists')->where('id', $item->request_list_id)->update([
            'status' => $newListStatus,
            'updated_by' => $this->actor(),
            'updated_at' => now(),
        ]);

        AuditTrialController::log(
            'Cấp phát chuẩn',
            'standard_request_items',
            $item->id,
            'pending',
            'Cấp ống ' . $import->code . ' số lượng ' . $request->issued_amount
        );

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã cấp phát ống chuẩn ' . $import->code . ' thành công!',
                'data' => [
                    'issued_amount' => (float) $request->issued_amount,
                    'issued_unit' => $this->nullIfBlank($request->issued_unit ?? $item->requested_unit),
                    'return_standard' => $request->boolean('return_standard', false),
                    'issued_by' => $this->actor(),
                    'issued_at' => $issuedAt->format('d/m/Y H:i'),
                    'import_code' => $import->code,
                    'batch_no' => $import->batch_no,
                    'location' => DB::table('locations')->where('id', $import->location_id)->value('code'),
                    'location_zone' => DB::table('locations')->where('id', $import->location_id)->value('zone_type'),
                ],
                'request_list_id' => (int) $item->request_list_id,
                'list_status' => $newListStatus,
            ]);
        }

        return redirect()->route('pages.export.standardExport.list', ['tab' => 'request'])
            ->with('success', 'Đã cấp phát ống chuẩn ' . $import->code . ' thành công!');
    }

    /**
     * LƯU NHÁP THÔNG TIN CẤP PHÁT CHO TẤT CẢ CÁC MỤC TRONG PHIẾU
     */
    public function issueDraftStore(Request $request)
    {
        $departmentId = $this->departmentId();

        $validator = Validator::make($request->all(), [
            'request_list_id' => ['required', 'exists:standard_request_lists,id'],
            'items' => ['required', 'array'],
            'items.*.id' => ['required', 'exists:standard_request_items,id'],
            'items.*.import_id' => ['nullable'],
            'items.*.issued_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.issued_unit' => ['nullable', 'string', 'max:50'],
            'items.*.return_standard' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ]);
        }

        $listId = $request->request_list_id;
        $req = DB::table('standard_request_lists')->where('id', $listId)->where('department_id', $departmentId)->first();
        if (!$req) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy phiếu đề nghị.']);
        }

        foreach ($request->items as $itemData) {
            $itemId = (int)$itemData['id'];
            $importId = !empty($itemData['import_id']) ? (int)$itemData['import_id'] : null;
            
            $importCode = null;
            if ($importId) {
                $importCode = DB::table('standard_imports')->where('id', $importId)->value('code');
            }

            DB::table('standard_request_items')->where('id', $itemId)->where('request_list_id', $listId)->update([
                'import_id' => $importId,
                'import_code' => $importCode,
                'issued_amount' => !empty($itemData['issued_amount']) ? (float)$itemData['issued_amount'] : null,
                'issued_unit' => $this->nullIfBlank($itemData['issued_unit'] ?? null),
                'return_standard' => !empty($itemData['return_standard']) ? 1 : 0,
                'updated_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu nháp thông tin cấp phát thành công!'
        ]);
    }

    /**
     * TỪ CHỐI CẤP PHÁT MỤC ĐỀ NGHỊ
     */
    public function requestReject(Request $request)
    {
        $item = DB::table('standard_request_items')->where('id', $request->item_id)->where('active', 1)->first();
        if (!$item) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy mục đề nghị!']);
            }
            return redirect()->back()->with('error', 'Không tìm thấy mục đề nghị!');
        }

        if ($item->status !== 'pending') {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Mục này đã được xử lý, vui lòng tải lại trang!']);
            }
            return redirect()->back()->with('error', 'Mục này đã được xử lý, vui lòng tải lại trang!');
        }

        DB::table('standard_request_items')->where('id', $item->id)->update([
            'status' => 'rejected',
            'note' => $this->nullIfBlank($request->note),
            'updated_at' => now(),
        ]);

        $allItems = DB::table('standard_request_items')->where('request_list_id', $item->request_list_id)->where('active', 1)->get();
        $pendingCount = $allItems->where('status', 'pending')->count();
        $issuedCount = $allItems->where('status', 'issued')->count();

        $newListStatus = $pendingCount === 0 ? ($issuedCount > 0 ? 'completed' : 'rejected') : 'partial';

        DB::table('standard_request_lists')->where('id', $item->request_list_id)->update([
            'status' => $newListStatus,
            'updated_by' => $this->actor(),
            'updated_at' => now(),
        ]);

        AuditTrialController::log(
            'Từ chối cấp phát',
            'standard_request_items',
            $item->id,
            $item->status,
            'Từ chối cấp phát' . ($request->filled('note') ? ': ' . $request->note : '')
        );

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã từ chối mục đề nghị cấp phát.',
                'request_list_id' => (int) $item->request_list_id,
                'list_status' => $newListStatus,
            ]);
        }

        return redirect()->route('pages.export.standardExport.list', ['tab' => 'request'])
            ->with('success', 'Đã từ chối mục đề nghị cấp phát.');
    }

    /**
     * BỎ MỤC ĐÃ CẤP PHÁT NHƯNG KHÔNG SỬ DỤNG
     */
    public function requestUnuse(Request $request)
    {
        $departmentId = $this->departmentId();

        $validator = Validator::make($request->all(), [
            'item_id' => ['required', 'exists:standard_request_items,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'item_id.required' => 'Không tìm thấy mục đề nghị cần bỏ.',
        ]);

        if ($validator->fails()) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
            }
            return redirect()->back()->with('error', $validator->errors()->first());
        }

        $item = DB::table('standard_request_items')->where('id', $request->item_id)->where('active', 1)->first();
        if (!$item) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy mục đề nghị!']);
            }
            return redirect()->back()->with('error', 'Không tìm thấy mục đề nghị!');
        }

        $reqList = DB::table('standard_request_lists')
            ->where('id', $item->request_list_id)
            ->where('department_id', $departmentId)
            ->first();

        if (!$reqList) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy phiếu đề nghị thuộc phòng ban này!']);
            }
            return redirect()->back()->with('error', 'Không tìm thấy phiếu đề nghị thuộc phòng ban này!');
        }

        if ($item->status !== 'issued') {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Chỉ có thể bỏ mục đã cấp phát và chưa sử dụng!']);
            }
            return redirect()->back()->with('error', 'Chỉ có thể bỏ mục đã cấp phát và chưa sử dụng!');
        }

        // Kiểm tra xem đã có phiếu sử dụng tương ứng chưa
        $alreadyUsed = DB::table(self::TABLE)
            ->where('request_item_id', $item->id)
            ->where('type', 'export')
            ->exists();

        if ($alreadyUsed) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Ống chuẩn này đã được lập phiếu sử dụng, không thể bỏ!']);
            }
            return redirect()->back()->with('error', 'Ống chuẩn này đã được lập phiếu sử dụng, không thể bỏ!');
        }

        $note = $this->nullIfBlank($request->note);
        $newNote = $item->note;
        if ($note) {
            $newNote = $item->note ? ($item->note . ' [Không dùng: ' . $note . ']') : ('Không dùng: ' . $note);
        }

        DB::table('standard_request_items')->where('id', $item->id)->update([
            'status' => 'unused',
            'note' => $newNote,
            'updated_at' => now(),
        ]);

        $allItems = DB::table('standard_request_items')->where('request_list_id', $item->request_list_id)->where('active', 1)->get();
        $pendingCount = $allItems->where('status', 'pending')->count();
        $issuedCount = $allItems->where('status', 'issued')->count();
        $usedCount = $allItems->where('status', 'used')->count();
        $unusedCount = $allItems->where('status', 'unused')->count();

        $newListStatus = $pendingCount === 0
            ? (($issuedCount > 0 || $usedCount > 0 || $unusedCount > 0) ? 'completed' : 'rejected')
            : ($issuedCount > 0 ? 'partial' : 'pending');

        DB::table('standard_request_lists')->where('id', $item->request_list_id)->update([
            'status' => $newListStatus,
            'updated_by' => $this->actor(),
            'updated_at' => now(),
        ]);

        AuditTrialController::log(
            'Không sử dụng',
            'standard_request_items',
            $item->id,
            $item->status,
            'Không sử dụng ống chuẩn ' . ($item->import_code ?: $item->id) . ' đã cấp phát' . ($note ? ': ' . $note : '')
        );

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã xác nhận không sử dụng ống chuẩn ' . ($item->import_code ?: '') . ' thành công!',
                'item_id' => (int) $item->id,
                'import_code' => $item->import_code,
                'request_list_id' => (int) $item->request_list_id,
                'list_status' => $newListStatus,
            ]);
        }

        return redirect()->back()
            ->with('success', 'Đã xác nhận không sử dụng ống chuẩn ' . ($item->import_code ?: '') . ' thành công!');
    }

    /*
    |--------------------------------------------------------------------------
    | ĐỀ NGHỊ CẤP PHÁT CHUẨN LIÊN PHÒNG BAN
    |--------------------------------------------------------------------------
    | Khác cơ chế nội bộ ở trên (chỉ RESERVE ống cho Tổ, tồn kho chưa đổi), đề nghị
    | liên phòng ban CHUYỂN TỒN THẬT ngay khi cấp phát: trừ tồn phòng nguồn (B) bằng
    | một dòng standard_exports type = 'transfer_out', cộng tồn phòng nhận (A) bằng
    | một dòng standard_imports MỚI - giống cơ chế "Chuyển kho" đã có cho hoá chất,
    | nhưng gộp 3 bước (đồng ý / lập phiếu chuyển / nhận hàng) thành 1 bước cấp phát.
    |
    | department_id của standard_transfer_requests = phòng ĐỀ NGHỊ (A, cần chuẩn).
    | to_department_id                              = phòng ĐƯỢC ĐỀ NGHỊ (B, đang giữ chuẩn).
    */

    /**
     * PHÒNG A TẠO ĐỀ NGHỊ CẤP PHÁT CHUẨN LIÊN PHÒNG BAN
     */
    public function transferRequestStore(Request $request)
    {
        $departmentId = $this->departmentId();

        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:255'],
            'to_department_id' => ['required', 'exists:deparments,id', Rule::notIn([$departmentId])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.category_id' => ['required', 'exists:standard_categories,id'],
            'items.*.requested_amount' => ['required', 'numeric', 'min:0.0001'],
            'items.*.requested_unit' => ['nullable', 'string', 'max:50'],
            'items.*.purpose_id' => ['nullable', 'exists:purposes,id'],
            'items.*.note' => ['nullable', 'string', 'max:500'],
            'needed_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề đề nghị.',
            'to_department_id.required' => 'Vui lòng chọn phòng ban nguồn (đang giữ chuẩn).',
            'to_department_id.exists' => 'Phòng ban được chọn không tồn tại.',
            'to_department_id.not_in' => 'Không thể tạo đề nghị liên phòng ban gửi đến chính phòng mình.',
            'items.required' => 'Vui lòng thêm ít nhất một chất chuẩn đề nghị.',
            'items.min' => 'Vui lòng thêm ít nhất một chất chuẩn đề nghị.',
            'items.*.category_id.required' => 'Vui lòng chọn chất chuẩn.',
            'items.*.requested_amount.required' => 'Vui lòng nhập số lượng đề nghị.',
            'items.*.requested_amount.min' => 'Số lượng đề nghị phải lớn hơn 0.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator, 'transferCreateErrors')
                ->with('error', $validator->errors()->first())
                ->withInput()
                ->with('activeTab', 'transfer');
        }

        $actionType = $request->input('action_type', 'send');
        $isDraft = $actionType === 'draft';
        // Gửi cũng ghi Lưu tạm trước rồi đi qua quy trình ký 2 bước (StandardTransferSignFlow::start)
        $status = 'draft';
        $toDepartmentId = (int) $request->to_department_id;

        $code = $this->nextTransferCode($departmentId, $toDepartmentId);

        $listId = DB::table(self::TRANSFER_REQUEST_TABLE)->insertGetId([
            'code' => $code,
            'title' => $this->nullIfBlank($request->title),
            'department_id' => $departmentId,
            'to_department_id' => $toDepartmentId,
            'status' => $status,
            'note' => $this->nullIfBlank($request->note),
            'needed_date' => $this->nullIfBlank($request->needed_date),
            'created_by' => $this->actor(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($request->items as $item) {
            DB::table(self::TRANSFER_ITEM_TABLE)->insert([
                'transfer_request_id' => $listId,
                'category_id' => (int) $item['category_id'],
                'requested_amount' => (float) $item['requested_amount'],
                'requested_unit' => $this->nullIfBlank($item['requested_unit'] ?? null),
                'purpose_id' => !empty($item['purpose_id']) ? (int) $item['purpose_id'] : null,
                'note' => $this->nullIfBlank($item['note'] ?? null),
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $toDeptName = DB::table('deparments')->where('id', $toDepartmentId)->value('name') ?: 'phòng ban khác';
        $sendResult = $isDraft ? null : $this->startTransferSign((int) $listId);

        AuditTrialController::log(
            $isDraft ? 'Lưu tạm đề nghị cấp phát chuẩn liên phòng ban' : 'Tạo đề nghị cấp phát chuẩn liên phòng ban',
            self::TRANSFER_REQUEST_TABLE,
            $listId,
            'NA',
            ($isDraft ? 'Lưu tạm đề nghị ' : 'Tạo đề nghị cấp phát liên phòng ban ') . $code . ' gửi đến ' . $toDeptName . ' (' . count($request->items) . ' mục)'
                . ($sendResult ? ' -> ' . $sendResult['status'] : '')
        );

        [$flashType, $msg] = $isDraft
            ? ['success', 'Đã lưu tạm đề nghị cấp phát chuẩn liên phòng ban ' . $code . '! Bạn có thể gửi đề nghị khi sẵn sàng.']
            : $this->transferSendFlash($sendResult, $code, $toDepartmentId, 'đề nghị cấp phát chuẩn liên phòng ban');

        return redirect()->route('pages.export.standardExport.list', ['tab' => 'transfer'])
            ->with($flashType, $msg);
    }

    /**
     * PHÒNG A CẬP NHẬT / ĐIỀU CHỈNH ĐỀ NGHỊ LIÊN PHÒNG BAN ĐÃ LƯU TẠM
     */
    public function transferRequestUpdate(Request $request)
    {
        $departmentId = $this->departmentId();
        $listId = (int) $request->transfer_request_id;

        $req = DB::table(self::TRANSFER_REQUEST_TABLE)
            ->where('id', $listId)
            ->where('department_id', $departmentId)
            ->first();

        if (!$req || $req->status !== 'draft') {
            return redirect()->back()->with('error', 'Chỉ có thể điều chỉnh phiếu đề nghị đang ở trạng thái Lưu tạm!');
        }

        $validator = Validator::make($request->all(), [
            'transfer_request_id' => ['required', 'exists:standard_transfer_requests,id'],
            'title' => ['required', 'string', 'max:255'],
            'to_department_id' => ['required', 'exists:deparments,id', Rule::notIn([$departmentId])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.category_id' => ['required', 'exists:standard_categories,id'],
            'items.*.requested_amount' => ['required', 'numeric', 'min:0.0001'],
            'items.*.requested_unit' => ['nullable', 'string', 'max:50'],
            'items.*.purpose_id' => ['nullable', 'exists:purposes,id'],
            'items.*.note' => ['nullable', 'string', 'max:500'],
            'needed_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề đề nghị.',
            'to_department_id.required' => 'Vui lòng chọn phòng ban nguồn (đang giữ chuẩn).',
            'to_department_id.not_in' => 'Không thể tạo đề nghị liên phòng ban gửi đến chính phòng mình.',
            'items.required' => 'Vui lòng thêm ít nhất một chất chuẩn đề nghị.',
            'items.min' => 'Vui lòng thêm ít nhất một chất chuẩn đề nghị.',
            'items.*.category_id.required' => 'Vui lòng chọn chất chuẩn.',
            'items.*.requested_amount.required' => 'Vui lòng nhập số lượng đề nghị.',
            'items.*.requested_amount.min' => 'Số lượng đề nghị phải lớn hơn 0.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator, 'transferCreateErrors')
                ->with('error', $validator->errors()->first())
                ->withInput()
                ->with('activeTab', 'transfer');
        }

        $actionType = $request->input('action_type', 'draft');
        $isDraft = $actionType === 'draft';
        // Gửi cũng ghi Lưu tạm trước rồi đi qua quy trình ký 2 bước (StandardTransferSignFlow::start)
        $status = 'draft';
        $toDepartmentId = (int) $request->to_department_id;

        DB::table(self::TRANSFER_REQUEST_TABLE)->where('id', $req->id)->update([
            'title' => $this->nullIfBlank($request->title),
            'to_department_id' => $toDepartmentId,
            'status' => $status,
            'note' => $this->nullIfBlank($request->note),
            'needed_date' => $this->nullIfBlank($request->needed_date),
            'updated_by' => $this->actor(),
            'updated_at' => now(),
        ]);

        // Không xoá cứng: bỏ hiệu lực các mục cũ (active = 0) rồi thêm lại từ đầu.
        DB::table(self::TRANSFER_ITEM_TABLE)->where('transfer_request_id', $req->id)->update([
            'active' => 0,
            'updated_at' => now(),
        ]);

        foreach ($request->items as $item) {
            DB::table(self::TRANSFER_ITEM_TABLE)->insert([
                'transfer_request_id' => $req->id,
                'category_id' => (int) $item['category_id'],
                'requested_amount' => (float) $item['requested_amount'],
                'requested_unit' => $this->nullIfBlank($item['requested_unit'] ?? null),
                'purpose_id' => !empty($item['purpose_id']) ? (int) $item['purpose_id'] : null,
                'note' => $this->nullIfBlank($item['note'] ?? null),
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $toDeptName = DB::table('deparments')->where('id', $toDepartmentId)->value('name') ?: 'phòng ban khác';
        $sendResult = $isDraft ? null : $this->startTransferSign((int) $req->id);

        AuditTrialController::log(
            $isDraft ? 'Cập nhật đề nghị cấp phát chuẩn liên phòng ban' : 'Gửi đề nghị cấp phát chuẩn liên phòng ban sau cập nhật',
            self::TRANSFER_REQUEST_TABLE,
            $req->id,
            'draft',
            ($isDraft ? 'Cập nhật đề nghị ' : 'Gửi đề nghị ') . $req->code . ' gửi đến ' . $toDeptName . ' (' . count($request->items) . ' mục)'
                . ($sendResult ? ' -> ' . $sendResult['status'] : '')
        );

        [$flashType, $msg] = $isDraft
            ? ['success', 'Đã cập nhật lưu tạm đề nghị ' . $req->code . ' thành công!']
            : $this->transferSendFlash($sendResult, $req->code, $toDepartmentId, 'đề nghị cấp phát chuẩn liên phòng ban');

        return redirect()->route('pages.export.standardExport.list', ['tab' => 'transfer'])
            ->with($flashType, $msg);
    }

    /**
     * GỬI ĐỀ NGHỊ LIÊN PHÒNG BAN ĐÃ LƯU TẠM
     */
    public function transferRequestSend(Request $request)
    {
        $listId = (int) $request->transfer_request_id;
        $req = DB::table(self::TRANSFER_REQUEST_TABLE)
            ->where('id', $listId)
            ->where('department_id', $this->departmentId())
            ->first();

        if (!$req || $req->status !== 'draft') {
            return redirect()->back()->with('error', 'Không tìm thấy phiếu đề nghị lưu tạm cần gửi!');
        }

        // Gửi = trình ký 2 bước (quản lý bộ phận phòng đề nghị -> quản lý bộ phận phòng cấp phát)
        $result = $this->startTransferSign((int) $req->id);

        AuditTrialController::log(
            'Gửi đề nghị cấp phát chuẩn liên phòng ban',
            self::TRANSFER_REQUEST_TABLE,
            $req->id,
            'draft',
            'Gửi đề nghị cấp phát liên phòng ban: ' . $req->code . ' -> ' . $result['status']
        );

        [$flashType, $msg] = $this->transferSendFlash($result, $req->code, (int) $req->to_department_id, 'đề nghị cấp phát chuẩn liên phòng ban');

        return redirect()->route('pages.export.standardExport.list', ['tab' => 'transfer'])
            ->with($flashType, $msg);
    }

    /** Quy trình ký 2 bước của đề nghị liên phòng ban (trait TransferSigning). */
    protected function transferSignFlowClass(): string
    {
        return StandardTransferSignFlow::class;
    }

    protected function transferSignTab(): string
    {
        return 'transfer';
    }

    /**
     * HUỶ ĐỀ NGHỊ LIÊN PHÒNG BAN ĐANG LƯU TẠM
     */
    public function transferRequestDestroy(Request $request)
    {
        $departmentId = $this->departmentId();

        $req = DB::table(self::TRANSFER_REQUEST_TABLE)
            ->where('id', $request->transfer_request_id)
            ->where('department_id', $departmentId)
            ->first();

        if (!$req) {
            return redirect()->back()->with('error', 'Không tìm thấy phiếu đề nghị này.')->with('activeTab', 'transfer');
        }

        if ($req->status !== 'draft') {
            return redirect()->back()->with('error', 'Chỉ có thể huỷ phiếu đang ở trạng thái Lưu tạm.')->with('activeTab', 'transfer');
        }

        DB::table(self::TRANSFER_REQUEST_TABLE)->where('id', $req->id)->update([
            'status' => 'canceled',
            'updated_by' => $this->actor(),
            'updated_at' => now(),
        ]);

        AuditTrialController::log(
            'Huỷ đề nghị cấp phát chuẩn liên phòng ban',
            self::TRANSFER_REQUEST_TABLE,
            $req->id,
            $req->code,
            'Đã huỷ đề nghị cấp phát chuẩn liên phòng ban đang lưu tạm'
        );

        return redirect()->back()->with('success', 'Đã huỷ phiếu đề nghị ' . $req->code . ' thành công!')->with('activeTab', 'transfer');
    }

    /**
     * DANH MỤC CHẤT CHUẨN + TỒN KHO CỦA PHÒNG ĐƯỢC ĐỀ NGHỊ, trả JSON cho picker chọn nhiều.
     *
     * Phòng A lập đề nghị cần nhìn thấy phòng B (phòng sẽ cấp phát) đang có chất chuẩn gì
     * và còn bao nhiêu ống, nên bảng chọn phải đọc kho của B chứ không phải kho của mình.
     * Vì phòng B chỉ được chọn ngay trên form nên dữ liệu nạp bằng AJAX, không dựng sẵn
     * tồn của mọi phòng vào trang.
     */
    public function transferDepartmentStock(Request $request)
    {
        $departmentId = (int) $request->query('department_id');

        if ($departmentId <= 0 || $departmentId === $this->departmentId()) {
            return response()->json(['ok' => false, 'message' => 'Vui lòng chọn phòng ban đang giữ chuẩn trước khi mở danh mục.']);
        }

        $department = DB::table('deparments')->where('id', $departmentId)->where('isActive', 1)->first();

        if (! $department) {
            return response()->json(['ok' => false, 'message' => 'Phòng ban được chọn không tồn tại hoặc đã ngừng hoạt động.']);
        }

        // Tồn của từng ống trong kho phòng B, gom theo danh mục chất chuẩn
        $lots = $this->importOptions($departmentId)->groupBy('category_id');

        // Đơn vị PHÒNG MÌNH khai cho từng chất chuẩn - điền sẵn ĐVT khi picker đưa chuẩn vào dòng
        // đề nghị (ô chất chuẩn giờ tìm qua AJAX, không còn option render sẵn mang data-unit)
        $ownUnits = DepartmentStandard::joinUnit(DB::table('standard_categories'), $this->departmentId(), 'standard_categories.id')
            ->whereNotNull('units.id')
            ->select('standard_categories.id', DB::raw("COALESCE(NULLIF(units.short_name, ''), units.name) as unit"))
            ->pluck('unit', 'id');

        $rows = DepartmentStandard::importCategoryOptions($departmentId)->map(function ($category) use ($lots, $ownUnits) {
            $group = $lots->get($category->id, collect());

            return [
                'id' => (int) $category->id,
                'code' => $category->code,
                'name' => $category->standard_name,
                'cas_no' => $category->name_cas_no,
                'manufacturer_name' => $category->manufacturer_name ?: $category->manufacturer_short_name,
                'storage_condition_name' => $category->storage_condition_name,
                'unit' => $category->unit_short_name ?: $category->unit_name,
                'own_unit' => (string) ($ownUnits[$category->id] ?? ''),
                'remaining' => (float) $group->sum('remaining'),
                'lots' => (int) $group->where('remaining', '>', self::EPSILON)->count(),
            ];
        })->values();

        return response()->json([
            'ok' => true,
            'department_name' => $department->name,
            'rows' => $rows,
        ]);
    }

    /**
     * PHÒNG B CẤP PHÁT CHO 1 MỤC ĐỀ NGHỊ LIÊN PHÒNG BAN (bước 2/3)
     *
     * Chỉ trừ tồn ống nguồn tại B (standard_exports, type = transfer_out) - CHƯA tạo tồn
     * cho A. Item chuyển sang status 'issued' (chờ nhận). Dòng standard_imports thật cho
     * A (mã sinh theo quy tắc của A, copy mô tả lô, 4 thông tin RIÊNG CỦA PHÒNG A - vị trí
     * lưu/chỉ tiêu kiểm/kiểm soát khối lượng/chiết ống, copy file đính kèm) chỉ được tạo
     * ở bước A bấm Nhận (transferReceiveStore), lúc đó A tự khai chứ không để B chọn hộ.
     */
    public function transferIssueStore(Request $request)
    {
        $departmentId = $this->departmentId(); // B

        $validator = Validator::make($request->all(), [
            'item_id' => ['required', 'exists:standard_transfer_items,id'],
            'import_id' => ['required', 'exists:standard_imports,id'],
            'issued_amount' => ['required', 'numeric', 'min:0.0001'],
            'issued_unit' => ['nullable', 'string', 'max:50'],
        ], [
            'item_id.required' => 'Không tìm thấy mục đề nghị cần cấp phát.',
            'import_id.required' => 'Vui lòng chọn ống chuẩn trong kho để cấp phát.',
            'issued_amount.required' => 'Vui lòng nhập số lượng cấp phát.',
            'issued_amount.min' => 'Số lượng cấp phát phải lớn hơn 0.',
        ]);

        if ($validator->fails()) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
            }
            return redirect()->back()->withErrors($validator, 'transferIssueErrors')->withInput()->with('activeTab', 'transfer');
        }

        $item = DB::table(self::TRANSFER_ITEM_TABLE)->where('id', $request->item_id)->where('active', 1)->where('status', 'pending')->first();
        $error = function (string $message) use ($request) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $message]);
            }
            return redirect()->back()->with('error', $message)->with('activeTab', 'transfer');
        };

        if (!$item) {
            return $error('Không tìm thấy mục đề nghị hoặc mục này đã được xử lý!');
        }

        $transferReq = DB::table(self::TRANSFER_REQUEST_TABLE)->where('id', $item->transfer_request_id)->first();
        if (!$transferReq || (int) $transferReq->to_department_id !== $departmentId) {
            return $error('Không tìm thấy phiếu đề nghị thuộc phòng ban này!');
        }

        $sourceImport = $this->findImport($request->import_id, $departmentId);
        if (!$sourceImport) {
            return $error('Không tìm thấy ống chuẩn trong kho phòng ban này!');
        }
        if ((int) $sourceImport->category_id !== (int) $item->category_id) {
            return $error('Ống chuẩn được chọn không đúng chất chuẩn của mục đề nghị!');
        }

        $isExpired = $sourceImport->expired_date && now()->startOfDay()->gt(\Carbon\Carbon::parse($sourceImport->expired_date));
        if ($isExpired) {
            return $error('Ống chuẩn ' . $sourceImport->code . ' đã hết hạn sử dụng, không được cấp phát!');
        }

        $waitingInternal = (int) ($sourceImport->shelf_life_months ?? 0) > 0 && !$sourceImport->internal_expired_date;
        if ($waitingInternal) {
            return $error('Ống chuẩn ' . $sourceImport->code . ' chưa xác định hạn dùng nội bộ, không được cấp phát!');
        }

        // Chuyển liên phòng ban KHÔNG được xuất vượt tồn (khác xuất dùng thực tế, không có 5%)
        $remaining = $this->remaining($sourceImport);
        if ((float) $request->issued_amount > $remaining + self::EPSILON) {
            return $error('Ống chuẩn ' . $sourceImport->code . ' còn ' . $this->number($remaining) . ', không đủ để cấp phát ' . $this->number((float) $request->issued_amount) . '.');
        }

        $aDepartmentId = (int) $transferReq->department_id;
        $aDeptName = DB::table('deparments')->where('id', $aDepartmentId)->value('name') ?: 'phòng nhận';
        $issuedAt = now();

        $result = DB::transaction(function () use ($request, $item, $sourceImport, $departmentId, $aDepartmentId, $issuedAt) {
            // Trừ tồn phòng nguồn (B) - tồn của A chờ đến khi A bấm Nhận mới được tạo
            $exportId = DB::table(self::TABLE)->insertGetId([
                'code' => $sourceImport->code,
                'import_id' => $sourceImport->id,
                'department_id' => $departmentId,
                'to_department_id' => $aDepartmentId,
                'transfer_item_id' => $item->id,
                'amount' => (float) $request->issued_amount,
                'type' => 'transfer_out',
                'created_by' => $this->actor(),
                'created_at' => $issuedAt,
                'updated_at' => $issuedAt,
            ]);

            DB::table(self::TRANSFER_ITEM_TABLE)->where('id', $item->id)->update([
                'status' => 'issued',
                'import_id' => $sourceImport->id,
                'import_code' => $sourceImport->code,
                'issued_amount' => (float) $request->issued_amount,
                'issued_unit' => $this->nullIfBlank($request->issued_unit ?? $item->requested_unit),
                'issued_by' => $this->actor(),
                'issued_at' => $issuedAt,
                'updated_at' => $issuedAt,
            ]);

            $allItems = DB::table(self::TRANSFER_ITEM_TABLE)->where('transfer_request_id', $item->transfer_request_id)->where('active', 1)->get();

            DB::table(self::TRANSFER_REQUEST_TABLE)->where('id', $item->transfer_request_id)->update([
                'status' => $this->transferHeaderStatus($allItems),
                'updated_by' => $this->actor(),
                'updated_at' => $issuedAt,
            ]);

            return ['export_id' => $exportId];
        });

        AuditTrialController::log(
            'Cấp phát chuẩn liên phòng ban',
            self::TABLE,
            $result['export_id'],
            'NA',
            'Chuyển ' . $sourceImport->code . ' số lượng ' . $request->issued_amount . ' đến phòng ' . $aDeptName . ', chờ phòng nhận xác nhận.'
        );

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã cấp phát ống chuẩn ' . $sourceImport->code . ' thành công, chờ phòng ' . $aDeptName . ' xác nhận nhận hàng!',
                'data' => [
                    'issued_amount' => (float) $request->issued_amount,
                    'issued_unit' => $this->nullIfBlank($request->issued_unit ?? $item->requested_unit),
                    'issued_by' => $this->actor(),
                    'issued_at' => $issuedAt->format('d/m/Y H:i'),
                    'import_code' => $sourceImport->code,
                ],
            ]);
        }

        return redirect()->route('pages.export.standardExport.list', ['tab' => 'transfer'])
            ->with('success', 'Đã cấp phát ống chuẩn ' . $sourceImport->code . ' thành công, chờ phòng ' . $aDeptName . ' xác nhận nhận hàng!');
    }

    /**
     * PHÒNG A NHẬN CHẤT CHUẨN ĐÃ ĐƯỢC CẤP PHÁT (bước 3/3)
     *
     * Đến đây mới thật sự tạo dòng standard_imports cho A: bắt buộc A đã khai danh mục
     * chất chuẩn này ở tab "Chất Chuẩn Của Phòng", rồi tự khai 4 thông tin riêng của
     * phòng mình (vị trí lưu/chỉ tiêu kiểm/kiểm soát khối lượng/chiết ống) - khác cơ chế
     * cũ B khai hộ A ngay lúc cấp phát.
     */
    public function transferReceiveStore(Request $request)
    {
        $departmentId = $this->departmentId(); // A

        $validator = Validator::make($request->all(), [
            'item_id' => ['required', 'exists:standard_transfer_items,id'],
            'dest_location_id' => ['nullable'],
            'dest_purpose_id' => ['nullable', 'exists:purposes,id'],
            'dest_weight_controlled' => ['nullable', 'boolean'],
            'dest_standard_form' => ['nullable', Rule::in(['Dạng Bột Rời', 'Dạng Bột Mịn', 'Dạng Sệt'])],
            'dest_requires_aliquot' => ['nullable', 'boolean'],
        ], [
            'item_id.required' => 'Không tìm thấy mục cần nhận.',
        ]);

        if ($validator->fails()) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
            }
            return redirect()->back()->withErrors($validator, 'transferReceiveErrors')->withInput()->with('activeTab', 'transfer');
        }

        $item = DB::table(self::TRANSFER_ITEM_TABLE)->where('id', $request->item_id)->where('active', 1)->where('status', 'issued')->first();
        $error = function (string $message) use ($request) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $message]);
            }
            return redirect()->back()->with('error', $message)->with('activeTab', 'transfer');
        };

        if (!$item) {
            return $error('Không tìm thấy mục cần nhận hoặc mục này đã được xử lý!');
        }

        $transferReq = DB::table(self::TRANSFER_REQUEST_TABLE)->where('id', $item->transfer_request_id)->where('department_id', $departmentId)->first();
        if (!$transferReq) {
            return $error('Không tìm thấy phiếu đề nghị thuộc phòng ban này!');
        }

        $sourceImport = DB::table('standard_imports')->where('id', $item->import_id)->first();
        if (!$sourceImport) {
            return $error('Không tìm thấy ống chuẩn nguồn của mục này!');
        }

        // Phòng A phải đã khai danh mục chất chuẩn này thì mới được tạo dòng nhập mới
        $categoryConfigured = DB::table('standard_department_categories')
            ->where('department_id', $departmentId)
            ->where('category_id', $item->category_id)
            ->where('status_id', 1)
            ->exists();

        if (!$categoryConfigured) {
            return $error('Phòng bạn chưa khai danh mục chất chuẩn này ở tab "Chất Chuẩn Của Phòng" nên chưa nhận được. Vui lòng khai trước rồi quay lại nhận.');
        }

        if ($request->filled('dest_location_id')) {
            $locOk = DB::table('locations')->where('id', $request->dest_location_id)->where(fn ($q) => \App\Support\LocationShare::scope($q, $departmentId, 'locations'))->where('status_id', 1)->exists();
            if (!$locOk) {
                return $error('Vị trí lưu trữ được chọn không thuộc phòng ban bạn!');
            }
        }

        $bDepartmentId = (int) $transferReq->to_department_id;
        $exportRow = DB::table(self::TABLE)->where('transfer_item_id', $item->id)->where('type', 'transfer_out')->first();
        if (!$exportRow) {
            return $error('Không tìm thấy phiếu chuyển tương ứng!');
        }

        $aShortName = DB::table('deparments')->where('id', $departmentId)->value('shortName') ?: '';
        $bDeptName = DB::table('deparments')->where('id', $bDepartmentId)->value('name') ?: 'phòng gửi';

        $weightControlled = $request->boolean('dest_weight_controlled');
        $requiresAliquot = $request->boolean('dest_requires_aliquot');
        $receivedAt = now();

        $result = DB::transaction(function () use (
            $request, $item, $sourceImport, $departmentId,
            $aShortName, $bDeptName, $weightControlled, $requiresAliquot, $receivedAt
        ) {
            // Sinh mã mới theo đúng quy tắc của A, cùng nhóm chuẩn với ống nguồn
            $newCode = StandardCode::next($departmentId, $aShortName, $sourceImport->group_code, $receivedAt->format('Y-m-d'));

            $newImportId = DB::table('standard_imports')->insertGetId($newCode + [
                'department_id' => $departmentId,
                'category_id' => $item->category_id,
                'group_code' => $sourceImport->group_code,
                'source_import_id' => $sourceImport->id,
                'transfer_item_id' => $item->id,
                'amount' => (float) $item->issued_amount,
                'imported_date' => $receivedAt->format('Y-m-d'),
                'imported_by' => $this->actor(),
                'expired_date' => $sourceImport->expired_date,
                'expiry_type' => $sourceImport->expiry_type,
                'retest_interval_months' => $sourceImport->retest_interval_months,
                'internal_expired_date' => $sourceImport->internal_expired_date,
                'batch_no' => $sourceImport->batch_no,
                'coa_no' => $sourceImport->coa_no,
                'potency' => $sourceImport->potency,
                'moisture' => $sourceImport->moisture,
                'weight_controlled' => $weightControlled ? 1 : 0,
                'standard_form' => $weightControlled ? $this->nullIfBlank($request->dest_standard_form) : null,
                'requires_aliquot' => $requiresAliquot ? 1 : 0,
                'supplier_id' => $sourceImport->supplier_id,
                'purpose_id' => $request->filled('dest_purpose_id') ? json_encode([(int) $request->dest_purpose_id]) : null,
                'location_id' => $request->filled('dest_location_id') ? (int) $request->dest_location_id : null,
                'note' => 'Nhận chuyển liên phòng ban từ ' . $bDeptName . ', mã gốc ' . $sourceImport->code . '.',
                'status_id' => 1,
                // Hàng nhận chuyển liên phòng ban đã được kiểm tra ở lô gốc bên phòng
                // gửi nên vào tồn ngay, không phải qua lại bước Chờ kiểm tra
                'is_checked' => 1,
                // is_checked = 1 thì tình trạng kiểm tra cũng là Đạt, không lọt vào tab Chờ kiểm tra
                'check_result' => \App\Support\CheckStatus::PASSED,
                'checked_by' => $this->actor(),
                'checked_at' => $receivedAt,
                'created_by' => $this->actor(),
                'created_at' => $receivedAt,
                'updated_at' => $receivedAt,
            ]);

            $this->copyImportAttachments((int) $sourceImport->id, (int) $newImportId);

            DB::table('standard_import_histories')->insert([
                'standard_import_id' => $newImportId,
                'action' => 'Nhận chuyển liên phòng ban',
                'code' => $newCode['code'],
                'category_id' => $item->category_id,
                'group_code' => $sourceImport->group_code,
                'amount' => (float) $item->issued_amount,
                'imported_date' => $receivedAt->format('Y-m-d'),
                'imported_by' => $this->actor(),
                'expired_date' => $sourceImport->expired_date,
                'expiry_type' => $sourceImport->expiry_type,
                'retest_interval_months' => $sourceImport->retest_interval_months,
                'internal_expired_date' => $sourceImport->internal_expired_date,
                'batch_no' => $sourceImport->batch_no,
                'coa_no' => $sourceImport->coa_no,
                'potency' => $sourceImport->potency,
                'moisture' => $sourceImport->moisture,
                'weight_controlled' => $weightControlled ? 1 : 0,
                'standard_form' => $weightControlled ? $this->nullIfBlank($request->dest_standard_form) : null,
                'requires_aliquot' => $requiresAliquot ? 1 : 0,
                'supplier_id' => $sourceImport->supplier_id,
                'purpose_id' => $request->filled('dest_purpose_id') ? json_encode([(int) $request->dest_purpose_id]) : null,
                'location_id' => $request->filled('dest_location_id') ? (int) $request->dest_location_id : null,
                'note' => 'Nhận chuyển liên phòng ban từ ' . $bDeptName . ', mã gốc ' . $sourceImport->code . '.',
                'status_id' => 1,
                'change_note' => 'Mã gốc ' . $sourceImport->code . ' -> mã mới ' . $newCode['code'] . '.',
                'created_by' => $this->actor(),
                'created_at' => $receivedAt,
            ]);

            DB::table(self::TRANSFER_ITEM_TABLE)->where('id', $item->id)->update([
                'status' => 'received',
                'dest_location_id' => $request->filled('dest_location_id') ? (int) $request->dest_location_id : null,
                'dest_purpose_id' => $request->filled('dest_purpose_id') ? (int) $request->dest_purpose_id : null,
                'dest_weight_controlled' => $weightControlled ? 1 : 0,
                'dest_standard_form' => $weightControlled ? $this->nullIfBlank($request->dest_standard_form) : null,
                'dest_requires_aliquot' => $requiresAliquot ? 1 : 0,
                'new_import_id' => $newImportId,
                'received_by' => $this->actor(),
                'received_at' => $receivedAt,
                'updated_at' => $receivedAt,
            ]);

            $allItems = DB::table(self::TRANSFER_ITEM_TABLE)->where('transfer_request_id', $item->transfer_request_id)->where('active', 1)->get();

            DB::table(self::TRANSFER_REQUEST_TABLE)->where('id', $item->transfer_request_id)->update([
                'status' => $this->transferHeaderStatus($allItems),
                'updated_by' => $this->actor(),
                'updated_at' => $receivedAt,
            ]);

            return ['new_import_id' => $newImportId, 'new_code' => $newCode['code']];
        });

        AuditTrialController::log(
            'Nhận chuyển liên phòng ban',
            'standard_imports',
            $result['new_import_id'],
            'NA',
            'Nhận từ phòng ' . $bDeptName . ', mã gốc ' . $sourceImport->code . ' -> mã mới ' . $result['new_code']
        );

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã nhận hàng, mã ống mới: ' . $result['new_code'] . '!',
            ]);
        }

        return redirect()->route('pages.export.standardExport.list', ['tab' => 'transfer'])
            ->with('success', 'Đã nhận hàng, mã ống mới: ' . $result['new_code'] . '!');
    }

    /**
     * PHÒNG A TỪ CHỐI NHẬN 1 MỤC ĐÃ ĐƯỢC CẤP PHÁT
     *
     * Hoàn tồn cho B bằng cách khoá dòng standard_exports type=transfer_out tương ứng
     * (status_id=0) - remaining() chỉ cộng export status_id=1 nên ống nguồn coi như chưa
     * từng bị trừ.
     */
    public function transferReceiveReject(Request $request)
    {
        $departmentId = $this->departmentId(); // A

        $validator = Validator::make($request->all(), [
            'item_id' => ['required', 'exists:standard_transfer_items,id'],
            'return_note' => ['required', 'max:500'],
        ], [
            'return_note.required' => 'Vui lòng nhập lý do từ chối nhận.',
            'return_note.max' => 'Lý do từ chối nhận tối đa 500 ký tự.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->with('activeTab', 'transfer');
        }

        $item = DB::table(self::TRANSFER_ITEM_TABLE)->where('id', $request->item_id)->where('active', 1)->where('status', 'issued')->first();
        if (!$item) {
            return redirect()->back()->with('error', 'Không tìm thấy mục cần từ chối nhận!')->with('activeTab', 'transfer');
        }

        $transferReq = DB::table(self::TRANSFER_REQUEST_TABLE)->where('id', $item->transfer_request_id)->where('department_id', $departmentId)->first();
        if (!$transferReq) {
            return redirect()->back()->with('error', 'Không tìm thấy phiếu đề nghị thuộc phòng ban này!')->with('activeTab', 'transfer');
        }

        $exportRow = DB::table(self::TABLE)->where('transfer_item_id', $item->id)->where('type', 'transfer_out')->first();
        if (!$exportRow) {
            return redirect()->back()->with('error', 'Không tìm thấy phiếu chuyển tương ứng!')->with('activeTab', 'transfer');
        }

        $returnedAt = now();

        DB::transaction(function () use ($item, $exportRow, $returnedAt, $request) {
            DB::table(self::TABLE)->where('id', $exportRow->id)->update([
                'status_id' => 0,
                'updated_at' => $returnedAt,
            ]);

            $this->logHistory($exportRow->id, 'Khoá', 'Phòng nhận từ chối nhận: ' . trim($request->return_note) . ' - hoàn tồn kho phòng gửi.');

            DB::table(self::TRANSFER_ITEM_TABLE)->where('id', $item->id)->update([
                'status' => 'returned',
                'return_note' => trim($request->return_note),
                'returned_by' => $this->actor(),
                'returned_at' => $returnedAt,
                'updated_at' => $returnedAt,
            ]);

            $allItems = DB::table(self::TRANSFER_ITEM_TABLE)->where('transfer_request_id', $item->transfer_request_id)->where('active', 1)->get();

            DB::table(self::TRANSFER_REQUEST_TABLE)->where('id', $item->transfer_request_id)->update([
                'status' => $this->transferHeaderStatus($allItems),
                'updated_by' => $this->actor(),
                'updated_at' => $returnedAt,
            ]);
        });

        AuditTrialController::log(
            'Từ chối nhận chuyển liên phòng ban',
            self::TRANSFER_ITEM_TABLE,
            $item->id,
            'issued',
            'Từ chối nhận, hoàn tồn phiếu ' . $exportRow->code . ': ' . $request->return_note
        );

        return redirect()->route('pages.export.standardExport.list', ['tab' => 'transfer'])
            ->with('success', 'Đã từ chối nhận, tồn kho phòng gửi đã được hoàn lại.');
    }

    /**
     * Trạng thái tổng của phiếu đề nghị, suy từ trạng thái từng item con.
     *
     * completed chỉ tính khi TẤT CẢ item đã received - còn item nào issued (chờ A nhận)
     * thì dù B đã cấp phát hết, phiếu vẫn coi là partial.
     */
    private function transferHeaderStatus($items): string
    {
        $total = $items->count();
        $pendingCount = $items->where('status', 'pending')->count();
        $issuedCount = $items->where('status', 'issued')->count();
        $receivedCount = $items->where('status', 'received')->count();

        if ($pendingCount === $total) {
            return 'pending';
        }

        if ($pendingCount === 0 && $issuedCount === 0) {
            return $receivedCount > 0 ? 'completed' : 'rejected';
        }

        return 'partial';
    }

    /**
     * PHÒNG B TỪ CHỐI CẤP PHÁT 1 MỤC ĐỀ NGHỊ LIÊN PHÒNG BAN
     */
    public function transferRequestReject(Request $request)
    {
        $departmentId = $this->departmentId();

        $validator = Validator::make($request->all(), [
            'item_id' => ['required', 'exists:standard_transfer_items,id'],
            'reject_note' => ['required', 'max:500'],
        ], [
            'reject_note.required' => 'Vui lòng nhập lý do từ chối.',
            'reject_note.max' => 'Lý do từ chối tối đa 500 ký tự.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->with('activeTab', 'transfer');
        }

        $item = DB::table(self::TRANSFER_ITEM_TABLE)->where('id', $request->item_id)->where('active', 1)->where('status', 'pending')->first();
        if (!$item) {
            return redirect()->back()->with('error', 'Không tìm thấy mục đề nghị!')->with('activeTab', 'transfer');
        }

        $transferReq = DB::table(self::TRANSFER_REQUEST_TABLE)->where('id', $item->transfer_request_id)->where('to_department_id', $departmentId)->first();
        if (!$transferReq) {
            return redirect()->back()->with('error', 'Không tìm thấy phiếu đề nghị thuộc phòng ban này!')->with('activeTab', 'transfer');
        }

        DB::table(self::TRANSFER_ITEM_TABLE)->where('id', $item->id)->update([
            'status' => 'rejected',
            'reject_note' => trim((string) $request->reject_note),
            'updated_at' => now(),
        ]);

        $allItems = DB::table(self::TRANSFER_ITEM_TABLE)->where('transfer_request_id', $item->transfer_request_id)->where('active', 1)->get();

        DB::table(self::TRANSFER_REQUEST_TABLE)->where('id', $item->transfer_request_id)->update([
            'status' => $this->transferHeaderStatus($allItems),
            'updated_by' => $this->actor(),
            'updated_at' => now(),
        ]);

        AuditTrialController::log(
            'Từ chối cấp phát liên phòng ban',
            self::TRANSFER_ITEM_TABLE,
            $item->id,
            'pending',
            'Từ chối cấp phát: ' . $request->reject_note
        );

        return redirect()->route('pages.export.standardExport.list', ['tab' => 'transfer'])
            ->with('success', 'Đã từ chối mục đề nghị cấp phát liên phòng ban.');
    }

    public function store(Request $request)
    {
        $departmentId = $this->departmentId();

        $import = $this->findImport($request->import_id, $departmentId);

        $rules = $this->rules($departmentId);
        // Lập mới chỉ được phiếu Sử dụng - chất chuẩn hỏng đi quy trình cách ly ở Tồn Kho Chất Chuẩn
        $rules['type'] = ['required', 'in:'.implode(',', self::FORM_TYPES)];

        $validator = Validator::make($request->all(), $rules, $this->messages());
        $this->checkImport($validator, $request, $import);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator, 'createErrors')->withInput()->with('activeTab', 'use');
        }

        $id = DB::table(self::TABLE)->insertGetId($this->payload($request, $import) + [
            'department_id' => $departmentId,
            'created_by' => $this->actor(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->logHistory($id, 'Thêm mới');

        if ($request->filled('request_item_id')) {
            DB::table('standard_request_items')
                ->where('id', (int) $request->request_item_id)
                ->update([
                    'status' => 'used',
                    'updated_at' => now(),
                ]);
        }

        /*
        | Số cân "Bì + Chuẩn" gắn với ỐNG chứ không gắn với phiếu, nên ghi thẳng vào
        | standard_imports và chỉ ghi một lần - lần sử dụng đầu tiên.
        */
        if ($request->type === 'export'
            && $import->weight_controlled
            && $import->gross_weight_before === null
            && is_numeric($request->gross_weight_before)) {
            DB::table('standard_imports')->where('id', $import->id)->update([
                'gross_weight_before' => (float) $request->gross_weight_before,
                'updated_by' => $this->actor(),
                'updated_at' => now(),
            ]);

            AuditTrialController::log(
                'Cân khối lượng',
                'standard_imports',
                $import->id,
                'Trống',
                'Khối lượng Bì + Chuẩn trước khi dùng của ống '.$import->code.': '.$this->number((float) $request->gross_weight_before)
            );
        }

        AuditTrialController::log(
            'Thêm mới',
            self::TABLE,
            $id,
            'NA',
            self::TYPES[$request->type].' chất chuẩn, mã ống chuẩn: '.$import->code.', số lượng: '.$request->amount
        );

        // Phiếu sử dụng chỉ lập từ tab "Sử dụng chuẩn": lưu xong quay lại tab đó dùng tiếp ống khác
        return redirect()->route('pages.export.standardExport.list', ['tab' => 'use'])
            ->with('success', 'Đã ghi nhận '.self::LABEL.' cho ống chuẩn '.$import->code.'!');
    }

    public function update(Request $request)
    {
        // Phiếu đã ghi là đã trừ tồn: chặn ở server, không chỉ ẩn nút ở giao diện.
        // Phiếu ngày cũ vẫn điều chỉnh được, mỗi lần sửa đều lưu lịch sử điều chỉnh.
        if (! user_can(self::UPDATE_PERMISSION)) {
            return redirect()->back()->with('error', 'Bạn không có quyền điều chỉnh sổ sử dụng chất chuẩn!')->with('activeTab', 'book');
        }

        $departmentId = $this->departmentId();

        $current = DB::table(self::TABLE)
            ->where('id', $request->id)
            ->where('department_id', $departmentId)
            ->first();

        if (! $current) {
            return redirect()->back()->with('error', 'Không tìm thấy '.self::LABEL.' cần cập nhật!')->with('activeTab', 'book');
        }

        // Dòng cấp phát liên phòng ban chỉ xử lý qua Nhận / Từ chối nhận ở tab Đề nghị liên phòng ban
        if ($current->type === 'transfer_out') {
            return redirect()->back()->with(
                'error',
                'Phiếu '.$current->code.' là cấp phát chuẩn liên phòng ban, không cập nhật được ở Sổ sử dụng. '
                .'Xử lý ở tab "Đề nghị cấp phát chuẩn liên phòng ban".'
            )->with('activeTab', 'book');
        }

        // Loại phiếu không đổi được khi điều chỉnh (Sử dụng không chuyển thành Loại bỏ)
        $request->merge(['type' => $current->type]);

        // Dòng loại bỏ sinh từ phiếu cách ly chỉ điều chỉnh qua phiếu cách ly, sửa ở đây làm tồn lệch phiếu
        if (! empty($current->quarantine_id)) {
            return redirect()->back()->with(
                'error',
                'Phiếu loại bỏ '.$current->code.' sinh từ phiếu cách ly chất chuẩn hỏng, không cập nhật được ở Sổ sử dụng. '
                .'Điều chỉnh ở tab "Cách ly - Loại bỏ - Huỷ".'
            )->with('activeTab', 'book');
        }

        $import = $this->findImport($request->import_id, $departmentId);

        $rules = $this->rules($departmentId);
        // Không đổi phiếu Sử dụng thành "Loại bỏ" được nữa; phiếu loại bỏ cũ giữ nguyên loại
        $rules['type'] = ['required', Rule::in(array_unique(array_merge(self::FORM_TYPES, [$current->type])))];

        $validator = Validator::make($request->all(), $rules, $this->messages());
        // Bỏ qua chính bản ghi đang sửa khi tính tồn, nếu không số lượng cũ bị trừ hai lần.
        // Giữ nguyên ống cũ thì không xét lại điều kiện hạn dùng / còn tồn, phiếu đã ghi rồi,
        // chỉ khi ĐỔI sang ống khác mới coi là một lần chọn mới.
        $this->checkImport($validator, $request, $import, (int) $current->id, (int) $current->import_id);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator, 'updateErrors')->withInput()->with('activeTab', 'book');
        }

        $payload = $this->payload($request, $import);
        // Form sửa không gửi dòng đề nghị: giữ nguyên liên kết của phiếu với đề nghị cấp phát
        $payload['request_item_id'] = $current->request_item_id;

        // Dựng mô tả thay đổi TRƯỚC khi ghi đè, lúc này còn cả giá trị cũ lẫn mới
        $note = $this->changeNote($current, $payload, $request->adjust_reason);

        if ($note === '') {
            return redirect()->back()->with('error', 'Không có thông tin nào thay đổi nên chưa cập nhật '.self::LABEL.'.')->with('activeTab', 'book');
        }

        DB::table(self::TABLE)->where('id', $current->id)->update($payload + [
            'updated_by' => $this->actor(),
            'updated_at' => now(),
        ]);

        $this->logHistory($current->id, 'Cập nhật', $note);

        AuditTrialController::log('Cập nhật', self::TABLE, $current->id, $current->code, $note);

        return redirect()->back()->with('success', 'Cập nhật '.self::LABEL.' thành công!')->with('activeTab', 'book');
    }

    /**
     * Số lần ĐIỀU CHỈNH của từng phiếu: [standard_export_id => số lần].
     *
     * Bỏ dòng "Thêm mới" vì đó là lúc lập phiếu chứ không phải một lần chỉnh sửa.
     */
    private function adjustCounts(int $departmentId)
    {
        return DB::table(self::HISTORY_TABLE)
            ->select('standard_export_id', DB::raw('COUNT(*) as times'))
            ->whereIn('standard_export_id', function ($query) use ($departmentId) {
                $query->select('id')
                    ->from(self::TABLE)
                    ->where('department_id', $departmentId);
            })
            ->where('action', '<>', 'Thêm mới')
            ->groupBy('standard_export_id')
            ->pluck('times', 'standard_export_id');
    }

    /** Trả về lịch sử điều chỉnh của một phiếu sử dụng cho modal xem lịch sử. */
    public function history(Request $request)
    {
        $rows = DB::table(self::HISTORY_TABLE)
            ->join(self::TABLE, self::HISTORY_TABLE.'.standard_export_id', '=', self::TABLE.'.id')
            ->leftJoin('standard_imports', self::HISTORY_TABLE.'.import_id', '=', 'standard_imports.id')
            ->leftJoin('standard_categories', 'standard_imports.category_id', '=', 'standard_categories.id')
            ->leftJoin('standard_names', 'standard_categories.chem_names_id', '=', 'standard_names.id')
            ->leftJoin('groups', self::HISTORY_TABLE.'.group_id', '=', 'groups.id')
            ->tap(fn ($query) => DepartmentStandard::joinUnit($query, $this->departmentId(), 'standard_imports.category_id'))
            ->select(
                self::HISTORY_TABLE.'.*',
                self::TABLE.'.created_at as export_created_at',
                'standard_names.name as standard_name',
                'standard_categories.code as category_code',
                'standard_imports.batch_no as standard_batch_no',
                'standard_imports.group_code',
                'groups.name as group_name',
                'units.short_name as unit_short_name',
                'units.name as unit_name'
            )
            // Chỉ cho xem lịch sử của phiếu thuộc phòng ban đang chọn
            ->where(self::TABLE.'.department_id', $this->departmentId())
            ->where(self::HISTORY_TABLE.'.standard_export_id', $request->id)
            ->orderBy(self::HISTORY_TABLE.'.id', 'desc')
            ->get();

        $groupShort = collect(config('standard.groups'))->mapWithKeys(fn ($group) => [$group['code'] => $group['short']]);

        // Đúng các cột của bảng Sổ sử dụng (bỏ STT / Thao Tác), mỗi lần thay đổi là một dòng
        return response()->json([
            'columns' => [
                ['title' => 'Mã Ống Chuẩn'],
                ['title' => 'Chất Chuẩn'],
                ['title' => 'Tổ'],
                ['title' => 'Số Lượng', 'align' => 'right'],
                ['title' => 'Loại Phiếu', 'align' => 'center'],
                ['title' => 'Thời Gian', 'align' => 'center'],
                ['title' => 'Sản Phẩm / Lô / Chỉ Tiêu'],
                ['title' => 'Người Thực Hiện'],
            ],
            'rows' => $rows->map(function ($row) use ($groupShort) {
                $unit = $row->unit_short_name ?: $row->unit_name;
                $usageSub = implode(' · ', array_filter([
                    $row->batch_no ? 'Lô SP: '.$row->batch_no : null,
                    $row->testing ? 'CT: '.$row->testing : null,
                ]));
                $usage = $row->type === 'cancel'
                    ? ['text' => 'Lý do: '.($row->reason ?: '—'), 'tone' => 'danger']
                    : ['text' => $row->product_name ?: ($usageSub !== '' ? '' : '—'), 'sub' => $usageSub ?: null];

                return [
                    'action' => $row->action,
                    'change_note' => $row->change_note,
                    'created_by' => $row->created_by ?: 'NA',
                    'created_at' => $row->created_at ? \Carbon\Carbon::parse($row->created_at)->format('d/m/Y H:i') : '',
                    'cells' => [
                        ['text' => $row->code ?: '—', 'sub' => $row->category_code, 'strong' => true, 'nowrap' => true],
                        [
                            'text' => $row->standard_name ?: '—',
                            'strong' => true,
                            'sub' => implode(' · ', array_filter([
                                $groupShort[$row->group_code] ?? $row->group_code,
                                $row->standard_batch_no ? 'Lô '.$row->standard_batch_no : null,
                            ])) ?: null,
                        ],
                        ['text' => $row->group_name ?: '—'],
                        ['text' => $row->amount !== null ? $this->number((float) $row->amount) : '—', 'sub' => $unit, 'inline' => true],
                        ['text' => self::TYPES[$row->type] ?? ($row->type ?: '—'), 'badge' => $row->type === 'cancel' ? 'danger' : 'success'],
                        ['text' => $row->export_created_at ? \Carbon\Carbon::parse($row->export_created_at)->format('d/m/Y') : '—'],
                        $usage,
                        // Sổ hiện người sửa sau cùng, nên ảnh chụp lấy người thực hiện lần thay đổi đó
                        ['text' => $row->created_by ?: '—'],
                    ],
                ];
            })->values(),
        ]);
    }

    /**
     * Chụp lại giá trị của phiếu NGAY SAU khi thay đổi vào bảng lịch sử.
     *
     * Đọc lại từ DB thay vì dùng payload để ảnh chụp luôn khớp đúng những gì đã lưu.
     */
    private function logHistory($id, string $action, ?string $note = null): void
    {
        $row = DB::table(self::TABLE)->where('id', $id)->first();

        if (! $row) {
            return;
        }

        DB::table(self::HISTORY_TABLE)->insert([
            'standard_export_id' => $row->id,
            'action' => $action,
            'code' => $row->code,
            'import_id' => $row->import_id,
            'amount' => $row->amount,
            'type' => $row->type,
            'product_name' => $row->product_name ?? null,
            'batch_no' => $row->batch_no ?? null,
            'testing' => $row->testing ?? null,
            'reason' => $row->reason ?? null,
            'group_id' => $row->group_id ?? null,
            'change_note' => $note,
            'created_by' => $this->actor(),
            'created_at' => now(),
        ]);
    }

    /**
     * Mô tả nội dung đã đổi theo dạng "Trường: cũ -> mới".
     *
     * Trả về chuỗi rỗng khi không có gì đổi, để màn hình không ghi một dòng lịch sử trống.
     * Lý do người dùng nhập được đặt lên đầu chuỗi.
     */
    private function changeNote($current, array $payload, ?string $reason = null): string
    {
        $parts = [];

        foreach (self::FIELDS as $field => $title) {
            $old = $current->$field;
            $new = $payload[$field] ?? null;

            // amount lấy từ DB là chuỗi "10.5000" còn form gửi "10.5", phải so theo giá trị số
            if ($field === 'amount') {
                if (abs((float) $old - (float) $new) < self::EPSILON) {
                    continue;
                }

                $parts[] = $title.': '.$this->number((float) $old).' -> '.$this->number((float) $new);

                continue;
            }

            if ((string) $old === (string) $new) {
                continue;
            }

            if ($field === 'type') {
                $parts[] = $title.': '.(self::TYPES[$old] ?? '—').' -> '.(self::TYPES[$new] ?? '—');

                continue;
            }

            if ($field === 'group_id') {
                $names = DB::table('groups')->whereIn('id', array_filter([$old, $new]))->pluck('name', 'id');
                $parts[] = $title.': '.($names[$old] ?? '—').' -> '.($names[$new] ?? '—');

                continue;
            }

            $parts[] = $title.': '.($old === null || $old === '' ? '—' : $old).' -> '.($new === null || $new === '' ? '—' : $new);
        }

        if (! $parts) {
            return '';
        }

        $reason = trim((string) $reason);

        return ($reason !== '' ? 'Lý do: '.$reason.' | ' : '').implode(' | ', $parts);
    }

    private function historyDate($value): string
    {
        return $value ? \Carbon\Carbon::parse($value)->format('d/m/Y') : '—';
    }

    /**
     * Ống chuẩn của phòng ban đang chọn, còn hiệu lực.
     *
     * Kèm sẵn tồn còn lại / hạn mức xuất để form hiển thị mà không phải hỏi DB theo
     * từng phiếu. Cờ selectable = còn hạn dùng VÀ còn tồn > 0 VÀ đã có hạn nội bộ khi
     * cần: modal Thêm mới chỉ hiện ống selectable, modal Cập Nhật giữ cả ống không
     * selectable để phiếu xuất cũ còn chọn lại được đúng ống của nó.
     */
    private function importOptions(int $departmentId)
    {
        $used = $this->sumByImport(self::TABLE, 'amount', $departmentId);
        $balanced = $this->sumByImport('standard_balancings', 'balancing_amount', $departmentId);
        $today = now()->startOfDay();

        $query = DB::table('standard_imports')
            ->leftJoin('standard_categories', 'standard_imports.category_id', '=', 'standard_categories.id')
            ->leftJoin('standard_names', 'standard_categories.chem_names_id', '=', 'standard_names.id')
            ->leftJoin('locations', 'standard_imports.location_id', '=', 'locations.id')
            ->tap(fn ($query) => DepartmentStandard::joinUnit($query, $departmentId, 'standard_imports.category_id'));

        // Hạn dùng nội bộ lấy theo cấu hình của phòng ban đang chọn
        $imports = DepartmentStandard::join($query, $departmentId, 'standard_imports.category_id')
            ->select(
                'standard_imports.id',
                'standard_imports.code',
                'standard_imports.category_id',
                'standard_imports.purpose_id',
                'standard_imports.supplier_id',
                'standard_imports.amount',
                'standard_imports.batch_no',
                'standard_imports.expired_date',
                'standard_imports.expiry_type',
                'standard_imports.internal_expired_date',
                'standard_imports.group_code',
                'standard_imports.potency',
                'standard_imports.moisture',
                'standard_imports.standard_form',
                'standard_categories.code as category_code',
                'standard_categories.version as category_version',
                DepartmentStandard::shelfLifeColumn(),
                'standard_names.name as standard_name',
                'units.short_name as unit_short_name',
                'locations.code as location_code',
                'locations.zone_type as location_zone_type'
            )
            ->where('standard_imports.department_id', $departmentId)
            ->where('standard_imports.status_id', 1)
            // Ống đang "Chờ kiểm tra" (is_checked = 0) chưa được phép sử dụng/xuất
            ->where('standard_imports.is_checked', 1)
            ->orderBy('standard_imports.imported_date', 'desc')
            ->orderBy('standard_imports.id', 'desc')
            ->get();

        $importIds = $imports->pluck('id')->filter()->unique();
        $attachments = DB::table('standard_import_attachments')
            ->whereIn('standard_import_id', $importIds)
            ->select('id', 'standard_import_id', 'file_name')
            ->get()
            ->groupBy('standard_import_id');

        return $imports->map(function ($import) use ($used, $balanced, $today, $attachments) {
            $import->attachments = $attachments->get($import->id, collect())->values();
            $import->used = (float) ($used[$import->id] ?? 0);
            $import->balanced = (float) ($balanced[$import->id] ?? 0);
            $import->remaining = max((float) $import->amount + $import->balanced - $import->used, 0);
            $import->max_amount = $this->maxIssuable($import->remaining);

            $import->expired = $import->expired_date
                && \Carbon\Carbon::parse($import->expired_date)->startOfDay()->lt($today);

            // Chất chuẩn có hạn dùng mặc định mà chưa xác định hạn nội bộ thì chưa được dùng
            $import->waiting_internal = (int) ($import->shelf_life_months ?? 0) > 0
                && ! $import->internal_expired_date;

            $import->selectable = ! $import->expired
                && ! $import->waiting_internal
                && $import->remaining > self::EPSILON;

            return $import;
        });
    }



    /** Chất chuẩn phòng đã khai (đang hoạt động) ở Danh Mục › Chất Chuẩn Của Phòng. */
    private function declaredCategoryIds(int $departmentId): array
    {
        return DB::table(DepartmentStandard::TABLE)
            ->where('department_id', $departmentId)
            ->where('status_id', 1)
            ->pluck('category_id')
            ->all();
    }

    /** Người kiểm tra: user đang hoạt động của phòng ban đang chọn. */
    private function checkerOptions(int $departmentId)
    {
        // user_management.deparment_id là FK trỏ thẳng deparments.id
        return DB::table('user_management')
            ->select('user_management.userName', 'user_management.fullName')
            ->where('user_management.deparment_id', $departmentId)
            ->where('user_management.isActive', 1)
            ->orderBy('user_management.fullName', 'asc')
            ->get();
    }

    /**
     * Kiểm nghiệm viên chọn được trên đề nghị cấp phát cho tổ: user đang hoạt động thuộc bộ phận -
     * phòng ban chính (user_management.deparment_id) hoặc là thành viên một tổ của phòng (user_group).
     */
    private function analystOptions(int $departmentId)
    {
        $groupMembers = DB::table('user_group')
            ->join('groups', 'user_group.group_id', '=', 'groups.id')
            ->where('groups.department_id', $departmentId)
            ->pluck('user_group.user_id');

        return DB::table('user_management')
            ->select('id', 'userName', 'fullName')
            ->where('isActive', 1)
            ->where(fn ($query) => $query->where('deparment_id', $departmentId)->orWhereIn('id', $groupMembers))
            ->orderBy('fullName', 'asc')
            ->get();
    }

    /** Tổng một cột số theo từng ống chuẩn trong phòng ban: [import_id => tổng]. */
    private function sumByImport(string $table, string $column, int $departmentId)
    {
        $query = DB::table($table)
            ->select('import_id', DB::raw('SUM(`'.$column.'`) as total'))
            ->where('department_id', $departmentId);

        if ($table !== self::TABLE) {
            $query->where('status_id', 1);
        }

        return $query->groupBy('import_id')
            ->pluck('total', 'import_id');
    }

    /**
     * Ống chuẩn đã từng có phiếu SỬ DỤNG chưa. Chỉ hỏi khối lượng "Bì + Chuẩn" ở
     * lần đầu, ống dùng từ trước khi có tính năng này không bị chặn lại.
     */
    private function hasUsage(int $importId): bool
    {
        return DB::table(self::TABLE)
            ->where('import_id', $importId)
            ->where('type', 'export')
            ->exists();
    }

    /**
     * Tồn còn lại của một ống chuẩn, có thể bỏ qua một phiếu xuất đang được sửa.
     *
     * Tồn = số lượng nhập + số đã cân đối - số đã xuất (kể cả phần huỷ bỏ).
     */
    private function remaining($import, ?int $ignoreExportId = null): float
    {
        $query = DB::table(self::TABLE)
            ->where('import_id', $import->id);

        if ($ignoreExportId) {
            $query->where('id', '<>', $ignoreExportId);
        }

        $balanced = (float) DB::table('standard_balancings')
            ->where('import_id', $import->id)
            ->where('status_id', 1)
            ->sum('balancing_amount');

        return max((float) $import->amount + $balanced - (float) $query->sum('amount'), 0);
    }

    /** Hạn mức được xuất: tồn còn lại cộng thêm phần vượt cho phép. */
    private function maxIssuable(float $remaining): float
    {
        return $remaining * (1 + self::OVER_ISSUE_RATIO);
    }

    private function findImport($importId, int $departmentId)
    {
        // Kèm shelf_life_months (theo cấu hình phòng ban) để kiểm tra hạn dùng nội bộ khi xuất
        $query = DB::table('standard_imports')
            ->leftJoin('standard_categories', 'standard_imports.category_id', '=', 'standard_categories.id');

        return DepartmentStandard::join($query, $departmentId, 'standard_imports.category_id')
            ->select('standard_imports.*', DepartmentStandard::shelfLifeColumn())
            ->where('standard_imports.id', $importId)
            ->where('standard_imports.department_id', $departmentId)
            ->where('standard_imports.status_id', 1)
            ->first();
    }

    /**
     * Kiểm tra ống chuẩn được chọn và số lượng xuất.
     *
     * @param  int|null  $ignoreExportId  phiếu xuất đang sửa, không tính vào tồn
     * @param  int|null  $currentImportId  ống bản ghi đang giữ; giữ nguyên ống này thì
     *                                     không xét lại điều kiện hạn dùng / còn tồn
     */
    private function checkImport($validator, Request $request, $import, ?int $ignoreExportId = null, ?int $currentImportId = null): void
    {
        $validator->after(function ($validator) use ($request, $import, $ignoreExportId, $currentImportId) {
            if (! $import) {
                $validator->errors()->add('import_id', 'Ống chuẩn được chọn không tồn tại hoặc đã bị khoá.');

                return;
            }

            $remaining = $this->remaining($import, $ignoreExportId);

            // Chỉ chặn khi người dùng CHỌN một ống khác với ống bản ghi đang giữ
            if ((int) $import->id !== (int) $currentImportId) {
                if ($import->expired_date && \Carbon\Carbon::parse($import->expired_date)->startOfDay()->lt(now()->startOfDay())) {
                    $validator->errors()->add(
                        'import_id',
                        'Ống chuẩn '.$import->code.' đã hết hạn sử dụng ngày '
                        .\Carbon\Carbon::parse($import->expired_date)->format('d/m/Y').', không được xuất ra sử dụng.'
                    );

                    return;
                }

                if ($remaining <= self::EPSILON) {
                    $validator->errors()->add('import_id', 'Ống chuẩn '.$import->code.' đã hết tồn, vui lòng chọn ống khác.');

                    return;
                }

                // Chất chuẩn có khai báo hạn dùng mặc định thì phải xác định hạn dùng nội bộ
                // (hạn sau khi mở ống) trước khi dùng.
                if ((int) ($import->shelf_life_months ?? 0) > 0 && ! $import->internal_expired_date) {
                    $validator->errors()->add(
                        'import_id',
                        'Ống chuẩn '.$import->code.' chưa xác định hạn dùng nội bộ nên chưa được sử dụng. '
                        .'Vào màn hình Tồn Kho Chất Chuẩn, tab "Chưa Xác Định Hạn Nội Bộ" để xác định trước.'
                    );

                    return;
                }
            }

            /*
            | Ống chuẩn có kiểm soát khối lượng: lần SỬ DỤNG đầu tiên phải cân và ghi lại
            | khối lượng "Bì + Chuẩn". Ống đã có số cân, hoặc đã từng xuất trước khi mở
            | tính năng này, thì không hỏi lại nữa.
            */
            if ($ignoreExportId === null
                && $request->type === 'export'
                && $import->weight_controlled
                && $import->gross_weight_before === null
                && ! $this->hasUsage((int) $import->id)
                && ! is_numeric($request->gross_weight_before)) {
                $validator->errors()->add(
                    'gross_weight_before',
                    'Ống chuẩn '.$import->code.' có kiểm soát khối lượng, lần sử dụng đầu tiên phải nhập Khối lượng Bì + Chuẩn.'
                );
            }

            if (! is_numeric($request->amount)) {
                return;
            }

            if ($request->type !== 'export') {
                $limit = $this->maxIssuable($remaining);

                if ((float) $request->amount > $limit + self::EPSILON) {
                    $validator->errors()->add(
                        'amount',
                        'Ống chuẩn '.$import->code.' còn '.$this->number($remaining).'. Được xuất vượt tối đa '
                        .(int) round(self::OVER_ISSUE_RATIO * 100).'%, tức không quá '.$this->number($limit).'.'
                    );
                }
            }
        });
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

    private function rules(int $departmentId): array
    {
        return [
            'group_id' => ['required', 'exists:groups,id'],
            'import_id' => ['required', 'exists:standard_imports,id'],
            'amount' => ['required', 'numeric', 'min:0.0001'],
            'type' => ['required', 'in:'.implode(',', array_keys(self::TYPES))],
            'product_name' => ['nullable', 'max:255'],
            'batch_no' => ['nullable', 'max:100'],
            'testing' => ['nullable', 'max:255'],
            'reason' => ['nullable', 'max:500'],
            // Khối lượng "Bì + Chuẩn" cân trước lần dùng đầu, chỉ ống kiểm soát khối lượng mới có
            'gross_weight_before' => ['nullable', 'numeric', 'min:0.0001'],
            'request_item_id' => ['nullable', 'exists:standard_request_items,id'],
            // Chỉ ghi vào lịch sử điều chỉnh, không lưu thành cột của standard_exports
            'adjust_reason' => ['nullable', 'max:500'],
        ];
    }

    private function payload(Request $request, $import): array
    {
        return [
            'code' => $import->code,
            'import_id' => (int) $import->id,
            'group_id' => (int) $request->group_id,
            'amount' => (float) $request->amount,
            'type' => $request->type,
            'product_name' => $this->nullIfBlank($request->product_name),
            'batch_no' => $this->nullIfBlank($request->batch_no),
            'testing' => $this->nullIfBlank($request->testing),
            'reason' => $this->nullIfBlank($request->reason),
            'request_item_id' => $request->filled('request_item_id') ? (int) $request->request_item_id : null,
        ];
    }

    private function nullIfBlank($value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    public function requestDestroy(Request $request)
    {
        $departmentId = $this->departmentId();

        $req = DB::table('standard_request_lists')
            ->where('id', $request->request_list_id)
            ->where('department_id', $departmentId)
            ->first();

        if (! $req) {
            return redirect()->back()->with('error', 'Không tìm thấy phiếu đề nghị này.')->with('activeTab', 'request');
        }

        if ($req->status !== 'draft') {
            return redirect()->back()->with('error', 'Chỉ có thể huỷ phiếu đang ở trạng thái Lưu tạm.')->with('activeTab', 'request');
        }

        DB::table('standard_request_lists')->where('id', $req->id)->update([
            'status' => 'canceled',
            'updated_by' => $this->actor(),
            'updated_at' => now(),
        ]);

        AuditTrialController::log(
            'Huỷ đề nghị',
            'standard_request_lists',
            $req->id,
            $req->code,
            'Đã huỷ đề nghị cấp phát chuẩn đang lưu tạm'
        );

        return redirect()->back()->with('success', 'Đã huỷ phiếu đề nghị ' . $req->code . ' thành công!')->with('activeTab', 'request');
    }

    private function messages(): array
    {
        return [
            'group_id.required' => 'Vui lòng chọn Tổ sử dụng.',
            'group_id.exists' => 'Tổ được chọn không tồn tại.',
            'import_id.required' => 'Vui lòng chọn ống chuẩn đã được cấp phát.',
            'import_id.exists' => 'Ống chuẩn được chọn không tồn tại.',
            'amount.required' => 'Vui lòng nhập số lượng.',
            'amount.numeric' => 'Số lượng phải là số.',
            'amount.min' => 'Số lượng phải lớn hơn 0.',
            'type.required' => 'Vui lòng chọn loại phiếu.',
            'type.in' => 'Loại phiếu không hợp lệ.',
            'gross_weight_before.numeric' => 'Khối lượng Bì + Chuẩn phải là số.',
            'gross_weight_before.min' => 'Khối lượng Bì + Chuẩn phải lớn hơn 0.',
            'adjust_reason.max' => 'Lý do điều chỉnh tối đa 500 ký tự.',
        ];
    }

    /**
     * Đề nghị liên phòng ban PHÒNG MÌNH GỬI ĐI (mình là A) và GỬI ĐẾN PHÒNG MÌNH (mình là B),
     * kèm các mục con group theo transfer_request_id. Cùng hình dạng với transferRequests()
     * của ChemicalExportController.
     */
    private function transferRequestsData(int $departmentId, Request $request): array
    {
        $base = fn () => DB::table(self::TRANSFER_REQUEST_TABLE)
            ->select(self::TRANSFER_REQUEST_TABLE.'.*')
            ->orderBy(self::TRANSFER_REQUEST_TABLE.'.created_at', 'desc');

        /*
        | Mỗi card (gửi đi / gửi đến) 2 tab con, mỗi tab một paginator riêng - cùng cách chia
        | với Hoá Chất (ChemicalExportController::transferRequestsData):
        | - Chờ xử lý   : luôn hiện đủ, không lọc ngày.
        | - Đã hoàn thành: lọc theo ngày lập (tiền tố tsdone_ / tdone_).
        */
        $sentDoneRange = ListRange::of($request, 'tsdone_');
        $doneRange = ListRange::of($request, 'tdone_');

        $sentBase = fn () => $base()
            ->leftJoin('deparments', self::TRANSFER_REQUEST_TABLE.'.to_department_id', '=', 'deparments.id')
            ->addSelect('deparments.name as partner_name', 'deparments.shortName as partner_short')
            ->where(self::TRANSFER_REQUEST_TABLE.'.department_id', $departmentId);

        // Phiếu gửi đi còn dở dang: chưa cấp xong HOẶC còn mục đã cấp đang chờ phòng mình nhận
        $sentPendingWhere = fn ($query) => $query
            ->whereIn(self::TRANSFER_REQUEST_TABLE.'.status', self::TRANSFER_PENDING_STATUSES)
            ->orWhereExists(fn ($sub) => $sub->selectRaw('1')
                ->from(self::TRANSFER_ITEM_TABLE)
                ->whereColumn(self::TRANSFER_ITEM_TABLE.'.transfer_request_id', self::TRANSFER_REQUEST_TABLE.'.id')
                ->where(self::TRANSFER_ITEM_TABLE.'.active', 1)
                ->where(self::TRANSFER_ITEM_TABLE.'.status', 'issued'));

        $sent = $sentBase()
            ->where($sentPendingWhere)
            ->paginate(ListRange::perPage($request, 'tsent_'), ['*'], ListRange::pageName('tsent_'))
            ->withQueryString();

        // Đã cấp đủ + nhận xong / từ chối / huỷ
        $sentDone = $sentBase()
            ->whereNot($sentPendingWhere)
            ->tap(ListRange::dateFilter(self::TRANSFER_REQUEST_TABLE.'.created_at', $sentDoneRange))
            ->paginate(ListRange::perPage($request, 'tsdone_'), ['*'], ListRange::pageName('tsdone_'))
            ->withQueryString();

        // Phiếu đang chờ quản lý bộ phận phòng mình (phòng cấp phát) ký bước 2
        $awaitingMySign = $this->transferAwaitingSignAt($departmentId);
        $openStatuses = array_merge(self::TRANSFER_ISSUE_STATUSES, [StandardTransferSignFlow::STATUS_PENDING_SIGN]);

        $receivedBase = fn () => $base()
            ->leftJoin('deparments', self::TRANSFER_REQUEST_TABLE.'.department_id', '=', 'deparments.id')
            ->addSelect('deparments.name as partner_name', 'deparments.shortName as partner_short')
            ->where(self::TRANSFER_REQUEST_TABLE.'.to_department_id', $departmentId)
            // Phòng nhận chỉ thấy phiếu đã gửi tới: Lưu tạm / huỷ (chỉ huỷ được khi còn Lưu tạm) là việc riêng của phòng
            // đề nghị; phiếu chờ ký chỉ hiện khi đã tới bước ký của phòng mình
            ->where(fn ($query) => $query
                ->whereNotIn(self::TRANSFER_REQUEST_TABLE.'.status', self::TRANSFER_UNSENT_STATUSES)
                ->orWhere($awaitingMySign));

        // Cần xử lý: chờ phòng mình ký / Chờ cấp phát / Cấp một phần
        $received = $receivedBase()
            ->whereIn(self::TRANSFER_REQUEST_TABLE.'.status', $openStatuses)
            ->paginate(ListRange::perPage($request, 'trecv_'), ['*'], ListRange::pageName('trecv_'))
            ->withQueryString();

        // Đã cấp đủ / từ chối
        $done = $receivedBase()
            ->whereNotIn(self::TRANSFER_REQUEST_TABLE.'.status', $openStatuses)
            ->tap(ListRange::dateFilter(self::TRANSFER_REQUEST_TABLE.'.created_at', $doneRange))
            ->paginate(ListRange::perPage($request, 'tdone_'), ['*'], ListRange::pageName('tdone_'))
            ->withQueryString();

        $requestIds = $sent->pluck('id')->merge($sentDone->pluck('id'))
            ->merge($received->pluck('id'))->merge($done->pluck('id'))->unique();

        $items = DB::table(self::TRANSFER_ITEM_TABLE)
            ->leftJoin('standard_categories', self::TRANSFER_ITEM_TABLE.'.category_id', '=', 'standard_categories.id')
            ->leftJoin('standard_names', 'standard_categories.chem_names_id', '=', 'standard_names.id')
            ->leftJoin('manufacturers', 'standard_categories.manufacturers_id', '=', 'manufacturers.id')
            ->leftJoin('purposes', self::TRANSFER_ITEM_TABLE.'.purpose_id', '=', 'purposes.id')
            ->leftJoin('locations', self::TRANSFER_ITEM_TABLE.'.dest_location_id', '=', 'locations.id')
            ->where(self::TRANSFER_ITEM_TABLE.'.active', 1)
            ->whereIn(self::TRANSFER_ITEM_TABLE.'.transfer_request_id', $requestIds)
            ->select(
                self::TRANSFER_ITEM_TABLE.'.*',
                'standard_categories.code as category_code',
                'standard_categories.version as category_version',
                'standard_names.name as standard_name',
                'manufacturers.name as manufacturer_name',
                'purposes.name as purpose_name',
                'locations.code as dest_location_code',
                'locations.zone_type as dest_location_zone_type'
            )
            ->orderBy(self::TRANSFER_ITEM_TABLE.'.id')
            ->get()
            ->groupBy('transfer_request_id');

        /*
        | Huy hiệu trên nút tab: đếm bằng truy vấn riêng chứ không đếm trên $sent /
        | $received nữa - hai danh sách đó giờ chỉ còn một trang.
        */
        $pendingIssue = DB::table(self::TRANSFER_REQUEST_TABLE)
            ->where('to_department_id', $departmentId)
            ->whereIn('status', self::TRANSFER_ISSUE_STATUSES)
            ->count();

        $awaitingReceipt = DB::table(self::TRANSFER_ITEM_TABLE)
            ->join(
                self::TRANSFER_REQUEST_TABLE,
                self::TRANSFER_ITEM_TABLE.'.transfer_request_id',
                '=',
                self::TRANSFER_REQUEST_TABLE.'.id'
            )
            ->where(self::TRANSFER_REQUEST_TABLE.'.department_id', $departmentId)
            ->where(self::TRANSFER_ITEM_TABLE.'.active', 1)
            ->where(self::TRANSFER_ITEM_TABLE.'.status', 'issued')
            ->count();

        // Bước ký của các phiếu đang hiện + phiếu người đăng nhập ký được (trait TransferSigning)
        $signData = $this->transferSignViewData(
            collect([$sent, $sentDone, $received, $done])->flatMap(fn ($list) => $list->getCollection())
        );

        return [
            'sent' => $sent,
            'sentDone' => $sentDone,
            'received' => $received,
            'done' => $done,
            'items' => $items,
            'signs' => $signData['signs'],
            'signable' => $signData['signable'],
            'badgeCount' => $pendingIssue + $awaitingReceipt + count($signData['signable']),
            'sentDoneRange' => $sentDoneRange,
            'sentDonePerPage' => ListRange::perPage($request, 'tsdone_'),
            'doneRange' => $doneRange,
            'donePerPage' => ListRange::perPage($request, 'tdone_'),
        ];
    }

    /** Mọi phòng ban đang hoạt động, trừ phòng đang đứng - cùng hoặc khác công ty đều được. */
    private function transferDepartmentOptions(int $departmentId)
    {
        return DB::table('deparments')
            ->leftJoin('companies', 'deparments.company_id', '=', 'companies.id')
            ->select('deparments.id', 'deparments.name', 'deparments.shortName', 'companies.name as company_name')
            ->where('deparments.isActive', 1)
            ->where('deparments.id', '<>', $departmentId)
            ->orderBy('companies.name')
            ->orderBy('deparments.name')
            ->get();
    }

    /**
     * Mã đề nghị liên phòng ban: LPB-<id phòng gửi>-<id phòng nhận>-ddMMyy-<số thứ tự
     * trong ngày>. Dùng id số thay vì shortName (có thể dài như "KTBT-NM2") cho gọn.
     */
    private function nextTransferCode(int $fromDepartmentId, int $toDepartmentId): string
    {
        $prefix = 'LPB-'.$fromDepartmentId.'-'.$toDepartmentId.'-'.date('dmy').'-';

        $latestCode = DB::table(self::TRANSFER_REQUEST_TABLE)
            ->where('code', 'LIKE', $prefix.'%')
            ->orderBy('id', 'desc')
            ->value('code');

        $seq = 1;
        if ($latestCode) {
            $parts = explode('-', $latestCode);
            $seq = (int) end($parts) + 1;
        }

        return $prefix.str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Copy VẬT LÝ file đính kèm của ống nguồn sang ống mới vừa tạo cho phòng nhận.
     *
     * Copy hẳn file (không share chung file_path) để phòng nhận xoá bản ghi của mình
     * không làm mất file gốc mà phòng nguồn còn đang giữ.
     */
    private function copyImportAttachments(int $sourceImportId, int $newImportId): void
    {
        $attachments = DB::table('standard_import_attachments')->where('standard_import_id', $sourceImportId)->get();

        foreach ($attachments as $att) {
            if (! Storage::exists($att->file_path)) {
                continue;
            }

            $ext = pathinfo($att->file_path, PATHINFO_EXTENSION);
            $newPath = 'public/standard_imports/'.uniqid('xfer_', true).($ext !== '' ? '.'.$ext : '');
            Storage::put($newPath, Storage::get($att->file_path));
            AttachmentBackup::copy($newPath, 'standard_imports');

            DB::table('standard_import_attachments')->insert([
                'standard_import_id' => $newImportId,
                'file_name' => $att->file_name,
                'file_path' => $newPath,
                'file_size' => $att->file_size,
                'file_type' => $att->file_type,
                'created_by' => $this->actor(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
