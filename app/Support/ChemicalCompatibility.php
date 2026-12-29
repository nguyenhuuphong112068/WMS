<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * TƯƠNG KỴ KHI LƯU TRỮ HOÁ CHẤT - "SƠ ĐỒ LƯU TRỮ HOÁ CHẤT THEO HÌNH ĐỒ CẢNH BÁO" (GHS)
 *
 * Mỗi mã danh mục hoá chất khai các nhóm Cảnh Báo An Toàn (chemical_categories.safety_warning,
 * mã trong config('chemical.safety_warnings')). config('chemical.storage_incompatible') chép lại
 * các ô "x" của sơ đồ. Hai hoá chất TƯƠNG KỴ khi có ít nhất một cặp nhóm (một của chất này, một
 * của chất kia) rơi vào ô "x". Chất chưa khai cảnh báo thì không xét được.
 *
 * "Gần nhau" = cùng một cấp định khu khai ở config('chemical.incompatibility_scope') (đang dùng
 * cùng TẦNG). Hoá chất đang ở một chỗ gồm:
 *   - dòng "Hoá Chất Của Phòng" đang hoạt động có khai định khu ở đó - xét MỌI định khu đã khai
 *     (chemical_department_category_location, dòng cũ: default_location_id)
 *   - lô đang còn tồn ở đó (chemical_imports.location_id; tồn = nhập + cân bằng - xuất > 0,
 *     tính cả lô "Chờ kiểm tra" vì hàng đã nằm trên kệ)
 * Cùng một mã danh mục thì bỏ qua - một chất để cạnh chính nó. Khác mã nhưng CÙNG CHẤT, chỉ khác nguồn
 * (nhà sản xuất) cũng bỏ qua: cùng Tên hoá chất, hoặc hai tên khai cùng thành phần hoạt chất
 * (substanceKeys()), không phân biệt hàm lượng (Perchloric acid 70% / 0.1 N là một chất).
 *
 * KHÔNG CHẶN khi xếp: đặt vào tầng đã có sẵn hoá chất tương kỵ vẫn lưu được, chỉ hiện cảnh báo
 * (ô chọn định khu, khung cảnh báo modal, thông báo sau khi lưu). Sơ đồ 3D Tồn Kho Hoá Chất đánh
 * dấu các lô đang nằm chung tầng với hoá chất tương kỵ (clientConfig() + inventory/shared/zoneGrid).
 *
 * Query Builder thuần, không Eloquent.
 */
class ChemicalCompatibility
{
    /** Cấp định khu => cột của bảng locations + nhãn hiển thị */
    public const SCOPES = [
        'location' => ['column' => 'id', 'label' => 'Vị trí'],
        'tier' => ['column' => 'tier_id', 'label' => 'Tầng'],
        'column' => ['column' => 'column_id', 'label' => 'Cột'],
        'shelf' => ['column' => 'shelf_id', 'label' => 'Kệ/Tủ'],
        'warehouse' => ['column' => 'warehouse_id', 'label' => 'Kho'],
    ];

    /** Tránh sai số cộng trừ số thực khi xét lô còn tồn */
    private const EPSILON = 0.0000001;

    /** Nhãn mọi mã cảnh báo, gồm cả mã cũ chỉ còn trong ảnh chụp lịch sử. */
    public static function labels(): array
    {
        return config('chemical.safety_warnings', []) + config('chemical.safety_warnings_legacy', []);
    }

    /** Nhãn ngắn (phần tiếng Việt trước dấu "/") để ghép câu cảnh báo cho gọn. */
    public static function shortLabel(string $code): string
    {
        $label = self::labels()[$code] ?? $code;

        return trim(explode('/', $label)[0]);
    }

    /** Ma trận đối xứng: [mã => [mã tương kỵ => true]] */
    public static function matrix(): array
    {
        static $matrix = null;

        if ($matrix !== null) {
            return $matrix;
        }

        $matrix = [];

        foreach (config('chemical.storage_incompatible', []) as $code => $others) {
            foreach ((array) $others as $other) {
                $matrix[$code][$other] = true;
                $matrix[$other][$code] = true;
            }
        }

        return $matrix;
    }

    public static function isIncompatible(string $a, string $b): bool
    {
        return isset(self::matrix()[$a][$b]);
    }

