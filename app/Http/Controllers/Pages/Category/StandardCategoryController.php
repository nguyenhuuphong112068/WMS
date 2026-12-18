<?php

namespace App\Http\Controllers\Pages\Category;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\RequiresChangeReason;
use App\Http\Controllers\Concerns\StoresBatchItems;
use App\Http\Controllers\Concerns\UpdatesCategoryLeadTime;
use App\Http\Controllers\Concerns\VerifiesSignature;
use App\Http\Controllers\Pages\AuditTrail\AuditTrialController;
use App\Support\CategoryDepartmentTrail;
use App\Support\CategoryUnitConversion;
use App\Support\DepartmentStandard;
use App\Support\ProductList;
use App\Support\StandardCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * DANH MỤC - CHẤT CHUẨN, TAB "DANH MỤC CHẤT CHUẨN CÔNG TY"
 *
 * Màn hình này có 2 tab nằm chung một trang:
 * - Tab 1 "Danh Mục Chất Chuẩn Công Ty": bản chất của chất chuẩn, dùng chung toàn công
 *   ty (chính là controller này).
 * - Tab 2 "Chất Chuẩn Của Phòng": cách dùng riêng của từng phòng, do
 *   DepartmentStandardController xử lý.
 * Controller này dựng cả trang, nên index() lấy dữ liệu cho cả hai tab.
 *
 * Cột groups lưu danh sách mã nhóm chuẩn dạng JSON, ví dụ ["PRS","VKN"].
 * Danh sách mã đầy đủ khai báo tại config/standard.php.
 *
 * ĐƠN VỊ TÍNH không khai ở đây: mỗi phòng nhập / xuất theo đơn vị của phòng mình nên
 * đơn vị nằm ở tab "Chất Chuẩn Của Phòng" (standard_department_categories.unit_id).
 *
 * Dữ liệu mới tạo ở trạng thái "Chờ duyệt", sửa lại bản ghi đã duyệt sẽ đưa về
 * "Chờ duyệt". Mọi thay đổi đều được chụp lại ở bảng standard_category_histories.
 */
class StandardCategoryController extends Controller
{
    use RequiresChangeReason;
    use StoresBatchItems;
    use VerifiesSignature;
    use UpdatesCategoryLeadTime;

    private const TABLE = 'standard_categories';

    private const HISTORY_TABLE = 'standard_category_histories';

    private const LABEL = 'danh mục chất chuẩn công ty';

    /** Quyền điều chỉnh Thời gian đặt hàng - xem UpdatesCategoryLeadTime */
    private const LEAD_TIME_PERMISSION = 'category_standard_lead_time';

    /** Tiền tố mã chất chuẩn sinh tự động: S00001, S00002... */
    private const CODE_PREFIX = 'S';

    private const CODE_LENGTH = 5;

    /**
     * Các cột người dùng nhập, dùng chung cho so sánh lịch sử.
     *
     * Mã danh mục và version sinh tự động, người dùng không sửa được nên không nằm ở đây.
     */
    private const FIELDS = [
        'chem_names_id' => 'Tên chất chuẩn',
        'cas_no' => 'Số CAS',
        'manufacturers_id' => 'Nguồn gốc / Nhà sản xuất',
        'density' => 'Tỷ trọng d (g/ml)',
        'storage_condition_id' => 'Điều kiện bảo quản',
        'groups' => 'Phân nhóm chuẩn',
        'shelf_life_months' => 'Hạn dùng mặc định (tháng)',
        'doc_no' => 'Số tài liệu',
        'note' => 'Ghi chú',
        'lead_time_days' => 'Thời gian đặt hàng (ngày)',
    ];

