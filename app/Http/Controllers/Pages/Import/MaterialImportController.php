<?php

namespace App\Http\Controllers\Pages\Import;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pages\AuditTrail\AuditTrialController;
use App\Http\Controllers\Pages\MaterData\ConsumptionObjectController;
use App\Support\AttachmentBackup;
use App\Support\DepartmentMaterial;
use App\Support\ListRange;
use App\Support\LotSplit;
use App\Support\MaterialCode;
use App\Support\MaterialPeriodicRequest;
use App\Support\QrCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * NHẬP - NHẬP VẬT TƯ
 *
 * Ghi nhận từng lô vật tư nhập vào kho của phòng ban đang chọn.
 *
 * MÃ LÔ VẬT TƯ sinh tự động: "M" + id phòng ban (2 chữ số) + đuôi ngẫu nhiên, ví dụ
 * M-07-7KPMR9J4WD. Mọi mã dài bằng nhau. Không còn số thứ tự nên xoá phiếu không lộ
 * khoảng trống trên giao diện. Công thức nằm ở App\Support\MaterialCode.
 *
 * Phiếu nhập chỉ khoá (deActive) chứ không xoá cứng, để mã lô không bị cấp lại.
 * Vật tư là hàng tiêu hao nên phiếu nhập gọn: không có nhóm chuẩn, nhà cung cấp,
 * hàm lượng / độ ẩm, hạn dùng nội bộ. Hạn sử dụng có thể để trống.
 *
 * Số lô, số hoá đơn, ngày ký hoá đơn, mục đích sử dụng đều là thuộc tính KHÔNG bắt
 * buộc của phiếu nhập (batch_no, invoice_number, invoice_date, purpose).
 *
 * NGÀY NHẬP luôn là ngày bấm Lưu (now()), không có ô cho người dùng chọn và cũng không
 * sửa được khi điều chỉnh phiếu. Chỉ Hạn sử dụng mới do người dùng nhập.
 */
class MaterialImportController extends Controller
{
    private const TABLE = 'material_imports';

    private const HISTORY_TABLE = 'material_import_histories';

    private const ATTACHMENT_TABLE = 'material_import_attachments';

    /** Thư mục lưu file đính kèm, dùng chung cho cả disk private lẫn bản sao lưu public/uploads/. */
    private const ATTACHMENT_FOLDER = 'material_imports';

    private const LABEL = 'phiếu nhập vật tư';

    /** Số nhãn tối đa cho một lần in, chặn cả ở trang in lẫn ở đây. */
    private const LABEL_MAX_COPIES = 100;

    /** Các trường được theo dõi khi điều chỉnh: cột => tên hiển thị trong lịch sử. */
    private const FIELDS = [
        'category_id' => 'Vật tư',
        'amount' => 'Số lượng',
        'batch_no' => 'Số lô',
        'invoice_number' => 'Số hoá đơn',
        'invoice_date' => 'Ngày ký hoá đơn',
        'expired_date' => 'Hạn sử dụng',
        'location_id' => 'Vị trí lưu trữ',
        'purpose' => 'Mục đích sử dụng',
        'note' => 'Ghi chú',
    ];

    public function index(Request $request)
    {
        $departmentId = $this->departmentId();

        // Sổ nhập chỉ lấy đúng một trang trong khoảng ngày đang lọc (mặc định 30 ngày
        // gần nhất), không nạp toàn bộ phiếu nhập của phòng như trước.
        $bookRange = ListRange::of($request, 'book_');
        $bookKeyword = ListRange::keyword($request, 'book_');

        $datas = $this->bookQuery($departmentId)
            ->tap(ListRange::dateFilter(self::TABLE.'.imported_date', $bookRange))
            ->tap(ListRange::search([
                self::TABLE.'.code',
                self::TABLE.'.batch_no',
                self::TABLE.'.invoice_number',
                'material_names.name',
                'material_categories.technical_specification',
                'locations.code',
                self::TABLE.'.note',
                'from_dept.name',
                'from_dept.shortName',
            ], $bookKeyword))
            ->orderBy(self::TABLE.'.imported_date', 'desc')
            ->orderBy(self::TABLE.'.id', 'desc')
            ->paginate(ListRange::perPage($request, 'book_'), ['*'], ListRange::pageName('book_'))
            ->withQueryString();

        session()->put(['title' => 'NHẬP - NHẬP VẬT TƯ']);

        $categories = DepartmentMaterial::importCategoryOptions($departmentId);

        // Tồn hiện tại + ngưỡng tối đa của phòng, để modal cảnh báo khi nhập quá nhiều
        $maxStock = \App\Support\MaxStockWarning::forMaterial($departmentId);

        $categoryDefaults = $categories->mapWithKeys(function ($category) use ($maxStock) {
            $info = [
                'Tên: <strong>'.htmlspecialchars($category->material_name ?: '—').'</strong>',
                'NSX: <strong>'.htmlspecialchars($category->manufacturer_short_name ?: $category->manufacturer_name ?: '—').'</strong>',
                'Đơn vị phòng: <strong>'.htmlspecialchars($category->unit_short_name ?: 'Chưa thiết lập').'</strong>',
            ];
            $classification = \App\Support\MaterialClassification::summary($category->classification);
            if ($classification !== '') {
                $info[] = 'Phân loại: <strong>'.htmlspecialchars($classification).'</strong>';
            }
            if ($category->technical_specification) {
                $info[] = 'Quy cách: <strong>'.htmlspecialchars($category->technical_specification).'</strong>';
            }
            if ($category->min_stock !== null) {
                $info[] = 'Ngưỡng tồn: <strong>'.$this->number((float) $category->min_stock).' '.htmlspecialchars($category->unit_short_name ?: '').'</strong>';
            }

            $stock = $maxStock[$category->id] ?? ['max_stock' => null, 'on_hand' => 0, 'unit' => $category->unit_short_name ?: ''];

            $info[] = 'Tồn hiện tại: <strong>'.$this->number((float) $stock['on_hand']).' '.htmlspecialchars($stock['unit']).'</strong>';

            if ($stock['max_stock'] !== null) {
                $info[] = 'Ngưỡng tối đa: <strong>'.$this->number((float) $stock['max_stock']).' '.htmlspecialchars($stock['unit']).'</strong>';
            }

            return [$category->id => [
                'unit_short_name' => $category->unit_short_name,
                'min_stock' => $category->min_stock,
                // Ba khoá dưới đây để JS dựng cảnh báo vượt ngưỡng tồn tối đa
                'max_stock' => $stock['max_stock'],
                'on_hand' => $stock['on_hand'],
                'unit' => $stock['unit'],
                // Định khu phòng đã khai ở tab "Vật Tư Của Phòng" - điền sẵn ô vị trí lưu trữ
                'location_id' => $category->default_location_id,
                'info_html' => implode(' | ', $info),
            ]];
        })->toArray();

        $attachments = DB::table(self::ATTACHMENT_TABLE)
            ->whereIn('material_import_id', $datas->pluck('id'))
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy('material_import_id');

        $pendingRows = $this->pendingRows($departmentId);

        return view('pages.import.MaterialImport.list', [
            'datas' => $datas,
            'categories' => $categories,
            'categoryDefaults' => $categoryDefaults,
            // Bộ lọc "Phân loại phòng" của modal Chọn Vật Tư
            'deptClassifications' => DepartmentMaterial::classificationOptions($departmentId),
            'attachments' => $attachments,
            'locations' => DepartmentMaterial::locationOptions($departmentId),
            // Modal Nhập vật tư chỉ cho chọn vị trí Biệt Trữ/Chờ kiểm tra
            'quarantineLocations' => DepartmentMaterial::locationOptions($departmentId, true),
            'historyCounts' => $this->historyCounts($departmentId),
            'bookRange' => $bookRange,
            'bookKeyword' => $bookKeyword,
            'bookPerPage' => ListRange::perPage($request, 'book_'),
            // Tab "Chờ kiểm tra": lô vừa nhập, chưa cộng tồn, chờ bước Xác nhận kiểm tra
            'pendingRows' => $pendingRows,
            'pendingCount' => $pendingRows->count(),
            // Định khu đã khai ở tab "Vật Tư Của Phòng" (một hoặc nhiều) - modal Xác nhận kiểm tra điền sẵn
            'checkDefaultLocations' => DepartmentMaterial::locationChoicesByCategory($categories),
        ]);
    }