    /** Các cặp nhóm tương kỵ giữa hai hoá chất: [[mã của A, mã của B], ...] */
    public static function pairs(array $codesA, array $codesB): array
    {
        $pairs = [];

        foreach ($codesA as $a) {
            foreach ($codesB as $b) {
                if (self::isIncompatible($a, $b)) {
                    $pairs[] = [$a, $b];
                }
            }
        }

        return $pairs;
    }

    /** Mã nào của danh sách có tham gia xét tương kỵ (có dòng trong sơ đồ). */
    public static function comparableCodes(array $codes): array
    {
        return array_values(array_filter($codes, fn ($code) => isset(self::matrix()[$code])));
    }

    /** Chuỗi JSON safety_warning -> mảng mã */
    public static function decode($value): array
    {
        $decoded = $value ? json_decode($value, true) : null;

        return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
    }

    /** Cấp định khu đang dùng để xét "gần nhau": ['key', 'column', 'label'] */
    public static function scope(): array
    {
        $key = (string) config('chemical.incompatibility_scope', 'shelf');
        $key = isset(self::SCOPES[$key]) ? $key : 'shelf';

        return ['key' => $key] + self::SCOPES[$key];
    }

    /* ==========================================================
     |  ĐỐI CHIẾU MỘT HOÁ CHẤT VỚI ĐỊNH KHU
     ========================================================== */

    /**
     * Kiểm tra đặt hoá chất $categoryId vào định khu $locationId - dùng cho khung cảnh báo
     * ở modal và cho validate khi lưu.
     *
     * @return array{
     *   scope_label: string, area: ?string, warnings: array, comparable: bool,
     *   neighbours: int, conflicts: array
     * }
     *   conflicts: mỗi hoá chất tương kỵ một phần tử
     *   {category_id, code, chem_name, warnings, pairs: [[mã mình, mã họ]], places: [{location, source, lot_code}]}
     */
    public static function checkPlacement(int $categoryId, int $locationId): array
    {
        $scope = self::scope();
        $category = self::categories([$categoryId])[$categoryId] ?? null;
        $warnings = $category ? $category['warnings'] : [];
        $location = self::locationRows([$locationId])->first();

        $result = [
            'scope_label' => $scope['label'],
            'area' => $location ? self::areaLabel($location, $scope['key']) : null,
            'warnings' => $warnings,
            'comparable' => (bool) self::comparableCodes($warnings),
            'neighbours' => 0,
            'conflicts' => [],
        ];

        if (! $location) {
            return $result;
        }

        $neighbourIds = self::neighbourIds([$locationId])[$locationId] ?? [$locationId];
        $occupants = self::occupantsNear($neighbourIds, $categoryId);

        $result['neighbours'] = count($occupants);
        $result['conflicts'] = self::conflictsOf($warnings, $category['substance'] ?? '', $occupants);

        return $result;
    }

    /**
     * checkPlacement() cho NHIỀU định khu của cùng một hoá chất. Các định khu cùng một vùng (cùng Tầng)
     * cho kết quả giống nhau nên chỉ giữ một phần tử, kèm location_ids của vùng đó.
     *
     * @return array<int, array>  [checkPlacement() + location_ids, ...]
     */
    public static function checkPlacements(int $categoryId, array $locationIds): array
    {
        $out = [];

        foreach (self::neighbourIds($locationIds) as $locationId => $neighbours) {
            $key = min($neighbours);

            if (! isset($out[$key])) {
                $out[$key] = self::checkPlacement($categoryId, $locationId) + ['location_ids' => []];
            }

            $out[$key]['location_ids'][] = $locationId;
        }

        return array_values($out);
    }

