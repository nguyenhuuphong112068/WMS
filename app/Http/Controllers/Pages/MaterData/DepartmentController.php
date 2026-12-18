<?php

namespace App\Http\Controllers\Pages\MaterData;

use App\Http\Controllers\Concerns\RequiresChangeReason;
use App\Http\Controllers\Controller;
use App\Support\DataMasterHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * DỮ LIỆU GỐC - PHÒNG BAN
 *
 * Bảng deparments (thiếu chữ t, sai chính tả từ đầu dự án) dùng cột isActive cho
 * trạng thái sử dụng, không có status_id như các bảng dữ liệu gốc dựng sau này.
 */
class DepartmentController extends Controller
{
    use RequiresChangeReason;

    private const TABLE = 'deparments';

    /** Các cột người dùng nhập - dùng chung cho ảnh chụp và mô tả thay đổi của lịch sử. */
    private const FIELDS = [
        'company_id' => 'Công ty',
        'shortName' => 'Tên viết tắt',
        'name' => 'Tên phòng ban',
        'is_general' => 'Phòng ban chung',
        'purchasing_key' => 'Bộ phận mua hàng',
        'is_vpp_store' => 'Giữ kho VPP',
        'is_label_print' => 'In nhãn',
    ];

    public function index()
    {
        $datas = DB::table(self::TABLE)
            ->leftJoin('companies', self::TABLE . '.company_id', '=', 'companies.id')
            ->select(
                self::TABLE . '.*',
                'companies.name as company_name',
                'companies.short_name as company_short'
            )
            ->orderBy('companies.name', 'asc')
            ->orderBy(self::TABLE . '.name', 'asc')
            ->get();

        session()->put(['title' => 'DỮ LIỆU GỐC - PHÒNG BAN']);

        return view('pages.materData.Department.list', [
            'datas' => $datas,
            // Mỗi phòng ban gắn vào một công ty; phạm vi Ngưỡng Tồn Trữ PL IV gói theo công ty
            'companies' => \App\Support\CompanyContext::options(),
            // Số lần thay đổi của từng dòng, hiện thành badge ở góc nút Sửa
            'historyCounts' => DataMasterHistory::counts(self::TABLE),
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'company_id' => 'required|integer|exists:companies,id',
            'shortName' => ['required', $this->uniqueInCompany('shortName', $request)],
            'name' => ['required', $this->uniqueInCompany('name', $request)],
            'purchasing_key' => ['nullable', Rule::in(array_keys(\App\Support\MaterialClassification::PURCHASING_DEPARTMENTS))],
        ], [
            'company_id.required' => 'Vui lòng chọn Công Ty',
            'company_id.exists' => 'Công Ty không hợp lệ.',
            'name.required' => 'Vui lòng nhập Tên Phòng Ban',
            'name.unique' => 'Tên Phòng Ban đã tồn tại trong công ty này.',
            'shortName.required' => 'Vui lòng nhập Tên Viết Tắt',
            'shortName.unique' => 'Tên Viết Tắt đã tồn tại trong công ty này.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator, 'createErrors')->withInput();
        }

        $id = DB::table(self::TABLE)->insertGetId($this->payload($request) + [
            'isActive' => 1,
            'prepareBy' => $this->actor(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DataMasterHistory::record(self::TABLE, $id, 'Thêm mới', 'Khai báo mới phòng ban: ' . $request->name . '.', self::FIELDS, $this->maps());

        // Phòng mới có ngay đủ danh mục VPP của phòng theo Danh Mục VPP Công Ty
        \App\Support\DepartmentVpp::syncRows(null, $this->actor());

        return redirect()->back()->with('success', 'Đã thêm thành công!');
    }

    public function update(Request $request)
    {
        $current = DB::table(self::TABLE)->where('id', $request->id)->first();

        if (! $current) {
            return redirect()->back()->with('error', 'Không tìm thấy phòng ban cần cập nhật!');
        }

        $validator = Validator::make($request->all(), [
            'company_id' => 'required|integer|exists:companies,id',
            'shortName' => ['required', $this->uniqueInCompany('shortName', $request, (int) $request->id)],
            'name' => ['required', $this->uniqueInCompany('name', $request, (int) $request->id)],
            'purchasing_key' => ['nullable', Rule::in(array_keys(\App\Support\MaterialClassification::PURCHASING_DEPARTMENTS))],
        ] + $this->changeReasonRules(), [
            'company_id.required' => 'Vui lòng chọn Công Ty',
            'company_id.exists' => 'Công Ty không hợp lệ.',
            'name.required' => 'Vui lòng nhập Tên Phòng Ban',
            'name.unique' => 'Tên Phòng Ban đã tồn tại trong công ty này.',
            'shortName.required' => 'Vui lòng nhập Tên Viết Tắt',
            'shortName.unique' => 'Tên Viết Tắt đã tồn tại trong công ty này.',
        ] + $this->changeReasonMessages());

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator, 'updateErrors')->withInput();
        }

        $payload = $this->payload($request);
        $note = DataMasterHistory::note(self::FIELDS, $current, $payload, $this->maps());

        if ($note === '') {
            return redirect()->back()->with('error', 'Chưa có thông tin nào thay đổi nên không lưu.')->withInput();
        }

        DB::table(self::TABLE)->where('id', $current->id)->update($payload + [
            'updated_at' => now(),
        ]);

        DataMasterHistory::record(self::TABLE, $current->id, 'Cập nhật', $note, self::FIELDS, $this->maps(), $this->changeReason($request));

        return redirect()->back()->with('success', 'Cập nhật thành công!');
    }

    public function deActive(Request $request)
    {
        $current = DB::table(self::TABLE)->where('id', $request->id)->first();

        if (! $current) {
            return redirect()->back()->with('error', 'Không tìm thấy phòng ban cần thay đổi trạng thái!');
        }

        if ($stop = $this->guardChangeReason($request)) {
            return $stop;
        }

        $newStatus = $current->isActive ? 0 : 1;

        DB::table(self::TABLE)->where('id', $current->id)->update([
            'isActive' => $newStatus,
            'updated_at' => now(),
        ]);

        DataMasterHistory::record(
            self::TABLE,
            $current->id,
            $newStatus == 1 ? 'Mở khoá' : 'Khoá',
            DataMasterHistory::statusNote($current->isActive, $newStatus),
            self::FIELDS,
            $this->maps(),
            $this->changeReason($request)
        );

        return redirect()->back()->with('success', 'Đã thay đổi trạng thái thành công!');
    }

    /** Trả về lịch sử thay đổi của một dòng cho modal xem lịch sử. */
    public function history(Request $request)
    {
        return response()->json([
            'rows' => DataMasterHistory::rows(self::TABLE, (int) $request->id),
        ]);
    }

    /**
     * Mã phòng / tên phòng chỉ cần duy nhất TRONG MỘT CÔNG TY.
     *
     * Hai công ty khác nhau được phép trùng mã (VD: công ty nào cũng có phòng "QA"), nên
     * khoá duy nhất là cặp (company_id, cột) - khớp unique index trên bảng deparments.
     */
    private function uniqueInCompany(string $column, Request $request, ?int $ignoreId = null): Unique
    {
        $rule = Rule::unique(self::TABLE, $column)->where('company_id', (int) $request->company_id);

        return $ignoreId ? $rule->ignore($ignoreId) : $rule;
    }

    private function actor(): string
    {
        return \App\Support\Signer::actor();
    }

    /** Bảng tra nhãn để lịch sử hiện tên công ty và Có/Không thay vì company_id, 0/1. */
    private function maps(): array
    {
        return [
            'company_id' => DB::table('companies')->pluck('name', 'id')->all(),
            'is_general' => [1 => 'Không', 0 => 'Có'],
            'purchasing_key' => \App\Support\MaterialClassification::PURCHASING_DEPARTMENTS,
            'is_vpp_store' => [0 => 'Không', 1 => 'Có'],
            'is_label_print' => [0 => 'Không', 1 => 'Có'],
        ];
    }

    private function payload(Request $request): array
    {
        return [
            'company_id' => (int) $request->company_id,
            'shortName' => trim((string) $request->shortName),
            'name' => trim((string) $request->name),
            // Checkbox trên form là "Phòng ban chung" (is_common) - ngược dấu với cột
            // is_general: tick vào nghĩa là KHÔNG tham gia nghiệp vụ nên is_general = 0.
            'is_general' => $request->has('is_common') ? 0 : 1,
            // Bộ phận mua hàng tiếp nhận dự trù / đề nghị VPP của mọi công ty - xem App\Support\MaterialPurchasing
            'purchasing_key' => $request->filled('purchasing_key') ? (string) $request->purchasing_key : null,
            // Phòng giữ kho VPP: chỉ phòng này Nhập VPP, lập mua hàng VPP, nhận đề nghị cấp phát VPP - App\Support\VppStore
            'is_vpp_store' => $request->has('is_vpp_store') ? 1 : 0,
            // Kho có máy in nhãn: in nhãn mọi module + quét mã khi cấp phát vật tư - App\Support\LabelPrint
            'is_label_print' => $request->has('is_label_print') ? 1 : 0,
        ];
    }
}
