<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Support\LabelPrinter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

/**
 * In nhãn qua mạng - gọi từ thanh công cụ trang in nhãn (pages.import.shared.labelToolbar).
 * Audit log in nhãn do trang ghi qua labelPrinted() của từng màn hình TRƯỚC khi gọi print().
 */
class LabelPrinterController extends Controller
{
    /** Bằng LABEL_MAX_COPIES của các màn hình in nhãn. */
    private const MAX_COPIES = 100;

    public function status(string $key)
    {
        return $this->run($key, fn (array $printer) => LabelPrinter::assertReady($printer));
    }

    public function print(Request $request, string $key)
    {
        $validator = Validator::make($request->all(), [
            'copies' => ['required', 'integer', 'min:1', 'max:'.self::MAX_COPIES],
            'bytes_per_row' => ['required', 'integer', 'min:1'],
            'height' => ['required', 'integer', 'min:1'],
            'media_width' => ['required', 'integer', 'min:1'],
            'media_height' => ['required', 'integer', 'min:1'],
            'offset_y' => ['nullable', 'integer', 'min:0'],
            'hex' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json(['ok' => false, 'message' => 'Dữ liệu in nhãn không hợp lệ.'], 422);
        }

        $data = $validator->validated();

        return $this->run($key, fn (array $printer) => LabelPrinter::printImage($key, $printer, $data, (int) $data['copies']));
    }

    private function run(string $key, callable $job)
    {
        $printers = LabelPrinter::forDepartment((int) (session('user')['selected_department_id'] ?? 0));

        if (! isset($printers[$key])) {
            return response()->json(['ok' => false, 'message' => 'Máy in không có trong danh sách của phòng ban.'], 404);
        }

        try {
            $job($printers[$key]);
        } catch (RuntimeException $e) {
            Log::warning('In nhãn qua mạng: '.$key.' - '.$e->getMessage());

            return response()->json(['ok' => false, 'message' => $e->getMessage()], 503);
        }

        return response()->json(['ok' => true]);
    }
}