    /**
     * Badge cảnh báo ở bảng "Hoá Chất Của Phòng": với mỗi dòng đang hoạt động đã khai định khu,
     * liệt kê hoá chất tương kỵ đang ở cùng phạm vi (scope) - tính một lượt cho cả bảng.
     *
     * @param  iterable  $rows  dòng DepartmentChemical::rowsOfDepartment() (id, category_id, status_id, locations)
     * @return array<int, array{scope_label: string, conflicts: array}>  [id dòng => ...], chỉ dòng có tương kỵ
     */
    public static function conflictsByDepartmentRows(iterable $rows): array
    {
        $rows = collect($rows)->filter(fn ($row) => (int) $row->status_id === 1 && ! empty($row->locations));
        $locationIdsOf = fn ($row) => array_map(fn ($location) => (int) $location->id, $row->locations);

        if ($rows->isEmpty()) {
            return [];
        }

        $neighbours = self::neighbourIds($rows->flatMap($locationIdsOf)->all());
        $occupantsByLocation = self::occupantsByLocation(array_merge(...array_values($neighbours)), 0);

        $categoryIds = $rows->pluck('category_id')->all();
        foreach ($occupantsByLocation as $list) {
            foreach ($list as $occupant) {
                $categoryIds[] = $occupant->category_id;
            }
        }
        $categories = self::categories($categoryIds);

        $scopeLabel = self::scope()['label'];
        $out = [];

        foreach ($rows as $row) {
            $categoryId = (int) $row->category_id;
            $warnings = $categories[$categoryId]['warnings'] ?? [];

            if (! self::comparableCodes($warnings)) {
                continue;
            }

            $grouped = [];
            foreach ($locationIdsOf($row) as $ownId) {
                foreach ($neighbours[$ownId] ?? [] as $locationId) {
                    foreach ($occupantsByLocation[$locationId] ?? [] as $occupant) {
                        if ($occupant->category_id !== $categoryId) {
                            $grouped[$occupant->category_id] = true;
                        }
                    }
                }
            }

            $conflicts = [];
            foreach (array_keys($grouped) as $otherId) {
                $other = $categories[$otherId] ?? null;
                $pairs = $other && $other['substance'] !== $categories[$categoryId]['substance'] ? self::pairs($warnings, $other['warnings']) : [];

                if ($pairs) {
                    $conflicts[] = ['code' => $other['code'], 'chem_name' => $other['chem_name'], 'pairs' => $pairs];
                }
            }

            if ($conflicts) {
                usort($conflicts, fn ($a, $b) => strcmp($a['code'], $b['code']));
                $out[(int) $row->id] = ['scope_label' => $scopeLabel, 'conflicts' => $conflicts];
            }
        }

        return $out;
    }

    /**
     * Gắn cảnh báo tương kỵ cho các dòng kết quả tìm định khu (Select2): dòng tương kỵ có
     * warning = câu giải thích (vẫn chọn được - chỉ cảnh báo, không chặn).
     *
     * @param  array  $items  [{id, text}, ...]
     */
    public static function annotateLocationOptions(array $items, int $categoryId): array
    {
        $category = self::categories([$categoryId])[$categoryId] ?? null;

        if (! $category || ! self::comparableCodes($category['warnings']) || ! $items) {
            return $items;
        }

        $locationIds = array_map(fn ($item) => (int) $item['id'], $items);
        $neighbours = self::neighbourIds($locationIds);
        $allIds = array_values(array_unique(array_merge(...array_values($neighbours))));
        $occupantsByLocation = self::occupantsByLocation($allIds, $categoryId);

        foreach ($items as &$item) {
            $occupants = [];

            foreach ($neighbours[(int) $item['id']] ?? [(int) $item['id']] as $id) {
                foreach ($occupantsByLocation[$id] ?? [] as $occupant) {
                    $occupants[] = $occupant;
                }
            }

            $conflicts = self::conflictsOf($category['warnings'], $category['substance'], self::groupOccupants($occupants));

            if ($conflicts) {
                $item['warning'] = 'Tương kỵ: '.implode('; ', array_map(
                    fn ($conflict) => $conflict['code'].' '.$conflict['chem_name']
                        .' ('.self::pairsText($conflict['pairs']).')',
                    array_slice($conflicts, 0, 3)
                )).(count($conflicts) > 3 ? '; +'.(count($conflicts) - 3).' hoá chất khác' : '');
            }
        }

        return $items;
    }

    /**
     * Câu cảnh báo sau khi lưu: "<subject> nằm cùng Tầng "..." với hoá chất tương kỵ ...".
     * $subject: tên chỗ đang xếp (mã danh mục / mã xuất nhập), rỗng = "Hoá chất này".
     */
    public static function message(array $result, string $subject = ''): string
    {
        $names = array_map(
            fn ($conflict) => $conflict['code'].' - '.$conflict['chem_name'].' ('.self::pairsText($conflict['pairs']).')',
            $result['conflicts']
        );

        return ($subject !== '' ? $subject : 'Hoá chất này').' nằm cùng '.$result['scope_label']
            .($result['area'] ? ' "'.$result['area'].'"' : '')
            .' với hoá chất tương kỵ theo Sơ đồ lưu trữ GHS: '.implode('; ', $names)
            .'. Nên chuyển sang chỗ khác.';
    }

