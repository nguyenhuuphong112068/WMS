<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Support\CategoryLookup;
use App\Support\CheckStatus;
use App\Support\ChemicalClassification;
use App\Support\ChemicalCompatibility;
use App\Support\DepartmentChemical;
use App\Support\DepartmentMaterial;
use App\Support\DepartmentStandard;
use App\Support\DepartmentVpp;
use App\Support\MaterialClassification;
use App\Support\VppClassification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * PHIẾU THEO DÕI SỬ DỤNG CỦA MỘT MÃ XUẤT NHẬP / MÃ ỐNG CHUẨN
 *
 * Mở từ bất kỳ trang nào khi bấm vào mã (layout.lotLink tự biến mã thành liên kết), dạng
 * trang in A4 ngang (pages.lotReport.show, tiêu đề khai ở config/lot_report.php). Bốn loại hàng
 * chung một mẫu, thông tin và cột riêng theo nghiệp vụ từng loại (standardInfo..., COLUMNS),
 * cột Nhập / Xuất / Tồn luỹ kế.
 *
 * Bảng theo dõi: dòng đầu là phiếu NHẬP, các dòng sau là cân đối / sử dụng / huỷ / chuyển
 * phòng ban / trả về kho theo thứ tự thời gian.
 *
 * Mã xuất nhập là duy nhất trong từng bảng *_imports và phiếu xuất dùng lại đúng mã của
 * lô được xuất, nên chỉ cần tìm mã trong 4 bảng nhập là biết loại hàng.
 *
 * Số liệu tính đúng như màn Tồn của từng loại:
 *      Tổng nhập = *_imports.amount + SUM(*_balancings.balancing_amount)  (status_id = 1)
 *      Tổng xuất = SUM(*_exports.amount)  (status_id = 1; chất chuẩn không có cột status_id)
 *      Tồn       = Tổng nhập - Tổng xuất
 * Phiếu "Trả về kho" hoá chất ghi số lượng âm nên tự cộng lại tồn.
 */
class LotReportController extends Controller
{
    /** Thứ tự tìm mã: tiền tố C- / M- / P- trước, mã ống chuẩn sau cùng. */
    private const TABLES = [
        'chemical' => 'chemical_imports',
        'material' => 'material_imports',
        'vpp' => 'vpp_imports',
        'standard' => 'standard_imports',
    ];

    private const NA = 'NA';

    /**
     * Cột của bảng theo dõi: [khoá, tiếng Việt, tiếng Anh, bề rộng mm (null = phần còn lại), kiểu].
     * Giá trị riêng từng loại hàng đưa vào dòng qua $cells của row(). Kiểu 'num' in kèm đơn vị ở tiêu đề cột.
     */
    private const COLUMNS = [
        'standard' => [
            ['date', 'Ngày', 'Date', 19, 'center'],
            ['label', 'Hoạt động', 'Activity', 21, 'act'],
            ['in', 'Nhập', 'In', 18, 'num'],
            ['out', 'Xuất', 'Out', 18, 'num'],
            ['balance', 'Tồn', 'Balance', 18, 'num'],
            ['testing', 'Chỉ tiêu', 'Test', 32, ''],
            ['sample', 'Tên mẫu', 'Sample name', null, ''],
            ['sample_batch', 'Số lô mẫu', 'Sample batch No.', 26, ''],
            ['user', 'Người thực hiện', 'Performed by', 29, ''],
            ['remark', 'Ghi chú', 'Remark', 36, ''],
        ],
        'chemical' => [
            ['date', 'Ngày', 'Date', 19, 'center'],
            ['label', 'Hoạt động', 'Activity', 21, 'act'],
            ['in', 'Nhập', 'In', 18, 'num'],
            ['out', 'Xuất', 'Out', 18, 'num'],
            ['balance', 'Tồn', 'Balance', 18, 'num'],
            ['purpose', 'Mục đích sử dụng', 'Purpose', null, ''],
            ['test_report', 'Số phiếu KN, OOS, BCSL', 'Test report No.', 26, ''],
            ['user', 'Người thực hiện', 'Performed by', 29, ''],
            ['checker', 'Người kiểm tra', 'Checked by', 29, ''],
            ['remark', 'Ghi chú', 'Remark', 38, ''],
        ],
        'material' => [
            ['date', 'Ngày', 'Date', 19, 'center'],
            ['label', 'Hoạt động', 'Activity', 21, 'act'],
            ['in', 'Nhập', 'In', 16, 'num'],
            ['out', 'Xuất', 'Out', 16, 'num'],
            ['balance', 'Tồn', 'Balance', 16, 'num'],
            ['request', 'Số phiếu', 'Request No.', 28, ''],
            ['purpose', 'Mục đích / Đối tượng', 'Purpose / Used for', null, ''],
            ['requester', 'Người đề nghị', 'Requested by', 29, ''],
            ['user', 'Người thực hiện', 'Performed by', 29, ''],
            ['remark', 'Ghi chú', 'Remark', 34, ''],
        ],
        'vpp' => [
            ['date', 'Ngày', 'Date', 19, 'center'],
            ['label', 'Hoạt động', 'Activity', 21, 'act'],
            ['in', 'Nhập', 'In', 18, 'num'],
            ['out', 'Xuất', 'Out', 18, 'num'],
            ['balance', 'Tồn', 'Balance', 18, 'num'],
            ['request', 'Số phiếu', 'Request No.', 30, ''],
            ['purpose', 'Mục đích sử dụng', 'Purpose', null, ''],
            ['user', 'Người thực hiện', 'Performed by', 36, ''],
            ['remark', 'Ghi chú', 'Remark', 44, ''],
        ],
    ];