    /**
     * Phiếu nhập của phòng ban kèm đủ thông tin để vẽ một dòng SỔ NHẬP (bookRow.blade.php):
     * vật tư, đơn vị + ngưỡng tồn của phòng, vị trí lưu trữ. Dùng chung cho index() và cho
     * confirmCheck() khi render lại riêng dòng vừa kiểm tra.
     */
    private function bookQuery(int $departmentId)
    {
        return DB::table(self::TABLE)
            ->leftJoin('material_categories', self::TABLE.'.category_id', '=', 'material_categories.id')
            ->leftJoin('material_names', 'material_categories.material_names_id', '=', 'material_names.id')
            ->leftJoin('manufacturers', 'material_categories.manufacturers_id', '=', 'manufacturers.id')
            ->tap(fn ($query) => DepartmentMaterial::joinUnit($query, $departmentId, self::TABLE.'.category_id'))
            ->tap(fn ($query) => DepartmentMaterial::join($query, $departmentId, self::TABLE.'.category_id'))
            ->leftJoin('locations', self::TABLE.'.location_id', '=', 'locations.id')
            ->leftJoin('warehouses', 'locations.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('shelves', 'locations.shelf_id', '=', 'shelves.id')
            ->leftJoin('columns', 'locations.column_id', '=', 'columns.id')
            ->leftJoin('tiers', 'locations.tier_id', '=', 'tiers.id')
            // Loại nhập: lô nhận chuyển từ phòng ban khác (source_export_id) -> phòng đã cấp phát
            ->leftJoin('material_exports as kind_export', self::TABLE.'.source_export_id', '=', 'kind_export.id')
            ->leftJoin('deparments as from_dept', 'kind_export.department_id', '=', 'from_dept.id')
            ->select(
                self::TABLE.'.*',
                'material_categories.code as category_code',
                'material_categories.technical_specification',
                'material_names.name as material_name',
                'manufacturers.name as manufacturer_name',
                'manufacturers.short_name as manufacturer_short_name',
                'material_categories.classification',
                DepartmentMaterial::minStockColumn(),
                'units.short_name as unit_short_name',
                'units.name as unit_name',
                'locations.code as location_code',
                'locations.zone_type as location_zone_type',
                'locations.color as location_color',
                'warehouses.name as warehouse_name',
                'shelves.name as shelf_name',
                'columns.name as column_name',
                'tiers.name as tier_name',
                'from_dept.name as from_department_name',
                'from_dept.shortName as from_department_short'
            )
            ->where(self::TABLE.'.department_id', $departmentId);
    }

    /**
     * HTML một dòng SỔ NHẬP sau khi thay đổi, để trang thay vào bảng mà không tải lại.
     *
     * Biến $imp* bình thường do list.blade.php khai báo; render riêng thì phải truyền vào,
     * giữ đúng công thức hiển thị bên đó.
     */
    private function bookRowHtml(int $departmentId, int $id): ?string
    {
        $row = $this->bookQuery($departmentId)->where(self::TABLE.'.id', $id)->first();

        if (! $row) {
            return null;
        }

        return view('pages.import.MaterialImport.bookRow', [
            'row' => $row,
            'stt' => '',
            'attachments' => DB::table(self::ATTACHMENT_TABLE)
                ->where('material_import_id', $id)
                ->orderBy('id', 'asc')
                ->get()
                ->groupBy('material_import_id'),
            // Cùng điều kiện với historyCounts(), chỉ đếm cho đúng phiếu này
            'historyCounts' => [$id => DB::table(self::HISTORY_TABLE)
                ->where('material_import_id', $id)
                ->where('action', '<>', 'Thêm mới')
                ->count()],
            'impNum' => fn ($value) => rtrim(rtrim(number_format((float) $value, 4, '.', ','), '0'), '.'),
            'impDate' => fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('d/m/Y') : '—',
            'impToday' => \Carbon\Carbon::today(),
            'impRoute' => 'pages.import.materialImport.',
        ])->render();
    }

    /**
     * Các lô đang CHỜ KIỂM TRA của phòng ban (is_checked = 0, còn hiệu lực).
     *
     * Không cắt theo khoảng ngày như sổ nhập: hàng chờ kiểm tra phải hiện hết cho tới
     * khi được xác nhận, dù nhập từ bao lâu trước.
     */
    private function pendingRows(int $departmentId)
    {
        return DB::table(self::TABLE)
            ->leftJoin('material_categories', self::TABLE.'.category_id', '=', 'material_categories.id')
            ->leftJoin('material_names', 'material_categories.material_names_id', '=', 'material_names.id')
            ->leftJoin('manufacturers', 'material_categories.manufacturers_id', '=', 'manufacturers.id')
            ->tap(fn ($query) => DepartmentMaterial::joinUnit($query, $departmentId, self::TABLE.'.category_id'))
            ->leftJoin('locations', self::TABLE.'.location_id', '=', 'locations.id')
            ->leftJoin('warehouses', 'locations.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('shelves', 'locations.shelf_id', '=', 'shelves.id')
            ->leftJoin('columns', 'locations.column_id', '=', 'columns.id')
            ->leftJoin('tiers', 'locations.tier_id', '=', 'tiers.id')
            ->select(
                self::TABLE.'.*',
                'material_categories.code as category_code',
                'material_categories.technical_specification',
                'material_names.name as material_name',
                'manufacturers.short_name as manufacturer_short_name',
                'manufacturers.name as manufacturer_name',
                'units.short_name as unit_short_name',
                'units.name as unit_name',
                'locations.code as location_code',
                'locations.zone_type as location_zone_type',
                'locations.color as location_color',
                'warehouses.name as warehouse_name',
                'shelves.name as shelf_name',
                'columns.name as column_name',
                'tiers.name as tier_name'
            )
            ->where(self::TABLE.'.department_id', $departmentId)
            ->where(self::TABLE.'.status_id', 1)
            // Chỉ lô CHƯA có kết luận; lô Không đạt đã trả hàng nên không chờ nữa
            ->where(self::TABLE.'.check_result', \App\Support\CheckStatus::PENDING)
            ->orderBy(self::TABLE.'.imported_date', 'asc')
            ->orderBy(self::TABLE.'.id', 'asc')
            ->get();
    }

    /**
     * Trang in nhãn dán lô vật tư (mã QR). Mở tab mới, chọn số lượng nhãn rồi bấm In.
     *
     * In một mã (?id=, nút in ở từng dòng) hoặc GỘP nhiều mã (?ids=1,2,3 - tick chọn ở Sổ
     * nhập). Mỗi mã một khối, số nhãn riêng, mặc định 1 nhãn: nhập "Số lần nhập" = N tạo N lô
     * (N mã) nên tick cả N lô là đủ N nhãn. Lúc bấm In, trang gọi labelPrinted() để ghi audit log.
     */
    public function label(Request $request)
    {
        // Chỉ phòng bật "In nhãn" (Dữ Liệu Gốc > Phòng Ban) mới in nhãn
        if (! \App\Support\LabelPrint::enabled()) {
            abort(403, \App\Support\LabelPrint::MESSAGE);
        }

        $departmentId = $this->departmentId();
        $ids = \App\Support\LabelPrint::ids($request);

        $rows = DB::table(self::TABLE)
            ->leftJoin('material_categories', self::TABLE.'.category_id', '=', 'material_categories.id')
            ->leftJoin('material_names', 'material_categories.material_names_id', '=', 'material_names.id')
            ->tap(fn ($query) => DepartmentMaterial::joinUnit($query, $departmentId, self::TABLE.'.category_id'))
            ->leftJoin('locations', self::TABLE.'.location_id', '=', 'locations.id')
            ->select(
                self::TABLE.'.*',
                'material_categories.technical_specification',
                'material_names.name as material_name',
                'units.short_name as unit_short_name',
                'locations.code as location_code'
            )
            ->whereIn(self::TABLE.'.id', $ids)
            ->where(self::TABLE.'.department_id', $departmentId)
            ->get()
            ->keyBy('id');

        // Giữ đúng thứ tự người dùng chọn ở Sổ nhập
        $items = collect($ids)->map(fn ($id) => $rows->get($id))->filter()->values();

        if ($items->isEmpty()) {
            abort(404, 'Không tìm thấy phiếu nhập vật tư.');
        }

        return view('pages.import.MaterialImport.label', [
            'items' => $items->map(fn ($row) => [
                'import' => $row,
                // ECC Q (25%): chịu được logo Stella đè giữa mã. border 1 module: vùng
                // trắng tối thiểu để QR gọn trong góc 1/4 nhãn.
                'qr' => QrCode::render($row->code, 'Q', 1),
                // Mỗi lô (mỗi mã xuất nhập) mặc định 1 nhãn
                'copies' => 1,
            ]),
            'label' => config('material.label'),
            'maxCopies' => self::LABEL_MAX_COPIES,
        ]);
    }

    /**
     * GHI AUDIT LOG MỖI LẦN IN NHÃN VẬT TƯ.
     *
     * Trang in gọi vào đây ngay trước khi gửi máy in / mở hộp thoại In, kể cả khi người
     * dùng bấm Ctrl+P thay vì nút In nhãn. Chỉ ghi nhật ký, không đụng vào dữ liệu phiếu nhập.
     * In gộp nhiều mã thì mỗi mã MỘT dòng nhật ký (items[i][id], items[i][copies]).
     *
     * Nhật ký lưu: in nhãn của vật tư nào (tên + mã xuất nhập), bao nhiêu nhãn và thời
     * điểm in - thời điểm chính là audittriallog.created_at, ghi thêm vào phần mô tả
     * cho dễ đọc trên màn hình Audit Trail.
     */
    public function labelPrinted(Request $request)
    {
        // Chỉ phòng bật "In nhãn" (Dữ Liệu Gốc > Phòng Ban) mới in nhãn
        if (! \App\Support\LabelPrint::enabled()) {
            return response()->json(['ok' => false, 'message' => \App\Support\LabelPrint::MESSAGE], 403);
        }

        $departmentId = $this->departmentId();
        $copies = \App\Support\LabelPrint::logItems($request, self::LABEL_MAX_COPIES);

        $rows = DB::table(self::TABLE)
            ->leftJoin('material_categories', self::TABLE.'.category_id', '=', 'material_categories.id')
            ->leftJoin('material_names', 'material_categories.material_names_id', '=', 'material_names.id')
            ->select(self::TABLE.'.id', self::TABLE.'.code', 'material_names.name as material_name')
            ->whereIn(self::TABLE.'.id', array_keys($copies))
            // Chỉ ghi nhận in nhãn của lô thuộc phòng ban đang chọn
            ->where(self::TABLE.'.department_id', $departmentId)
            ->get()
            ->keyBy('id');

        // Thiếu một lô nào thì không ghi lô nào, để trang in không in khi nhật ký chưa đủ
        if (! $copies || $rows->count() !== count($copies)) {
            return response()->json(['ok' => false, 'message' => 'Không tìm thấy phiếu nhập vật tư cần in nhãn.'], 404);
        }

        $printedAt = now();

        foreach ($copies as $id => $n) {
            $row = $rows->get($id);

            AuditTrialController::log(
                'In nhãn',
                self::TABLE,
                $row->id,
                'NA',
                'In nhãn vật tư: '.($row->material_name ?: '(chưa có tên)')
                    .' | Mã xuất nhập: '.$row->code
                    .' | Số lượng nhãn: '.$n
                    .' | Thời điểm in: '.$printedAt->format('d/m/Y H:i:s')
            );
        }

        return response()->json([
            'ok' => true,
            'copies' => array_sum($copies),
            'printedAt' => $printedAt->format('d/m/Y H:i:s'),
        ]);
    }

    /**
     * Modal "Đối Tượng" cạnh ô Mục đích sử dụng (purposeObjectModal.blade.php): tìm đối tượng
     * (dữ liệu gốc consumption_objects) theo trang 50 dòng để chọn 1 hoặc nhiều, điền tên + mã
     * vào ô Mục đích.
     *
     * Đối tượng "đã gắn với vật tư" = đối tượng của danh sách đề nghị nội bộ theo chu kỳ có vật
     * tư này, hoặc đã được chọn ở dòng đề nghị cấp phát vật tư này - cùng phòng đang chọn.
     * scope=linked chỉ lấy các đối tượng đó; scope=all lấy cả danh mục, đối tượng đã gắn đứng đầu.
     */
    public function purposeObjects(Request $request)
    {
        $departmentId = $this->departmentId();
        $categoryId = (int) $request->category_id;
        $q = trim((string) $request->q);
        $offset = max(0, (int) $request->offset);
        $limit = 50;

        $linkedIds = $categoryId
            ? DB::table(MaterialPeriodicRequest::ITEM_TABLE.' as item')
                ->join(MaterialPeriodicRequest::LIST_TABLE.' as list', 'item.periodic_request_list_id', '=', 'list.id')
                ->where('list.department_id', $departmentId)
                ->where('list.type', MaterialPeriodicRequest::TYPE_INTERNAL)
                ->where('item.active', 1)
                ->where('item.category_id', $categoryId)
                ->whereNotNull('list.consumption_object_id')
                ->pluck('list.consumption_object_id')
                ->merge(DB::table('material_request_items')
                    ->join('material_request_lists', 'material_request_items.request_list_id', '=', 'material_request_lists.id')
                    ->where('material_request_lists.department_id', $departmentId)
                    ->where('material_request_items.category_id', $categoryId)
                    ->whereNotNull('material_request_items.consumption_object_id')
                    ->pluck('material_request_items.consumption_object_id'))
                ->map(fn ($id) => (int) $id)->unique()->values()->all()
            : [];

        $linkedOnly = $request->scope === 'linked';

        $query = DB::table('consumption_objects')
            ->where('status_id', 1)
            ->when($linkedOnly, fn ($query) => $query->whereIn('id', $linkedIds ?: [0]))
            ->when($request->type, fn ($query) => $query->where('type', $request->type))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('code', 'like', '%'.$q.'%')
                    ->orWhere('name', 'like', '%'.$q.'%')
                    ->orWhere('location', 'like', '%'.$q.'%');
            }));

