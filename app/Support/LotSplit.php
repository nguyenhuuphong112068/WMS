<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * TÁCH LÔ THEO VỊ TRÍ lúc Xác nhận kiểm tra ĐẠT - dùng chung cho Nhập VPP (16/12/2026), Nhập Hoá Chất và
 * Nhập Vật Tư (28/12/2026).
 *
 * Một lô cất ở nhiều chỗ thì modal gửi nhiều dòng splits[i][location_id] + splits[i][amount]:
 *  - Dòng 0 là MÃ GỐC, giữ phần còn lại = số lượng lô - tổng các dòng sau. Server tự tính, không đọc số
 *    của dòng 0.
 *  - Mỗi dòng sau sinh MỘT MÃ XUẤT NHẬP MỚI chép đủ thông tin lô + kết quả kiểm tra + file đính kèm, chỉ
 *    khác số lượng và vị trí (createLots()).
 *
 * Mỗi mã vẫn đúng một vị trí nên Tồn / Sử dụng / Cách ly / Kiểm kê giữ nguyên cách tính theo lô.
 * Giao diện: resources/views/pages/import/shared/lotSplit.blade.php.
 */
class LotSplit
{
    /** Số vị trí tối đa của một lần tách (kể cả mã gốc). */
    public const MAX = 20;

    /** Sai số khi so số lượng (cột decimal 15,4). */
    private const EPSILON = 0.00005;

    /**
     * Đánh lại chỉ số dòng từ 0 (lỗi báo theo splits.<i>) và bỏ số lượng của dòng 0. Form chỉ gửi một
     * location_id thì coi như một dòng, mã gốc giữ nguyên số lượng.
     */
    public static function normalize(Request $request): void
    {
        if (! $request->has('splits') && $request->filled('location_id')) {
            $request->merge(['splits' => [['location_id' => $request->location_id]]]);
        }

        if (is_array($request->input('splits'))) {
            $rows = array_values(array_filter($request->input('splits'), 'is_array'));
            if ($rows) {
                $rows[0]['amount'] = null;
            }
            $request->merge(['splits' => $rows]);
        }
    }

    public static function rules(int $departmentId): array
    {
        return [
            'splits' => ['required', 'array', 'max:'.self::MAX],
            'splits.*.location_id' => ['required', 'integer', LocationShare::rule($departmentId)],
            'splits.*.amount' => ['nullable', 'numeric', 'gt:0', 'max:999999999'],
        ];
    }

    public static function messages(): array
    {
        return [
            'splits.required' => 'Vui lòng định khu vị trí lưu trữ thật trước khi xác nhận kiểm tra Đạt.',
            'splits.array' => 'Vị trí lưu trữ không hợp lệ.',
            'splits.max' => 'Một lô chỉ tách được tối đa '.self::MAX.' vị trí.',
            'splits.*.location_id.required' => 'Vui lòng chọn vị trí lưu trữ thật.',
            'splits.*.location_id.integer' => 'Vị trí lưu trữ không hợp lệ.',
            'splits.*.location_id.exists' => 'Vị trí lưu trữ không hợp lệ: phải thuộc phòng ban đang chọn.',
            'splits.*.amount.numeric' => 'Số lượng phải là số.',
            'splits.*.amount.gt' => 'Số lượng phải lớn hơn 0.',
            'splits.*.amount.max' => 'Số lượng quá lớn.',
        ];
    }

    /**
     * Kiểm tra số lượng khi tách: mỗi dòng sau dòng 0 bắt buộc có số lượng, mỗi vị trí chọn một lần, và
     * tổng các dòng sau phải NHỎ HƠN số lượng lô (mã gốc ở dòng 0 phải còn giữ lại hàng).
     */
    public static function checkAmounts($validator, Request $request, float $lotAmount): void
    {
        $validator->after(function ($validator) use ($request, $lotAmount) {
            $splits = array_values(array_filter((array) $request->input('splits', []), 'is_array'));
            $seen = [];
            $moved = 0.0;

            foreach ($splits as $i => $split) {
                $locationId = (int) ($split['location_id'] ?? 0);

                if ($locationId && isset($seen[$locationId])) {
                    $validator->errors()->add('splits.'.$i.'.location_id', 'Vị trí này đã chọn ở dòng trên - mỗi vị trí chỉ chọn một lần.');
                }
                $seen[$locationId] = true;

                if ($i === 0) {
                    continue;
                }

                $amount = trim((string) ($split['amount'] ?? ''));
                if ($amount === '') {
                    $validator->errors()->add('splits.'.$i.'.amount', 'Vui lòng nhập số lượng để ở vị trí này.');

                    continue;
                }

                if (is_numeric($amount)) {
                    $moved += round((float) $amount, 4);

                    // Cột decimal(15,4): số nhỏ hơn 0.0001 làm tròn thành 0, không tạo mã rỗng
                    if ((float) $amount > 0 && round((float) $amount, 4) <= 0) {
                        $validator->errors()->add('splits.'.$i.'.amount', 'Số lượng tối thiểu là 0.0001.');
                    }
                }
            }

            if (count($splits) > 1 && $lotAmount - $moved <= self::EPSILON) {
                $validator->errors()->add(
                    'splits.0.amount',
                    'Tổng số lượng tách sang vị trí khác ('.self::number($moved).') phải nhỏ hơn số lượng lô ('
                    .self::number($lotAmount).') - mã gốc phải còn giữ lại hàng.'
                );
            }
        });
    }