    public function show(string $code)
    {
        $code = trim($code);
        $kind = null;
        $import = null;

        foreach (self::TABLES as $key => $table) {
            $id = DB::table($table)->where('code', $code)->value('id');
            if ($id) {
                $kind = $key;
                $import = $this->{$key.'Import'}((int) $id);
                break;
            }
        }

        if (! $import) {
            return response()->view('pages.lotReport.notFound', ['code' => $code], 404);
        }

        $rows = array_merge(
            [$this->importRow($kind, $import)],
            $this->sortByTime(array_merge(
                $this->balancingRows($kind, $import),
                $this->{$kind.'Exports'}($import)
            ))
        );

        $totalIn = (float) $import->amount;
        $totalOut = 0.0;
        foreach ($rows as $index => $row) {
            if ($index === 0) {
                continue;
            }
            if ($row['metric'] === 'balanced') {
                $totalIn += $row['signed'];
            } else {
                $totalOut -= $row['signed'];
            }
        }

        $unit = (string) ($import->unit_short_name ?: $import->unit_name);
        $totals = [
            'in' => $this->number($totalIn),
            'out' => $this->number($totalOut),
            'stock' => $this->number($totalIn - $totalOut),
        ];

        $user = session('user') ?? [];

        return view('pages.lotReport.show', [
            'form' => config('lot_report.'.$kind),
            'import' => $import,
            'unit' => $unit,
            'codeLabel' => $kind === 'standard' ? ['Mã ống chuẩn', 'RS vial ID'] : ['Mã xuất nhập', 'Lot ID'],
            'info' => $this->{$kind.'Info'}($import, $unit),
            'pictograms' => $kind === 'chemical' ? ChemicalCompatibility::decode($import->safety_warning) : [],
            'columns' => self::COLUMNS[$kind],
            'rows' => $this->runningBalance($rows),
            'totals' => $totals,
            'printedBy' => $user['fullName'] ?? '',
            'printedAt' => now()->format('d/m/Y'),
        ]);
    }

    /**
     * Thêm cột Nhập / Xuất / Tồn luỹ kế. Cân đối nằm ở cột Nhập (giữ dấu),
     * Trả về kho nằm ở cột Xuất với dấu âm, nên cộng dọc từng cột ra đúng Tổng nhập / Tổng xuất.
     */
    private function runningBalance(array $rows): array
    {
        $balance = 0.0;

        foreach ($rows as &$row) {
            $balance += $row['signed'];
            $isOut = $row['metric'] === 'out';
            $row['in'] = $isOut ? '' : $row['amount'];
            $row['out'] = $isOut ? $this->number(-$row['signed']) : '';
            $row['balance'] = $this->number($balance);
        }

        return $rows;
    }

    /* ==================================================================
     | THÔNG TIN LÔ (đầu phiếu)
     * ================================================================== */