    /**
     * Cảnh báo cho một loạt chỗ vừa xếp (sau khi đã lưu): [[category_id, location_id, subject], ...]
     * -> mảng câu cảnh báo, chỉ chỗ nào tầng đó đã có hoá chất tương kỵ.
     */
    public static function placementWarnings(array $placements): array
    {
        $out = [];

        foreach ($placements as [$categoryId, $locationId, $subject]) {
            if (! $categoryId || ! $locationId) {
                continue;
            }

            $result = self::checkPlacement((int) $categoryId, (int) $locationId);

            if ($result['conflicts']) {
                $out[] = self::message($result, (string) $subject);
            }
        }

        return $out;
    }

    /**
     * Cấu hình cho trình duyệt (sơ đồ Tồn Kho Hoá Chất tự đối chiếu các lô trên cùng tầng):
     * matrix [mã => [mã tương kỵ]], labels [mã => nhãn ngắn], scope (cấp định khu đang xét).
     */
    public static function clientConfig(): array
    {
        $scope = self::scope();

        return [
            'matrix' => array_map('array_keys', self::matrix()),
            'labels' => collect(self::labels())->keys()->mapWithKeys(fn ($code) => [$code => self::shortLabel($code)])->all(),
            'scope' => $scope['key'],
            'scope_label' => $scope['label'],
        ];
    }

    /** "Lỏng dễ cháy ✕ Oxy hoá, Ăn mòn nhóm axit ✕ Độc" */
    public static function pairsText(array $pairs): string
    {
        return implode(', ', array_map(
            fn ($pair) => self::shortLabel($pair[0]).' ✕ '.self::shortLabel($pair[1]),
            $pairs
        ));
    }

    /* ==========================================================
     |  DỮ LIỆU
     ========================================================== */

    /**
     * Định khu cùng phạm vi "gần nhau" của từng định khu: [locationId => [locationIds]].
     * Định khu chưa gắn cấp đang xét (cột null) thì chỉ gồm chính nó.
     */
    public static function neighbourIds(array $locationIds): array
    {
        $scope = self::scope();
        $column = $scope['column'];
        $locationIds = array_values(array_unique(array_filter(array_map('intval', $locationIds))));

        if (! $locationIds) {
            return [];
        }

        $rows = DB::table('locations')->whereIn('id', $locationIds)->select('id', $column.' as scope_value')->get();

        $values = $rows->pluck('scope_value')->filter()->unique()->values()->all();

        $groups = $values
            ? DB::table('locations')->whereIn($column, $values)->select('id', $column.' as scope_value')->get()
                ->groupBy('scope_value')
                ->map(fn ($group) => $group->pluck('id')->map(fn ($id) => (int) $id)->all())
            : collect();

        $out = [];

        foreach ($rows as $row) {
            $out[(int) $row->id] = $row->scope_value ? ($groups[$row->scope_value] ?? [(int) $row->id]) : [(int) $row->id];
        }

        return $out;
    }

    /** Hoá chất khác đang ở trong tập định khu, gộp theo mã danh mục. */
    private static function occupantsNear(array $locationIds, int $exceptCategoryId): array
    {
        $occupants = [];

        foreach (self::occupantsByLocation($locationIds, $exceptCategoryId) as $rows) {
            foreach ($rows as $row) {
                $occupants[] = $row;
            }
        }

        return self::groupOccupants($occupants);
    }