    public function index()
    {
        $datas = DB::table(self::TABLE)
            ->leftJoin('standard_names', self::TABLE.'.chem_names_id', '=', 'standard_names.id')
            ->leftJoin('manufacturers', self::TABLE.'.manufacturers_id', '=', 'manufacturers.id')
            ->leftJoin('storage_conditions', self::TABLE.'.storage_condition_id', '=', 'storage_conditions.id')
            ->select(
                self::TABLE.'.*',
                'standard_names.name as standard_name',
                'standard_names.cas_no as name_cas_no',
                'manufacturers.name as manufacturer_name',
                'manufacturers.short_name as manufacturer_short_name',
                'storage_conditions.name as storage_condition_name'
            )
            ->orderBy(self::TABLE.'.code', 'asc')
            ->get();

        session()->put(['title' => 'DANH MỤC - CHẤT CHUẨN']);

        $departmentId = (int) (session('user')['selected_department_id'] ?? 0);

        // Tab 2 - Chất Chuẩn Của Phòng: cùng một trang nhưng thao tác thêm/sửa/khoá vẫn
        // gửi về DepartmentStandardController, ở đây chỉ dựng dữ liệu để hiển thị.
        $dsDatas = DepartmentStandard::rowsOfDepartment($departmentId);

        // Các dòng modal Thêm mới (bảng nhiều dòng) vừa báo lỗi - của tab 1 hoặc tab 2
        $oldItems = collect((array) old('items', []))->filter(fn ($item) => is_array($item));

        return view('pages.category.StandardCategory.list', [
            // Vào từ thẻ trang chủ "Mã mới chờ khai thời gian đặt hàng": mở sẵn hộp thoại điều chỉnh
            'leadTimeOpen' => $this->leadTimeOpen(),
            'datas' => $datas,
            // TẠM THỜI: mã chất chuẩn bên Access SMS 2.0 để đối chiếu dữ liệu chuyển đổi, đối chiếu xong thì gỡ
            'accessCodes' => \App\Support\AccessLegacyCode::byStandardCategory(),
            // Ô Tên chất chuẩn tìm qua AJAX (CategoryLookup), chỉ dựng sẵn option của giá trị vừa gửi bị
            // lỗi validate; dòng đang sửa gửi kèm nhãn qua chem_names_id_text.
            'chemNames' => \App\Support\CategoryLookup::namesByIds('standard', [old('chem_names_id')]),
            // Nhãn tên chuẩn của các dòng modal Thêm mới vừa báo lỗi (bảng nhiều dòng)
            'batchNames' => \App\Support\CategoryLookup::namesByIds('standard', $oldItems->pluck('chem_names_id')->all()),
            'manufacturers' => $this->options('manufacturers', $datas->pluck('manufacturers_id')->all()),
            'storageConditions' => $this->options('storage_conditions', $datas->pluck('storage_condition_id')->all()),
            'groups' => config('standard.groups'),
            'nextCode' => $this->nextCode(),
            // Số lần thay đổi của từng dòng, hiện thành badge ở góc nút Sửa thay vì một nút riêng
            'historyCounts' => $this->historyCounts(),
            /*
            | Danh mục dùng chung toàn công ty, nhưng mỗi phòng ban tự khai chất chuẩn nào
            | phòng mình có dùng (bảng standard_department_categories). Cột "Phòng Ban Đang Dùng"
            | đọc từ đó - chính là cột QC / QC1 / QC2 / AD của danh mục giấy.
            */
            'departmentsByCategory' => DepartmentStandard::departmentsByCategory(),
            // Cột "Bộ Phận Tạo": phòng tạo mã + các phòng đã cập nhật (đọc từ bảng lịch sử)
            'departmentTrail' => CategoryDepartmentTrail::byCategory('standard'),

            // Dữ liệu của tab Chất Chuẩn Của Phòng, đặt tiền tố ds để không đụng biến của tab 1
            'dsDatas' => $dsDatas,
            'dsCategories' => DepartmentStandard::categoryOptions($dsDatas->pluck('category_id')->all()),
            // Định khu tìm qua AJAX, chỉ dựng sẵn option của giá trị old()
            'dsLocations' => \App\Support\CategoryLookup::locationsByIds([old('default_location_id')]),
            'dsBatchLocations' => \App\Support\CategoryLookup::locationsByIds($oldItems->pluck('default_location_id')->all()),
            'dsUnits' => DepartmentStandard::unitOptions($dsDatas->pluck('unit_id')->all()),
            /*
            | Đơn vị các phòng KHÁC đang dùng cho từng chất chuẩn. Phòng đang khai chọn
            | đơn vị lệch với danh sách này thì modal bắt khai thêm hệ số quy đổi, để lúc
            | chuyển kho hệ thống đổi được số lượng qua lại.
            */
            'dsUnitsInUse' => CategoryUnitConversion::unitsInUseByCategory(
                CategoryUnitConversion::TYPE_STANDARD,
                $departmentId
            ),
            'dsConversions' => CategoryUnitConversion::declaredByCategory(CategoryUnitConversion::TYPE_STANDARD),

            // Tab 3 - Danh sách chất chuẩn theo sản phẩm (StandardProductListController): gói Sản phẩm +
            // Chỉ tiêu, chất chuẩn chọn trong số đã khai cho phòng (đang dùng)
            'plLists' => ProductList::rowsOfDepartment(ProductList::STANDARD, $departmentId),
            'plPurposes' => DB::table('purposes')->where('status_id', 1)->orderBy('name')->get(['id', 'name']),
            'plOptions' => ProductList::options(ProductList::STANDARD, $dsDatas),
        ]);
    }