    private function standardImport(int $id)
    {
        return DepartmentStandard::joinUnitOn(
            DB::table('standard_imports')
                ->leftJoin('standard_categories', 'standard_imports.category_id', '=', 'standard_categories.id')
                ->leftJoin('standard_names', 'standard_categories.chem_names_id', '=', 'standard_names.id')
                ->leftJoin('manufacturers', 'standard_categories.manufacturers_id', '=', 'manufacturers.id')
                ->leftJoin('deparments', 'standard_imports.department_id', '=', 'deparments.id')
                ->leftJoin('standard_imports as source', 'standard_imports.source_import_id', '=', 'source.id')
                ->leftJoin('deparments as source_dept', 'source.department_id', '=', 'source_dept.id'),
            'standard_imports.department_id',
            'standard_imports.category_id'
        )
            // Điều kiện bảo quản của phòng, phòng chưa khai thì theo danh mục công ty
            ->leftJoin('storage_conditions as dept_storage', DepartmentStandard::UNIT_ALIAS.'.storage_condition_id', '=', 'dept_storage.id')
            ->leftJoin('storage_conditions', 'standard_categories.storage_condition_id', '=', 'storage_conditions.id')
            ->where('standard_imports.id', $id)
            ->select(
                'standard_imports.*',
                'standard_categories.code as category_code',
                'standard_categories.cas_no as category_cas_no',
                'standard_names.cas_no as name_cas_no',
                'standard_names.name as item_name',
                'dept_storage.name as department_storage',
                'storage_conditions.name as category_storage',
                'manufacturers.name as manufacturer_name',
                'deparments.name as department_name',
                'source.code as source_code',
                'source_dept.name as source_department',
                'units.short_name as unit_short_name',
                'units.name as unit_name'
            )
            ->first();
    }

    private function chemicalImport(int $id)
    {
        return DepartmentChemical::joinUnitOn(
            DB::table('chemical_imports')
                ->leftJoin('chemical_categories', 'chemical_imports.category_id', '=', 'chemical_categories.id')
                ->leftJoin('chem_names', 'chemical_categories.chem_names_id', '=', 'chem_names.id')
                ->leftJoin('manufacturers', 'chemical_categories.manufacturers_id', '=', 'manufacturers.id')
                ->leftJoin('suppliers', 'chemical_imports.supplier_id', '=', 'suppliers.id')
                ->leftJoin('deparments', 'chemical_imports.department_id', '=', 'deparments.id')
                ->leftJoin('chemical_exports as source', 'chemical_imports.source_export_id', '=', 'source.id')
                ->leftJoin('deparments as source_dept', 'source.department_id', '=', 'source_dept.id'),
            'chemical_imports.department_id',
            'chemical_imports.category_id'
        )
            // Điều kiện bảo quản của phòng, phòng chưa khai thì theo danh mục công ty
            ->leftJoin('storage_conditions as dept_storage', DepartmentChemical::UNIT_ALIAS.'.storage_condition_id', '=', 'dept_storage.id')
            ->leftJoin('storage_conditions', 'chemical_categories.storage_condition_id', '=', 'storage_conditions.id')
            ->where('chemical_imports.id', $id)
            ->select(
                'chemical_imports.*',
                'chemical_categories.code as category_code',
                'chemical_categories.chem_names_id',
                'chemical_categories.safety_warning',
                'chemical_categories.national_portal_manufacturer_code',
                'chem_names.name as item_name',
                'manufacturers.name as manufacturer_name',
                'suppliers.name as supplier_name',
                'dept_storage.name as department_storage',
                'storage_conditions.name as category_storage',
                'deparments.name as department_name',
                'source.code as source_code',
                'source_dept.name as source_department',
                'units.short_name as unit_short_name',
                'units.name as unit_name'
            )
            ->selectSub(DepartmentChemical::casNoSubquery('chemical_categories.chem_names_id'), 'cas_no')
            ->first();
    }