    /**
     * Các vị trí cất lô đã qua validate: [['location_id', 'amount', 'label' => "30 ml tại 01.2.3"], ...].
     * Dòng 0 (mã gốc) giữ phần còn lại.
     */
    public static function resolve(Request $request, float $lotAmount, string $unit): array
    {
        $out = [];

        foreach (array_values(array_filter((array) $request->input('splits', []), 'is_array')) as $i => $split) {
            $out[] = [
                'location_id' => (int) $split['location_id'],
                'amount' => $i === 0 ? 0.0 : round((float) $split['amount'], 4),
            ];
        }

        $out[0]['amount'] = round($lotAmount - array_sum(array_column(array_slice($out, 1), 'amount')), 4);

        $codes = DB::table('locations')->whereIn('id', array_column($out, 'location_id'))->pluck('code', 'id');

        return array_map(fn ($split) => $split + [
            'label' => self::number($split['amount']).($unit !== '' ? ' '.$unit : '').' tại '.($codes[$split['location_id']] ?? '—'),
        ], $out);
    }

    /**
     * Sinh mã mới cho các dòng sau dòng 0. Gọi TRONG transaction, SAU khi đã cập nhật mã gốc (mã mới chép
     * nguyên dòng mã gốc đã kiểm tra).
     *
     * @param  string  $table  bảng lô (<loại>_imports)
     * @param  string  $attachmentTable  bảng file đính kèm của lô
     * @param  string  $foreignKey  cột khoá ngoại trỏ về lô ở bảng đính kèm
     * @param  callable  $nextCode  fn (): string - sinh mã xuất nhập kế tiếp
     * @param  callable  $created  fn (int $id, string $code, string $note) - ghi lịch sử + Audit Trail
     * @return array [['id', 'code', 'label'], ...]
     */
    public static function createLots(string $table, string $attachmentTable, string $foreignKey, int $originId, array $splits, string $actor, callable $nextCode, callable $created): array
    {
        if (count($splits) <= 1) {
            return [];
        }

        $base = (array) DB::table($table)->where('id', $originId)->first();
        unset($base['id']);

        $attachments = DB::table($attachmentTable)->where($foreignKey, $originId)->orderBy('id')->get();
        $lots = [];

        foreach (array_slice($splits, 1) as $split) {
            $code = $nextCode();

            $newId = DB::table($table)->insertGetId(array_merge($base, [
                'code' => $code,
                'amount' => $split['amount'],
                'location_id' => $split['location_id'],
                'created_by' => $actor,
                'created_at' => now(),
                'updated_by' => null,
                'updated_at' => now(),
            ]));

            // File đính kèm dùng chung với mã gốc như khi nhập nhiều lô một lần (store)
            foreach ($attachments as $file) {
                $copy = (array) $file;
                unset($copy['id']);
                DB::table($attachmentTable)->insert(array_merge($copy, [
                    $foreignKey => $newId,
                    'created_by' => $actor,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }

            $created($newId, $code, 'Tách từ mã xuất nhập '.$base['code'].' khi kiểm tra ĐẠT: '.$split['label'].'.');

            $lots[] = ['id' => $newId, 'code' => $code, 'label' => $split['label']];
        }

        return $lots;
    }

    /** Đoạn thêm vào lịch sử mã gốc: "Tách lô theo vị trí: mã gốc giữ ...; mã mới ...". Rỗng khi không tách. */
    public static function historyNote(array $splits, array $lots): string
    {
        return $lots
            ? ' Tách lô theo vị trí: mã gốc giữ '.$splits[0]['label'].'; '
                .implode('; ', array_map(fn ($lot) => 'mã mới '.$lot['code'].' '.$lot['label'], $lots)).'.'
            : '';
    }

    /** Đoạn thêm vào thông báo sau khi lưu. Rỗng khi không tách. Chỉ nhắc in nhãn với phòng bật "In nhãn". */
    public static function flashNote(string $originCode, array $splits, array $lots): string
    {
        return $lots
            ? ' Đã tách theo vị trí: '.$originCode.' giữ '.$splits[0]['label'].'; '
                .implode('; ', array_map(fn ($lot) => $lot['code'].' '.$lot['label'], $lots)).'.'
                .(LabelPrint::enabled() ? ' Hãy in nhãn cho các mã mới ở Sổ nhập.' : '')
            : '';
    }

    /** Bỏ số 0 thừa ở phần thập phân: 12.5000 -> 12.5 */
    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.') ?: '0';
    }
}
