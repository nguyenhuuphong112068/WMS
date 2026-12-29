<?php

namespace App\Http\Controllers\Concerns;

use App\Support\CategoryLookup;
use App\Support\Signer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * BÁO CÁO NHẬP XUẤT TỒN - nút "Báo cáo nhập xuất tồn" trên thanh Kỳ Báo Cáo của 4 màn hình Tồn.
 *
 * Một bảng duy nhất, cùng thông tin với tab tồn theo mặt hàng (Theo hoá chất, Theo vật tư...), riêng
 * cột Mã xuất nhập liệt kê từng mã kèm định khu thay cho số lượng mã. Trên bảng là tổng số mặt hàng
 * còn tồn cuối kỳ: vật tư, VPP, chất chuẩn đếm theo mã danh mục, hoá chất đếm theo tên.
 *
 * Controller dùng trait phải có sẵn departmentId(), period(), stockByCode() (số đầu kỳ / phát sinh /
 * cuối kỳ lấy đúng phép tính của bảng tồn) và khai reportConfig():
 *
 *      module      : chemical | material | standard | vpp (quyền inventory_<module>_view)
 *      noun        : tên loại hàng trên tiêu đề ("hoá chất"...)
 *      name        : cột tên mặt hàng trong dòng của stockByCode()
 *      sub         : fn ($row) => dòng phụ dưới tên (NSX, thông số...), không có thì bỏ
 *      count_by    : 'name' = đếm số mặt hàng còn tồn theo tên; mặc định theo mã danh mục
 *      labels      : nhãn các cột khác mặc định
 *
 * KHO: mặc định là toàn bộ kho của phòng ban đang chọn; lọc kho và ghi định khu theo VỊ TRÍ HIỆN TẠI của lô
 * (phát sinh không lưu vị trí tại thời điểm đó).
 */
trait ImportExportStockReport
{
    public function report(Request $request)
    {
        $config = $this->reportConfig();
        $module = $config['module'];

        abort_unless(user_can("inventory_{$module}_view"), 403);

        $departmentId = $this->departmentId();
        $period = $this->period($request);

        // Lấy cả lô bảng tồn đang ẩn (nhập / tồn đầu kỳ rồi cân đối hết trong kỳ) để đầu kỳ + phát sinh = cuối kỳ
        $rows = $this->stockByCode($departmentId, $period['from'], $period['to'], false);

        // Ô Hoá chất VS nằm chung form với kỳ báo cáo nên đi theo sang đây
        $vs = $module === 'chemical' && in_array($request->query('vs'), ['yes', 'no'], true) ? $request->query('vs') : 'all';
        if ($vs !== 'all') {
            $rows = $rows->filter(fn ($row) => (bool) $row->is_microbiological_chemicals === ($vs === 'yes'))->values();
        }

        $warehouses = $this->reportWarehouses($departmentId, $rows);
        $warehouse = (string) $request->query('warehouse', '');
        if (! array_key_exists($warehouse, $warehouses)) {
            $warehouse = '';
        }
        if ($warehouse !== '') {
            $rows = $rows->filter(fn ($row) => ($row->warehouse_id ? (string) $row->warehouse_id : 'none') === $warehouse)->values();
        }

        $items = $this->reportItems($rows, $config);
        $countBy = $config['count_by'] ?? 'code';

        return view('pages.inventory.shared.report', [
            'title' => 'Báo cáo nhập xuất tồn '.$config['noun'],
            'noun' => $config['noun'],
            'module' => $module,
            'labels' => ($config['labels'] ?? []) + [
                'codes' => 'Mã xuất nhập',
                'imported' => 'Nhập trong kỳ',
                'balanced' => 'Cân đối trong kỳ',
                'used' => 'Sử dụng trong kỳ',
                'transferred' => 'Chuyển phòng ban',
                'cancelled' => 'Huỷ trong kỳ',
            ],
            'period' => $period,
            'presets' => \App\Support\StatisticPeriod::presets(),
            'vs' => $vs,
            'warehouses' => $warehouses,
            'warehouse' => $warehouse,
            'items' => $items,
            'countBy' => $countBy,
            'inStockCount' => $this->reportInStock($items, $countBy),
            'departmentName' => DB::table('deparments')->where('id', $departmentId)->value('name'),
            'printedBy' => Signer::actor(),
            'printedAt' => Carbon::now()->format('d/m/Y H:i'),
        ]);
    }