    private function materialImport(int $id)
    {
        return DepartmentMaterial::joinUnitOn(
            DB::table('material_imports')
                ->leftJoin('material_categories', 'material_imports.category_id', '=', 'material_categories.id')
                ->leftJoin('material_names', 'material_categories.material_names_id', '=', 'material_names.id')
                ->leftJoin('manufacturers', 'material_categories.manufacturers_id', '=', 'manufacturers.id')
                ->leftJoin('deparments', 'material_imports.department_id', '=', 'deparments.id')
                ->leftJoin('material_exports as source', 'material_imports.source_export_id', '=', 'source.id')
                ->leftJoin('deparments as source_dept', 'source.department_id', '=', 'source_dept.id'),
            'material_imports.department_id',
            'material_imports.category_id'
        )
            ->leftJoin('department_classification', DepartmentMaterial::UNIT_ALIAS.'.classification_id', '=', 'department_classification.id')
            ->where('material_imports.id', $id)
            ->select(
                'material_imports.*',
                'material_categories.code as category_code',
                'material_categories.part_number',
                'material_categories.technical_specification',
                'material_categories.classification',
                DepartmentMaterial::UNIT_ALIAS.'.price_level',
                'department_classification.name as department_group',
                'material_names.name as item_name',
                'manufacturers.name as manufacturer_name',
                'deparments.name as department_name',
                'source.code as source_code',
                'source_dept.name as source_department',
                'units.short_name as unit_short_name',
                'units.name as unit_name'
            )
            ->first();
    }

    private function vppImport(int $id)
    {
        return DepartmentVpp::joinUnitOn(
            DB::table('vpp_imports')
                ->leftJoin('vpp_categories', 'vpp_imports.category_id', '=', 'vpp_categories.id')
                ->leftJoin('vpp_names', 'vpp_categories.vpp_names_id', '=', 'vpp_names.id')
                ->leftJoin('deparments', 'vpp_imports.department_id', '=', 'deparments.id')
                ->leftJoin('vpp_exports as source', 'vpp_imports.source_export_id', '=', 'source.id')
                ->leftJoin('deparments as source_dept', 'source.department_id', '=', 'source_dept.id'),
            'vpp_imports.department_id',
            'vpp_imports.category_id'
        )
            ->where('vpp_imports.id', $id)
            ->select(
                'vpp_imports.*',
                'vpp_categories.code as category_code',
                'vpp_categories.classification',
                'vpp_names.name as item_name',
                'deparments.name as department_name',
                'source.code as source_code',
                'source_dept.name as source_department',
                'units.short_name as unit_short_name',
                'units.name as unit_name'
            )
            ->first();
    }

    /*
     | Hai khung thông tin [tiêu đề Việt, tiêu đề Anh, các dòng [nhãn Việt, nhãn Anh, giá trị]].
     | Khung trái là mặt hàng (danh mục), khung phải là lô nhập.
     */

    private function standardInfo($import, string $unit): array
    {
        $group = collect(config('standard.groups'))->firstWhere('code', $import->group_code);
        $packaging = DB::table('standard_exports')
            ->where('import_id', $import->id)
            ->whereNotNull('specification')
            ->where('specification', '<>', '')
            ->orderBy('id')
            ->value('specification');

        return [
            ['Thông tin chất chuẩn', 'Standard information', [
                ['Mã danh mục', 'Catalog No.', $import->category_code],
                ['Số CAS', 'CAS No.', $import->category_cas_no ?: $import->name_cas_no],
                ['Loại chuẩn', 'Type of standard', $group ? $group['short'].' - '.$group['name'] : $import->group_code],
                ['Nguồn gốc', 'Origin', $import->manufacturer_name],
                ['Hàm lượng', 'Content/Potency', $import->potency],
                ['Nước/Mất KL do sấy', 'Water/LOD', $import->moisture],
                ['Điều kiện bảo quản', 'Storage condition', $import->department_storage ?: $import->category_storage],
                ['Bộ phận', 'Department', $import->department_name],
            ]],
            ['Thông tin lô nhập', 'Receipt information', [
                ['Số lô', 'Batch No.', $import->batch_no],
                ['Số phiếu KN', 'Certificate No.', $import->coa_no],
                ['Qui cách', 'Packaging', $packaging ?: trim($this->number($import->amount).' '.$unit)],
                ['Ngày nhập', 'Received date', $this->date($import->imported_date)],
                ['Hạn sử dụng', 'Expiry date', $this->standardExpiry($import)],
                ['Hạn dùng nội bộ', 'Internal expiry date', $this->date($import->internal_expired_date)],
                ['Vị trí lưu trữ', 'Storage location', $this->location($import->location_id)],
                ['Kiểm tra nhập kho', 'Receiving check', $this->checkResult($import)],
            ]],
        ];
    }

