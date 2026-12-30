<?php

namespace App\Http\Controllers\Concerns;

use App\Support\PageTabs;
use App\Support\Signer;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * BÁO CÁO DANH MỤC CỦA PHÒNG (Vật Tư / Hoá Chất / Chất Chuẩn / VPP) - trang in A4 ngang, mở ở tab mới
 * từ nút "Xem / In danh mục" (category/shared/departmentReportButton).
 *
 * Nhận đúng các ô lọc đang chọn trên bảng và chia nhóm được theo từng tiêu chí phân loại (?group=).
 *
 * Controller dùng trait khai reportConfig():
 *   module    : khoá trang trong PageTabs (category_<module>), quyền xem = quyền xem tab "của phòng"
 *   noun      : tên loại hàng in trên báo cáo
 *   rows      : dòng khai của phòng (rowsOfDepartment)
 *   criteria  : [khoá => ['label', 'options' => [giá trị => tên]]] - để lọc và chia nhóm. Giá trị 'none'
 *               nhận các dòng không thuộc lựa chọn nào
 *   columns   : [khoá => ['label', 'width' => mm, 'class']] sau cột Tên; cột không dòng nào có dữ liệu tự ẩn
 *   row       : fn ($row) => mảng code, name, sub (dòng nhỏ dưới tên), note, active, maker, unit, locations,
 *               criteria [khoá => [giá trị, ...]], cells [khoá cột => chữ | [chữ, ...]], search (chữ dò thêm)
 *
 * Ô Tìm kiếm phải dò đúng phần chữ hiện trên bảng để báo cáo ra cùng số dòng với bảng: thêm cột cho bảng
 * thì thêm vào cells / search.
 */
trait DepartmentCategoryReport
{
    abstract private function reportConfig(int $departmentId): array;

    public function report(Request $request)
    {
        $departmentId = (int) (session('user')['selected_department_id'] ?? 0);
        $config = $this->reportConfig($departmentId);

        abort_unless(PageTabs::can('category_'.$config['module'], 'department'), 403);

        $criteria = $config['criteria'];
        $rows = $config['rows']->map(fn ($row) => $this->reportRow($row, $config['row']));
        $makers = $rows->pluck('maker')->filter()->unique()->sort()->values()->all();
        $filters = $this->reportFilters($request, $criteria, $makers);

        $rows = $rows->filter(fn ($row) => $this->matchesReport($row, $filters))->sortBy('code')->values();

        $group = $request->query('group');
        $group = is_string($group) && isset($criteria[$group]) ? $group : '';
        $groups = $this->reportGroups($rows, $group, $criteria, $filters);

        return view('pages.category.shared.departmentReport', [
            'noun' => $config['noun'],
            'criteria' => $criteria,
            'makers' => $makers,
            'filters' => $filters,
            'conditions' => $this->reportConditions($filters, $criteria),
            'group' => $group,
            'groups' => $groups,
            // Mặt hàng thuộc nhiều nhóm được liệt kê ở từng nhóm nên tổng các nhóm lớn hơn tổng số
            'repeated' => collect($groups)->sum(fn ($item) => $item['rows']->count()) > $rows->count(),
            'columns' => array_filter(
                $config['columns'],
                fn ($key) => $rows->contains(fn ($row) => filled($row['cells'][$key] ?? null)),
                ARRAY_FILTER_USE_KEY
            ),
            'total' => $rows->count(),
            'departmentName' => DB::table('deparments')->where('id', $departmentId)->value('name'),
            'printedBy' => Signer::actor(),
            'printedAt' => now()->format('d/m/Y H:i'),
        ]);
    }