    /**
     * Hoá chất đang ở từng định khu: [locationId => [{category_id, location_id, source, lot_code}]].
     * source: 'declared' (khai định khu ở Hoá Chất Của Phòng) | 'stock' (lô đang còn tồn).
     */
    private static function occupantsByLocation(array $locationIds, int $exceptCategoryId): array
    {
        $locationIds = array_values(array_unique(array_filter(array_map('intval', $locationIds))));

        if (! $locationIds) {
            return [];
        }

        $out = [];

        $declared = DB::table(DepartmentChemical::TABLE)
            ->whereIn('default_location_id', $locationIds)
            ->where('status_id', 1)
            ->where('category_id', '<>', $exceptCategoryId)
            ->select('category_id', 'default_location_id as location_id')
            ->get();

        // Các định khu khai thêm, ngoài định khu đầu tiên (= default_location_id, đã lấy ở trên)
        $declared = $declared->concat(DB::table(DepartmentChemical::LOCATION_TABLE.' as dcl')
            ->join(DepartmentChemical::TABLE.' as dc', 'dcl.department_category_id', '=', 'dc.id')
            ->whereIn('dcl.location_id', $locationIds)
            ->where('dc.status_id', 1)
            ->where('dc.category_id', '<>', $exceptCategoryId)
            ->where(fn ($q) => $q->whereNull('dc.default_location_id')->orWhereColumn('dc.default_location_id', '<>', 'dcl.location_id'))
            ->select('dc.category_id', 'dcl.location_id')
            ->get());

        foreach ($declared as $row) {
            $out[(int) $row->location_id][] = (object) [
                'category_id' => (int) $row->category_id,
                'location_id' => (int) $row->location_id,
                'source' => 'declared',
                'lot_code' => null,
            ];
        }

        foreach (self::lotsInStock($locationIds, $exceptCategoryId) as $lot) {
            $out[$lot->location_id][] = (object) [
                'category_id' => $lot->category_id,
                'location_id' => $lot->location_id,
                'source' => 'stock',
                'lot_code' => $lot->code,
            ];
        }

        return $out;
    }

    /**
     * Lô hoá chất đang còn tồn tại các định khu. Cùng công thức App\Support\ChemicalStock::onHandByLot()
     * nhưng tính cả lô "Chờ kiểm tra" - hàng đó đã nằm trên kệ.
     */
    private static function lotsInStock(array $locationIds, int $exceptCategoryId): array
    {
        $imports = DB::table('chemical_imports')
            ->whereIn('location_id', $locationIds)
            ->where('status_id', 1)
            ->where('category_id', '<>', $exceptCategoryId)
            ->select('id', 'code', 'category_id', 'location_id', 'amount')
            ->get();

        if ($imports->isEmpty()) {
            return [];
        }

        $importIds = $imports->pluck('id')->all();

        $used = DB::table('chemical_exports')
            ->whereIn('import_id', $importIds)
            ->where('status_id', 1)
            ->select('import_id', DB::raw('SUM(amount) as total'))
            ->groupBy('import_id')
            ->pluck('total', 'import_id');

        $balanced = DB::table('chemical_balancings')
            ->whereIn('import_id', $importIds)
            ->where('status_id', 1)
            ->select('import_id', DB::raw('SUM(balancing_amount) as total'))
            ->groupBy('import_id')
            ->pluck('total', 'import_id');

        $out = [];

        foreach ($imports as $import) {
            $onHand = (float) $import->amount + (float) ($balanced[$import->id] ?? 0) - (float) ($used[$import->id] ?? 0);

            if ($onHand > self::EPSILON) {
                $out[] = (object) [
                    'code' => (string) $import->code,
                    'category_id' => (int) $import->category_id,
                    'location_id' => (int) $import->location_id,
                ];
            }
        }

        return $out;
    }

    /** Gộp danh sách "ai đang ở đâu" theo mã danh mục: [categoryId => [places...]] */
    private static function groupOccupants(array $occupants): array
    {
        $grouped = [];

        foreach ($occupants as $occupant) {
            $key = $occupant->source.'-'.$occupant->location_id.'-'.$occupant->lot_code;
            $grouped[$occupant->category_id][$key] = $occupant;
        }

        return array_map('array_values', $grouped);
    }

