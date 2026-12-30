<?php

namespace App\Http\Controllers\Pages\Category;

use App\Http\Controllers\Concerns\DepartmentCategoryReport;
use App\Http\Controllers\Concerns\RequiresChangeReason;
use App\Http\Controllers\Concerns\StoresBatchItems;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Pages\AuditTrail\AuditTrialController;
use App\Support\CategoryUnitConversion;
use App\Support\DepartmentMaterial;
use App\Support\MaterialClassification;
use App\Support\MaterialWatchlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * DANH MỤC - VẬT TƯ, TAB "VẬT TƯ CỦA PHÒNG"
 *
 * Tab này nằm chung trang với tab "Danh Mục Vật Tư Công Ty" (MaterialCategoryController::index).
 * Controller này chỉ nhận các thao tác thêm / sửa / khoá rồi quay lại đúng tab đó.
 *
 * Danh mục vật tư (material_categories) dùng chung toàn công ty vì nó mô tả BẢN CHẤT của
 * vật tư: tên, nhà sản xuất, thông tin kỹ thuật, phân loại theo bộ tiêu chí công ty, bộ
 * phận mua hàng. Màn hình này khai phần CÁCH DÙNG của riêng phòng ban đang chọn: phân loại
 * theo bộ nhóm của phòng, đơn vị tính, ngưỡng tồn tối thiểu, định khu.
 *
 * PHÂN LOẠI ở đây (classification_id) là bộ nhóm do chính phòng khai ở Dữ Liệu Gốc → Phân
 * Loại, không liên quan tới phân loại bản chất vật tư của danh mục công ty.
 *
 * ĐỊNH KHU là chỗ DỰ KIẾN để vật tư, chỉ dùng để điền sẵn ô vị trí lúc nhập / kiểm tra lô. Từ
 * 28/12/2026 khai được MỘT HOẶC NHIỀU định khu (xem HasDepartmentLocations). Vị trí THỰC TẾ của từng lô nằm ở material_imports.location_id, hai cái này
 * khác nhau và không thay thế cho nhau được.
 *
 * Mỗi dòng ở đây cũng chính là lời khai "phòng tôi có dùng vật tư này", dùng cho cột
 * "Phòng Ban Đang Dùng" ở tab Danh Mục Vật Tư Công Ty.
 *
 * Modal Thêm mới là BẢNG NHIỀU DÒNG (items[i][...], mỗi dòng một vật tư): một lần khai được
 * nhiều vật tư. Modal Cập nhật vẫn sửa từng dòng.
 *
 * Không xoá cứng: khoá (status_id = 0) để giữ lại vết đã từng khai.
 */
class DepartmentMaterialController extends Controller
{
    use DepartmentCategoryReport;
    use RequiresChangeReason;
    use StoresBatchItems;

    private const TABLE = 'material_department_categories';

    private const LABEL = 'vật tư của phòng';