    /** Chuẩn hoá một dòng: ghép phần chung (NSX, đơn vị, ngưỡng tồn, định khu) với phần controller khai. */
    private function reportRow($row, callable $describe): array
    {
        $item = $describe($row) + [
            'maker' => ($row->manufacturer_short_name ?? null) ?: ($row->manufacturer_name ?? null),
            'unit' => $row->unit_short_name ?: $row->unit_name,
            'active' => $row->status_id == 1,
            'locations' => $row->locations ?? [],
            'code' => $row->category_code,
            'note' => $row->note,
            'sub' => null,
            'search' => [],
        ];

        $item['has_stock'] = $row->min_stock !== null && $row->max_stock !== null;
        $item['cells'] += [
            'maker' => $item['maker'],
            'unit' => $item['unit'],
            'min' => self::reportNumber($row->min_stock),
            'max' => self::reportNumber($row->max_stock),
            'locations' => array_map(fn ($location) => $location->code, $item['locations']),
        ];

        $item['search'] = mb_strtolower(collect([$item['code'], $item['name'], $item['sub'], $item['cells'], $row->note, $item['search']])
            ->flatten()->filter()->implode(' '));
        $item['note'] = self::reportNote($item['note']);

        return $item;
    }

    private static function reportNumber($value): string
    {
        return $value === null ? '' : rtrim(rtrim(number_format((float) $value, 4, '.', ','), '0'), '.');
    }

    /** Bỏ phần ghi vết nạp dữ liệu từ CMS 3.0 / SMS 2.0 khỏi ghi chú khi in, giữ phần người dùng ghi. */
    private static function reportNote(?string $note): string
    {
        $note = trim(preg_replace([
            '/^CMS 3\.0: [^,]*(, định khu cũ [^,]*)?(, |$)/u',
            '/^Định khu SMS 2\.0: \S*(, |; |$)/u',
            '/\.? ?Thêm \S+ khi nạp tồn đầu CMS 3\.0 \([^)]*\)\.?/u',
        ], '', (string) $note));

        return $note === 'NA' ? '' : $note;
    }

    /** Đọc các ô lọc, bỏ giá trị lạ (vd nhóm của phòng khác sau khi đổi phòng). */
    private function reportFilters(Request $request, array $criteria, array $makers): array
    {
        $list = fn ($key) => array_filter((array) $request->query($key, []), 'is_string');
        $one = fn ($key, array $allowed) => in_array($request->query($key), $allowed, true) ? $request->query($key) : '';

        $class = [];
        foreach ($list('class') as $value) {
            [$key, $option] = array_pad(explode(':', $value, 2), 2, '');

            if (isset($criteria[$key]['options'][$option])) {
                $class[$key][] = $option;
            }
        }

        $search = $request->query('q');

        return [
            'class' => $class,
            'maker' => array_values(array_intersect($makers, $list('maker'))),
            'zone' => $one('zone', ['yes', 'no']),
            'stock' => $one('stock', ['yes', 'no']),
            'status' => $one('status', ['1', '0']),
            'q' => is_string($search) ? trim($search) : '',
        ];
    }

    /** Các giá trị của dòng theo một tiêu chí, dạng chuỗi; không có giá trị nào thì là 'none'. */
    private function reportValues(array $row, string $key): array
    {
        return array_map('strval', array_values($row['criteria'][$key] ?? [])) ?: ['none'];
    }

    /** Cùng một tiêu chí: HOẶC; giữa các tiêu chí / ô lọc: VÀ - giống bộ lọc của bảng. */
    private function matchesReport(array $row, array $filters): bool
    {
        foreach ($filters['class'] as $key => $values) {
            if (! array_intersect($this->reportValues($row, $key), array_map('strval', $values))) {
                return false;
            }
        }

        if ($filters['maker'] && ! in_array($row['maker'], $filters['maker'], true)) {
            return false;
        }

        if ($filters['zone'] && $filters['zone'] !== ($row['locations'] ? 'yes' : 'no')) {
            return false;
        }

        if ($filters['stock'] && $filters['stock'] !== ($row['has_stock'] ? 'yes' : 'no')) {
            return false;
        }

        if ($filters['status'] !== '' && $filters['status'] !== ($row['active'] ? '1' : '0')) {
            return false;
        }

        // Mọi từ đều phải có mặt, không phân biệt thứ tự - như ô Tìm kiếm của bảng
        return $filters['q'] === '' || collect(preg_split('/\s+/u', mb_strtolower($filters['q'])))
            ->every(fn ($word) => str_contains($row['search'], $word));
    }