    /** Chuẩn chưa có hạn cố định thì ghi "Check online"; hạn retest ghi kèm loại hạn. */
    private function standardExpiry($import): string
    {
        if (! $import->expired_date) {
            return in_array($import->expiry_type, ['check online', 'undetermined', 'unlimited'], true)
                ? 'Chưa xác định (Check online)' : self::NA;
        }

        return $this->date($import->expired_date).($import->expiry_type === 'retest' ? ' (Retest)' : '');
    }

    private function chemicalInfo($import, string $unit): array
    {
        $warnings = array_map(
            fn ($code) => ChemicalCompatibility::labels()[$code] ?? $code,
            ChemicalCompatibility::decode($import->safety_warning)
        );
        $groups = $import->chem_names_id
            ? ChemicalClassification::groupsForChemName((int) $import->chem_names_id)
            : [];

        return [
            ['Thông tin hoá chất', 'Chemical information', [
                ['Mã danh mục', 'Catalog No.', $import->category_code],
                ['Số CAS', 'CAS No.', $import->cas_no],
                ['Nhà sản xuất', 'Manufacturer', $import->manufacturer_name],
                ['Code NSX', 'Manufacturer code', $import->manufacturer_code ?: $import->national_portal_manufacturer_code],
                ['Điều kiện bảo quản', 'Storage condition', $import->department_storage ?: $import->category_storage],
                ['Cảnh báo an toàn', 'Hazard warning', implode(', ', $warnings)],
                ['Phân loại NĐ 24/2026', 'Class', implode(', ', array_map([ChemicalClassification::class, 'shortLabel'], $groups))],
                ['Bộ phận', 'Department', $import->department_name],
            ]],
            ['Thông tin lô nhập', 'Receipt information', [
                ['Số lô', 'Batch No.', $import->batch_no],
                ['Nhà cung cấp', 'Supplier', $import->supplier_name],
                $this->invoiceLine($import),
                ['Ngày nhập', 'Received date', $this->date($import->imported_date)],
                ['Hạn sử dụng', 'Expiry date', $this->date($import->expired_date)],
                ['Hạn dùng nội bộ', 'Internal expiry date', $this->date($import->internal_expired_date)],
                ['Vị trí lưu trữ', 'Storage location', $this->location($import->location_id)],
                ['Kiểm tra nhập kho', 'Receiving check', $this->checkResult($import)],
            ]],
        ];
    }

    private function materialInfo($import, string $unit): array
    {
        return [
            ['Thông tin vật tư', 'Material information', [
                ['Mã danh mục', 'Catalog No.', $import->category_code],
                ['Part Number', 'P/N', $import->part_number],
                ['Thông số kỹ thuật', 'Specification', $import->technical_specification],
                ['Nhà sản xuất', 'Manufacturer', $import->manufacturer_name],
                ['Phân loại', 'Classification', $this->materialClassification($import)],
                ['Nhóm của phòng', 'Department group', $import->department_group],
                ['Bộ phận', 'Department', $import->department_name],
            ]],
            ['Thông tin lô nhập', 'Receipt information', [
                ['Số lô', 'Batch No.', $import->batch_no],
                $this->invoiceLine($import),
                ['Ngày nhập', 'Received date', $this->date($import->imported_date)],
                ['Hạn sử dụng', 'Expiry date', $this->date($import->expired_date)],
                ['Mục đích nhập', 'Purpose of receipt', $import->purpose],
                ['Vị trí lưu trữ', 'Storage location', $this->location($import->location_id)],
                ['Kiểm tra nhập kho', 'Receiving check', $this->checkResult($import)],
            ]],
        ];
    }