    /**
     * Đối chiếu nhóm cảnh báo của hoá chất đang xếp với các hoá chất xung quanh.
     *
     * @param  string  $substance  khoá chất của hoá chất đang xếp (substanceKeys) - cùng chất thì bỏ qua
     * @param  array  $grouped  [categoryId => [occupant...]] (kết quả groupOccupants)
     */
    private static function conflictsOf(array $warnings, string $substance, array $grouped): array
    {
        if (! $warnings || ! $grouped) {
            return [];
        }

        $categories = self::categories(array_keys($grouped));
        $conflicts = [];
        $locationLabels = null;

        foreach ($grouped as $categoryId => $places) {
            $other = $categories[$categoryId] ?? null;
            $pairs = $other && $other['substance'] !== $substance ? self::pairs($warnings, $other['warnings']) : [];

            if (! $pairs) {
                continue;
            }

            if ($locationLabels === null) {
                $allIds = [];

                foreach ($grouped as $rows) {
                    foreach ($rows as $row) {
                        $allIds[] = $row->location_id;
                    }
                }

                $locationLabels = self::locationRows($allIds)
                    ->mapWithKeys(fn ($row) => [(int) $row->id => CategoryLookup::locationLabel($row)])
                    ->all();
            }

            $conflicts[] = [
                'category_id' => (int) $categoryId,
                'code' => $other['code'],
                'chem_name' => $other['chem_name'],
                'warnings' => $other['warnings'],
                'pairs' => $pairs,
                'places' => array_map(fn ($place) => [
                    'location' => $locationLabels[$place->location_id] ?? '—',
                    'source' => $place->source,
                    'lot_code' => $place->lot_code,
                ], $places),
            ];
        }

        usort($conflicts, fn ($a, $b) => strcmp($a['code'], $b['code']));

        return $conflicts;
    }

    /**
     * Khoá nhận diện "cùng chất" của từng mã danh mục: [categoryId => khoá]. Hai mã cùng khoá là một chất
     * chỉ khác nguồn / hàm lượng nên không xét tương kỵ. Khoá = bộ hoạt chất khai ở Tên hoá chất; tên chưa
     * khai hoạt chất thì chỉ giống chính tên đó.
     *
     * @return array<int, string>
     */
    public static function substanceKeys(array $categoryIds): array
    {
        $categoryIds = array_values(array_unique(array_filter(array_map('intval', $categoryIds))));

        if (! $categoryIds) {
            return [];
        }

        $nameIds = DB::table('chemical_categories')->whereIn('id', $categoryIds)->pluck('chem_names_id', 'id');

        $ingredients = DB::table('chem_name_active_ingredient')
            ->whereIn('chem_names_id', $nameIds->unique()->values()->all())
            ->orderBy('active_ingredients_id')
            ->select('chem_names_id', 'active_ingredients_id')
            ->get()
            ->groupBy('chem_names_id')
            ->map(fn ($rows) => 'h'.$rows->pluck('active_ingredients_id')->unique()->implode('-'));

        return $nameIds->map(fn ($nameId) => $ingredients[$nameId] ?? 'n'.$nameId)->all();
    }

    /** Mã danh mục + tên + nhóm cảnh báo + khoá chất: [id => {code, chem_name, warnings, substance}] */
    private static function categories(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if (! $ids) {
            return [];
        }

        $substances = self::substanceKeys($ids);

        return DB::table('chemical_categories')
            ->leftJoin('chem_names', 'chemical_categories.chem_names_id', '=', 'chem_names.id')
            ->whereIn('chemical_categories.id', $ids)
            ->select('chemical_categories.id', 'chemical_categories.code', 'chemical_categories.safety_warning', 'chem_names.name as chem_name')
            ->get()
            ->mapWithKeys(fn ($row) => [(int) $row->id => [
                'code' => (string) $row->code,
                'chem_name' => (string) ($row->chem_name ?? ''),
                'warnings' => self::decode($row->safety_warning),
                'substance' => $substances[(int) $row->id] ?? 'c'.$row->id,
            ]])
            ->all();
    }

    private static function locationRows(array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        return $ids ? CategoryLookup::locationsByIds($ids) : collect();
    }

    /** Tên vùng đang xét, ví dụ "Kho 01 / Kệ/Tủ 01" khi xét theo kệ. */
    private static function areaLabel($location, string $scopeKey): string
    {
        $parts = [
            'warehouse' => $location->warehouse_name ?: '—',
            'shelf' => $location->shelf_name ?: '—',
            'column' => $location->column_name ?: '—',
            'tier' => $location->tier_name ?: '—',
            'location' => $location->code,
        ];

        $out = [];

        foreach ($parts as $key => $value) {
            $out[] = $value;

            if ($key === $scopeKey) {
                break;
            }
        }

        return implode(' / ', $out);
    }
}