    /**
     * Thêm nhiều mã một lần từ bảng items[i][...] của modal Thêm mới. Một dòng lỗi thì không lưu
     * dòng nào, lỗi báo theo "Dòng N".
     *
     * Trùng Tên + Nguồn gốc/NSX vẫn cho thêm (chất chuẩn ra Version mới) - kể cả hai dòng trùng nhau
     * trong cùng lần thêm: ghi lần lượt nên dòng sau tự lên Version kế tiếp.
     */
    public function store(Request $request)
    {
        // Dòng chưa chọn tên, nguồn gốc, chưa nhập CAS / ghi chú thì coi là để trống - các ô hàng
        // Điền nhanh tự điền sẵn (phân nhóm, điều kiện bảo quản...) không tính
        $items = $this->batchItems($request, fn ($item) => blank($item['chem_names_id'] ?? null)
            && blank($item['manufacturers_id'] ?? null)
            && blank($item['cas_no'] ?? null)
            && blank($item['note'] ?? null));

        $validator = Validator::make(
            ['items' => $items],
            $this->batchRules($this->rules()),
            $this->batchMessages($this->messages(), 'Vui lòng thêm ít nhất một dòng chất chuẩn.')
        );

        if ($validator->fails()) {
            // Gửi lại đúng các dòng đã kiểm tra (đã bỏ dòng trống) để số "Dòng N" khớp với bảng
            return redirect()->back()->withErrors($validator, 'createErrors')->withInput(['items' => $items]);
        }

        // Sinh mã và ghi bản ghi trong cùng một transaction
        $ids = DB::transaction(function () use ($items) {
            $number = $this->nextNumber();
            $ids = [];

            foreach ($items as $item) {
                $ids[] = DB::table(self::TABLE)->insertGetId($this->payload($item) + [
                    'code' => $this->formatCode($number++),
                    'version' => $this->nextVersion((int) $item['chem_names_id'], (int) $item['manufacturers_id']),
                    'app_status' => 'pending',
                    // Bộ phận tạo / sửa: đề nghị duyệt chỉ báo cho QLBP / Tổ trưởng của bộ phận này
                    'request_department_id' => \App\Support\ReviewDepartment::current(),
                    // Modal Thêm không có ô Thời gian đặt hàng: báo người có quyền vào khai (thẻ trang chủ)
                    'lead_time_pending' => 1,
                    'status_id' => 1,
                    'created_by' => $this->actor(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $ids;
        });

        $codes = DB::table(self::TABLE)->whereIn('id', $ids)->orderBy('id')->pluck('code', 'id');

        foreach ($ids as $id) {
            $this->writeHistory($id, 'Thêm mới', 'Khai báo mới '.self::LABEL.', mã '.$codes[$id].'.');

            AuditTrialController::log('Thêm mới', self::TABLE, $id, 'NA', 'Thêm '.self::LABEL.': '.$codes[$id]);
        }

        $message = count($ids) === 1
            ? 'Đã thêm '.self::LABEL.' mã '.$codes->first().'! Bản ghi đang chờ duyệt.'
            : 'Đã thêm '.count($ids).' '.self::LABEL.' (mã '.$codes->first().' - '.$codes->last().')! Các bản ghi đang chờ duyệt.';

        return redirect()->back()->with('success', $message);
    }

    public function update(Request $request)
    {
        $current = DB::table(self::TABLE)->where('id', $request->id)->first();

        if (! $current) {
            return redirect()->back()->with('error', 'Không tìm thấy '.self::LABEL.' cần cập nhật!');
        }

        $validator = Validator::make(
            $request->all(),
            $this->rules() + $this->changeReasonRules(),
            $this->messages() + $this->changeReasonMessages()
        );

        $this->checkDuplicate($validator, $request, $current->id);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator, 'updateErrors')->withInput();
        }

        $payload = $this->payload($request->all());
        // Thời gian đặt hàng chỉ sửa qua updateLeadTime() (quyền riêng), ở đây giữ nguyên giá trị cũ
        $payload['lead_time_days'] = $current->lead_time_days;
        $note = $this->changeNote($current, $payload);

        if ($note === '') {
            return redirect()->back()->with('error', 'Chưa có thông tin nào thay đổi nên không lưu.')->withInput();
        }

        DB::table(self::TABLE)->where('id', $current->id)->update($payload + [
            // Sửa nội dung thì phải duyệt lại từ đầu
            'app_status' => 'pending',
            // Bộ phận tạo / sửa: đề nghị duyệt chỉ báo cho QLBP / Tổ trưởng của bộ phận này
            'request_department_id' => \App\Support\ReviewDepartment::current(),
            'approved_by' => null,
            'approved_at' => null,
            'updated_by' => $this->actor(),
            'updated_at' => now(),
        ]);

        $this->writeHistory($current->id, 'Cập nhật', $note, $this->changeReason($request));

        AuditTrialController::log('Cập nhật', self::TABLE, $current->id, $note ?: 'Không đổi', $current->code);

        return redirect()->back()->with('success', 'Cập nhật '.self::LABEL.' thành công! Bản ghi chuyển về chờ duyệt.');
    }

    public function deActive(Request $request)
    {
        $current = DB::table(self::TABLE)->where('id', $request->id)->first();

        if (! $current) {
            return redirect()->back()->with('error', 'Không tìm thấy '.self::LABEL.' cần thay đổi trạng thái!');
        }

        if ($stop = $this->guardChangeReason($request)) {
            return $stop;
        }

        $newStatus = $current->status_id == 1 ? 0 : 1;
        $action = $newStatus == 1 ? 'Mở khoá' : 'Khoá';

        DB::table(self::TABLE)->where('id', $current->id)->update([
            'status_id' => $newStatus,
            'updated_by' => $this->actor(),
            'updated_at' => now(),
        ]);

        $this->writeHistory(
            $current->id,
            $action,
            'Trạng thái sử dụng: '.($current->status_id == 1 ? 'Hoạt động' : 'Đã khoá')
            .' -> '.($newStatus == 1 ? 'Hoạt động' : 'Đã khoá'),
            $this->changeReason($request)
        );

        AuditTrialController::log($action, self::TABLE, $current->id, 'status_id: '.$current->status_id, 'status_id: '.$newStatus);

        return redirect()->back()->with(
            'success',
            ($newStatus == 1 ? 'Đã mở khoá ' : 'Đã khoá ').self::LABEL.' '.$current->code.'!'
        );
    }

    public function approve(Request $request)
    {
        return $this->setApproval($request);
    }

    /** Trả về lịch sử thay đổi của một dòng danh mục cho modal xem lịch sử. */
    public function history(Request $request)
    {
        $rows = DB::table(self::HISTORY_TABLE)
            ->leftJoin('standard_names', self::HISTORY_TABLE.'.chem_names_id', '=', 'standard_names.id')
            ->leftJoin('manufacturers', self::HISTORY_TABLE.'.manufacturers_id', '=', 'manufacturers.id')
            ->leftJoin('units', self::HISTORY_TABLE.'.unit_id', '=', 'units.id')
            ->leftJoin('storage_conditions', self::HISTORY_TABLE.'.storage_condition_id', '=', 'storage_conditions.id')
            ->select(
                self::HISTORY_TABLE.'.*',
                'standard_names.name as standard_name',
                'manufacturers.name as manufacturer_name',
                'units.name as unit_name',
                'storage_conditions.name as storage_condition_name'
            )
            ->where(self::HISTORY_TABLE.'.standard_category_id', $request->id)
            ->orderBy(self::HISTORY_TABLE.'.id', 'desc')
            ->get();

        return response()->json([
            'rows' => $rows->map(function ($row) {
                $groups = StandardCode::decodeGroups($row->groups);

                $snapshot = [
                    'Mã chất chuẩn' => $row->code ?: '—',
                    'Tên chất chuẩn' => $row->standard_name ?: '—',
                    'Số CAS' => $row->cas_no ?: '—',
                    'Nguồn gốc / NSX' => $row->manufacturer_name ?: '—',
                    'Tỷ trọng d (g/ml)' => $this->formatDensity($row->density),
                    'Điều kiện bảo quản' => $row->storage_condition_name ?: '—',
                    'Version' => $row->version !== null ? (string) $row->version : '—',
                    'Phân nhóm chuẩn' => $groups
                        ? implode(', ', array_map(fn ($key) => StandardCode::groupLabel($key), $groups))
                        : '—',
                    'Hạn dùng (tháng)' => $row->shelf_life_months ?: '—',
                    'Số tài liệu' => $row->doc_no ?: '—',
                    'Thời gian đặt hàng' => $row->lead_time_days === null ? '—' : $row->lead_time_days . ' ngày',
                    'Ghi chú' => $row->note ?: '—',
                ];

                // Đơn vị tính đã chuyển sang danh mục của phòng nên bản ghi mới không còn
                // ghi cột này. Ảnh chụp cũ vẫn hiện lại để không mất vết đã thay đổi.
                if ($row->unit_name) {
                    $snapshot['Đơn vị tính (trước khi chuyển về phòng)'] = $row->unit_name;
                }

                return [
                    'action' => $row->action,
                    'change_note' => $row->change_note,
                    'change_reason' => $row->change_reason,
                    'created_by' => $row->created_by ?: 'NA',
                    'created_at' => $row->created_at ? \Carbon\Carbon::parse($row->created_at)->format('d/m/Y H:i') : '',
                    'snapshot' => $snapshot,
                ];
            })->values(),
        ]);
    }

    /** Ghi nhận kết quả duyệt: ai duyệt, duyệt lúc nào. */
    private function setApproval(Request $request)
    {
        $current = DB::table(self::TABLE)->where('id', $request->id)->first();

        if (! $current) {
            return redirect()->back()->with('error', 'Không tìm thấy '.self::LABEL.' cần duyệt!');
        }

        // Chỉ Quản lý bộ phận của bộ phận tạo / sửa danh mục được duyệt - App\Support\ReviewDepartment
        if (! \App\Support\ReviewDepartment::canReview('category_standard_approve', $current->request_department_id ?? null)) {
            return redirect()->back()->with('error', \App\Support\ReviewDepartment::deniedMessage($current->request_department_id));
        }

        if ($stop = $this->guardSignature($request, self::TABLE, $current->id, 'Phê duyệt')) {
            return $stop;
        }

        DB::table(self::TABLE)->where('id', $current->id)->update([
            'app_status' => 'approved',
            'approved_by' => $this->actor(),
            'approved_at' => now(),
            'updated_by' => $this->actor(),
            'updated_at' => now(),
        ]);

        $this->writeHistory($current->id, 'Phê duyệt', 'Trạng thái duyệt: '.$current->app_status.' -> approved');

        AuditTrialController::log('Phê duyệt', self::TABLE, $current->id, 'app_status: '.$current->app_status, 'app_status: approved');

        return redirect()->back()->with(
            'success',
            'Đã duyệt '.self::LABEL.' '.$current->code.'!'
        );
    }

    /** Chụp lại giá trị bản ghi ngay sau khi thay đổi vào bảng lịch sử. */
    private function writeHistory(int $id, string $action, ?string $note, ?string $reason = null): void
    {
        $row = DB::table(self::TABLE)->where('id', $id)->first();

        if (! $row) {
            return;
        }

        DB::table(self::HISTORY_TABLE)->insert([
            'standard_category_id' => $row->id,
            'action' => $action,
            'code' => $row->code,
            'chem_names_id' => $row->chem_names_id,
            'cas_no' => $row->cas_no,
            'manufacturers_id' => $row->manufacturers_id,
            'density' => $row->density,
            'storage_condition_id' => $row->storage_condition_id,
            'version' => $row->version,
            'groups' => $row->groups,
            'shelf_life_months' => $row->shelf_life_months,
            'doc_no' => $row->doc_no,
            'note' => $row->note,
            'lead_time_days' => $row->lead_time_days,
            'app_status' => $row->app_status,
            'status_id' => $row->status_id,
            'change_note' => $note,
            'change_reason' => $reason,
            'created_by' => $this->actor(),
            // Phòng đang chọn lúc thao tác - cột "Bộ Phận Tạo" đọc từ đây
            'department_id' => CategoryDepartmentTrail::currentDepartmentId(),
            'created_at' => now(),
        ]);
    }

    /** Mô tả nội dung đã đổi theo dạng "Trường: cũ -> mới". */
    private function changeNote($current, array $payload): string
    {
        $labels = $this->labelMaps();
        $parts = [];

        foreach (self::FIELDS as $field => $title) {
            $old = (string) $current->$field;
            $new = (string) $payload[$field];

            if ($old === $new) {
                continue;
            }

            if ($field === 'density') {
                $parts[] = $title.': '.$this->formatDensity($current->$field).' -> '.$this->formatDensity($payload[$field]);

                continue;
            }

            if ($field === 'groups') {
                $parts[] = $title.': '
                    .($this->groupNames($current->$field) ?: '—').' -> '
                    .($this->groupNames($payload[$field]) ?: '—');

                continue;
            }

            if (isset($labels[$field])) {
                $parts[] = $title.': '
                    .($labels[$field][$current->$field] ?? '—').' -> '
                    .($labels[$field][$payload[$field]] ?? '—');

                continue;
            }

            $parts[] = $title.': '.($old === '' ? '—' : $old).' -> '.($new === '' ? '—' : $new);
        }

        return implode(' | ', $parts);
    }

    private function formatDensity($value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return rtrim(rtrim((string) $value, '0'), '.').' g/ml';
    }

    /** Chuỗi JSON mã nhóm -> "Chuẩn Chính (PRS), Chuẩn Viện (VKN)". */
    private function groupNames($value): string
    {
        return implode(', ', array_map(
            fn ($key) => StandardCode::groupLabel($key),
            StandardCode::decodeGroups($value)
        ));
    }

    /** Bảng tra id -> tên của các nguồn dữ liệu gốc, dùng để viết mô tả thay đổi. */
    private function labelMaps(): array
    {
        return [
            'chem_names_id' => DB::table('standard_names')->pluck('name', 'id')->all(),
            'manufacturers_id' => DB::table('manufacturers')->pluck('name', 'id')->all(),
            'storage_condition_id' => DB::table('storage_conditions')->pluck('name', 'id')->all(),
        ];
    }

    /**
     * Mã chất chuẩn kế tiếp theo dạng S00001: lấy số lớn nhất đang có rồi cộng 1.
     *
     * Màn hình này chỉ khoá bản ghi (deActive) chứ không xoá, nên mã không bị dùng lại.
     */
    private function nextCode(): string
    {
        return $this->formatCode($this->nextNumber());
    }

    /** Phần số của mã kế tiếp; thêm nhiều dòng thì cộng dần từ số này. */
    private function nextNumber(): int
    {
        $numbers = DB::table(self::TABLE)
            ->where('code', 'like', self::CODE_PREFIX.'%')
            ->pluck('code')
            ->map(fn ($code) => (int) substr((string) $code, strlen(self::CODE_PREFIX)));

        return ($numbers->max() ?? 0) + 1;
    }

    private function formatCode(int $number): string
    {
        return self::CODE_PREFIX.str_pad((string) $number, self::CODE_LENGTH, '0', STR_PAD_LEFT);
    }

    /** Version tự động tăng theo từng tổ hợp Tên + NSX, bắt đầu từ 0. */
    private function nextVersion(int $chemNamesId, int $manufacturersId): int
    {
        $max = DB::table(self::TABLE)
            ->where('chem_names_id', $chemNamesId)
            ->where('manufacturers_id', $manufacturersId)
            ->max('version');

        return $max === null ? 0 : $max + 1;
    }

    /**
     * Không cho khai báo trùng cùng một tổ hợp Tên + Nguồn gốc + Version.
     *
     * Version mới của cùng một chất chuẩn là một dòng danh mục riêng (giá trị công bố
     * khác nhau), nên version nằm trong bộ khoá kiểm tra trùng.
     */
    private function checkDuplicate($validator, Request $request, $ignoreId = null): void
    {
        $validator->after(function ($validator) use ($request, $ignoreId) {
            if ($ignoreId) {
                $current = DB::table(self::TABLE)->where('id', $ignoreId)->first();

                if (! $current) {
                    return;
                }

                // Dữ liệu cũ có thể đang trùng sẵn từ trước khi có luật này; giữ nguyên tổ hợp
                // cũ thì cho lưu, chỉ kiểm tra khi người dùng đổi Tên hoặc Nguồn gốc/NSX.
                if ((int) $current->chem_names_id === (int) $request->chem_names_id
                    && (int) $current->manufacturers_id === (int) $request->manufacturers_id) {
                    return;
                }

                $exists = DB::table(self::TABLE)
                    ->where('chem_names_id', $request->chem_names_id)
                    ->where('manufacturers_id', $request->manufacturers_id)
                    ->where('version', $current->version)
                    ->where('id', '<>', $ignoreId)
                    ->exists();

                if ($exists) {
                    $validator->errors()->add(
                        'chem_names_id',
                        'Tổ hợp Tên chất chuẩn - Nguồn gốc/NSX đã có trong danh mục mang cùng Version.'
                    );
                }
            }
        });
    }

    /**
     * Số lần thay đổi của từng dòng danh mục: [standard_category_id => số lần].
     *
     * Bỏ dòng "Thêm mới" vì đó là lúc khai báo chứ không phải một lần sửa.
     */
    private function historyCounts()
    {
        return DB::table(self::HISTORY_TABLE)
            ->select('standard_category_id', DB::raw('COUNT(*) as times'))
            ->where('action', '<>', 'Thêm mới')
            ->groupBy('standard_category_id')
            ->pluck('times', 'standard_category_id');
    }

    /**
     * Chỉ cho chọn dữ liệu gốc đã duyệt và đang hoạt động.
     * Riêng những id đang được danh mục sử dụng thì vẫn giữ lại trong ô chọn
     * để màn hình cập nhật không bị mất giá trị cũ.
     */
    private function options(string $table, array $usedIds)
    {
        $usedIds = array_values(array_filter($usedIds));

        return DB::table($table)
            ->where(function ($query) use ($usedIds) {
                $query->where(function ($sub) {
                    $sub->where('status_id', 1)->where('app_status', 'approved');
                });

                if ($usedIds) {
                    $query->orWhereIn('id', $usedIds);
                }
            })
            ->orderBy('name', 'asc')
            ->get();
    }

    private function actor(): string
    {
        return \App\Support\Signer::actor();
    }

    /** Mã chất chuẩn sinh tự động nên không nằm trong danh sách kiểm tra. */
    private function rules(): array
    {
        return [
            'chem_names_id' => ['required', 'integer', 'exists:standard_names,id'],
            'cas_no' => ['nullable', 'max:50'],
            'manufacturers_id' => ['required', 'integer', 'exists:manufacturers,id'],
            'density' => ['nullable', 'numeric', 'gt:0', 'max:999999'],
            'storage_condition_id' => ['nullable', 'integer', 'exists:storage_conditions,id'],
            // Phải chọn ít nhất một nhóm: nhóm chuẩn quyết định mã ống chuẩn lúc nhập,
            // chất chuẩn không có nhóm thì không nhập kho được.
            'groups' => ['required', 'array', 'min:1'],
            'groups.*' => [Rule::in(array_keys(config('standard.groups')))],
            'shelf_life_months' => ['nullable', 'integer', 'min:1', 'max:1200'],
            'doc_no' => ['nullable', 'max:20'],
            'note' => ['nullable', 'max:500'],
        ] + \App\Support\MaterialClassification::leadTimeRules();
    }

    /** Giá trị ghi DB - $input là $request->all() (Cập nhật) hoặc một dòng items[i] (Thêm mới). */
    private function payload(array $input): array
    {
        // Giữ đúng thứ tự khai báo trong config để chuỗi JSON luôn ổn định
        $selected = (array) ($input['groups'] ?? []);
        $groups = array_values(array_intersect(array_keys(config('standard.groups')), $selected));
        $density = trim((string) ($input['density'] ?? ''));
        $shelfLife = $this->nullIfBlank($input['shelf_life_months'] ?? null);

        return [
            'chem_names_id' => (int) ($input['chem_names_id'] ?? 0),
            'cas_no' => $this->nullIfBlank($input['cas_no'] ?? null),
            'manufacturers_id' => (int) ($input['manufacturers_id'] ?? 0),
            'density' => $density === '' ? null : $density,
            'storage_condition_id' => ! empty($input['storage_condition_id']) ? (int) $input['storage_condition_id'] : null,
            'groups' => $groups ? json_encode($groups, JSON_UNESCAPED_UNICODE) : null,
            'shelf_life_months' => $shelfLife === null ? null : (int) $shelfLife,
            'doc_no' => $this->nullIfBlank($input['doc_no'] ?? null),
            'note' => $this->nullIfBlank($input['note'] ?? null),
            // Không nhận từ form: người có quyền khai sau qua updateLeadTime(), update() giữ giá trị cũ
            'lead_time_days' => null,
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
            'chem_names_id.required' => 'Vui lòng chọn tên chất chuẩn.',
            'chem_names_id.exists' => 'Tên chất chuẩn không hợp lệ.',
            'cas_no.max' => 'Số CAS tối đa 50 ký tự.',
            'manufacturers_id.required' => 'Vui lòng chọn nguồn gốc / nhà sản xuất.',
            'manufacturers_id.exists' => 'Nguồn gốc / nhà sản xuất không hợp lệ.',
            'density.numeric' => 'Tỷ trọng phải là số.',
            'density.gt' => 'Tỷ trọng phải lớn hơn 0.',
            'storage_condition_id.exists' => 'Điều kiện bảo quản không hợp lệ.',
            'groups.required' => 'Vui lòng chọn ít nhất một phân nhóm chuẩn.',
            'groups.min' => 'Vui lòng chọn ít nhất một phân nhóm chuẩn.',
            'groups.*.in' => 'Phân nhóm chuẩn không hợp lệ.',
            'shelf_life_months.integer' => 'Hạn dùng phải là số tháng nguyên.',
            'shelf_life_months.min' => 'Hạn dùng tối thiểu 1 tháng.',
            'shelf_life_months.max' => 'Hạn dùng tối đa 1200 tháng (100 năm).',
            'doc_no.max' => 'Số tài liệu tối đa 20 ký tự.',
            'note.max' => 'Ghi chú tối đa 500 ký tự.',
        ] + \App\Support\MaterialClassification::leadTimeMessages();
    }
}