    private function vppInfo($import, string $unit): array
    {
        return [
            ['Thông tin văn phòng phẩm', 'Stationery information', [
                ['Mã danh mục', 'Catalog No.', $import->category_code],
                ['Nhóm mua hàng', 'Purchasing group', implode(', ', array_map(
                    fn ($key) => VppClassification::CRITERIA[VppClassification::GROUP_KEY]['options'][$key],
                    array_values(VppClassification::decode($import->classification))
                ))],
                ['Đơn vị tính', 'Unit', $import->unit_name ?: $unit],
                ['Mục đích nhập', 'Purpose of receipt', $import->purpose],
                ['Bộ phận', 'Department', $import->department_name],
            ]],
            ['Thông tin lô nhập', 'Receipt information', [
                $this->invoiceLine($import),
                ['Ngày nhập', 'Received date', $this->date($import->imported_date)],
                ['Số lô / Hạn sử dụng', 'Batch No. / Expiry', implode(' - ', array_filter([
                    $import->batch_no,
                    $import->expired_date ? $this->date($import->expired_date) : null,
                ]))],
                ['Vị trí lưu trữ', 'Storage location', $this->location($import->location_id)],
                ['Kiểm tra nhập kho', 'Receiving check', $this->checkResult($import)],
            ]],
        ];
    }

    /** Giá trị + mức quan trọng, kèm các tính chất cần lưu ý; lựa chọn "Không" thì bỏ qua cho gọn. */
    private function materialClassification($import): string
    {
        $labels = MaterialClassification::SHORT_LABELS;
        $values = MaterialClassification::departmentValues($import) + MaterialClassification::decode($import->classification);
        $parts = [];

        foreach ($values as $key => $value) {
            if ($value !== 'no') {
                $parts[] = $labels[$key][$value] ?? $value;
            }
        }

        return implode(', ', $parts);
    }

    private function invoiceLine($import): array
    {
        return ['Số / Ngày hoá đơn', 'Invoice No. / Date', implode(' - ', array_filter([
            $import->invoice_number,
            $import->invoice_date ? $this->date($import->invoice_date) : null,
        ]))];
    }