    /** Cộng dồn các mã xuất nhập về từng mặt hàng; bỏ mã không có tồn lẫn phát sinh trong kỳ. */
    private function reportItems($rows, array $config): array
    {
        // Cột của stockByCode() => cột báo cáo; chỉ chất chuẩn tách riêng phần chuyển phòng ban
        $columns = [
            'opening' => 'opening',
            'imported' => 'period_imported',
            'balanced' => 'period_balanced',
            'used' => 'period_used',
            'transferred' => 'period_transferred',
            'cancelled' => 'period_cancelled',
            'closing' => 'closing',
        ];

        return $rows
            ->filter(fn ($row) => collect($columns)->contains(fn ($column) => abs((float) ($row->{$column} ?? 0)) > self::EPSILON))
            ->groupBy('category_id')
            ->map(function ($lots, $categoryId) use ($config, $columns) {
                $first = $lots->first();
                $inStock = $lots->filter(fn ($lot) => $lot->closing > self::EPSILON);

                return [
                    'category_id' => (int) $categoryId,
                    'code' => $first->category_code,
                    'name' => $first->{$config['name']} ?: '—',
                    'sub' => isset($config['sub']) ? $config['sub']($first) : null,
                    'unit' => ($first->unit_short_name ?: $first->unit_name) ?: '—',
                    // Hạn gần nhất đứng đầu; mã đã hết hàng cuối kỳ in mờ
                    'lots' => $lots
                        ->sortBy(fn ($lot) => ($lot->expired_date ?: '9999-12-31').$lot->code)
                        ->map(fn ($lot) => [
                            'code' => $lot->code,
                            'in_stock' => $lot->closing > self::EPSILON,
                            'location' => $lot->location_code ?: null,
                            'location_title' => CategoryLookup::locationLabel($lot, 'location_code'),
                        ])
                        ->values()
                        ->all(),
                    'nearest_expiry' => $inStock->whereNotNull('expired_date')->min('expired_date'),
                ] + collect($columns)
                    ->map(fn ($column) => round((float) $lots->sum(fn ($lot) => $lot->{$column} ?? 0), 4))
                    ->all();
            })
            ->sortBy(fn ($item) => mb_strtolower($item['name']))
            ->values()
            ->all();
    }

    /**
     * Số mặt hàng còn tồn cuối kỳ. Theo tên: nhiều mã danh mục cùng một tên chỉ tính một lần,
     * không phân biệt hoa thường và khoảng trắng thừa.
     */
    private function reportInStock(array $items, string $countBy): int
    {
        return collect($items)
            ->filter(fn ($item) => $item['closing'] > self::EPSILON)
            ->map(fn ($item) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $item[$countBy]))))
            ->unique()
            ->count();
    }

    /** [id => tên] các kho để lọc: kho của phòng + kho đang có hàng của phòng + "Chưa xếp vị trí". */
    private function reportWarehouses(int $departmentId, $rows): array
    {
        $options = DB::table('warehouses')
            ->where('department_id', $departmentId)
            ->where('status_id', 1)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(fn ($name, $id) => [(string) $id => $name])
            ->all();

        foreach ($rows as $row) {
            $key = $row->warehouse_id ? (string) $row->warehouse_id : 'none';
            $options[$key] ??= $row->warehouse_id ? $row->warehouse_name : 'Chưa xếp vị trí';
        }

        return $options;
    }
}