    /** Điều kiện đang lọc in lên đầu báo cáo: [nhãn => nội dung]. */
    private function reportConditions(array $filters, array $criteria): array
    {
        $conditions = [];

        foreach ($filters['class'] as $key => $values) {
            $conditions[$criteria[$key]['label']] = implode(', ', array_map(fn ($value) => $criteria[$key]['options'][$value], $values));
        }

        return array_filter($conditions + [
            'Nhà sản xuất' => implode(', ', $filters['maker']),
            'Định khu' => ['yes' => 'Đã định khu', 'no' => 'Chưa định khu'][$filters['zone']] ?? '',
            'Ngưỡng tồn' => ['yes' => 'Đã khai đủ', 'no' => 'Chưa khai'][$filters['stock']] ?? '',
            'Sử dụng' => ['1' => 'Đang dùng', '0' => 'Đã khoá'][$filters['status']] ?? '',
            'Tìm kiếm' => $filters['q'],
        ], fn ($text) => $text !== '');
    }

    /**
     * Chia dòng theo thứ tự lựa chọn của tiêu chí; dòng chưa khai đứng cuối. Đang lọc đúng tiêu chí này
     * thì chỉ hiện các nhóm được chọn (dòng thuộc nhiều nhóm không kéo theo nhóm ngoài bộ lọc).
     */
    private function reportGroups(Collection $rows, string $group, array $criteria, array $filters): array
    {
        if ($group === '') {
            return $rows->isEmpty() ? [] : [['name' => null, 'rows' => $rows]];
        }

        $options = $criteria[$group]['options'] + ['none' => 'Chưa khai'];

        if (isset($filters['class'][$group])) {
            $options = array_intersect_key($options, array_flip($filters['class'][$group]));
        }

        return collect($options)
            ->map(fn ($name, $value) => [
                'name' => $name,
                'rows' => $rows->filter(fn ($row) => in_array((string) $value, $this->reportValues($row, $group), true)),
            ])
            ->filter(fn ($item) => $item['rows']->isNotEmpty())
            ->values()
            ->all();
    }

    /** Tiêu chí "Phân loại của phòng" (dữ liệu gốc department_classification) - Vật Tư, VPP. */
    private function reportDepartmentCriterion(Collection $rows): array
    {
        return [
            'label' => 'Phân loại của phòng',
            'options' => $rows->whereNotNull('classification_id')->sortBy('classification_name')
                ->pluck('classification_name', 'classification_id')->all() + ['none' => 'Chưa phân loại'],
        ];
    }

    /** Tiêu chí "Điều kiện bảo quản" từ tên đang có hiệu lực của các dòng - Hoá Chất, Chất Chuẩn. */
    private function reportStorageCriterion(Collection $names): array
    {
        $names = $names->filter()->unique()->sort()->values()->all();

        return ['label' => 'Điều kiện bảo quản', 'options' => array_combine($names, $names) + ['none' => 'Chưa khai']];
    }

    /**
     * Nhóm tiêu chí của MaterialClassification / VppClassification (formGroups) => criteria. Bỏ chữ "Theo"
     * đầu nhãn: ô chọn đã ghi "Chia nhóm theo", tên nhóm in thành "Giá Trị: Cao".
     */
    private function reportFormCriteria(array $formGroups): array
    {
        return collect($formGroups)->mapWithKeys(fn ($item) => [
            $item['key'] ?? str_replace('classification.', '', $item['errorKey']) => [
                'label' => preg_replace('/^Theo\s+/u', '', $item['label']),
                'options' => $item['options'],
            ],
        ])->all();
    }

    /** Chuỗi khoá "price:low importance:high" của các lớp *Classification => ['price' => ['low'], ...]. */
    private function reportKeys(string $keys): array
    {
        return collect(explode(' ', $keys))->filter()
            ->mapWithKeys(fn ($key) => [strtok($key, ':') => [substr($key, strpos($key, ':') + 1)]])->all();
    }
}
