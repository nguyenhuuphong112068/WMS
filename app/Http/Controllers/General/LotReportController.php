<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Support\DepartmentChemical;
use App\Support\DepartmentMaterial;
use App\Support\DepartmentStandard;
use App\Support\DepartmentVpp;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * PHIẾU THEO DÕI SỬ DỤNG CỦA MỘT MÃ XUẤT NHẬP / MÃ ỐNG CHUẨN
 *
 * Mở từ bất kỳ trang nào khi bấm vào mã (layout.lotLink tự biến mã thành liên kết), dạng
 * trang in A4 ngang giống phiếu giấy "Phiếu sử dụng chất chuẩn" (QC/F/051):
 *
 *   - Đầu phiếu   : logo Stella, số SOP / số biểu mẫu, tiêu đề (config/lot_report.php).
 *   - Thông tin   : tên, số lô, hạn dùng... của lô + Tổng nhập / Tổng xuất / Tồn.
 *   - Bảng theo dõi: dòng đầu là phiếu NHẬP, các dòng sau là cân đối / sử dụng / huỷ /
 *                    chuyển phòng ban / trả về kho theo thứ tự thời gian.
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
            'kind' => $kind,
            'form' => config('lot_report.'.$kind),
            'import' => $import,
            'unit' => $unit,
            'info' => $this->{$kind.'Info'}($import, $totals, $unit),
            'rows' => $rows,
            'printedBy' => $user['fullName'] ?? '',
            'printedAt' => now()->format('d/m/Y'),
        ]);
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
            ->where('standard_imports.id', $id)
            ->select(
                'standard_imports.*',
                'standard_categories.code as category_code',
                'standard_names.name as item_name',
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
            ->where('chemical_imports.id', $id)
            ->select(
                'chemical_imports.*',
                'chemical_categories.code as category_code',
                'chem_names.name as item_name',
                'manufacturers.name as manufacturer_name',
                'suppliers.name as supplier_name',
                'deparments.name as department_name',
                'source.code as source_code',
                'source_dept.name as source_department',
                'units.short_name as unit_short_name',
                'units.name as unit_name'
            )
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
            ->where('material_imports.id', $id)
            ->select(
                'material_imports.*',
                'material_categories.code as category_code',
                'material_categories.part_number',
                'material_categories.technical_specification',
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
                ->leftJoin('manufacturers', 'vpp_categories.manufacturers_id', '=', 'manufacturers.id')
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
                'vpp_names.name as item_name',
                'manufacturers.name as manufacturer_name',
                'deparments.name as department_name',
                'source.code as source_code',
                'source_dept.name as source_department',
                'units.short_name as unit_short_name',
                'units.name as unit_name'
            )
            ->first();
    }

    /**
     * Hai cột thông tin đầu phiếu: mỗi dòng [nhãn tiếng Việt, nhãn tiếng Anh, giá trị].
     * Chất chuẩn giữ đúng các ô của phiếu giấy QC/F/051.
     */
    private function standardInfo($import, array $totals, string $unit): array
    {
        $group = collect(config('standard.groups'))->firstWhere('code', $import->group_code);
        $packaging = DB::table('standard_exports')
            ->where('import_id', $import->id)
            ->whereNotNull('specification')
            ->where('specification', '<>', '')
            ->orderBy('id')
            ->value('specification');

        return [
            'left' => [
                ['Tên', 'Name', $import->item_name],
                ['Loại chuẩn', 'Type of Standard', $group['short'] ?? $import->group_code],
                ['Số lô', 'Batch', $import->batch_no],
                ['Hàm lượng', 'Content/Potency', $import->potency],
                ['Nước/Mất khối lượng do sấy', 'Water/LOD', $import->moisture],
                ['Qui cách', 'Packaging', $packaging ?: trim($this->number($import->amount).' '.$unit)],
            ],
            'right' => [
                ['Mã ống chuẩn', 'RS vial ID', $import->code],
                ['Số phiếu KN', 'Certificate No.', $import->coa_no],
                ['Hạn sử dụng', 'Expiry Date', $this->date($import->expired_date)],
                ['Tổng lượng nhập', 'Total of Imported', $this->qty($totals['in'], $unit)],
                ['Tổng lượng xuất', 'Total of exported', $this->qty($totals['out'], $unit)],
                ['Tồn', 'Inventory', $this->qty($totals['stock'], $unit)],
            ],
        ];
    }

    private function chemicalInfo($import, array $totals, string $unit): array
    {
        return [
            'left' => [
                ['Tên', 'Name', $import->item_name],
                ['Mã danh mục', 'Catalog No.', $import->category_code],
                ['Nhà sản xuất', 'Manufacturer', $import->manufacturer_name],
                ['Nhà cung cấp', 'Supplier', $import->supplier_name],
                ['Số lô', 'Batch', $import->batch_no],
                ['Bộ phận', 'Department', $import->department_name],
            ],
            'right' => $this->commonRight($import, $totals, $unit),
        ];
    }

    private function materialInfo($import, array $totals, string $unit): array
    {
        return [
            'left' => [
                ['Tên', 'Name', $import->item_name],
                ['Mã danh mục', 'Catalog No.', $import->category_code],
                ['Nhà sản xuất', 'Manufacturer', $import->manufacturer_name],
                ['Part Number', 'P/N', $import->part_number],
                ['Thông số kỹ thuật', 'Specification', $import->technical_specification],
                ['Bộ phận', 'Department', $import->department_name],
            ],
            'right' => $this->commonRight($import, $totals, $unit),
        ];
    }

    private function vppInfo($import, array $totals, string $unit): array
    {
        return [
            'left' => [
                ['Tên', 'Name', $import->item_name],
                ['Mã danh mục', 'Catalog No.', $import->category_code],
                ['Nhà sản xuất', 'Manufacturer', $import->manufacturer_name],
                ['Số lô', 'Batch', $import->batch_no],
                ['Số hoá đơn', 'Invoice No.', $import->invoice_number],
                ['Bộ phận', 'Department', $import->department_name],
            ],
            'right' => $this->commonRight($import, $totals, $unit),
        ];
    }

    private function commonRight($import, array $totals, string $unit): array
    {
        return [
            ['Mã xuất nhập', 'Lot ID', $import->code],
            ['Ngày nhập', 'Received Date', $this->date($import->imported_date)],
            ['Hạn sử dụng', 'Expiry Date', $this->date($import->expired_date)],
            ['Tổng lượng nhập', 'Total of Imported', $this->qty($totals['in'], $unit)],
            ['Tổng lượng xuất', 'Total of exported', $this->qty($totals['out'], $unit)],
            ['Tồn', 'Inventory', $this->qty($totals['stock'], $unit)],
        ];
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
        } elseif ($import->check_result === \App\Support\CheckStatus::FAILED) {
            $remark[] = 'Kiểm tra không đạt';
        }

        $purpose = match ($kind) {
            'standard' => $this->standardPurpose(null, null, null),
            'chemical' => [['Mục đích', 'Purpose', null], ['Hoá đơn', 'Invoice No.', $import->invoice_number]],
            'material' => [['Mục đích', 'Purpose', $import->purpose], ['Hoá đơn', 'Invoice No.', $import->invoice_number]],
            'vpp' => [['Mục đích', 'Purpose', $import->purpose], ['Hoá đơn', 'Invoice No.', $import->invoice_number]],
        };

        return $this->row(
            'in',
            (string) $import->imported_date,
            'Nhập',
            (float) $import->amount,
            $purpose,
            $this->person($import->imported_by ?: $import->created_by),
            implode('; ', $remark)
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
                [['Mục đích', 'Purpose', 'Cân đối số lượng nhập']],
                $this->person($row->balancing_by),
                null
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
                match ($row->type) {
                    'cancel' => [['Lý do', 'Reason', $row->reason]],
                    'transfer_out' => [['Phòng nhận', 'To department', $row->to_department]],
                    default => $this->standardPurpose($row->testing, $row->product_name, $row->batch_no),
                },
                $this->person($row->created_by),
                $row->type === 'export' ? $row->reason : null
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
                    $row->type === 'transfer_out'
                        ? [['Phòng nhận', 'To department', $row->to_department]]
                        : [['Mục đích', 'Purpose', $row->purpose], ['Số phiếu KN', 'Test report No.', $row->test_report_no]],
                    $this->person($row->exported_by ?: $row->created_by),
                    $row->checked_by ? 'Người kiểm tra: '.$row->checked_by : null
                );
            })
            ->all();
    }

    private function materialExports($import): array
    {
        return $this->requestExports('material', $import, true);
    }

    private function vppExports($import): array
    {
        return $this->requestExports('vpp', $import, false);
    }

    /** Vật tư và VPP cùng cấu trúc phiếu xuất (đề nghị cấp phát + người sử dụng). */
    private function requestExports(string $kind, $import, bool $withProduct): array
    {
        $exports = $kind.'_exports';
        $columns = [
            $exports.'.type', $exports.'.amount', $exports.'.created_at', $exports.'.created_by',
            $exports.'.used_by', $exports.'.reason', $exports.'.product_name', $exports.'.checked_by',
            'request_lists.code as request_code', 'request_items.purpose as request_purpose',
            'deparments.name as to_department',
        ];
        if ($kind === 'vpp') {
            $columns[] = $exports.'.purpose';
        }

        return DB::table($exports)
            ->leftJoin($kind.'_request_items as request_items', $exports.'.request_item_id', '=', 'request_items.id')
            ->leftJoin($kind.'_request_lists as request_lists', 'request_items.request_list_id', '=', 'request_lists.id')
            ->leftJoin('deparments', $exports.'.to_department_id', '=', 'deparments.id')
            ->where($exports.'.import_id', $import->id)
            ->where($exports.'.status_id', 1)
            ->get($columns)
            ->map(function ($row) use ($withProduct) {
                $purpose = match ($row->type) {
                    'cancel' => [['Lý do', 'Reason', $row->reason]],
                    'transfer_out' => [['Phòng nhận', 'To department', $row->to_department]],
                    default => array_values(array_filter([
                        ['Mục đích', 'Purpose', ($row->purpose ?? null) ?: ($row->request_purpose ?: $row->reason)],
                        $withProduct ? ['Sản phẩm', 'Product', $row->product_name] : null,
                        ['Phiếu đề nghị', 'Request No.', $row->request_code],
                    ])),
                };

                return $this->row(
                    'out',
                    (string) $row->created_at,
                    $this->exportLabel($row->type),
                    -(float) $row->amount,
                    $purpose,
                    $this->person($row->used_by ?: $row->created_by),
                    $row->checked_by ? 'Người kiểm tra: '.$row->checked_by : null
                );
            })
            ->all();
    }

    private function standardPurpose(?string $testing, ?string $sample, ?string $batch): array
    {
        return [
            ['Chỉ tiêu', 'Test', $testing],
            ['Tên mẫu', 'Sample Name', $sample],
            ['Số lô', 'Sample Batch No.', $batch],
        ];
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
     */
    private function row(string $metric, string $at, string $label, float $signed, array $purpose, ?string $user, ?string $remark): array
    {
        $at = trim($at);

        return [
            'metric' => $metric,
            'sort' => $at !== '' ? Carbon::parse($at)->format('Y-m-d H:i:s') : '',
            'date' => $this->date($at),
            'label' => $label,
            'signed' => $signed,
            'tone' => $metric === 'balanced' ? 'balanced' : ($signed < 0 ? 'out' : 'in'),
            'amount' => ($metric === 'balanced' && $signed > 0 ? '+' : '')
                .$this->number($metric === 'balanced' ? $signed : abs($signed)),
            'purpose' => array_map(fn ($pair) => [$pair[0], $pair[1], $this->text($pair[2])], $purpose),
            'user' => $this->text($user),
            'remark' => $this->text($remark),
        ];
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

    private function qty(string $number, string $unit): string
    {
        return trim($number.' '.$unit);
    }
}
