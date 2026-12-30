<?php

namespace App\Http\Controllers\Pages\Category;

use App\Http\Controllers\Concerns\DepartmentCategoryReport;
use App\Http\Controllers\Concerns\RequiresChangeReason;
use App\Http\Controllers\Concerns\StoresBatchItems;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Pages\AuditTrail\AuditTrialController;
use App\Support\AccessLegacyCode;
use App\Support\CategoryLookup;
use App\Support\CategoryUnitConversion;
use App\Support\DepartmentStandard;
use App\Support\StandardCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * DANH MỤC - CHẤT CHUẨN, TAB "CHẤT CHUẨN CỦA PHÒNG"
 *
 * Tab này nằm chung trang với tab "Danh Mục Chất Chuẩn Công Ty"
 * (StandardCategoryController::index). Controller này chỉ nhận các thao tác
 * thêm / sửa / khoá rồi quay lại đúng tab đó.
 *
 * Danh mục chất chuẩn (standard_categories) dùng chung toàn công ty vì nó mô tả BẢN
 * CHẤT của chất chuẩn. Màn hình này khai phần CÁCH DÙNG của riêng phòng ban đang chọn:
 * đơn vị tính, hạn dùng nội bộ sau khi mở ống, ngưỡng tồn tối thiểu, vị trí lưu trữ quy
 * hoạch. Điều kiện bảo quản luôn theo Danh Mục Chất Chuẩn của công ty, phòng không khai riêng.
 *
 * Để trống một ô nghĩa là "theo mặc định của danh mục" - xem App\Support\DepartmentStandard.
 *
 * Riêng ĐƠN VỊ TÍNH thì bắt buộc: danh mục chung không còn cột đơn vị, mọi màn hình
 * Nhập / Xuất / Tồn của phòng đều đọc đơn vị từ dòng khai ở đây.
 *
 * Mỗi dòng ở đây cũng chính là lời khai "phòng tôi có dùng chất chuẩn này", dùng cho
 * cột "Phòng Ban Đang Dùng" ở tab Danh Mục Chất Chuẩn Công Ty.
 *
 * Modal Thêm mới là BẢNG NHIỀU DÒNG (items[i][...], mỗi dòng một chất chuẩn): một lần khai được
 * nhiều chất chuẩn. Modal Cập nhật vẫn sửa từng dòng.
 *
 * Không xoá cứng: khoá (status_id = 0) để giữ lại vết đã từng khai.
 */
class DepartmentStandardController extends Controller
{
    use DepartmentCategoryReport;
    use RequiresChangeReason;
    use StoresBatchItems;

    private const TABLE = 'standard_department_categories';

    private const LABEL = 'chất chuẩn của phòng';