    /** Định khu của lô, cùng cách viết với ô chọn vị trí; lô chưa gắn vị trí thì ghi rõ. */
    private function location($locationId): string
    {
        $row = $locationId ? DB::table('locations')
            ->leftJoin('warehouses', 'locations.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('shelves', 'locations.shelf_id', '=', 'shelves.id')
            ->leftJoin('columns', 'locations.column_id', '=', 'columns.id')
            ->leftJoin('tiers', 'locations.tier_id', '=', 'tiers.id')
            ->where('locations.id', $locationId)
            ->first([
                'locations.code', 'warehouses.name as warehouse_name', 'shelves.name as shelf_name',
                'columns.name as column_name', 'tiers.name as tier_name',
            ]) : null;

        return ($row ? CategoryLookup::locationLabel($row) : null) ?? 'Chưa định khu';
    }

    private function checkResult($import): string
    {
        $result = (int) $import->is_checked ? $import->check_result : CheckStatus::PENDING;

        return implode(' - ', array_filter([
            CheckStatus::label($result),
            $import->checked_at && (int) $import->is_checked ? $this->date($import->checked_at) : null,
        ]));
    }

    /* ==================================================================
     | BẢNG THEO DÕI
     * ================================================================== */

    /** Dòng đầu bảng: phiếu nhập của lô. */
    private function importRow(string $kind, $import): array
    {
        $remark = [];
        if ($import->source_code) {
            $remark[] = 'Nhận từ '.($import->source_department ?: 'phòng khác').' ('.$import->source_code.')';
        }
        if ($import->note) {
            $remark[] = $import->note;
        }
        if ((int) $import->status_id !== 1) {
            $remark[] = 'Phiếu nhập đã khoá';
        } elseif (! (int) $import->is_checked) {
            $remark[] = 'Chưa kiểm tra nhập kho';
        } elseif ($import->check_result === CheckStatus::FAILED) {
            $remark[] = 'Kiểm tra không đạt';
        }

        return $this->row(
            'in',
            (string) $import->imported_date,
            'Nhập',
            (float) $import->amount,
            $this->person($import->imported_by ?: $import->created_by),
            implode('; ', $remark),
            [
                'purpose' => $import->purpose ?? null,
                'checker' => (int) $import->is_checked ? $this->person($import->checked_by) : null,
            ]
        );
    }

    private function balancingRows(string $kind, $import): array
    {
        return DB::table($kind.'_balancings')
            ->where('import_id', $import->id)
            ->where('status_id', 1)
            ->get(['balancing_amount', 'balancing_at', 'balancing_by'])
            ->map(fn ($row) => $this->row(
                'balanced',
                (string) $row->balancing_at,
                'Cân đối',
                (float) $row->balancing_amount,
                $this->person($row->balancing_by),
                $kind === 'standard' ? 'Cân đối số lượng nhập' : null,
                ['purpose' => 'Cân đối số lượng nhập']
            ))
            ->all();
    }

    /** Chất chuẩn: Chỉ tiêu / Tên mẫu / Số lô mẫu như phiếu giấy. */
    private function standardExports($import): array
    {
        return DB::table('standard_exports')
            ->leftJoin('deparments', 'standard_exports.to_department_id', '=', 'deparments.id')
            ->where('standard_exports.import_id', $import->id)
            ->get([
                'standard_exports.type', 'standard_exports.amount', 'standard_exports.created_at',
                'standard_exports.created_by', 'standard_exports.testing', 'standard_exports.product_name',
                'standard_exports.batch_no', 'standard_exports.reason', 'deparments.name as to_department',
            ])
            ->map(fn ($row) => $this->row(
                'out',
                (string) $row->created_at,
                $this->exportLabel($row->type),
                -abs((float) $row->amount),
                $this->person($row->created_by),
                $row->type === 'transfer_out' ? $this->transferTo($row->to_department) : $row->reason,
                [
                    'testing' => $row->testing,
                    'sample' => $row->product_name,
                    'sample_batch' => $row->batch_no,
                ]
            ))
            ->all();
    }

    private function chemicalExports($import): array
    {
        return DB::table('chemical_exports')
            ->leftJoin('deparments', 'chemical_exports.to_department_id', '=', 'deparments.id')
            ->where('chemical_exports.import_id', $import->id)
            ->where('chemical_exports.status_id', 1)
            ->get([
                'chemical_exports.type', 'chemical_exports.amount', 'chemical_exports.exported_date',
                'chemical_exports.created_at', 'chemical_exports.exported_by', 'chemical_exports.created_by',
                'chemical_exports.purpose', 'chemical_exports.test_report_no', 'chemical_exports.checked_by',
                'deparments.name as to_department',
            ])
            ->map(function ($row) {
                // Ngày sử dụng là ngày phiếu, giờ lấy theo lúc ghi để các phiếu cùng ngày đúng thứ tự
                $time = $row->created_at ? Carbon::parse($row->created_at)->format('H:i:s') : '00:00:00';

                return $this->row(
                    'out',
                    $row->exported_date.' '.$time,
                    $this->exportLabel($row->type),
                    -(float) $row->amount,
                    $this->person($row->exported_by ?: $row->created_by),
                    null,
                    [
                        'purpose' => $row->type === 'transfer_out' ? $this->transferTo($row->to_department) : $row->purpose,
                        'test_report' => $row->test_report_no,
                        'checker' => $this->person($row->checked_by),
                    ]
                );
            })
            ->all();
    }

    private function materialExports($import): array
    {
        return $this->requestExports('material', $import);
    }

    private function vppExports($import): array
    {
        return $this->requestExports('vpp', $import);
    }

    /**
     * Vật tư và VPP cùng cấu trúc phiếu xuất: xuất theo đề nghị cấp phát, xuất liên phòng ban
     * theo phiếu chuyển, hoặc VPP ghi sổ trực tiếp (có mục đích riêng, không có phiếu).
     */
    private function requestExports(string $kind, $import): array
    {
        $exports = $kind.'_exports';
        $columns = [
            $exports.'.type', $exports.'.amount', $exports.'.created_at', $exports.'.created_by',
            $exports.'.used_by', $exports.'.reason', $exports.'.product_name', $exports.'.checked_by',
            'request_lists.code as request_code', 'request_lists.created_by as request_by',
            'request_items.purpose as request_purpose',
            'transfers.code as transfer_code', 'transfers.created_by as transfer_by',
            'consumption_objects.code as object_code', 'consumption_objects.name as object_name',
            'deparments.name as to_department',
        ];
        if ($kind === 'vpp') {
            $columns[] = $exports.'.purpose';
        }

        return DB::table($exports)
            ->leftJoin($kind.'_request_items as request_items', $exports.'.request_item_id', '=', 'request_items.id')
            ->leftJoin($kind.'_request_lists as request_lists', 'request_items.request_list_id', '=', 'request_lists.id')
            ->leftJoin('consumption_objects', 'request_items.consumption_object_id', '=', 'consumption_objects.id')
            ->leftJoin($kind.'_transfer_items as transfer_items', $exports.'.transfer_item_id', '=', 'transfer_items.id')
            ->leftJoin($kind.'_transfer_requests as transfers', 'transfer_items.transfer_request_id', '=', 'transfers.id')
            ->leftJoin('deparments', $exports.'.to_department_id', '=', 'deparments.id')
            ->where($exports.'.import_id', $import->id)
            ->where($exports.'.status_id', 1)
            ->get($columns)
            ->map(function ($row) {
                $purpose = match ($row->type) {
                    'cancel' => $row->reason,
                    'transfer_out' => $this->transferTo($row->to_department),
                    default => implode("\n", array_filter([
                        ($row->purpose ?? null) ?: ($row->request_purpose ?: $row->reason),
                        $row->object_code || $row->object_name
                            ? 'Đối tượng: '.implode(' - ', array_filter([$row->object_code, $row->object_name])) : null,
                        $row->product_name ? 'Thiết bị liên quan: '.$row->product_name : null,
                    ])),
                };

                return $this->row(
                    'out',
                    (string) $row->created_at,
                    $this->exportLabel($row->type),
                    -(float) $row->amount,
                    $this->person($row->used_by ?: $row->created_by),
                    $row->checked_by ? 'Người kiểm tra: '.$this->person($row->checked_by) : null,
                    [
                        'request' => $row->request_code ?: $row->transfer_code,
                        'requester' => $this->person($row->request_by ?: $row->transfer_by),
                        'purpose' => $purpose,
                    ]
                );
            })
            ->all();
    }

    private function transferTo(?string $department): string
    {
        return 'Chuyển đến '.($department ?: 'phòng khác');
    }

    private function exportLabel(?string $type): string
    {
        return match ($type) {
            'cancel' => 'Huỷ',
            'transfer_out' => 'Chuyển PB',
            'return' => 'Trả về kho',
            default => 'Xuất',
        };
    }

    /**
     * Một dòng bảng theo dõi. signed > 0 là cộng tồn, < 0 là trừ tồn; cột Số lượng in trị
     * tuyệt đối (dòng Cân đối giữ dấu để thấy điều chỉnh tăng / giảm).
     *
     * $cells là giá trị các cột riêng của từng loại hàng (COLUMNS).
     */
    private function row(string $metric, string $at, string $label, float $signed, ?string $user, ?string $remark, array $cells = []): array
    {
        $at = trim($at);

        return [
            'metric' => $metric,
            'sort' => $at !== '' ? Carbon::parse($at)->format('Y-m-d H:i:s') : '',
            'date' => $this->date($at),
            'label' => $label,
            'signed' => $signed,
            'amount' => ($metric === 'balanced' && $signed > 0 ? '+' : '')
                .$this->number($metric === 'balanced' ? $signed : abs($signed)),
            'user' => $this->text($user),
            'remark' => $this->text($remark),
        ] + array_map(fn ($value) => $this->text($value), $cells);
    }

    private function sortByTime(array $rows): array
    {
        usort($rows, fn ($a, $b) => strcmp($a['sort'], $b['sort']));

        return $rows;
    }

    /** "Nguyễn Văn A (12345)" -> "Nguyễn Văn A": bỏ mã nhân viên kèm trong ngoặc. */
    private function person(?string $name): ?string
    {
        return $name ? trim(preg_replace('/\s*\([^)]*\)\s*$/u', '', $name)) : null;
    }

    private function text($value): string
    {
        $value = trim((string) $value);

        return $value === '' ? self::NA : $value;
    }

    private function date($value): string
    {
        $value = trim((string) $value);

        return $value === '' ? self::NA : Carbon::parse($value)->format('d/m/Y');
    }

    private function number($value): string
    {
        $value = round((float) $value, 4);
        if (abs($value) < 0.00005) {
            return '0';
        }
        $text = rtrim(rtrim(number_format($value, 4, ',', '.'), '0'), ',');

        return $text;
    }
}