    /**
     * Khai nhiều vật tư một lần từ bảng items[i][...] của modal Thêm mới. Một dòng lỗi thì không
     * lưu dòng nào, lỗi báo theo "Dòng N".
     */
    public function store(Request $request)
    {
        $departmentId = $this->departmentId();

        $items = $this->batchItems($request, fn ($item) => blank($item['category_id'] ?? null));

        $rules = $this->batchRules($this->rules($departmentId));
        // Một vật tư chỉ một dòng trong cùng lần khai
        $rules['items.*.category_id'][] = 'distinct';

        $validator = Validator::make(['items' => $items], $rules, $this->batchMessages($this->messages(), 'Vui lòng chọn ít nhất một vật tư cần khai.') + [
            'items.*.category_id.distinct' => 'Vật tư bị chọn trùng ở nhiều dòng.',
        ]);

        foreach ($items as $index => $item) {
            $prefix = 'items.'.$index.'.';
            $this->checkConversions($validator, $item, (int) $item['category_id'], $departmentId, $prefix);
            $this->checkStockRange($validator, $item, $prefix);
        }

        if ($validator->fails()) {
            // Gửi lại đúng các dòng đã kiểm tra để số "Dòng N" khớp với bảng
            return $this->backToTab()->withErrors($validator, 'dmCreateErrors')->withInput(['items' => $items]);
        }

        DB::transaction(function () use ($items, $departmentId) {
            foreach ($items as $item) {
                $id = DB::table(self::TABLE)->insertGetId($this->payload($item) + [
                    'department_id' => $departmentId,
                    'category_id' => (int) $item['category_id'],
                    'status_id' => 1,
                    'created_by' => $this->actor(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DepartmentMaterial::syncLocations($id, DepartmentMaterial::locationIdsFromInput($item), $this->actor());

                $this->saveConversions($item, (int) $item['category_id'], $departmentId);

                AuditTrialController::log(
                    'Thêm mới',
                    self::TABLE,
                    $id,
                    'NA',
                    'Khai vật tư cho phòng ban, category_id: '.$item['category_id']
                );
            }
        });

        return $this->backToTab()->with(
            'success',
            count($items) === 1 ? 'Đã khai '.self::LABEL.' thành công!' : 'Đã khai '.count($items).' '.self::LABEL.' thành công!'
        );
    }

    public function update(Request $request)
    {
        $departmentId = $this->departmentId();

        $current = DB::table(self::TABLE)
            ->where('id', $request->id)
            ->where('department_id', $departmentId)
            ->first();

        if (! $current) {
            return $this->backToTab()->with('error', 'Không tìm thấy '.self::LABEL.' cần cập nhật!');
        }

        if ($current->status_id != 1) {
            return $this->backToTab()->with('error', 'Vật tư của phòng đã bị khoá, không thể chỉnh sửa!');
        }

        // Không cho đổi vật tư của một dòng đã khai: đó là khoá của dòng. Khai nhầm thì
        // khoá dòng cũ rồi khai dòng mới, để giữ vết.
        $validator = Validator::make(
            $request->all(),
            $this->rules($departmentId, true) + $this->changeReasonRules(),
            $this->messages() + $this->changeReasonMessages()
        );

        $this->checkConversions($validator, $request->all(), (int) $current->category_id, $departmentId);

        $this->checkStockRange($validator, $request->all());

        if ($validator->fails()) {
            return $this->backToTab()->withErrors($validator, 'dmUpdateErrors')->withInput();
        }

        // Định khu trước khi sửa (đọc trước khi ghi đè) - để ghi Audit Trail
        $oldLocationIds = DepartmentMaterial::locationIdsOf($current);
        $newLocationIds = DepartmentMaterial::locationIdsFromInput($request->all());

        DB::transaction(function () use ($request, $current, $departmentId, $newLocationIds) {
            DB::table(self::TABLE)->where('id', $current->id)->update($this->payload($request->all()) + [
                'updated_by' => $this->actor(),
                'updated_at' => now(),
            ]);

            DepartmentMaterial::syncLocations((int) $current->id, $newLocationIds, $this->actor());

            $this->saveConversions($request->all(), (int) $current->category_id, $departmentId);
        });

        $units = DB::table('units')->pluck('name', 'id');
        $locations = DB::table('locations')->whereIn('id', array_merge($oldLocationIds, $newLocationIds))->pluck('code', 'id');
        $locationText = fn (array $ids) => $ids
            ? implode(', ', array_map(fn ($id) => $locations[$id] ?? ('#'.$id), $ids))
            : 'chưa khai';
        $classifications = DB::table('department_classification')->pluck('name', 'id');

        AuditTrialController::log(
            'Cập nhật',
            self::TABLE,
            $current->id,
            'phân loại: '.($classifications[$current->classification_id] ?? 'chưa khai')
                .' | '.MaterialClassification::describeDepartment($current)
                .' | đơn vị: '.($units[$current->unit_id] ?? 'chưa khai')
                .' | ngưỡng: '.($current->min_stock ?? 'chưa khai')
                .' | ngưỡng tối đa: '.($current->max_stock ?? 'chưa khai')
                .' | định khu: '.$locationText($oldLocationIds),
            'phân loại: '.($classifications[(int) $request->classification_id] ?? 'chưa khai')
                .' | '.MaterialClassification::describeDepartment($request->all())
                .' | đơn vị: '.($units[(int) $request->unit_id] ?? 'chưa khai')
                .' | ngưỡng: '.($request->min_stock ?: 'chưa khai')
                .' | ngưỡng tối đa: '.($request->max_stock ?: 'chưa khai')
                .' | định khu: '.$locationText($newLocationIds)
                .' | Lý do: '.$this->changeReason($request)
        );

        return $this->backToTab()->with('success', 'Cập nhật '.self::LABEL.' thành công!');
    }

    public function deActive(Request $request)
    {
        $current = DB::table(self::TABLE)
            ->where('id', $request->id)
            ->where('department_id', $this->departmentId())
            ->first();

        if (! $current) {
            return $this->backToTab()->with('error', 'Không tìm thấy '.self::LABEL.' cần thay đổi trạng thái!');
        }

        if ($this->changeReason($request) === '') {
            return $this->backToTab()->with('error', 'Vui lòng nhập lý do điều chỉnh.');
        }

        $newStatus = $current->status_id == 1 ? 0 : 1;

        DB::table(self::TABLE)->where('id', $current->id)->update([
            'status_id' => $newStatus,
            'updated_by' => $this->actor(),
            'updated_at' => now(),
        ]);

        AuditTrialController::log(
            $newStatus == 1 ? 'Mở khoá' : 'Khoá',
            self::TABLE,
            $current->id,
            'status_id: '.$current->status_id,
            'status_id: '.$newStatus.' | Lý do: '.$this->changeReason($request)
        );

        return $this->backToTab()->with(
            'success',
            ($newStatus == 1 ? 'Đã mở khoá ' : 'Đã khoá ').self::LABEL.'!'
        );
    }

    /**
     * "Đề nghị dự trù vật tư" bấm ngay trên một dòng của tab "Vật Tư Của Phòng" - bắt buộc
     * nêu số lượng cần đề nghị + lý do dự trù. Hiện lại ở tab "Danh sách vật tư cần dự trù" bên Dự Trù Vật Tư -
     * xem App\Support\MaterialWatchlist.
     */
    public function watchlistRemember(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_id' => ['required', 'integer', 'exists:material_categories,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'note' => ['required', 'max:500'],
        ], [
            'category_id.required' => 'Không xác định được vật tư cần đề nghị mua hàng!',
            'category_id.exists' => 'Vật tư được chọn không tồn tại.',
            'quantity.required' => 'Vui lòng nhập số lượng cần đề nghị.',
            'quantity.numeric' => 'Số lượng cần đề nghị phải là số.',
            'quantity.gt' => 'Số lượng cần đề nghị phải lớn hơn 0.',
            'quantity.max' => 'Số lượng cần đề nghị quá lớn.',
            'note.required' => 'Vui lòng nhập lý do mua hàng.',
            'note.max' => 'Lý do mua hàng tối đa 500 ký tự.',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        $deptMaterial = DB::table(self::TABLE)
            ->where('department_id', $this->departmentId())
            ->where('category_id', (int) $request->category_id)
            ->first();

        if ($deptMaterial && $deptMaterial->status_id != 1) {
            return response()->json([
                'success' => false,
                'message' => 'Vật tư của phòng đã bị khoá, không thể đề nghị mua hàng!',
            ]);
        }

        $result = MaterialWatchlist::remember(
            $this->departmentId(),
            (int) $request->category_id,
            null,
            null,
            (float) $request->quantity,
            $request->note,
            'category',
            $this->actor()
        );

        return response()->json($result);
    }

    private function rules(int $departmentId, bool $isUpdate = false): array
    {
        $rules = [
            // Phân loại riêng của phòng, phải thuộc ĐÚNG phòng ban đang chọn
            'classification_id' => [
                'nullable',
                Rule::exists('department_classification', 'id')
                    ->where('department_id', $departmentId)
                    ->where('status_id', 1),
            ],
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'max_stock' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'max:500'],
        ] + DepartmentMaterial::locationRules($departmentId);

        // Tiêu chí phân loại cấp phòng (Theo Giá Trị) - bắt buộc, xem MaterialClassification::DEPARTMENT_CRITERIA
        $rules += MaterialClassification::departmentRules();

        if ($isUpdate) {
            $rules['id'] = ['required', 'exists:'.self::TABLE.',id'];

            return $rules;
        }

        $rules['category_id'] = [
            'required',
            'exists:material_categories,id',
            // Mỗi phòng chỉ khai một dòng cho một vật tư, khớp ràng buộc unique ở DB
            Rule::unique(self::TABLE, 'category_id')->where('department_id', $departmentId),
        ];

        return $rules;
    }

    /**
     * Ngưỡng tối đa phải lớn hơn ngưỡng tối thiểu.
     *
     * Không dùng rule gte:min_stock vì ô tối thiểu thường để trống, lúc đó gte so sánh
     * chuỗi rỗng và cho kết quả vô nghĩa. Chỉ so khi cả hai ô đều có số.
     */
    private function checkStockRange($validator, array $input, string $prefix = ''): void
    {
        $validator->after(function ($validator) use ($input, $prefix) {
            $min = trim((string) ($input['min_stock'] ?? ''));
            $max = trim((string) ($input['max_stock'] ?? ''));

            if ($min === '' || $max === '' || ! is_numeric($min) || ! is_numeric($max)) {
                return;
            }

            if ((float) $max < (float) $min) {
                $validator->errors()->add($prefix.'max_stock', 'Ngưỡng tồn tối đa phải lớn hơn hoặc bằng ngưỡng tồn tối thiểu.');
            }
        });
    }

    /**
     * Bắt khai hệ số quy đổi khi phòng chọn đơn vị lệch với đơn vị phòng khác đang dùng.
     *
     * Cùng một mã vật tư mà mỗi phòng một đơn vị thì lúc CHUYỂN VẬT TƯ LIÊN PHÒNG BAN hệ
     * thống phải biết đổi qua lại; thiếu hệ số là phòng nhận không nhận hàng được.
     */
    private function checkConversions($validator, array $input, int $categoryId, int $departmentId, string $prefix = ''): void
    {
        $validator->after(function ($validator) use ($input, $categoryId, $departmentId, $prefix) {
            $missing = CategoryUnitConversion::missingFor(
                CategoryUnitConversion::TYPE_MATERIAL,
                $categoryId,
                $departmentId,
                (int) ($input['unit_id'] ?? 0),
                (array) ($input['conversions'] ?? [])
            );

            foreach ($missing as $unit) {
                $validator->errors()->add(
                    $prefix.'conversions.'.$unit->unit_id,
                    'Vui lòng khai hệ số quy đổi sang '.($unit->unit_short_name ?: $unit->unit_name)
                    .' - đơn vị phòng '.($unit->department_short ?: $unit->department_name).' đang dùng cho vật tư này.'
                );
            }
        });
    }

    private function saveConversions(array $input, int $categoryId, int $departmentId): void
    {
        CategoryUnitConversion::saveDeclarations(
            CategoryUnitConversion::TYPE_MATERIAL,
            $categoryId,
            $departmentId,
            (int) ($input['unit_id'] ?? 0),
            (array) ($input['conversions'] ?? []),
            $this->actor(),
            (array) ($input['conversion_dirs'] ?? [])
        );
    }

    /** Giá trị ghi DB - $input là $request->all() (Cập nhật) hoặc một dòng items[i] (Thêm mới). */
    private function payload(array $input): array
    {
        return [
            'classification_id' => ! empty($input['classification_id']) ? (int) $input['classification_id'] : null,
            'price_level' => $input['price_level'] ?? null,
            'unit_id' => (int) ($input['unit_id'] ?? 0),
            'min_stock' => $this->nullIfBlank($input['min_stock'] ?? null),
            'max_stock' => $this->nullIfBlank($input['max_stock'] ?? null),
            'note' => $this->nullIfBlank($input['note'] ?? null),
        ];
    }

    private function nullIfBlank($value)
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function messages(): array
    {
        return [
            'category_id.required' => 'Vui lòng chọn vật tư cần khai.',
            'category_id.exists' => 'Vật tư được chọn không tồn tại.',
            'category_id.unique' => 'Phòng ban đã khai vật tư này rồi, hãy sửa dòng đang có.',
            'unit_id.required' => 'Vui lòng chọn đơn vị tính của phòng cho vật tư này.',
            'unit_id.exists' => 'Đơn vị tính không hợp lệ.',
            'min_stock.numeric' => 'Ngưỡng tồn tối thiểu phải là số.',
            'min_stock.min' => 'Ngưỡng tồn tối thiểu không được âm.',
            'max_stock.numeric' => 'Ngưỡng tồn tối đa phải là số.',
            'max_stock.min' => 'Ngưỡng tồn tối đa không được âm.',
            'note.max' => 'Ghi chú tối đa 500 ký tự.',
        ] + DepartmentMaterial::locationMessages('vật tư') + MaterialClassification::departmentMessages();
    }

    /**
     * Quay lại trang Danh Mục Vật Tư và mở sẵn tab "Vật Tư Của Phòng".
     *
     * Trang có 2 tab nên phải nói rõ tab nào, nếu không người dùng bấm lưu ở tab 2 lại
     * thấy màn hình nhảy về tab 1.
     */
    private function backToTab()
    {
        return redirect()->back()->with('activeTab', 'department');
    }

    /** Khai báo riêng của trang in danh mục phòng - xem Concerns\DepartmentCategoryReport. */
    private function reportConfig(int $departmentId): array
    {
        $rows = DepartmentMaterial::rowsOfDepartment($departmentId);

        return [
            'module' => 'material',
            'noun' => 'vật tư',
            'rows' => $rows,
            'criteria' => ['dept' => $this->reportDepartmentCriterion($rows)]
                + $this->reportFormCriteria(MaterialClassification::departmentFormGroups())
                + $this->reportFormCriteria(MaterialClassification::formGroups()),
            'columns' => [
                'maker' => ['label' => 'Nhà sản xuất', 'width' => 24],
                'part' => ['label' => 'Part Number', 'width' => 27],
                'spec' => ['label' => 'Thông tin kỹ thuật', 'width' => 44],
                'class' => ['label' => 'Phân loại', 'width' => 25],
                'unit' => ['label' => 'Đơn vị', 'width' => 13, 'class' => 'mid'],
                'min' => ['label' => 'Tồn tối thiểu', 'width' => 14, 'class' => 'num'],
                'max' => ['label' => 'Tồn tối đa', 'width' => 14, 'class' => 'num'],
                'locations' => ['label' => 'Định khu', 'width' => 28],
            ],
            'row' => fn ($row) => [
                'name' => $row->material_name,
                'criteria' => ['dept' => array_filter([$row->classification_id])]
                    + $this->reportKeys(MaterialClassification::departmentFilterKeys($row).' '
                        .MaterialClassification::filterKeys($row->category_classification, $row->category_purchasing_department)),
                'cells' => [
                    'part' => $row->category_part_number,
                    'spec' => $row->category_technical_specification,
                    'class' => implode(', ', array_filter([
                        $row->classification_name,
                        ...array_column(MaterialClassification::departmentChips($row), 'short'),
                    ])),
                ],
            ],
        ];
    }

    private function departmentId(): int
    {
        return (int) (session('user')['selected_department_id'] ?? 0);
    }

    private function actor(): string
    {
        return \App\Support\Signer::actor();
    }
}