    /**
     * Khai nhiều chất chuẩn một lần từ bảng items[i][...] của modal Thêm mới. Một dòng lỗi thì không
     * lưu dòng nào, lỗi báo theo "Dòng N".
     */
    public function store(Request $request)
    {
        $departmentId = $this->departmentId();

        $items = $this->batchItems($request, fn ($item) => blank($item['category_id'] ?? null));

        $rules = $this->batchRules($this->rules($departmentId));
        // Một chất chuẩn chỉ một dòng trong cùng lần khai
        $rules['items.*.category_id'][] = 'distinct';

        $validator = Validator::make(['items' => $items], $rules, $this->batchMessages($this->messages(), 'Vui lòng chọn ít nhất một chất chuẩn cần khai.') + [
            'items.*.category_id.distinct' => 'Chất chuẩn bị chọn trùng ở nhiều dòng.',
        ]);

        foreach ($items as $index => $item) {
            $prefix = 'items.'.$index.'.';
            $this->checkConversions($validator, $item, (int) $item['category_id'], $departmentId, $prefix);
            $this->checkStockRange($validator, $item, $prefix);
        }

        if ($validator->fails()) {
            // Gửi lại đúng các dòng đã kiểm tra để số "Dòng N" khớp với bảng
            return $this->backToTab()->withErrors($validator, 'dsCreateErrors')->withInput(['items' => $items]);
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

                $this->saveConversions($item, (int) $item['category_id'], $departmentId);

                AuditTrialController::log(
                    'Thêm mới',
                    self::TABLE,
                    $id,
                    'NA',
                    'Khai chất chuẩn cho phòng ban, category_id: '.$item['category_id']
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
            return $this->backToTab()->with('error', 'Chất chuẩn của phòng đã bị khoá, không thể chỉnh sửa!');
        }

        // Không cho đổi chất chuẩn của một dòng đã khai: đó là khoá của dòng.
        // Khai nhầm thì khoá dòng cũ rồi khai dòng mới, để giữ vết.
        $validator = Validator::make(
            $request->all(),
            $this->rules($departmentId, true) + $this->changeReasonRules(),
            $this->messages() + $this->changeReasonMessages()
        );

        $this->checkConversions($validator, $request->all(), (int) $current->category_id, $departmentId);

        $this->checkStockRange($validator, $request->all());

        if ($validator->fails()) {
            return $this->backToTab()->withErrors($validator, 'dsUpdateErrors')->withInput();
        }

        DB::table(self::TABLE)->where('id', $current->id)->update($this->payload($request->all()) + [
            'updated_by' => $this->actor(),
            'updated_at' => now(),
        ]);

        $this->saveConversions($request->all(), (int) $current->category_id, $departmentId);

        $units = DB::table('units')->pluck('name', 'id');

        AuditTrialController::log(
            'Cập nhật',
            self::TABLE,
            $current->id,
            'đơn vị: '.($units[$current->unit_id] ?? 'chưa khai')
                .' | hạn: '.($current->shelf_life_months ?? 'mặc định')
                .' | ngưỡng: '.($current->min_stock ?? 'mặc định')
                .' | ngưỡng tối đa: '.($current->max_stock ?? 'chưa khai'),
            'đơn vị: '.($units[(int) $request->unit_id] ?? 'chưa khai')
                .' | hạn: '.($request->shelf_life_months ?: 'mặc định')
                .' | ngưỡng: '.($request->min_stock ?: 'mặc định')
                .' | ngưỡng tối đa: '.($request->max_stock ?: 'chưa khai')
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

    private function rules(int $departmentId, bool $isUpdate = false): array
    {
        $rules = [
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'shelf_life_months' => ['nullable', 'integer', 'min:1', 'max:1200'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'max_stock' => ['nullable', 'numeric', 'min:0'],
            // Định khu phải là ô phòng đang chọn được cất hàng: ô của phòng (chưa giao đi) hoặc ô phòng khác giao cho (LocationShare)
            'default_location_id' => [
                'nullable',
                Rule::exists('locations', 'id')
                    ->where(fn ($q) => \App\Support\LocationShare::scope($q, $departmentId, ''))
                    ->where('status_id', 1),
            ],
            'note' => ['nullable', 'max:500'],
        ];

        if ($isUpdate) {
            $rules['id'] = ['required', 'exists:'.self::TABLE.',id'];

            return $rules;
        }

        $rules['category_id'] = [
            'required',
            'exists:standard_categories,id',
            // Mỗi phòng chỉ khai một dòng cho một chất chuẩn, khớp ràng buộc unique ở DB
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
     * Cùng một mã mà mỗi phòng một đơn vị thì lúc chuyển kho hệ thống phải biết đổi qua
     * lại; thiếu hệ số là số lượng nhận về sẽ sai đơn vị.
     */
    private function checkConversions($validator, array $input, int $categoryId, int $departmentId, string $prefix = ''): void
    {
        $validator->after(function ($validator) use ($input, $categoryId, $departmentId, $prefix) {
            $missing = CategoryUnitConversion::missingFor(
                CategoryUnitConversion::TYPE_STANDARD,
                $categoryId,
                $departmentId,
                (int) ($input['unit_id'] ?? 0),
                (array) ($input['conversions'] ?? [])
            );

            foreach ($missing as $unit) {
                $validator->errors()->add(
                    $prefix.'conversions.'.$unit->unit_id,
                    'Vui lòng khai hệ số quy đổi sang '.($unit->unit_short_name ?: $unit->unit_name)
                    .' - đơn vị phòng '.($unit->department_short ?: $unit->department_name).' đang dùng cho chất chuẩn này.'
                );
            }
        });
    }

    private function saveConversions(array $input, int $categoryId, int $departmentId): void
    {
        CategoryUnitConversion::saveDeclarations(
            CategoryUnitConversion::TYPE_STANDARD,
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
            'unit_id' => (int) ($input['unit_id'] ?? 0),
            'shelf_life_months' => $this->nullIfBlank($input['shelf_life_months'] ?? null),
            'min_stock' => $this->nullIfBlank($input['min_stock'] ?? null),
            'max_stock' => $this->nullIfBlank($input['max_stock'] ?? null),
            // Điều kiện bảo quản luôn theo Danh Mục Chất Chuẩn của công ty: phòng không khai
            // riêng nữa, luôn ghi null để xoá mọi giá trị cũ đã từng khai.
            'storage_condition_id' => null,
            'default_location_id' => ! empty($input['default_location_id']) ? (int) $input['default_location_id'] : null,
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
            'category_id.required' => 'Vui lòng chọn chất chuẩn cần khai.',
            'category_id.exists' => 'Chất chuẩn được chọn không tồn tại.',
            'category_id.unique' => 'Phòng ban đã khai chất chuẩn này rồi, hãy sửa dòng đang có.',
            'unit_id.required' => 'Vui lòng chọn đơn vị tính của phòng cho chất chuẩn này.',
            'unit_id.exists' => 'Đơn vị tính không hợp lệ.',
            'shelf_life_months.integer' => 'Hạn dùng nội bộ phải là số tháng nguyên.',
            'shelf_life_months.min' => 'Hạn dùng nội bộ tối thiểu 1 tháng.',
            'shelf_life_months.max' => 'Hạn dùng nội bộ tối đa 1200 tháng (100 năm).',
            'min_stock.numeric' => 'Ngưỡng tồn tối thiểu phải là số.',
            'min_stock.min' => 'Ngưỡng tồn tối thiểu không được âm.',
            'max_stock.numeric' => 'Ngưỡng tồn tối đa phải là số.',
            'max_stock.min' => 'Ngưỡng tồn tối đa không được âm.',
            'default_location_id.exists' => 'Định khu không thuộc phòng ban đang chọn.',
            'note.max' => 'Ghi chú tối đa 500 ký tự.',
        ];
    }

    /**
     * Quay lại trang Danh Mục Chất Chuẩn và mở sẵn tab "Chất Chuẩn Của Phòng".
     *
     * Trang có 2 tab nên phải nói rõ tab nào, nếu không người dùng bấm lưu ở tab 2
     * lại thấy màn hình nhảy về tab 1.
     */
    private function backToTab()
    {
        return redirect()->back()->with('activeTab', 'department');
    }

    /** Khai báo riêng của trang in danh mục phòng - xem Concerns\DepartmentCategoryReport. */
    private function reportConfig(int $departmentId): array
    {
        // Chất chuẩn mỗi dòng một định khu: đưa về cùng dạng danh sách với các loại hàng khác
        $rows = DepartmentStandard::rowsOfDepartment($departmentId)->each(function ($row) {
            $row->locations = $row->location_code
                ? [(object) ['code' => $row->location_code, 'label' => CategoryLookup::locationLabel($row, 'location_code')]]
                : [];
        });
        $accessCodes = AccessLegacyCode::byStandardCategory();

        return [
            'module' => 'standard',
            'noun' => 'chất chuẩn',
            'rows' => $rows,
            'criteria' => [
                'type' => [
                    'label' => 'Phân nhóm chuẩn',
                    'options' => array_map(fn ($group) => $group['short'].' - '.$group['name'], config('standard.groups'))
                        + ['none' => 'Chưa phân nhóm'],
                ],
                'storage' => $this->reportStorageCriterion($rows->pluck('storage_condition_name')),
            ],
            'columns' => [
                'maker' => ['label' => 'Nguồn gốc / NSX', 'width' => 32],
                'cas' => ['label' => 'Số CAS', 'width' => 24],
                'unit' => ['label' => 'Đơn vị', 'width' => 13, 'class' => 'mid'],
                'class' => ['label' => 'Phân nhóm chuẩn', 'width' => 24],
                'shelf' => ['label' => 'Hạn dùng nội bộ (tháng)', 'width' => 17, 'class' => 'mid'],
                'min' => ['label' => 'Tồn tối thiểu', 'width' => 14, 'class' => 'num'],
                'max' => ['label' => 'Tồn tối đa', 'width' => 14, 'class' => 'num'],
                'locations' => ['label' => 'Định khu', 'width' => 28],
                'storage' => ['label' => 'Điều kiện bảo quản', 'width' => 32],
            ],
            'row' => function ($row) use ($accessCodes) {
                $groups = StandardCode::decodeGroups($row->groups);

                return [
                    'name' => $row->standard_name,
                    'criteria' => ['type' => $groups, 'storage' => array_filter([$row->storage_condition_name])],
                    'cells' => [
                        'cas' => $row->cas_no,
                        'class' => implode(', ', array_map(fn ($key) => config('standard.groups')[$key]['short'], $groups)),
                        'shelf' => ($row->shelf_life_months ?? $row->category_shelf_life_months) ?: '',
                        'storage' => $row->storage_condition_name,
                    ],
                    // Nhãn "CAS:" và mã cũ có trên bảng nhưng không in ra báo cáo, chỉ để ô Tìm kiếm dò ra cùng số dòng
                    'search' => [$row->cas_no ? 'CAS:' : '', $accessCodes[$row->category_id] ?? []],
                ];
            },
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