        $total = (clone $query)->count();

        $rows = $query
            ->select('id', 'type', 'code', 'name', 'location', 'frequency')
            ->when(! $linkedOnly && $linkedIds, fn ($query) => $query->orderByRaw(
                'CASE WHEN id IN ('.implode(',', $linkedIds).') THEN 0 ELSE 1 END'
            ))
            ->orderBy('type')
            ->orderBy('code')
            ->orderBy('frequency')
            ->orderBy('id')
            ->offset($offset)
            ->limit($limit)
            ->get();

        $typeLabels = ConsumptionObjectController::typeLabels();
        $nextOffset = $offset + $rows->count();

        return response()->json([
            'items' => $rows->map(fn ($object) => [
                'id' => (int) $object->id,
                'code' => $object->code,
                'name' => $object->name,
                'type_label' => $typeLabels[$object->type] ?? $object->type,
                'location' => $object->location,
                'frequency_label' => ConsumptionObjectController::frequencyLabel($object->frequency),
                'linked' => in_array((int) $object->id, $linkedIds, true),
            ])->values(),
            'total' => $total,
            'linked_count' => count($linkedIds),
            'more' => $nextOffset < $total,
            'next_offset' => $nextOffset,
        ]);
    }

    public function store(Request $request)
    {
        $departmentId = $this->departmentId();

        $validator = Validator::make($request->all(), $this->rules($departmentId, true), $this->messages());

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator, 'createErrors')->withInput();
        }

        $quantity = max(1, min(50, (int) $request->input('quantity', 1)));

        $uploadedFiles = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                if ($file->isValid()) {
                    $path = $file->store('public/'.self::ATTACHMENT_FOLDER);
                    AttachmentBackup::copy($path, self::ATTACHMENT_FOLDER);

                    $uploadedFiles[] = [
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'file_size' => $file->getSize(),
                        'file_type' => $file->getClientMimeType() ?: $file->getClientOriginalExtension(),
                    ];
                }
            }
        }

        $createdCodes = [];

        DB::transaction(function () use ($request, $departmentId, $quantity, $uploadedFiles, &$createdCodes) {
            $payload = $this->payload($request);

            for ($i = 0; $i < $quantity; $i++) {
                $code = MaterialCode::next($departmentId);

                $id = DB::table(self::TABLE)->insertGetId($payload + [
                    'code' => $code,
                    'department_id' => $departmentId,
                    // Ngày nhập luôn là ngày thực hiện thao tác, người dùng không chỉnh được
                    'imported_date' => now()->format('Y-m-d'),
                    'imported_by' => $this->actor(),
                    'status_id' => 1,
                    // Nhập lần đầu luôn ở trạng thái "Chờ kiểm tra" - chỉ cộng vào tồn
                    // kho, được đề nghị/sử dụng sau khi xác nhận ở tab "Chờ kiểm tra"
                    'is_checked' => 0,
                    'checked_by' => null,
                    'checked_at' => null,
                    'created_by' => $this->actor(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($uploadedFiles as $f) {
                    DB::table(self::ATTACHMENT_TABLE)->insert($f + [
                        'material_import_id' => $id,
                        'created_by' => $this->actor(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $this->writeHistory($id, 'Thêm mới', 'Tạo mới phiếu nhập, mã xuất nhập '.$code.'.');
                $createdCodes[] = $code;

                AuditTrialController::log('Thêm mới', self::TABLE, $id, 'NA', 'Nhập vật tư, mã xuất nhập: '.$code);
            }
        });

        $msg = count($createdCodes) === 1
            ? 'Đã tạo '.self::LABEL.' mã xuất nhập '.$createdCodes[0].'!'
            : 'Đã tạo thành công '.count($createdCodes).' lô vật tư: '.implode(', ', $createdCodes).'!';

        $msg .= ' Lô đang ở trạng thái CHỜ KIỂM TRA, chưa cộng vào tồn kho - vào tab "Chờ kiểm tra" để xác nhận.';

        return redirect()->back()->with('success', $msg);
    }

    public function update(Request $request)
    {
        $departmentId = $this->departmentId();

        $current = DB::table(self::TABLE)
            ->where('id', $request->id)
            ->where('department_id', $departmentId)
            ->first();

        if (! $current) {
            return redirect()->back()->with('error', 'Không tìm thấy '.self::LABEL.' cần điều chỉnh!');
        }

        // Phiếu chưa kiểm tra thì định khu vẫn bị giới hạn trong khu Biệt Trữ/Chờ kiểm tra
        $rules = $this->rules($departmentId, false, (bool) $current->is_checked) + ['reason' => ['required', 'max:500']];
        $messages = $this->messages() + [
            'reason.required' => 'Vui lòng nhập lý do điều chỉnh.',
            'reason.max' => 'Lý do điều chỉnh tối đa 500 ký tự.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator, 'updateErrors')->withInput();
        }

        $payload = $this->payload($request);
        $note = $this->changeNote($current, $payload);
        $hasNewFiles = $request->hasFile('attachments');

        if ($note === '' && ! $hasNewFiles) {
            return redirect()->back()->with('error', 'Không có thông tin nào thay đổi nên chưa ghi nhận điều chỉnh.');
        }

        $reason = trim((string) $request->reason);

        DB::transaction(function () use ($current, $payload, $note, $reason, $request) {
            DB::table(self::TABLE)->where('id', $current->id)->update($payload + [
                'updated_by' => $this->actor(),
                'updated_at' => now(),
            ]);

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    if ($file->isValid()) {
                        $path = $file->store('public/'.self::ATTACHMENT_FOLDER);
                        AttachmentBackup::copy($path, self::ATTACHMENT_FOLDER);

                        DB::table(self::ATTACHMENT_TABLE)->insert([
                            'material_import_id' => $current->id,
                            'file_name' => $file->getClientOriginalName(),
                            'file_path' => $path,
                            'file_size' => $file->getSize(),
                            'file_type' => $file->getClientMimeType() ?: $file->getClientOriginalExtension(),
                            'created_by' => $this->actor(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }

            $this->writeHistory((int) $current->id, 'Điều chỉnh', $note ?: 'Cập nhật tài liệu đính kèm', $reason);
        });

        AuditTrialController::log(
            'Điều chỉnh',
            self::TABLE,
            $current->id,
            $current->code,
            ($note ?: 'Cập nhật tài liệu đính kèm').' | Lý do: '.$reason
        );

        return redirect()->back()->with('success', 'Đã ghi nhận điều chỉnh '.self::LABEL.' '.$current->code.'!');
    }

    /**
     * XÁC NHẬN KIỂM TRA một lô đang "Chờ kiểm tra" (check_result = 'pending').
     *
     * Hai kết quả, chọn ở modal Xác nhận kiểm tra - xem App\Support\CheckStatus:
     *
     *   ĐẠT (passed)      - bổ sung thông tin lần nhập đầu còn thiếu (số lô, hoá đơn,
     *                       hạn dùng, mục đích sử dụng) + ĐỊNH KHU LẠI vị trí lưu trữ
     *                       thật (bắt buộc), ghi is_checked = 1. Từ đây lô mới được
     *                       cộng vào tồn kho và mới được đề nghị / sử dụng.
     *
     *                       TÁCH LÔ THEO VỊ TRÍ (28/12/2026, giống VPP): cất ở nhiều chỗ
     *                       thì mã gốc giữ phần còn lại, mỗi vị trí thêm sinh một mã
     *                       xuất nhập mới - xem App\Support\LotSplit.
     *
     *   KHÔNG ĐẠT (failed)- tương ứng TRẢ HÀNG: is_checked giữ 0 nên lô KHÔNG BAO GIỜ
     *                       vào tồn kho, không chọn để xuất được, cũng rời khỏi tab
     *                       Chờ kiểm tra. Bắt buộc ghi lý do, không hồi lại được.
     *
     * Cả hai trường hợp đều ghi người kiểm tra + thời điểm kiểm tra.
     *
     * Modal Xác nhận kiểm tra gửi NGẦM (AJAX): trả JSON {success, message, errors?, data?}
     * để trang tự gỡ dòng khỏi tab Chờ kiểm tra và thay dòng ở Sổ nhập, không tải lại.
     * Gửi form thường (không AJAX) vẫn redirect như cũ.
     */
    public function confirmCheck(Request $request)
    {
        $departmentId = $this->departmentId();

        $fail = function (string $message) use ($request) {
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => $message])
                : redirect()->back()->with('error', $message);
        };

        $current = DB::table(self::TABLE)
            ->where('id', $request->id)
            ->where('department_id', $departmentId)
            ->first();

        if (! $current) {
            return $fail('Không tìm thấy '.self::LABEL.' cần xác nhận kiểm tra!');
        }

        if (\App\Support\CheckStatus::isFinal($current->check_result)) {
            return $fail(
                'Mã xuất nhập '.$current->code.' đã kiểm tra trước đó rồi (tình trạng: '
                .\App\Support\CheckStatus::label($current->check_result).'), không kiểm tra lại được.'
            );
        }

        if (! $current->status_id) {
            return $fail('Mã xuất nhập '.$current->code.' đang bị khoá nên chưa xác nhận kiểm tra được.');
        }

        $passed = $request->input('check_result') === \App\Support\CheckStatus::PASSED;

        if ($passed) {
            LotSplit::normalize($request);
        }

        $validator = Validator::make(
            $request->all(),
            $this->confirmCheckRules($departmentId, $passed),
            $this->messages()
        );

        if ($passed) {
            LotSplit::checkAmounts($validator, $request, (float) $current->amount);
        }

        if ($validator->fails()) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors(),
                ], 422);
            }

            return redirect()->back()->withErrors($validator, 'checkErrors')->withInput();
        }

        $checkNote = $this->nullIfBlank($request->check_note);

        // Các vị trí cất lô: dòng 0 = mã gốc (giữ phần còn lại), mỗi dòng sau = một mã mới
        $unit = (string) DB::table('material_department_categories')
            ->leftJoin('units', 'material_department_categories.unit_id', '=', 'units.id')
            ->where('material_department_categories.department_id', $departmentId)
            ->where('material_department_categories.category_id', $current->category_id)
            ->value('units.short_name');
        $splits = $passed ? LotSplit::resolve($request, (float) $current->amount, $unit) : [];

        if ($passed) {
            // Đạt: nhận thông tin bổ sung + định khu vị trí lưu trữ thật
            $payload = [
                'batch_no' => $this->nullIfBlank($request->batch_no),
                'invoice_number' => $this->nullIfBlank($request->invoice_number),
                'invoice_date' => $this->nullIfBlank($request->invoice_date),
                'expired_date' => $this->nullIfBlank($request->expired_date),
                'location_id' => $splits[0]['location_id'],
                'purpose' => $this->nullIfBlank($request->purpose),
            ];

            // Có tách: mã gốc chỉ còn giữ phần còn lại
            if (count($splits) > 1) {
                $payload['amount'] = $splits[0]['amount'];
            }
        } else {
            // Không đạt = trả hàng: giữ nguyên mọi thông tin của lô, chỉ ghi kết luận
            $payload = [];
        }

        // Phần thông tin được bổ sung / sửa lại ngay trong lúc kiểm tra, ghi vào lịch sử
        $changes = $payload ? $this->changeNote($current, $payload) : '';

        $note = $passed
            ? 'Kiểm tra ĐẠT, lô được nhập kho và cộng vào tồn.'
                .($changes !== '' ? ' Bổ sung: '.$changes : '')
            : 'Kiểm tra KHÔNG ĐẠT - trả hàng, lô không được nhập kho.';

        if ($checkNote !== null) {
            $note .= ' Kết luận: '.$checkNote;
        }

        $newLots = [];

        DB::transaction(function () use ($current, $payload, &$note, $passed, $checkNote, $splits, $departmentId, &$newLots) {
            DB::table(self::TABLE)->where('id', $current->id)->update($payload + [
                // is_checked chỉ bật khi ĐẠT - lô không đạt không bao giờ vào tồn kho
                'is_checked' => $passed ? 1 : 0,
                'check_result' => $passed
                    ? \App\Support\CheckStatus::PASSED
                    : \App\Support\CheckStatus::FAILED,
                'check_note' => $checkNote,
                'checked_by' => $this->actor(),
                'checked_at' => now(),
                'updated_by' => $this->actor(),
                'updated_at' => now(),
            ]);

            // Tách lô: mỗi vị trí sau sinh một mã xuất nhập mới, chép đủ thông tin lô đã kiểm tra
            $newLots = LotSplit::createLots(
                self::TABLE, self::ATTACHMENT_TABLE, 'material_import_id', (int) $current->id, $splits, $this->actor(),
                fn () => MaterialCode::next($departmentId),
                function (int $id, string $code, string $splitNote) {
                    $this->writeHistory($id, 'Thêm mới', $splitNote);
                    AuditTrialController::log('Thêm mới', self::TABLE, $id, 'NA', 'Nhập vật tư, mã xuất nhập: '.$code.'. '.$splitNote);
                }
            );
            $note .= LotSplit::historyNote($splits, $newLots);

            $this->writeHistory(
                (int) $current->id,
                $passed ? 'Kiểm tra Đạt' : 'Kiểm tra Không đạt',
                $note
            );
        });

        AuditTrialController::log(
            $passed ? 'Kiểm tra Đạt' : 'Kiểm tra Không đạt',
            self::TABLE,
            $current->id,
            $current->code,
            $note
        );

        $message = $passed
            ? 'Mã xuất nhập '.$current->code.' đã KIỂM TRA ĐẠT! Lô đã được cộng vào tồn kho và sẵn sàng để đề nghị / sử dụng.'
            : 'Mã xuất nhập '.$current->code.' KHÔNG ĐẠT - lô được trả hàng và không nhập kho.';

        $message .= LotSplit::flashNote($current->code, $splits, $newLots);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'id' => (int) $current->id,
                    'book_row' => $this->bookRowHtml($departmentId, (int) $current->id),
                    // Mã mới tách ra - trang chèn thêm vào Sổ nhập ngay dưới dòng mã gốc
                    'new_rows' => array_map(fn ($lot) => [
                        'id' => $lot['id'],
                        'code' => $lot['code'],
                        'book_row' => $this->bookRowHtml($departmentId, (int) $lot['id']),
                    ], $newLots),
                ],
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /** Lịch sử điều chỉnh của một phiếu nhập, trả JSON cho modal trên bảng. */
    public function history(Request $request)
    {
        $departmentId = $this->departmentId();

        $import = DB::table(self::TABLE)
            ->where('id', $request->id)
            ->where('department_id', $departmentId)
            ->first();

        if (! $import) {
            return response()->json(['rows' => []]);
        }

        $rows = DB::table(self::HISTORY_TABLE)
            ->leftJoin('material_categories', self::HISTORY_TABLE.'.category_id', '=', 'material_categories.id')
            ->leftJoin('material_names', 'material_categories.material_names_id', '=', 'material_names.id')
            ->tap(fn ($query) => DepartmentMaterial::joinUnit($query, $departmentId, self::HISTORY_TABLE.'.category_id'))
            ->leftJoin('locations', self::HISTORY_TABLE.'.location_id', '=', 'locations.id')
            ->select(
                self::HISTORY_TABLE.'.*',
                'material_names.name as material_name',
                'units.short_name as unit_short_name',
                'units.name as unit_name',
                'locations.code as location_code',
                'locations.zone_type as location_zone_type'
            )
            ->where(self::HISTORY_TABLE.'.material_import_id', $import->id)
            ->orderBy(self::HISTORY_TABLE.'.id', 'desc')
            ->get();

        $date = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('d/m/Y') : '—';

        return response()->json([
            'rows' => $rows->map(fn ($row) => [
                'action' => $row->action,
                'change_note' => $row->change_note,
                'reason' => $row->reason,
                'created_by' => $row->created_by ?: 'NA',
                'created_at' => $row->created_at ? \Carbon\Carbon::parse($row->created_at)->format('d/m/Y H:i') : '',
                'snapshot' => [
                    'Mã xuất nhập' => $row->code ?: '—',
                    'Vật tư' => $row->material_name ?: '—',
                    'Số lượng' => $this->number((float) $row->amount).' '.($row->unit_short_name ?: $row->unit_name ?: ''),
                    'Ngày nhập' => $date($row->imported_date),
                    'Hạn sử dụng' => $date($row->expired_date),
                    'Vị trí lưu trữ' => $row->location_code ?: '—',
                    'Số lô' => $row->batch_no ?: '—',
                    'Hoá đơn' => $row->invoice_number ? $row->invoice_number.' ('.$date($row->invoice_date).')' : '—',
                    'Mục đích sử dụng' => $row->purpose ?: '—',
                    'Tình trạng' => \App\Support\CheckStatus::label($row->check_result)
                        .($row->checked_by ? ' - '.$row->checked_by : '')
                        .($row->checked_at ? ' ('.\Carbon\Carbon::parse($row->checked_at)->format('d/m/Y H:i').')' : '')
                        .($row->check_note ? ' | Kết luận: '.$row->check_note : ''),
                    'Trạng thái' => $row->status_id == 1 ? 'Hiệu lực' : 'Đã khoá',
                    'Ghi chú' => $row->note ?: '—',
                ],
            ]),
        ]);
    }

    public function downloadAttachment($id)
    {
        $attachment = DB::table(self::ATTACHMENT_TABLE)
            ->join(self::TABLE, self::ATTACHMENT_TABLE.'.material_import_id', '=', self::TABLE.'.id')
            ->where(self::ATTACHMENT_TABLE.'.id', $id)
            ->where(self::TABLE.'.department_id', $this->departmentId())
            ->select(self::ATTACHMENT_TABLE.'.*')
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

    public function deleteAttachment(Request $request)
    {
        $attachment = DB::table(self::ATTACHMENT_TABLE)
            ->join(self::TABLE, self::ATTACHMENT_TABLE.'.material_import_id', '=', self::TABLE.'.id')
            ->where(self::ATTACHMENT_TABLE.'.id', $request->id)
            ->where(self::TABLE.'.department_id', $this->departmentId())
            ->select(self::ATTACHMENT_TABLE.'.*', self::TABLE.'.code as import_code')
            ->first();

        if (! $attachment) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy file.'], 404);
        }

        DB::table(self::ATTACHMENT_TABLE)->where('id', $attachment->id)->delete();

        // Các mã nhập nhiều lô / tách lô dùng chung một file: còn mã khác trỏ tới thì giữ file lại
        if (! DB::table(self::ATTACHMENT_TABLE)->where('file_path', $attachment->file_path)->exists()) {
            Storage::delete($attachment->file_path);
            AttachmentBackup::delete($attachment->file_path, self::ATTACHMENT_FOLDER);
        }

        AuditTrialController::log(
            'Xoá tài liệu',
            self::TABLE,
            $attachment->material_import_id,
            $attachment->import_code,
            'Xoá file đính kèm: '.$attachment->file_name
        );

        return response()->json(['success' => true]);
    }

    /**
     * ĐỔI TRẠNG THÁI FILE ĐÍNH KÈM - Đang sử dụng (1) <-> Ngưng sử dụng (0).
     *
     * File ngưng sử dụng vẫn mở xem được, chỉ hiển thị kèm nhãn trạng thái. Dùng chung
     * cho cả màn hình Tồn Kho Vật Tư (MaterialInventoryController gọi lại logic này).
     */
    public function toggleAttachmentStatus(Request $request)
    {
        $attachment = DB::table(self::ATTACHMENT_TABLE)
            ->join(self::TABLE, self::ATTACHMENT_TABLE.'.material_import_id', '=', self::TABLE.'.id')
            ->where(self::ATTACHMENT_TABLE.'.id', $request->id)
            ->where(self::TABLE.'.department_id', $this->departmentId())
            ->select(self::ATTACHMENT_TABLE.'.*', self::TABLE.'.code as import_code')
            ->first();

        if (! $attachment) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy file đính kèm.'], 404);
        }

        $wasActive = ! isset($attachment->is_active) || $attachment->is_active;
        $newActive = $wasActive ? 0 : 1;

        DB::table(self::ATTACHMENT_TABLE)->where('id', $attachment->id)->update([
            'is_active' => $newActive,
            'status_changed_by' => $this->actor(),
            'status_changed_at' => now(),
            'updated_at' => now(),
        ]);

        AuditTrialController::log(
            'Đổi trạng thái tài liệu',
            self::TABLE,
            $attachment->material_import_id,
            $attachment->import_code,
            'File "'.$attachment->file_name.'": '
                .($wasActive ? 'Đang sử dụng' : 'Ngưng sử dụng').' -> '
                .($newActive ? 'Đang sử dụng' : 'Ngưng sử dụng')
        );

        return response()->json(['success' => true, 'is_active' => $newActive]);
    }

    /* ==========================================================
     |  HÀM DÙNG CHUNG
     ========================================================== */

    /** Ghi lịch sử phiếu nhập từ màn khác (Định khu / Đổi vị trí ở Tồn Kho Vật Tư). */
    public static function recordHistory(int $id, string $action, ?string $note, ?string $reason = null): void
    {
        (new static)->writeHistory($id, $action, $note, $reason);
    }

    private function writeHistory(int $id, string $action, ?string $note, ?string $reason = null): void
    {
        $row = DB::table(self::TABLE)->where('id', $id)->first();

        if (! $row) {
            return;
        }

        DB::table(self::HISTORY_TABLE)->insert([
            'material_import_id' => $row->id,
            'action' => $action,
            'code' => $row->code,
            'category_id' => $row->category_id,
            'amount' => $row->amount,
            'batch_no' => $row->batch_no,
            'invoice_number' => $row->invoice_number,
            'invoice_date' => $row->invoice_date,
            'imported_date' => $row->imported_date,
            'imported_by' => $row->imported_by,
            'expired_date' => $row->expired_date,
            'location_id' => $row->location_id,
            'purpose' => $row->purpose,
            'note' => $row->note,
            'status_id' => $row->status_id,
            'is_checked' => $row->is_checked,
            'check_result' => $row->check_result,
            'check_note' => $row->check_note,
            'checked_by' => $row->checked_by,
            'checked_at' => $row->checked_at,
            'change_note' => $note,
            'reason' => $reason,
            'created_by' => $this->actor(),
            'created_at' => now(),
        ]);
    }

    private function changeNote($current, array $payload): string
    {
        $labels = $this->labelMaps();
        $parts = [];

        foreach (self::FIELDS as $field => $title) {
            // Bước Xác nhận kiểm tra chỉ gửi một phần cột (không có vật tư / số lượng),
            // cột không nằm trong payload nghĩa là không đụng tới - đừng báo đổi thành "—"
            if (! array_key_exists($field, $payload)) {
                continue;
            }

            $old = $current->$field ?? null;
            $new = $payload[$field] ?? null;

            if ($field === 'amount') {
                if (abs((float) $old - (float) $new) < 0.00005) {
                    continue;
                }
                $parts[] = $title.': '.$this->number((float) $old).' -> '.$this->number((float) $new);

                continue;
            }

            if ((string) $old === (string) $new) {
                continue;
            }

            if (isset($labels[$field])) {
                $parts[] = $title.': '.($labels[$field][$old] ?? '—').' -> '.($labels[$field][$new] ?? '—');

                continue;
            }

            $parts[] = $title.': '.($old === null || $old === '' ? '—' : $old).' -> '.($new === null || $new === '' ? '—' : $new);
        }

        return implode(' | ', $parts);
    }

    private function labelMaps(): array
    {
        return [
            'category_id' => DB::table('material_categories')
                ->leftJoin('material_names', 'material_categories.material_names_id', '=', 'material_names.id')
                ->pluck('material_names.name', 'material_categories.id')
                ->all(),
            'location_id' => DB::table('locations')->pluck('code', 'id')->all(),
        ];
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.') ?: '0';
    }

    private function historyCounts(int $departmentId)
    {
        return DB::table(self::HISTORY_TABLE)
            ->select('material_import_id', DB::raw('COUNT(*) as times'))
            ->whereIn('material_import_id', function ($query) use ($departmentId) {
                $query->select('id')->from(self::TABLE)->where('department_id', $departmentId);
            })
            ->where('action', '<>', 'Thêm mới')
            ->groupBy('material_import_id')
            ->pluck('times', 'material_import_id');
    }

    private function departmentId(): int
    {
        return (int) (session('user')['selected_department_id'] ?? 0);
    }

    private function actor(): string
    {
        return \App\Support\Signer::actor();
    }

    /**
     * $isChecked: trạng thái ĐANG LƯU của phiếu (false khi tạo mới - luôn "Chờ kiểm tra").
     * Phiếu CHƯA kiểm tra chỉ được định khu vào vị trí zone_type = 'quarantine' (Biệt
     * Trữ/Chờ kiểm tra); định khu vị trí thật chỉ thực hiện ở bước Xác nhận kiểm tra
     * (xem confirmCheckRules()).
     */
    private function rules(int $departmentId, bool $isCreate = true, bool $isChecked = false): array
    {
        $locationRule = Rule::exists('locations', 'id')->where(fn ($q) => \App\Support\LocationShare::scope($q, $departmentId, ''))->where('status_id', 1);

        if (! $isChecked) {
            $locationRule->where('zone_type', 'quarantine');
        }

        $rules = [
            'category_id' => [
                'required',
                Rule::exists('material_department_categories', 'category_id')
                    ->where('department_id', $departmentId)
                    ->where('status_id', 1),
            ],
            'amount' => ['required', 'numeric', 'min:0.0001'],
            'batch_no' => ['nullable', 'max:100'],
            'invoice_number' => ['nullable', 'max:100'],
            'invoice_date' => ['nullable', 'date'],
            'expired_date' => ['nullable', 'date'],
            'location_id' => ['nullable', $locationRule],
            'purpose' => ['nullable', 'max:500'],
            'note' => ['nullable', 'max:500'],
            'attachments.*' => ['nullable', 'file', 'max:10240'],
        ];

        if ($isCreate) {
            $rules['quantity'] = ['nullable', 'integer', 'min:1', 'max:50'];
        }

        return $rules;
    }

    /**
     * Validate bước "Xác nhận kiểm tra".
     *
     * ĐẠT      : bắt buộc định khu vị trí lưu trữ thật (không còn giới hạn quarantine).
     * KHÔNG ĐẠT: hàng trả lại nên không cần định khu, nhưng BẮT BUỘC ghi lý do.
     */
    private function confirmCheckRules(int $departmentId, bool $passed): array
    {
        // Một hoặc nhiều vị trí lưu trữ thật - nhiều vị trí thì tách lô (App\Support\LotSplit). Không đạt thì bỏ qua.
        return ($passed ? LotSplit::rules($departmentId) : []) + [
            'check_result' => ['required', Rule::in(\App\Support\CheckStatus::RESULTS)],
            'check_note' => [$passed ? 'nullable' : 'required', 'max:500'],
            'batch_no' => ['nullable', 'max:100'],
            'invoice_number' => ['nullable', 'max:100'],
            'invoice_date' => ['nullable', 'date'],
            'expired_date' => ['nullable', 'date'],
            'purpose' => ['nullable', 'max:500'],
        ];
    }

    private function payload(Request $request): array
    {
        return [
            'category_id' => (int) $request->category_id,
            'amount' => (float) $request->amount,
            'batch_no' => $this->nullIfBlank($request->batch_no),
            'invoice_number' => $this->nullIfBlank($request->invoice_number),
            'invoice_date' => $this->nullIfBlank($request->invoice_date),
            'expired_date' => $this->nullIfBlank($request->expired_date),
            'location_id' => $request->location_id ? (int) $request->location_id : null,
            'purpose' => $this->nullIfBlank($request->purpose),
            'note' => $this->nullIfBlank($request->note),
        ];
    }

    private function nullIfBlank($value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function messages(): array
    {
        return [
            'category_id.required' => 'Vui lòng chọn vật tư cần nhập.',
            'category_id.exists' => 'Vật tư được chọn chưa được phòng khai ở tab "Vật Tư Của Phòng" nên không nhập vào kho được.',
            'amount.required' => 'Vui lòng nhập số lượng.',
            'amount.numeric' => 'Số lượng phải là số.',
            'amount.min' => 'Số lượng phải lớn hơn 0.',
            'quantity.integer' => 'Số lô cần nhập phải là số nguyên.',
            'quantity.min' => 'Số lô cần nhập tối thiểu là 1.',
            'quantity.max' => 'Số lô cần nhập tối đa là 50 trong một lần.',
            'batch_no.max' => 'Số lô tối đa 100 ký tự.',
            'invoice_number.max' => 'Số hoá đơn tối đa 100 ký tự.',
            'invoice_date.date' => 'Ngày ký hoá đơn không hợp lệ.',
            'expired_date.date' => 'Hạn sử dụng không hợp lệ.',
            'check_result.required' => 'Vui lòng chọn kết quả kiểm tra: Đạt hoặc Không đạt.',
            'check_result.in' => 'Kết quả kiểm tra không hợp lệ.',
            'check_note.required' => 'Kiểm tra Không đạt thì bắt buộc ghi lý do / kết luận.',
            'check_note.max' => 'Kết luận kiểm tra tối đa 500 ký tự.',
            'location_id.exists' => 'Vị trí lưu trữ không hợp lệ: phải thuộc phòng ban đang chọn, và khi CHƯA kiểm tra thì chỉ chọn được vị trí Biệt Trữ/Chờ kiểm tra.',
            'purpose.max' => 'Mục đích sử dụng tối đa 500 ký tự.',
            'note.max' => 'Ghi chú tối đa 500 ký tự.',
            'attachments.*.max' => 'Mỗi file đính kèm không được vượt quá 10MB.',
        ] + LotSplit::messages();
    }

    public function uploadAttachment(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'id' => 'required|integer',
            'attachments' => 'required|array',
            'attachments.*' => 'file|max:20480',
        ]);

        $departmentId = $this->departmentId();
        $import = \Illuminate\Support\Facades\DB::table('material_imports')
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
                    $path = $file->store('public/material_imports');
                    \App\Support\AttachmentBackup::copy($path, 'material_imports');

                    $attachmentId = \Illuminate\Support\Facades\DB::table('material_import_attachments')->insertGetId([
                        'material_import_id' => $import->id,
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
                        'url' => route('pages.import.materialImport.downloadAttachment', ['id' => $attachmentId]),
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
            'material_imports',
            $import->id,
            $import->code,
            'Đính kèm thêm ' . count($newFiles) . ' file'
        );

        return response()->json(['success' => true, 'files' => $newFiles]);
    }
}
