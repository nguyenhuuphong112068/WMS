<?php

namespace App\Http\Controllers\Pages\MaterData;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pages\AuditTrail\AuditTrialController;
use App\Support\DataMasterHistory;
use App\Support\DepartmentOptions;
use App\Support\LocationShare;
use App\Support\ZoneType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * ĐỊNH KHU - CẤU TRÚC KHO
 *
 * Gộp thao tác khai báo Kệ/Tủ -> Cột -> Tầng -> Vị Trí vào một lưới: mỗi cột là một khối,
 * hàng là tầng, mỗi tầng là một lưới giống mặt kệ thật: Ngang (ô 1, 2, 3... dọc mép trước, cột
 * `position`) × Sâu (dãy 1 sát cửa, 2, 3... vào trong, cột `depth`) × Cao (lớp chồng trong ô, 1 = sát
 * mặt tầng, cột `layer`).
 * Năm bảng warehouses / shelves / columns / tiers / locations vẫn giữ nguyên, chỉ gộp chỗ nhập
 * liệu. Mã các cấp con tự sinh theo mã cấp cha:
 *   Kệ 01/01 -> Cột 01/01/01 -> Tầng 01/01/01/01 -> Vị trí 01/01/01/01/05.2 (ô 5, dãy 2)
 * Tầng khai từ 2 lớp trở lên thì mọi ô thêm đoạn lớp: 01/01/01/01/05.2.1, 05.2.2... (1 lớp giữ mã cũ).
 *
 * Vị trí là bản ghi thật (lô nhập, lịch sử, nhãn in đều trỏ vào id/mã), nên khi thu nhỏ
 * ta KHOÁ ô thừa chứ không xoá, và khi nới lại thì mở đúng dải đã khoá. Ô đang có lô hàng
 * thì không cho thu nhỏ/gỡ qua.
 */
class ZoneStructureController extends Controller
{
    private const MAX_COLUMNS = 30;
    private const MAX_TIERS = 30;

    /** Chiều đánh số tầng: bottom_up = Tầng 01 dưới cùng, top_down = Tầng 01 trên cùng. */
    private const TIER_ORDERS = ['bottom_up', 'top_down'];
    private const MAX_LOCATIONS = 200;
    // Số dãy tối đa theo chiều sâu của một tầng.
    private const MAX_DEPTH = 20;
    // Số lớp chồng tối đa trong một ô (chiều cao z).
    private const MAX_LAYERS = 10;
    // Mã tầng tự đặt: chữ không dấu, số, . _ - (dấu / là ký tự nối các cấp nên không được dùng).
    private const SEGMENT_PATTERN = '/^[A-Za-z0-9._-]+$/';
    // Một lượt lưu có thể sinh vài nghìn vị trí, chặn ngưỡng để transaction không phình quá lớn.
    private const MAX_CELLS = 20000;
    // Số kệ tối đa tạo cùng lúc theo một cấu trúc.
    private const MAX_BATCH = 20;

    /* Mặt bằng kho/phòng (m): phòng tối đa, kệ nhỏ/lớn nhất, bề rộng cửa ra vào. */
    private const LAYOUT_MAX_ROOM = 200;
    private const LAYOUT_MIN_SHELF = 0.2;
    private const LAYOUT_MAX_SHELF = 50;

    /** Chiều cao kệ/tủ tối đa khai ở Mặt bằng (m) */
    private const LAYOUT_MAX_HEIGHT = 15;
    private const DOOR_WIDTH = 1;

    /** Tường có cửa trên sơ đồ mặt bằng (trên = tường trong cùng khi nhìn 3D). */
    public const DOOR_WALLS = ['top' => 'Tường trên', 'right' => 'Tường phải', 'bottom' => 'Tường dưới', 'left' => 'Tường trái'];

    /** Hướng mặt trước của kệ trên sơ đồ, xoay theo chiều kim đồng hồ. */
    private const ROTATIONS = [0, 90, 180, 270];
    private const ROTATION_LABELS = [0 => 'Hướng xuống', 90 => 'Hướng trái', 180 => 'Hướng lên', 270 => 'Hướng phải'];

    /** Các bảng lô hàng có location_id - vị trí đang có lô còn hiệu lực coi là "có hàng". */
    private const LOT_TABLES = ['chemical_imports', 'standard_imports', 'material_imports', 'vpp_imports'];

    public static function limits(): array
    {
        return [
            'maxColumns' => self::MAX_COLUMNS,
            'maxTiers' => self::MAX_TIERS,
            'maxLocations' => self::MAX_LOCATIONS,
            'maxDepth' => self::MAX_DEPTH,
            'maxLayers' => self::MAX_LAYERS,
            'maxBatch' => self::MAX_BATCH,
            'maxCells' => self::MAX_CELLS,
        ];
    }

    /** Danh sách kho/phòng kèm số kệ, số vị trí và số vị trí đang có hàng để chọn trên thẻ. */
    public function warehouses()
    {
        $departmentId = $this->departmentId();

        $warehouses = DB::table('warehouses')
            ->where('department_id', $departmentId)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'status_id']);

        $shelfCounts = DB::table('shelves')
            ->whereIn('warehouse_id', $warehouses->pluck('id'))
            ->where('status_id', 1)
            ->select('warehouse_id', DB::raw('COUNT(*) as total'))
            ->groupBy('warehouse_id')
            ->pluck('total', 'warehouse_id');

        $stats = $this->locationStats('warehouse_id', $warehouses->pluck('id')->all());

        foreach ($warehouses as $warehouse) {
            $warehouse->shelves = (int) ($shelfCounts[$warehouse->id] ?? 0);
            $warehouse->total = $stats[$warehouse->id]['total'] ?? 0;
            $warehouse->used = $stats[$warehouse->id]['used'] ?? 0;
        }

        return response()->json(['warehouses' => $warehouses]);
    }

    public function saveWarehouse(Request $request)
    {
        $id = $request->input('id');

        if (! user_can($id ? md_perm('zone', 'update') : md_perm('zone', 'create'))) {
            return $this->fail('Bạn không có quyền thực hiện thao tác này.', 403);
        }

        $validator = Validator::make($request->all(), [
            'code' => ['required', 'string', 'max:40', Rule::unique('warehouses', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:255'],
        ], [
            'code.required' => 'Chưa nhập mã kho/phòng.',
            'code.max' => 'Mã kho/phòng tối đa 40 ký tự.',
            'code.unique' => 'Mã kho/phòng này đã được dùng.',
            'name.required' => 'Chưa nhập tên kho/phòng.',
        ]);

        if ($validator->fails()) {
            return $this->fail($validator->errors()->first());
        }

        $code = trim((string) $request->input('code'));
        $name = trim((string) $request->input('name'));
        // Phân loại định khu khai ở từng vị trí, kho/phòng chỉ có mã + tên
        $fields = ['code' => 'Mã kho/phòng', 'name' => 'Tên kho/phòng'];
        $maps = [];

        if ($id) {
            $warehouse = DB::table('warehouses')
                ->where('id', $id)
                ->where('department_id', $this->departmentId())
                ->first();

            if (! $warehouse) {
                return $this->fail('Không tìm thấy kho/phòng.', 404);
            }

            $payload = ['code' => $code, 'name' => $name];
            $note = DataMasterHistory::note($fields, $warehouse, $payload, $maps);

            if ($note === '') {
                return response()->json(['ok' => true, 'warehouse_id' => (int) $id, 'message' => 'Không có thay đổi.']);
            }

            DB::table('warehouses')->where('id', $id)->update($payload + [
                'updated_by' => $this->actor(),
                'updated_at' => now(),
            ]);

            DataMasterHistory::record('warehouses', (int) $id, 'Cập nhật', $note, $fields, $maps);
            AuditTrialController::log('Cập nhật', 'warehouses', $id, $warehouse->code . ' - ' . $warehouse->name, $code . ' - ' . $name);
        } else {
            $id = DB::table('warehouses')->insertGetId([
                'code' => $code,
                'name' => $name,
                'department_id' => $this->departmentId(),
                'status_id' => 1,
                'created_by' => $this->actor(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DataMasterHistory::record('warehouses', $id, 'Thêm mới', 'Khai báo mới kho/phòng: ' . $code . ' - ' . $name . '.', $fields, $maps);
            AuditTrialController::log('Thêm mới', 'warehouses', $id, 'NA', 'Thêm kho/phòng: ' . $code . ' - ' . $name);
        }

        return response()->json([
            'ok' => true,
            'warehouse_id' => (int) $id,
            'message' => 'Đã lưu kho/phòng ' . $code . '.',
        ]);
    }

    /** Kệ/tủ của một kho kèm số cột, số tầng, số vị trí; gợi ý sẵn mã cho kệ tiếp theo. */
    public function shelves(Request $request)
    {
        $warehouse = $this->warehouse($request->input('warehouse_id'));

        if (! $warehouse) {
            return $this->fail('Không tìm thấy kho/phòng.', 404);
        }

        $shelves = DB::table('shelves')
            ->where('department_id', $this->departmentId())
            ->where('warehouse_id', $warehouse->id)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'status_id']);

        $ids = $shelves->pluck('id')->all();

        $columnCounts = DB::table('columns')
            ->whereIn('shelf_id', $ids)
            ->where('status_id', 1)
            ->select('shelf_id', DB::raw('COUNT(*) as total'))
            ->groupBy('shelf_id')
            ->pluck('total', 'shelf_id');

        $tierCounts = DB::table('tiers')
            ->whereIn('shelf_id', $ids)
            ->where('status_id', 1)
            ->select('shelf_id', DB::raw('COUNT(*) as total'))
            ->groupBy('shelf_id')
            ->pluck('total', 'shelf_id');

        $stats = $this->locationStats('shelf_id', $ids);

        foreach ($shelves as $shelf) {
            $shelf->columns = (int) ($columnCounts[$shelf->id] ?? 0);
            $shelf->tiers = (int) ($tierCounts[$shelf->id] ?? 0);
            $shelf->total = $stats[$shelf->id]['total'] ?? 0;
            $shelf->used = $stats[$shelf->id]['used'] ?? 0;
        }

        return response()->json([
            'shelves' => $shelves,
            'suggest' => $this->suggestShelfCode($warehouse, $shelves->pluck('code')->all()),
        ]);
    }

    /** Sửa nhanh mã + tên kệ từ thẻ kệ; đổi mã thì mã cột/tầng/vị trí con đổi theo. */
    public function saveShelf(Request $request)
    {
        if (! user_can(md_perm('zone', 'update'))) {
            return $this->fail('Bạn không có quyền thực hiện thao tác này.', 403);
        }

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'integer'],
            'code' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:255'],
        ], [
            'code.required' => 'Chưa nhập mã kệ/tủ.',
            'code.max' => 'Mã kệ/tủ tối đa 40 ký tự.',
            'name.required' => 'Chưa nhập tên kệ/tủ.',
        ]);

        if ($validator->fails()) {
            return $this->fail($validator->errors()->first());
        }

        $shelf = $this->shelf($request->input('id'));

        if (! $shelf) {
            return $this->fail('Không tìm thấy kệ/tủ.', 404);
        }

        $code = trim((string) $request->input('code'));
        $name = trim((string) $request->input('name'));
        $fields = ['code' => 'Mã kệ/tủ', 'name' => 'Tên kệ/tủ'];
        $maps = [];
        $payload = ['code' => $code, 'name' => $name];
        $note = DataMasterHistory::note($fields, $shelf, $payload, $maps);

        if ($note === '') {
            return response()->json(['ok' => true, 'shelf_id' => (int) $shelf->id, 'message' => 'Không có thay đổi.']);
        }

        $plan = $this->renamePlan($shelf, $code);

        if (is_string($plan)) {
            return $this->fail($plan);
        }

        $renamed = DB::transaction(function () use ($shelf, $plan, $payload, $note, $fields, $maps) {
            $renamed = $this->applyRename($plan);

            DB::table('shelves')->where('id', $shelf->id)->update($payload + [
                'updated_by' => $this->actor(),
                'updated_at' => now(),
            ]);

            DataMasterHistory::record('shelves', (int) $shelf->id, 'Cập nhật',
                $note . ($renamed ? ' (đổi mã ' . $renamed . ' cột/tầng/vị trí con theo mã kệ)' : ''), $fields, $maps);
            AuditTrialController::log('Cập nhật', 'shelves', $shelf->id, $shelf->code . ' - ' . $shelf->name,
                $payload['code'] . ' - ' . $payload['name']);

            return $renamed;
        });

        return response()->json([
            'ok' => true,
            'shelf_id' => (int) $shelf->id,
            'message' => 'Đã lưu kệ/tủ ' . $code . ($renamed ? ', đổi mã ' . $renamed . ' cột/tầng/vị trí theo mã mới.' : '.'),
        ]);
    }

    /** Đổi phân loại định khu và/hoặc loại lưu trữ cho các vị trí đang chọn trên lưới của một kệ. */
    public function saveLocations(Request $request)
    {
        if (! user_can(md_perm('zone', 'update'))) {
            return $this->fail('Bạn không có quyền thực hiện thao tác này.', 403);
        }

        $validator = Validator::make($request->all(), [
            'shelf_id' => ['required', 'integer'],
            'ids' => ['required', 'array', 'min:1', 'max:' . self::MAX_CELLS],
            'ids.*' => ['integer'],
            'set_type' => ['boolean'],
            'item_type' => ['nullable', Rule::in(array_keys(ZoneController::LOCATION_TYPES))],
            'set_zone' => ['boolean'],
            'zone_type' => ['nullable', Rule::in(array_keys(ZoneType::TYPES))],
            'set_share' => ['boolean'],
            'shared_department_id' => ['nullable', 'integer'],
        ], [
            'ids.required' => 'Chưa chọn vị trí nào.',
            'item_type.in' => 'Loại lưu trữ được chọn không hợp lệ.',
            'zone_type.in' => 'Phân loại định khu không hợp lệ.',
            'shared_department_id.integer' => 'Bộ phận được chia sẻ không hợp lệ.',
        ]);

        if ($validator->fails()) {
            return $this->fail($validator->errors()->first());
        }

        $shelf = $this->shelf($request->input('shelf_id'));

        if (! $shelf) {
            return $this->fail('Không tìm thấy kệ/tủ.', 404);
        }

        $payload = [];
        if ($request->boolean('set_type')) {
            $payload['item_type'] = $request->input('item_type') ?: null;
        }
        if ($request->boolean('set_zone')) {
            $payload['zone_type'] = $request->input('zone_type') ?: null;
        }

        // Giao ô cho bộ phận khác dùng chung kho (LocationShare): null = thu hồi, chỉ phòng chủ kho dùng
        $shareDepartments = LocationShare::departmentOptions((int) $this->departmentId())
            ->mapWithKeys(fn ($d) => [(int) $d->id => DepartmentOptions::label($d)])
            ->all();
        if ($request->boolean('set_share')) {
            $shareTo = $request->filled('shared_department_id') ? (int) $request->input('shared_department_id') : null;

            if ($shareTo !== null && ! isset($shareDepartments[$shareTo])) {
                return $this->fail('Bộ phận được chia sẻ không hợp lệ hoặc đã ngừng hoạt động.');
            }

            $payload['shared_department_id'] = $shareTo;
        }

        if (! $payload) {
            return $this->fail('Chưa chọn thay đổi nào: hãy chọn phân loại, loại lưu trữ hoặc bộ phận chia sẻ.');
        }

        $rows = DB::table('locations')
            ->where('shelf_id', $shelf->id)
            ->whereIn('id', $request->input('ids'))
            ->get(['id', 'code', 'zone_type', 'item_type', 'shared_department_id']);

        if ($rows->isEmpty()) {
            return $this->fail('Không tìm thấy vị trí nào của kệ/tủ này.', 404);
        }

        if (array_key_exists('shared_department_id', $payload)
            && ($blocked = $this->shareBlockers($rows, $payload['shared_department_id']))) {
            return $this->fail($blocked);
        }

        $fields = array_intersect_key([
            'zone_type' => 'Phân loại định khu', 'item_type' => 'Loại lưu trữ',
            'shared_department_id' => 'Chia sẻ cho bộ phận',
        ], $payload);
        $maps = [
            'item_type' => ['' => 'Dùng chung'] + ZoneController::LOCATION_TYPES,
            'zone_type' => ZoneType::historyMap(),
            'shared_department_id' => ['' => 'Không chia sẻ'] + $shareDepartments
                + LocationShare::departmentLabels($rows->pluck('shared_department_id')->all()),
        ];
        $actor = $this->actor();
        $now = now();

        $changed = DB::transaction(function () use ($rows, $payload, $fields, $maps, $actor, $now, $shelf) {
            $changed = 0;

            foreach ($rows as $row) {
                $note = DataMasterHistory::note($fields, $row, $payload, $maps);
                if ($note === '') {
                    continue;
                }

                DB::table('locations')->where('id', $row->id)->update($payload + [
                    'updated_by' => $actor,
                    'updated_at' => $now,
                ]);
                DataMasterHistory::record('locations', (int) $row->id, 'Cập nhật', $note, $fields, $maps);
                $changed++;
            }

            if ($changed) {
                $parts = [];
                if (array_key_exists('zone_type', $payload)) {
                    $parts[] = 'phân loại: ' . ZoneType::label($payload['zone_type']);
                }
                if (array_key_exists('item_type', $payload)) {
                    $parts[] = 'loại lưu trữ: ' . (ZoneController::LOCATION_TYPES[$payload['item_type']] ?? 'Dùng chung');
                }
                if (array_key_exists('shared_department_id', $payload)) {
                    $parts[] = 'chia sẻ cho: ' . ($maps['shared_department_id'][$payload['shared_department_id'] ?? ''] ?? 'Không chia sẻ');
                }
                AuditTrialController::log('Cập nhật vị trí', 'locations', $shelf->id, $shelf->code,
                    $changed . ' vị trí của kệ ' . $shelf->code . ' - ' . implode(', ', $parts));
            }

            return $changed;
        });

        $updated = DB::table('locations')
            ->whereIn('id', $rows->pluck('id'))
            ->get(['id', 'zone_type', 'item_type', 'shared_department_id'])
            ->map(fn ($row) => $this->cellAttrs($row));

        return response()->json([
            'ok' => true,
            'message' => $changed ? 'Đã cập nhật ' . $changed . ' vị trí.' : 'Các vị trí đã chọn không có gì thay đổi.',
            'locations' => $updated->values(),
        ]);
    }

    /** Thuộc tính hiển thị của một ô: phân loại, loại lưu trữ và màu của phân loại (mỗi phân loại một màu). */
    private function cellAttrs($row): array
    {
        return [
            'id' => (int) $row->id,
            'zone_type' => $row->zone_type,
            'item_type' => $row->item_type,
            // Bộ phận đang được giao ô này (LocationShare), null = chỉ phòng chủ kho dùng
            'share' => ! empty($row->shared_department_id) ? (int) $row->shared_department_id : null,
            'shown' => isset(ZoneType::DEFAULT_COLORS[$row->zone_type]) ? ZoneType::color($row->zone_type) : null,
        ];
    }

    /**
     * Lý do chưa giao / thu hồi được các ô (null = được): sau khi đổi, ô chỉ còn bộ phận $holder (hoặc phòng chủ
     * kho khi null) cất hàng, nên ô không được còn tồn hay đang là Vị trí mặc định trong danh mục của phòng khác.
     */
    private function shareBlockers($rows, ?int $shareTo): ?string
    {
        $holder = $shareTo ?? (int) $this->departmentId();
        $changing = $rows->filter(fn ($row) => (int) ($row->shared_department_id ?? 0) !== (int) ($shareTo ?? 0));

        if ($changing->isEmpty()) {
            return null;
        }

        $codes = $changing->pluck('code', 'id');
        $ids = $codes->keys()->all();
        $stock = [];
        $defaults = [];
        $departments = [];

        foreach (LocationShare::onHandByLocation($ids) as $locationId => $byDept) {
            foreach ($byDept as $deptId => $lots) {
                if ($deptId !== $holder) {
                    $stock[] = $codes[$locationId] ?? $locationId;
                    $departments[] = $deptId;
                }
            }
        }

        foreach (LocationShare::defaultsByLocation($ids) as $locationId => $byDept) {
            foreach ($byDept as $deptId => $count) {
                if ($deptId !== $holder) {
                    $defaults[] = $codes[$locationId] ?? $locationId;
                    $departments[] = $deptId;
                }
            }
        }

        if (! $stock && ! $defaults) {
            return null;
        }

        $list = fn (array $items) => implode(', ', array_slice(array_values(array_unique($items)), 0, 5))
            . (count(array_unique($items)) > 5 ? '...' : '');
        $names = implode(', ', LocationShare::departmentLabels($departments));

        return 'Chưa đổi được chia sẻ: '
            . ($stock ? 'vị trí ' . $list($stock) . ' còn hàng tồn' : '')
            . ($stock && $defaults ? '; ' : '')
            . ($defaults ? 'vị trí ' . $list($defaults) . ' đang là Vị trí mặc định trong danh mục' : '')
            . ' của ' . $names . '. Hãy chuyển hàng / đổi Vị trí mặc định sang chỗ khác trước - mỗi vị trí chỉ một bộ phận cất hàng.';
    }

    /**
     * Kế hoạch đổi mã kệ: mọi cột/tầng/vị trí của kệ có mã bắt đầu bằng "<mã cũ>/" đổi tiền tố
     * sang mã mới. Trả về chuỗi lỗi nếu mã mới (hoặc mã con sinh ra) đã bị chiếm.
     */
    private function renamePlan($shelf, string $newCode)
    {
        $plan = ['columns' => [], 'tiers' => [], 'locations' => []];
        $old = (string) $shelf->code;

        if ($newCode === '' || $newCode === $old) {
            return $plan;
        }

        if (DB::table('shelves')->where('code', $newCode)->where('id', '!=', $shelf->id)->exists()) {
            return 'Mã kệ/tủ ' . $newCode . ' đã tồn tại. Hãy chọn mã khác.';
        }

        $labels = ['columns' => 'cột', 'tiers' => 'tầng', 'locations' => 'vị trí'];

        foreach (array_keys($plan) as $table) {
            $rows = DB::table($table)->where('shelf_id', $shelf->id)->get(['id', 'code']);
            $oldCodes = [];

            foreach ($rows as $row) {
                if (str_starts_with((string) $row->code, $old . '/')) {
                    $plan[$table][$row->id] = $newCode . substr($row->code, strlen($old));
                    $oldCodes[] = $row->code;
                }
            }

            if (array_intersect($plan[$table], $oldCodes)) {
                return 'Mã mới ' . $newCode . ' chồng lên mã cũ của chính kệ này. Hãy chọn mã khác.';
            }

            foreach (array_chunk(array_values($plan[$table]), 1000) as $chunk) {
                $clash = DB::table($table)->whereIn('code', $chunk)->limit(5)->pluck('code');

                if ($clash->isNotEmpty()) {
                    return 'Không đổi được mã kệ: mã ' . $labels[$table] . ' ' . $clash->implode(', ')
                        . ' đã tồn tại. Hãy chọn mã khác hoặc sửa bản ghi trùng ở tab Danh sách định khu.';
                }
            }
        }

        return $plan;
    }

    /** Ghi kế hoạch đổi mã; trả về số bản ghi con đã đổi. Gọi bên trong transaction. */
    private function applyRename(array $plan): int
    {
        $count = 0;
        $actor = $this->actor();
        $now = now();

        foreach ($plan as $table => $codes) {
            foreach ($codes as $id => $code) {
                DB::table($table)->where('id', $id)->update(['code' => $code, 'updated_by' => $actor, 'updated_at' => $now]);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Cấu trúc đầy đủ của một kệ: cột -> tầng -> ô nào có hàng, ô nào đang khoá.
     * Lưới dựa vào đó để chặn kéo thu nhỏ qua ô đang có hàng.
     */
    public function detail(Request $request)
    {
        $shelf = $this->shelf($request->input('shelf_id'));

        if (! $shelf) {
            return $this->fail('Không tìm thấy kệ/tủ.', 404);
        }

        $columns = DB::table('columns')
            ->where('shelf_id', $shelf->id)
            ->whereNotNull('position')
            ->orderBy('position')
            ->get(['id', 'code', 'name', 'position', 'status_id']);

        $tiers = DB::table('tiers')
            ->where('shelf_id', $shelf->id)
            ->whereNotNull('position')
            ->orderBy('position')
            ->get(['id', 'code', 'name', 'position', 'status_id', 'column_id'])
            ->groupBy('column_id');

        $locations = DB::table('locations')
            ->where('shelf_id', $shelf->id)
            ->whereNotNull('position')
            ->get(['id', 'code', 'tier_id', 'position', 'depth', 'layer', 'status_id', 'zone_type', 'item_type', 'shared_department_id'])
            ->groupBy('tier_id');

        $busy = $this->busyIds($locations->flatten()->pluck('id')->all());

        foreach ($columns as $column) {
            $column->tiers = ($tiers[$column->id] ?? collect())->map(function ($tier) use ($locations, $busy) {
                $cells = $locations[$tier->id] ?? collect();
                $open = $cells->where('status_id', 1);
                // Sức chứa hiện tại: số ô ngang × số dãy sâu × số lớp chồng của các ô đang mở
                $tier->max = (int) $open->max('position');
                $tier->depth = (int) $open->max(fn ($cell) => $this->depthOf($cell));
                $tier->layers = (int) $open->max(fn ($cell) => $this->layerOf($cell));
                $tier->busy = [];
                $tier->off = [];
                $tier->codes = [];
                $tier->attrs = [];
                $tier->last_busy = 0;
                $tier->last_busy_depth = 0;
                $tier->last_busy_layer = 0;

                // Ô trên lưới đánh khoá "<ngang>:<sâu>" (lớp 1) / "<ngang>:<sâu>:<lớp>"
                foreach ($cells as $cell) {
                    $key = $this->keyOf($cell);
                    $tier->codes[$key] = $cell->code;
                    $tier->attrs[$key] = $this->cellAttrs($cell);

                    // Ô đã khoá thì coi là khoá dù còn lô cũ trỏ vào - khoá lại lần nữa không đổi gì
                    if ((int) $cell->status_id !== 1) {
                        $tier->off[] = $key;
                    } elseif (isset($busy[$cell->id])) {
                        $tier->busy[] = $key;
                        $tier->last_busy = max($tier->last_busy, (int) $cell->position);
                        $tier->last_busy_depth = max($tier->last_busy_depth, $this->depthOf($cell));
                        $tier->last_busy_layer = max($tier->last_busy_layer, $this->layerOf($cell));
                    }
                }

                return $tier;
            })->values();
        }

        return response()->json(['shelf' => $shelf, 'columns' => $columns]);
    }

    /**
     * Mặt bằng một kho/phòng: kích thước phòng, cửa ra vào và mọi kệ/tủ đang dùng kèm vị trí đặt
     * trong phòng + khung cột/tầng/ô (để vẽ cả phòng ở 3D). Đơn vị mét.
     */
    public function layout(Request $request)
    {
        $warehouse = $this->warehouse($request->input('warehouse_id'));

        if (! $warehouse) {
            return $this->fail('Không tìm thấy kho/phòng.', 404);
        }

        $shelves = DB::table('shelves')
            ->where('department_id', $this->departmentId())
            ->where('warehouse_id', $warehouse->id)
            ->where('status_id', 1)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'tier_order', 'layout_x', 'layout_y', 'layout_width', 'layout_depth', 'layout_height', 'layout_rotation']);

        // Tủ xếp chồng: tủ nằm ngay bên dưới (đã bỏ qua tủ bị khoá)
        $below = \App\Support\ShelfStack::below(\App\Support\ShelfStack::rows([$warehouse->id]));

        $ids = $shelves->pluck('id')->all();

        $columns = DB::table('columns')
            ->whereIn('shelf_id', $ids)->where('status_id', 1)->whereNotNull('position')
            ->orderBy('position')
            ->get(['id', 'shelf_id', 'name', 'position'])
            ->groupBy('shelf_id');

        $tiers = DB::table('tiers')
            ->whereIn('shelf_id', $ids)->where('status_id', 1)->whereNotNull('position')
            ->orderBy('position')
            ->get(['id', 'column_id', 'code', 'name', 'position'])
            ->groupBy('column_id');

        $cells = DB::table('locations')
            ->whereIn('shelf_id', $ids)->where('status_id', 1)->whereNotNull('position')
            ->get(['id', 'tier_id', 'position', 'depth', 'layer', 'shared_department_id']);

        $busy = $this->busyIds($cells->pluck('id')->all());
        $cells = $cells->groupBy('tier_id');

        $out = $shelves->map(function ($shelf) use ($columns, $tiers, $cells, $busy, $below) {
            $total = 0;
            $used = 0;

            $shelf->columns = ($columns[$shelf->id] ?? collect())->map(function ($column) use ($tiers, $cells, $busy, &$total, &$used) {
                return [
                    'name' => $column->name,
                    'position' => (int) $column->position,
                    'tiers' => ($tiers[$column->id] ?? collect())->map(function ($tier) use ($cells, $busy, &$total, &$used) {
                        $own = $cells[$tier->id] ?? collect();
                        $busyKeys = [];
                        // Ô đã chia sẻ cho bộ phận khác (App\Support\LocationShare) - 3D Mặt bằng gắn dấu tam giác
                        $sharedKeys = [];

                        foreach ($own as $cell) {
                            if (isset($busy[$cell->id])) {
                                $busyKeys[] = $this->keyOf($cell);
                            }
                            if ($cell->shared_department_id) {
                                $sharedKeys[] = $this->keyOf($cell);
                            }
                        }

                        $total += $own->count();
                        $used += count($busyKeys);

                        return [
                            'name' => $tier->name,
                            'code' => $tier->code,
                            'position' => (int) $tier->position,
                            'max' => (int) $own->max('position'),
                            'depth' => (int) $own->max(fn ($cell) => $this->depthOf($cell)),
                            'layers' => max(1, (int) $own->max(fn ($cell) => $this->layerOf($cell))),
                            'busy' => $busyKeys,
                            'shared' => $sharedKeys,
                        ];
                    })->filter(fn ($tier) => $tier['max'] > 0)->values(),
                ];
            })->filter(fn ($column) => count($column['tiers']) > 0)->values();

            $shelf->total = $total;
            $shelf->used = $used;
            $shelf->layout = $shelf->layout_x === null ? null : [
                'x' => (float) $shelf->layout_x,
                'y' => (float) $shelf->layout_y,
                'width' => (float) $shelf->layout_width,
                'depth' => (float) $shelf->layout_depth,
                // 0 = tự tính theo số tầng
                'height' => (float) $shelf->layout_height,
                'rotation' => (int) $shelf->layout_rotation,
                'below' => $below[(int) $shelf->id] ?? null,
            ];

            return $shelf;
        });

        return response()->json([
            'warehouse' => [
                'id' => (int) $warehouse->id,
                'code' => $warehouse->code,
                'name' => $warehouse->name,
                'layout' => ($room = \App\Support\RoomLayout::payload($warehouse)) ? [
                    'width' => $room['width'],
                    'depth' => $room['depth'],
                    'polygon' => $room['polygon'],
                    'door' => $room['door'],
                ] : null,
            ],
            'shelves' => $out->values(),
            'limits' => self::layoutLimits(),
        ]);
    }

    /** Lưu mặt bằng kho/phòng: kích thước phòng, cửa ra vào, vị trí / kích thước / hướng của từng kệ. */
    public function saveLayout(Request $request)
    {
        if (! user_can(md_perm('zone', 'update'))) {
            return $this->fail('Bạn không có quyền thực hiện thao tác này.', 403);
        }

        $max = self::LAYOUT_MAX_ROOM;
        $validator = Validator::make($request->all(), [
            'warehouse_id' => ['required', 'integer'],
            'room.polygon' => ['required', 'array', 'min:3', 'max:' . \App\Support\RoomLayout::MAX_POINTS],
            'room.polygon.*' => ['required', 'array', 'size:2'],
            'room.polygon.*.*' => ['required', 'numeric', 'min:0', 'max:' . $max],
            'room.door' => ['nullable', 'array'],
            'room.door.edge' => ['required_with:room.door', 'integer', 'min:0'],
            'room.door.offset' => ['required_with:room.door', 'numeric', 'min:0', 'max:' . $max],
            'room.door.width' => ['required_with:room.door', 'numeric', 'min:' . \App\Support\RoomLayout::DOOR_MIN, 'max:' . \App\Support\RoomLayout::DOOR_MAX],
            'shelves' => ['array'],
            'shelves.*.id' => ['required', 'integer'],
            'shelves.*.placed' => ['required', 'boolean'],
            'shelves.*.x' => ['nullable', 'numeric', 'min:0', 'max:' . $max],
            'shelves.*.y' => ['nullable', 'numeric', 'min:0', 'max:' . $max],
            'shelves.*.width' => ['nullable', 'numeric', 'min:' . self::LAYOUT_MIN_SHELF, 'max:' . self::LAYOUT_MAX_SHELF],
            'shelves.*.depth' => ['nullable', 'numeric', 'min:' . self::LAYOUT_MIN_SHELF, 'max:' . self::LAYOUT_MAX_SHELF],
            'shelves.*.height' => ['nullable', 'numeric', 'min:0', 'max:' . self::LAYOUT_MAX_HEIGHT],
            'shelves.*.rotation' => ['nullable', Rule::in(self::ROTATIONS)],
            'shelves.*.below' => ['nullable', 'integer'],
        ], [
            'room.polygon.required' => 'Chưa vẽ hình dạng phòng.',
            'room.polygon.min' => 'Hình dạng phòng cần ít nhất 3 góc.',
            'room.polygon.max' => 'Hình dạng phòng tối đa ' . \App\Support\RoomLayout::MAX_POINTS . ' góc.',
            'room.polygon.*.*.max' => 'Phòng tối đa ' . $max . ' m mỗi chiều.',
            'room.polygon.*.*.min' => 'Toạ độ góc phòng không được âm.',
            'room.door.width.min' => 'Cửa rộng tối thiểu ' . \App\Support\RoomLayout::DOOR_MIN . ' m.',
            'room.door.width.max' => 'Cửa rộng tối đa ' . \App\Support\RoomLayout::DOOR_MAX . ' m.',
            'shelves.*.width.min' => 'Bề ngang kệ tối thiểu ' . self::LAYOUT_MIN_SHELF . ' m.',
            'shelves.*.depth.min' => 'Bề sâu kệ tối thiểu ' . self::LAYOUT_MIN_SHELF . ' m.',
            'shelves.*.width.max' => 'Bề ngang kệ tối đa ' . self::LAYOUT_MAX_SHELF . ' m.',
            'shelves.*.depth.max' => 'Bề sâu kệ tối đa ' . self::LAYOUT_MAX_SHELF . ' m.',
            'shelves.*.height.max' => 'Chiều cao kệ tối đa ' . self::LAYOUT_MAX_HEIGHT . ' m.',
            'shelves.*.rotation.in' => 'Hướng mặt trước của kệ không hợp lệ.',
            'shelves.*.below.integer' => 'Tủ nằm bên dưới không hợp lệ.',
        ]);

        if ($validator->fails()) {
            return $this->fail($validator->errors()->first());
        }

        $warehouse = $this->warehouse($request->input('warehouse_id'));

        if (! $warehouse) {
            return $this->fail('Không tìm thấy kho/phòng.', 404);
        }

        $polygon = \App\Support\RoomLayout::decodePolygon($request->input('room.polygon'));
        $door = $request->input('room.door');

        if (! $polygon || ! \App\Support\RoomLayout::isSimple($polygon)) {
            return $this->fail('Hình dạng phòng không hợp lệ: các cạnh không được cắt nhau hoặc trùng góc. Hãy kéo lại các góc phòng.');
        }

        // Quy ước chạy theo chiều kim đồng hồ: đa giác vẽ ngược thì đảo thứ tự góc và đổi chỉ số cạnh của cửa.
        if (\App\Support\RoomLayout::signedArea($polygon) < 0) {
            $n = count($polygon);
            $polygon = array_reverse($polygon);
            if ($door) {
                $door['edge'] = ($n - 2 - (int) $door['edge'] + $n) % $n;
                $door['offset'] = max(0, \App\Support\RoomLayout::edgeLength($polygon, (int) $door['edge']) - (float) $door['offset'] - (float) $door['width']);
            }
        }

        if (abs(\App\Support\RoomLayout::signedArea($polygon)) < 1.0) {
            return $this->fail('Phòng quá nhỏ (diện tích dưới 1 m²).');
        }

        if (min(array_column($polygon, 0)) > 0.001 || min(array_column($polygon, 1)) > 0.001) {
            return $this->fail('Mặt bằng chưa được căn về góc (0,0). Hãy mở lại màn hình mặt bằng rồi lưu lần nữa.');
        }

        [$roomWidth, $roomDepth] = \App\Support\RoomLayout::bounds($polygon);
        $doorJson = null;

        if ($door) {
            $edge = (int) $door['edge'];

            if ($edge >= count($polygon)) {
                return $this->fail('Cửa ra vào không nằm trên cạnh nào của phòng.');
            }

            $len = \App\Support\RoomLayout::edgeLength($polygon, $edge);
            $width = round((float) $door['width'], 2);
            $offset = round((float) $door['offset'], 2);

            if ($offset + $width > $len + 0.01) {
                return $this->fail('Cửa ra vào (rộng ' . $width . ' m) vượt ra ngoài cạnh tường dài ' . round($len, 2) . ' m. Hãy kéo cửa vào trong hoặc thu hẹp cửa.');
            }

            $doorJson = json_encode(['edge' => $edge, 'offset' => max(0, $offset), 'width' => $width]);
        }

        $room = [
            'layout_width' => $this->metre($roomWidth),
            'layout_depth' => $this->metre($roomDepth),
            // Hình chữ nhật thì không lưu đa giác (giữ nguyên cách lưu cũ)
            'layout_polygon' => \App\Support\RoomLayout::isRectangle($polygon) ? null : \App\Support\RoomLayout::encode($polygon),
            'layout_door_wall' => null,
            'layout_door_offset' => null,
            'layout_door' => $doorJson,
        ];

        $current = DB::table('shelves')
            ->where('department_id', $this->departmentId())
            ->where('warehouse_id', $warehouse->id)
            ->get(['id', 'code', 'layout_x', 'layout_y', 'layout_width', 'layout_depth', 'layout_height', 'layout_rotation', 'layout_below_id'])
            ->keyBy('id');

        $plans = [];
        foreach ((array) $request->input('shelves', []) as $item) {
            $shelf = $current->get((int) $item['id']);
            if (! $shelf) {
                return $this->fail('Có kệ/tủ không thuộc kho/phòng này.');
            }

            $placed = filter_var($item['placed'], FILTER_VALIDATE_BOOLEAN);
            $plans[$shelf->id] = $placed ? [
                'layout_x' => $this->metre($item['x'] ?? 0),
                'layout_y' => $this->metre($item['y'] ?? 0),
                'layout_width' => $this->metre($item['width'] ?? 1),
                'layout_depth' => $this->metre($item['depth'] ?? 0.5),
                // Chiều cao kệ: 0 / trống = tự tính theo số tầng
                'layout_height' => (float) ($item['height'] ?? 0) > 0
                    ? $this->metre(min((float) $item['height'], self::LAYOUT_MAX_HEIGHT)) : null,
                'layout_rotation' => (int) ($item['rotation'] ?? 0),
                // Tủ xếp chồng: kệ nằm ngay bên dưới, trống = đặt trên sàn
                'layout_below_id' => ! empty($item['below']) ? (int) $item['below'] : null,
            ] : array_fill_keys(['layout_x', 'layout_y', 'layout_width', 'layout_depth', 'layout_height', 'layout_rotation', 'layout_below_id'], null);
        }

        if ($stackError = $this->stackError($plans, $current)) {
            return $this->fail($stackError);
        }

        // Kệ phải nằm trọn trong phòng và không trùng chỗ nhau (kệ xoay 90/270 thì đổi ngang - sâu).
        // Tủ xếp chồng dùng chung chỗ với tủ dưới cùng nên chỉ xét tủ đặt trên sàn.
        $boxes = [];
        foreach ($plans as $id => $plan) {
            if ($plan['layout_x'] === null || $plan['layout_below_id'] !== null) {
                continue;
            }
            $box = $this->footprint($plan);
            if (! \App\Support\RoomLayout::contains($polygon, $box)) {
                return $this->fail('Kệ/tủ ' . $current[$id]->code . ' nằm ra ngoài phòng. Hãy kéo kệ vào trong hoặc chỉnh lại hình dạng phòng.');
            }
            foreach ($boxes as $otherId => $other) {
                if ($box[0] < $other[2] - 0.001 && $other[0] < $box[2] - 0.001 && $box[1] < $other[3] - 0.001 && $other[1] < $box[3] - 0.001) {
                    return $this->fail('Kệ/tủ '.$current[$id]->code.' đang chồng lên '.$current[$otherId]->code.'. Hãy dời một trong hai kệ.');
                }
            }
            $boxes[$id] = $box;
        }

        $roomFields = [
            'layout_width' => 'Chiều ngang phòng (m)', 'layout_depth' => 'Chiều sâu phòng (m)',
            'layout_polygon' => 'Hình dạng phòng (toạ độ các góc, m)', 'layout_door' => 'Cửa ra vào (cạnh / cách góc / rộng)',
            'layout_door_wall' => 'Tường có cửa (cũ)', 'layout_door_offset' => 'Vị trí cửa (cũ, m)',
        ];
        $shelfFields = [
            'layout_x' => 'Mặt bằng - tâm kệ theo chiều ngang (m)', 'layout_y' => 'Mặt bằng - tâm kệ theo chiều sâu (m)',
            'layout_width' => 'Mặt bằng - bề ngang kệ (m)', 'layout_depth' => 'Mặt bằng - bề sâu kệ (m)',
            'layout_height' => 'Mặt bằng - chiều cao kệ (m)',
            'layout_rotation' => 'Mặt bằng - hướng mặt trước',
            'layout_below_id' => 'Mặt bằng - xếp chồng trên tủ',
        ];
        $roomMaps = ['layout_door_wall' => ['' => 'Chưa khai'] + self::DOOR_WALLS, 'layout_polygon' => ['' => 'Hình chữ nhật'], 'layout_door' => ['' => 'Chưa có cửa']];
        $shelfMaps = ['layout_height' => ['' => 'Tự tính theo số tầng'], 'layout_rotation' => ['' => 'Chưa đặt'] + self::ROTATION_LABELS,
            'layout_below_id' => ['' => 'Không xếp chồng'] + $current->pluck('code', 'id')->all()];

        $changed = DB::transaction(function () use ($warehouse, $room, $plans, $current, $roomFields, $shelfFields, $roomMaps, $shelfMaps, $polygon) {
            $actor = $this->actor();
            $now = now();
            $changed = 0;

            $note = DataMasterHistory::note($roomFields, $warehouse, $room, $roomMaps);
            if ($note !== '') {
                DB::table('warehouses')->where('id', $warehouse->id)->update($room + ['updated_by' => $actor, 'updated_at' => $now]);
                DataMasterHistory::record('warehouses', (int) $warehouse->id, 'Cập nhật', 'Mặt bằng kho/phòng: '.$note, $roomFields, $roomMaps);
                $changed++;
            }

            foreach ($plans as $id => $plan) {
                $shelfNote = DataMasterHistory::note($shelfFields, $current[$id], $plan, $shelfMaps);
                if ($shelfNote === '') {
                    continue;
                }
                DB::table('shelves')->where('id', $id)->update($plan + ['updated_by' => $actor, 'updated_at' => $now]);
                DataMasterHistory::record('shelves', (int) $id, 'Cập nhật', $shelfNote, $shelfFields, $shelfMaps);
                $changed++;
            }

            if ($changed) {
                $placed = count(array_filter($plans, fn ($plan) => $plan['layout_x'] !== null));
                AuditTrialController::log('Cập nhật mặt bằng', 'warehouses', $warehouse->id, $warehouse->code.' - '.$warehouse->name,
                    'Phòng '.$room['layout_width'].' × '.$room['layout_depth'].' m'.($room['layout_polygon'] ? ' ('.count($polygon).' góc)' : '').', đặt '.$placed.' kệ/tủ');
            }

            return $changed;
        });

        return response()->json([
            'ok' => true,
            'message' => $changed ? 'Đã lưu mặt bằng kho/phòng '.$warehouse->code.'.' : 'Mặt bằng không có gì thay đổi.',
        ]);
    }

    public static function layoutLimits(): array
    {
        return [
            'maxRoom' => self::LAYOUT_MAX_ROOM,
            'minShelf' => self::LAYOUT_MIN_SHELF,
            'maxShelf' => self::LAYOUT_MAX_SHELF,
            'maxHeight' => self::LAYOUT_MAX_HEIGHT,
            'doorWidth' => \App\Support\RoomLayout::DOOR_DEFAULT,
            'doorMin' => \App\Support\RoomLayout::DOOR_MIN,
            'doorMax' => \App\Support\RoomLayout::DOOR_MAX,
            'maxPoints' => \App\Support\RoomLayout::MAX_POINTS,
        ];
    }

    /**
     * Kiểm tra tủ xếp chồng của một lượt lưu mặt bằng: tủ dưới phải đang đặt trong cùng kho, cùng chỗ - cùng kích thước -
     * cùng hướng, mỗi tủ chỉ đỡ một tủ, không xếp vòng tròn, cả chồng không vượt chiều cao tối đa.
     */
    private function stackError(array $plans, $current): ?string
    {
        $on = [];
        foreach ($plans as $id => $plan) {
            $below = $plan['layout_below_id'];
            if ($below === null) {
                continue;
            }

            $code = $current[$id]->code;
            $under = $plans[$below] ?? null;

            if ($below === $id || ! $under || $under['layout_x'] === null) {
                return 'Tủ nằm dưới '.$code.' chưa đặt trong kho/phòng này. Hãy xếp chồng lại.';
            }
            if (! \App\Support\ShelfStack::fitsOn($plan, $under)) {
                return 'Tủ '.$code.' không đặt được trên tủ '.$current[$below]->code.': phải cùng chỗ đặt, cùng hướng và '
                    .'bề ngang, bề sâu không lớn hơn tủ bên dưới (tủ nhỏ đặt lên tủ lớn).';
            }
            if (isset($on[$below])) {
                return 'Tủ '.$code.' và '.$current[$on[$below]]->code.' cùng nằm trên tủ '.$current[$below]->code.'. Mỗi tủ chỉ đỡ được một tủ.';
            }
            $on[$below] = $id;
        }

        if (! $on) {
            return null;
        }

        $auto = \App\Support\ShelfStack::autoHeights(array_keys($plans));

        foreach ($plans as $id => $plan) {
            $height = 0.0;
            $seen = [];
            for ($at = $id; $at !== null; $at = $plans[$at]['layout_below_id']) {
                if (isset($seen[$at])) {
                    return 'Tủ '.$current[$id]->code.' đang bị xếp chồng vòng tròn. Hãy xếp lại.';
                }
                $seen[$at] = true;
                $height += \App\Support\ShelfStack::height((object) ($plans[$at] + ['id' => $at]), $auto);
            }
            if (count($seen) > 1 && $height > self::LAYOUT_MAX_HEIGHT + 0.001) {
                return 'Chồng tủ có '.$current[$id]->code.' cao '.round($height, 2).' m, vượt quá '.self::LAYOUT_MAX_HEIGHT.' m.';
            }
        }

        return null;
    }

    /** Khung chiếm chỗ của một kệ trên mặt bằng: [trái, trên, phải, dưới] (m). */
    private function footprint(array $plan): array
    {
        $turned = in_array((int) $plan['layout_rotation'], [90, 270], true);
        $w = (float) ($turned ? $plan['layout_depth'] : $plan['layout_width']);
        $d = (float) ($turned ? $plan['layout_width'] : $plan['layout_depth']);
        $x = (float) $plan['layout_x'];
        $y = (float) $plan['layout_y'];

        return [$x - $w / 2, $y - $d / 2, $x + $w / 2, $y + $d / 2];
    }

    /** Số mét làm tròn 2 chữ số, cùng dạng chuỗi với cột decimal để so thay đổi không bị lệch. */
    private function metre($value): string
    {
        return number_format(round((float) $value, 2), 2, '.', '');
    }

    /** Báo sớm mã kệ đã có ngay lúc gõ, thay vì để khai xong cả lưới mới bị từ chối. */
    public function checkCode(Request $request)
    {
        $code = trim((string) $request->input('code'));

        return response()->json([
            'code' => $code,
            'taken' => $code !== '' && DB::table('shelves')->where('code', $code)->exists(),
        ]);
    }

    /**
     * Tạo mới hoặc sửa cấu trúc kệ/tủ theo lưới người dùng vừa khai. Khi tạo mới có thể gửi
     * kèm danh sách `shelves` (mã + tên) để tạo cùng lúc nhiều kệ có chung một cấu trúc.
     */
    public function apply(Request $request)
    {
        $shelfId = $request->input('shelf_id');

        if (! user_can($shelfId ? md_perm('zone', 'update') : md_perm('zone', 'create'))) {
            return $this->fail('Bạn không có quyền thực hiện thao tác này.', 403);
        }

        $batch = ! $shelfId && is_array($request->input('shelves'));
        // Tạo nhiều kệ: mỗi kệ trong `shelves` mang lưới `columns` riêng; còn lại lưới nằm ở gốc request.
        $grid = $batch ? 'shelves.*.columns' : 'columns';

        $validator = Validator::make($request->all(), [
            'warehouse_id' => ['required', 'integer'],
            'code' => [$shelfId || $batch ? 'nullable' : 'required', 'string', 'max:40'],
            'name' => [$batch ? 'nullable' : 'required', 'string', 'max:255'],
            'tier_order' => ['nullable', 'in:' . implode(',', self::TIER_ORDERS)],
            'shelves' => ['nullable', 'array', 'min:1', 'max:' . self::MAX_BATCH],
            'shelves.*.code' => ['required', 'string', 'max:40'],
            'shelves.*.name' => ['required', 'string', 'max:255'],
            $grid => ['required', 'array', 'min:1', 'max:' . self::MAX_COLUMNS],
            $grid . '.*.position' => ['required', 'integer', 'min:1', 'max:99'],
            $grid . '.*.name' => ['nullable', 'string', 'max:100'],
            $grid . '.*.tiers.*.name' => ['nullable', 'string', 'max:100'],
            $grid . '.*.tiers' => ['required', 'array', 'min:1', 'max:' . self::MAX_TIERS],
            $grid . '.*.tiers.*.position' => ['required', 'integer', 'min:1', 'max:99'],
            $grid . '.*.tiers.*.max' => ['required', 'integer', 'min:1', 'max:' . self::MAX_LOCATIONS],
            $grid . '.*.tiers.*.depth' => ['nullable', 'integer', 'min:1', 'max:' . self::MAX_DEPTH],
            $grid . '.*.tiers.*.layers' => ['nullable', 'integer', 'min:1', 'max:' . self::MAX_LAYERS],
            // Mã tầng (đoạn cuối trong mã tầng/mã vị trí) người dùng tự đặt; để trống = giữ mã đang có / mã mặc định
            $grid . '.*.tiers.*.code' => ['nullable', 'string', 'max:20', 'regex:' . self::SEGMENT_PATTERN],
        ], [
            'code.required' => 'Chưa nhập mã kệ/tủ.',
            'code.max' => 'Mã kệ/tủ tối đa 40 ký tự.',
            'name.required' => 'Chưa nhập tên kệ/tủ.',
            'shelves.max' => 'Tối đa ' . self::MAX_BATCH . ' kệ/tủ mỗi lượt tạo.',
            'shelves.*.code.required' => 'Chưa nhập mã cho một kệ/tủ trong danh sách.',
            'shelves.*.code.max' => 'Mã kệ/tủ tối đa 40 ký tự.',
            'shelves.*.name.required' => 'Chưa nhập tên cho một kệ/tủ trong danh sách.',
            $grid . '.required' => 'Kệ/tủ phải có ít nhất một cột.',
            $grid . '.max' => 'Tối đa ' . self::MAX_COLUMNS . ' cột mỗi kệ/tủ.',
            $grid . '.*.tiers.required' => 'Mỗi cột phải có ít nhất một tầng.',
            $grid . '.*.tiers.max' => 'Tối đa ' . self::MAX_TIERS . ' tầng mỗi cột.',
            $grid . '.*.tiers.*.max.min' => 'Mỗi tầng phải có ít nhất 1 ô theo chiều ngang.',
            $grid . '.*.tiers.*.max.max' => 'Tối đa ' . self::MAX_LOCATIONS . ' ô theo chiều ngang mỗi tầng.',
            $grid . '.*.tiers.*.depth.min' => 'Mỗi tầng phải có ít nhất 1 dãy theo chiều sâu.',
            $grid . '.*.tiers.*.depth.max' => 'Tối đa ' . self::MAX_DEPTH . ' dãy theo chiều sâu mỗi tầng.',
            $grid . '.*.tiers.*.layers.min' => 'Mỗi ô phải có ít nhất 1 lớp.',
            $grid . '.*.tiers.*.layers.max' => 'Tối đa ' . self::MAX_LAYERS . ' lớp chồng mỗi ô.',
            $grid . '.*.tiers.*.code.max' => 'Mã tầng tối đa 20 ký tự.',
            $grid . '.*.tiers.*.code.regex' => 'Mã tầng chỉ gồm chữ không dấu, số và dấu . _ - (không có khoảng trắng, không có dấu /).',
        ]);

        if ($validator->fails()) {
            return $this->fail($validator->errors()->first());
        }

        $warehouse = $this->warehouse($request->input('warehouse_id'));

        if (! $warehouse) {
            return $this->fail('Không tìm thấy kho/phòng.', 404);
        }

        $shelf = null;
        $existingColumns = collect();
        $existingTiers = collect();
        $existingCells = collect();

        if ($shelfId) {
            $shelf = $this->shelf($shelfId);

            if (! $shelf) {
                return $this->fail('Không tìm thấy kệ/tủ.', 404);
            }

            $targets = [[
                'code' => trim((string) $request->input('code')) ?: $shelf->code,
                'name' => trim((string) $request->input('name')),
                'wanted' => $this->wantedGrid($request->input('columns')),
                'names' => $this->namesGrid($request->input('columns')),
            ]];

            // Đổi mã kệ: mã cột/tầng/vị trí con đổi tiền tố theo; kiểm trùng trước khi ghi.
            $rename = $this->renamePlan($shelf, $targets[0]['code']);
            if (is_string($rename)) {
                return $this->fail($rename);
            }

            $existingColumns = DB::table('columns')
                ->where('shelf_id', $shelf->id)->whereNotNull('position')
                ->get()->keyBy('position');
            $existingTiers = DB::table('tiers')
                ->where('shelf_id', $shelf->id)->whereNotNull('position')
                ->get()->groupBy('column_id')->map(fn ($rows) => $rows->keyBy('position'));
            $existingCells = DB::table('locations')
                ->where('shelf_id', $shelf->id)->whereNotNull('position')
                ->get(['id', 'code', 'tier_id', 'position', 'depth', 'layer', 'status_id'])
                ->groupBy('tier_id');

            // Các bước kiểm/ghi phía sau đọc mã con từ đây, nên áp mã mới vào bản đọc luôn.
            foreach ([[$existingColumns, 'columns'], [$existingTiers->flatten(), 'tiers'], [$existingCells->flatten(), 'locations']] as [$list, $table]) {
                foreach ($list as $row) {
                    if (isset($rename[$table][$row->id])) {
                        $row->code = $rename[$table][$row->id];
                    }
                }
            }
        } else {
            $rows = $batch
                ? $request->input('shelves')
                : [$request->only('code', 'name') + ['columns' => $request->input('columns')]];
            $targets = array_map(fn ($row) => [
                'code' => trim((string) ($row['code'] ?? '')),
                'name' => trim((string) ($row['name'] ?? '')),
                'wanted' => $this->wantedGrid($row['columns']),
                'names' => $this->namesGrid($row['columns']),
            ], array_values($rows));

            $codes = array_column($targets, 'code');
            $repeated = array_unique(array_diff_assoc($codes, array_unique($codes)));
            if ($repeated) {
                return $this->fail('Mã kệ/tủ bị lặp trong danh sách: ' . implode(', ', $repeated) . '.');
            }

            $taken = DB::table('shelves')->whereIn('code', $codes)->pluck('code');
            if ($taken->isNotEmpty()) {
                return $this->fail('Mã kệ/tủ ' . $taken->implode(', ') . ' đã tồn tại. Hãy đổi mã kệ.');
            }
        }

        $cells = array_sum(array_map(fn ($target) => $this->gridCells($target['wanted']), $targets));
        if ($cells > self::MAX_CELLS) {
            return $this->fail((count($targets) > 1 ? 'Các kệ này' : 'Kệ này') . ' sẽ có '
                . number_format($cells, 0, ',', '.') . ' vị trí, vượt mức '
                . number_format(self::MAX_CELLS, 0, ',', '.') . ' cho một lượt lưu.');
        }

        // Kiểm hết trước khi ghi bất cứ thứ gì, để không lưu được một nửa.
        if ($blocked = $this->blockedCells($targets[0]['wanted'], $existingColumns, $existingTiers, $existingCells)) {
            return $this->fail('Không thể thu nhỏ/gỡ: các ô bị loại bỏ đang có lô hàng. '
                . implode(' | ', $blocked) . '. Vui lòng chuyển hàng đi trước.');
        }

        // Dự tính mọi mã sẽ sinh ra, mã unique toàn bảng nên phải chắc chưa bị bản ghi khác chiếm.
        $newCodes = ['columns' => [], 'tiers' => [], 'locations' => []];

        foreach ($targets as $target) {
            foreach ($this->plannedCodes($target['code'], $target['wanted'], $target['names']['segments'], $existingColumns, $existingTiers, $existingCells) as $table => $codes) {
                array_push($newCodes[$table], ...$codes);
            }
        }

        foreach ($newCodes as $table => $codes) {
            $repeated = array_unique(array_diff_assoc($codes, array_unique($codes)));
            if ($repeated) {
                $label = ['columns' => 'cột', 'tiers' => 'tầng', 'locations' => 'vị trí'][$table];

                return $this->fail('Mã ' . $label . ' bị trùng trong lượt lưu: ' . implode(', ', array_slice($repeated, 0, 5))
                    . '. Hãy đặt mã tầng khác nhau trong cùng một cột.');
            }

            foreach (array_chunk($codes, 1000) as $chunk) {
                $clash = DB::table($table)->whereIn('code', $chunk)->limit(5)->pluck('code');

                if ($clash->isNotEmpty()) {
                    $label = ['columns' => 'cột', 'tiers' => 'tầng', 'locations' => 'vị trí'][$table];

                    return $this->fail('Mã ' . $label . ' đã tồn tại: ' . $clash->implode(', ') . '. '
                        . ($table === 'tiers'
                            ? 'Hãy chọn mã tầng khác (bấm vào tên tầng để đổi).'
                            : 'Hãy đổi mã kệ hoặc sửa bản ghi trùng ở tab Danh sách định khu.'));
                }
            }
        }

        $context = [
            'department_id' => $this->departmentId(),
            // Sửa kệ có sẵn thì cấp con mới đi theo kho của chính kệ đó
            'warehouse_id' => $shelf && $shelf->warehouse_id ? (int) $shelf->warehouse_id : (int) $warehouse->id,
            'actor' => $this->actor(),
            'now' => now(),
            'tier_order' => $request->input('tier_order') ?: ($shelf->tier_order ?? self::TIER_ORDERS[0]),
        ];

        $rename = $rename ?? [];

        $results = DB::transaction(function () use (
            $shelf, $targets, $rename, $existingColumns, $existingTiers, $existingCells, $context
        ) {
            $renamed = $rename ? $this->applyRename($rename) : 0;

            return array_map(fn ($target) => $this->writeShelf(
                $shelf, $target['code'], $target['name'], $target['wanted'], $target['names'],
                $existingColumns, $existingTiers, $existingCells, $context + ['renamed_codes' => $renamed]
            ), $targets);
        });

        if (count($results) === 1) {
            $message = 'Đã lưu cấu trúc kệ/tủ ' . $targets[0]['code']
                . ($results[0]['summary'] ? ': ' . $results[0]['summary'] . '.' : '.');
        } else {
            $message = 'Đã tạo ' . count($results) . ' kệ/tủ: ' . implode(', ', array_column($targets, 'code'))
                . ' (' . number_format($cells, 0, ',', '.') . ' vị trí).';
        }

        return response()->json([
            'ok' => true,
            'shelf_id' => $results[0]['shelf_id'],
            'shelf_ids' => array_column($results, 'shelf_id'),
            'message' => $message,
        ]);
    }

    /**
     * Tên cột/tầng và mã tầng người dùng đặt trên lưới:
     * ['columns' => [cột => tên], 'tiers' => [cột => [tầng => tên]], 'segments' => [cột => [tầng => mã tầng]]].
     */
    private function namesGrid(array $columns): array
    {
        $names = ['columns' => [], 'tiers' => [], 'segments' => []];

        foreach ($columns as $column) {
            $colPos = (int) $column['position'];
            $names['columns'][$colPos] = trim((string) ($column['name'] ?? ''));

            foreach ($column['tiers'] as $tier) {
                $names['tiers'][$colPos][(int) $tier['position']] = trim((string) ($tier['name'] ?? ''));
                $names['segments'][$colPos][(int) $tier['position']] = trim((string) ($tier['code'] ?? ''));
            }
        }

        return $names;
    }

    /**
     * Mã tầng sau lượt lưu: mã tự đặt ghép sau mã cột, không đặt thì tầng có sẵn giữ mã cũ,
     * tầng mới lấy số thứ tự. Trả về [mã tầng, mã cũ nếu tầng có sẵn bị đổi mã / null].
     */
    private function tierCodeFor(string $columnCode, int $tierPos, $tier, string $segment): array
    {
        if ($segment === '') {
            return [$tier ? $tier->code : $columnCode . '/' . $this->seg($tierPos), null];
        }

        $code = $columnCode . '/' . $segment;

        return [$code, $tier && $tier->code !== $code ? $tier->code : null];
    }

    /** Đổi tiền tố mã của một vị trí con khi tầng đổi mã. */
    private function retag(string $code, string $oldTierCode, string $newTierCode): string
    {
        return str_starts_with($code, $oldTierCode . '/') ? $newTierCode . substr($code, strlen($oldTierCode)) : $code;
    }

    /** Đổi mã một tầng có sẵn cùng mã mọi vị trí con của nó; trả về số bản ghi đã đổi mã. */
    private function retagTier($tier, string $newCode, array $context): int
    {
        $stamp = ['updated_by' => $context['actor'], 'updated_at' => $context['now']];
        $count = 0;

        foreach (DB::table('locations')->where('tier_id', $tier->id)->get(['id', 'code']) as $cell) {
            $code = $this->retag((string) $cell->code, (string) $tier->code, $newCode);
            if ($code !== $cell->code) {
                DB::table('locations')->where('id', $cell->id)->update(['code' => $code] + $stamp);
                $count++;
            }
        }

        DB::table('tiers')->where('id', $tier->id)->update(['code' => $newCode] + $stamp);

        return $count + 1;
    }

    /** Lưới người dùng gửi lên -> wanted[cột][tầng] = [số ô ngang, số dãy sâu, số lớp chồng], đã sắp theo vị trí. */
    private function wantedGrid(array $columns): array
    {
        $wanted = [];
        foreach ($columns as $column) {
            $tiers = [];
            foreach ($column['tiers'] as $tier) {
                $tiers[(int) $tier['position']] = [
                    (int) $tier['max'],
                    max(1, (int) ($tier['depth'] ?? 1)),
                    max(1, (int) ($tier['layers'] ?? 1)),
                ];
            }
            ksort($tiers);
            $wanted[(int) $column['position']] = $tiers;
        }
        ksort($wanted);

        return $wanted;
    }

    /** Tổng số ô của một lưới wanted. */
    private function gridCells(array $wanted): int
    {
        $total = 0;
        foreach ($wanted as $tiers) {
            foreach ($tiers as [$width, $depth, $layers]) {
                $total += $width * $depth * $layers;
            }
        }

        return $total;
    }

    /** Các mã cột/tầng/vị trí chưa có mà lượt lưu này sẽ sinh ra cho một kệ. */
    private function plannedCodes(string $shelfCode, array $wanted, array $segments, $existingColumns, $existingTiers, $existingCells): array
    {
        $newCodes = ['columns' => [], 'tiers' => [], 'locations' => []];

        foreach ($wanted as $colPos => $tiers) {
            $column = $existingColumns->get($colPos);
            $colCode = $column ? $column->code : $shelfCode . '/' . $this->seg($colPos);

            if (! $column) {
                $newCodes['columns'][] = $colCode;
            }

            foreach ($tiers as $tierPos => [$width, $depth, $layers]) {
                $tier = $column ? optional($existingTiers->get($column->id))->get($tierPos) : null;
                [$tierCode, $oldCode] = $this->tierCodeFor($colCode, $tierPos, $tier, $segments[$colPos][$tierPos] ?? '');

                if (! $tier || $oldCode) {
                    $newCodes['tiers'][] = $tierCode;
                }

                $cells = $tier ? $this->retagged($existingCells[$tier->id] ?? collect(), $oldCode, $tierCode) : collect();

                // Tầng có sẵn đổi mã: mọi vị trí con đổi tiền tố theo, phải chắc mã mới chưa bị chiếm
                if ($oldCode) {
                    foreach ($cells as $cell) {
                        $newCodes['locations'][] = $cell->code;
                    }
                }

                $have = $this->cellKeys($cells);
                $bases = $this->cellBases($cells);

                for ($l = 1; $l <= $layers; $l++) {
                    for ($d = 1; $d <= $depth; $d++) {
                        for ($p = 1; $p <= $width; $p++) {
                            if (! isset($have[$this->cellKey($p, $d, $l)])) {
                                $newCodes['locations'][] = $this->layerCode($bases[$p . ':' . $d] ?? $this->locationCode($tierCode, $p, $d), $l, $layers);
                            }
                        }
                    }
                }

                // Tầng chuyển giữa 1 lớp và nhiều lớp: mã ô lớp 1 thêm / bỏ đoạn ".1"
                foreach ($this->layerRenames($cells, $width, $depth, $layers) as $code) {
                    $newCodes['locations'][] = $code;
                }
            }
        }

        return $newCodes;
    }

    /** Ghi một kệ (tạo mới khi $shelf = null) theo lưới $wanted. Gọi bên trong transaction. */
    private function writeShelf($shelf, string $shelfCode, string $name, array $wanted, array $names, $existingColumns, $existingTiers, $existingCells, array $context): array
    {
        $totals = [
            'code_changed' => 0, 'renamed_codes' => (int) ($context['renamed_codes'] ?? 0),
            'columns_added' => 0, 'columns_removed' => 0,
            'tiers_added' => 0, 'tiers_removed' => 0,
            'created' => 0, 'locked' => 0, 'unlocked' => 0, 'renamed' => 0,
        ];

        if ($shelf) {
            $shelfId = $shelf->id;
            $changes = [];

            if ($shelf->code !== $shelfCode) {
                $changes['code'] = $shelfCode;
                $totals['code_changed'] = 1;
            }
            if ($shelf->name !== $name) {
                $changes['name'] = $name;
            }
            if ((int) $shelf->status_id !== 1) {
                $changes['status_id'] = 1;
            }
            if (($shelf->tier_order ?? '') !== $context['tier_order']) {
                $changes['tier_order'] = $context['tier_order'];
            }
            if ($changes) {
                DB::table('shelves')->where('id', $shelfId)->update($changes + [
                    'updated_by' => $context['actor'],
                    'updated_at' => $context['now'],
                ]);
            }
        } else {
            $shelfId = DB::table('shelves')->insertGetId([
                'code' => $shelfCode,
                'name' => $name,
                'department_id' => $context['department_id'],
                'warehouse_id' => $context['warehouse_id'],
                'tier_order' => $context['tier_order'],
                'status_id' => 1,
                'created_by' => $context['actor'],
                'created_at' => $context['now'],
                'updated_at' => $context['now'],
            ]);
        }

        foreach ($wanted as $colPos => $tiers) {
            $column = $existingColumns->get($colPos);

            $columnName = ($names['columns'][$colPos] ?? '') ?: 'Cột ' . $this->seg($colPos);

            if ($column) {
                $columnId = $column->id;
                $columnCode = $column->code;
                $this->reopen('columns', $column, $context);
                $totals['renamed'] += $this->rename('columns', $column, $names['columns'][$colPos] ?? '', $context);
            } else {
                $columnCode = $shelfCode . '/' . $this->seg($colPos);
                $columnId = DB::table('columns')->insertGetId([
                    'code' => $columnCode,
                    'name' => $columnName,
                    'department_id' => $context['department_id'],
                    'warehouse_id' => $context['warehouse_id'],
                    'shelf_id' => $shelfId,
                    'position' => $colPos,
                    'status_id' => 1,
                    'created_by' => $context['actor'],
                    'created_at' => $context['now'],
                    'updated_at' => $context['now'],
                ]);
                $totals['columns_added']++;
            }

            $oldTiers = $column ? ($existingTiers->get($column->id) ?? collect()) : collect();

            foreach ($tiers as $tierPos => [$width, $depth, $layers]) {
                $tier = $oldTiers->get($tierPos);

                $tierName = $names['tiers'][$colPos][$tierPos] ?? '';
                [$tierCode, $oldCode] = $this->tierCodeFor($columnCode, $tierPos, $tier, $names['segments'][$colPos][$tierPos] ?? '');

                if ($tier) {
                    $tierId = $tier->id;
                    $this->reopen('tiers', $tier, $context);
                    $totals['renamed'] += $this->rename('tiers', $tier, $tierName, $context);
                    if ($oldCode) {
                        $totals['renamed_codes'] += $this->retagTier($tier, $tierCode, $context);
                    }
                } else {
                    $tierId = DB::table('tiers')->insertGetId([
                        'code' => $tierCode,
                        'name' => $tierName ?: 'Tầng ' . $this->seg($tierPos),
                        'department_id' => $context['department_id'],
                        'warehouse_id' => $context['warehouse_id'],
                        'shelf_id' => $shelfId,
                        'column_id' => $columnId,
                        'position' => $tierPos,
                        'status_id' => 1,
                        'created_by' => $context['actor'],
                        'created_at' => $context['now'],
                        'updated_at' => $context['now'],
                    ]);
                    $totals['tiers_added']++;
                }

                // retagTier vừa đổi mã trong CSDL: bản đọc cũng mang mã mới để tính mã lớp
                $cells = $tier ? $this->retagged($existingCells[$tier->id] ?? collect(), $oldCode, $tierCode) : collect();
                $changes = $this->syncTier($shelfId, $columnId, $tierId, $tierCode, $cells, $width, $depth, $layers, $context);

                foreach ($changes as $key => $value) {
                    $totals[$key] += $value;
                }
            }

            // Tầng bị gỡ khỏi lưới: khoá lại, không xoá, vì mã và lịch sử vẫn phải tra được.
            foreach ($oldTiers as $tierPos => $tier) {
                if (isset($tiers[$tierPos])) {
                    continue;
                }
                $totals['locked'] += $this->lockTier($tier, $context);
                if ((int) $tier->status_id === 1) {
                    $totals['tiers_removed']++;
                }
            }
        }

        // Cột bị gỡ khỏi lưới: khoá cột cùng toàn bộ tầng và vị trí bên dưới.
        foreach ($existingColumns as $colPos => $column) {
            if (isset($wanted[$colPos])) {
                continue;
            }

            foreach ($existingTiers->get($column->id) ?? collect() as $tier) {
                $totals['locked'] += $this->lockTier($tier, $context);
            }

            if ((int) $column->status_id === 1) {
                DB::table('columns')->where('id', $column->id)->update([
                    'status_id' => 0,
                    'updated_by' => $context['actor'],
                    'updated_at' => $context['now'],
                ]);
                $totals['columns_removed']++;
            }
        }

        $summary = $this->describe($totals);
        $fields = ['code' => 'Mã kệ/tủ', 'name' => 'Tên kệ/tủ', 'warehouse_id' => 'Kho/Phòng'];
        $maps = ['warehouse_id' => DB::table('warehouses')
            ->where('id', $context['warehouse_id'])
            ->get(['id', 'code', 'name'])
            ->mapWithKeys(fn ($row) => [$row->id => $row->code . ' - ' . $row->name])
            ->all()];

        DataMasterHistory::record(
            'shelves',
            $shelfId,
            $shelf ? 'Cập nhật' : 'Thêm mới',
            ($shelf ? 'Sửa cấu trúc kệ/tủ ' : 'Tạo cấu trúc kệ/tủ ') . $shelfCode . ': '
                . count($wanted) . ' cột, ' . array_sum(array_map('count', $wanted)) . ' tầng'
                . ($summary ? ' (' . $summary . ')' : '') . '.',
            $fields,
            $maps
        );

        AuditTrialController::log(
            $shelf ? 'Sửa cấu trúc kệ/tủ' : 'Tạo cấu trúc kệ/tủ',
            'shelves',
            $shelfId,
            $shelf ? $shelf->code . ' - ' . $shelf->name : 'NA',
            $shelfCode . ' - ' . $name . ': ' . count($wanted) . ' cột' . ($summary ? ', ' . $summary : '')
        );

        return ['shelf_id' => $shelfId, 'summary' => $summary];
    }

    /**
     * Đưa lưới vị trí của một tầng về $width ô ngang × $depth dãy sâu × $layers lớp chồng: tạo ô còn
     * thiếu, mở lại các ô vừa lọt vào lưới mà nằm ngoài sức chứa cũ, khoá ô nằm ngoài lưới mới. Ô người
     * dùng chủ động khoá nằm trong sức chứa cũ giữ nguyên. Tầng chuyển giữa 1 lớp và nhiều lớp thì mã ô
     * lớp 1 thêm / bỏ đoạn ".1" cho khớp các lớp trên.
     */
    private function syncTier(int $shelfId, int $columnId, int $tierId, string $tierCode, $cells, int $width, int $depth, int $layers, array $context): array
    {
        $changes = ['created' => 0, 'locked' => 0, 'unlocked' => 0, 'renamed_codes' => 0];
        $open = $cells->where('status_id', 1);
        $oldWidth = (int) $open->max('position');
        $oldDepth = (int) $open->max(fn ($cell) => $this->depthOf($cell));
        $oldLayers = (int) $open->max(fn ($cell) => $this->layerOf($cell));
        $have = $this->cellKeys($cells);
        $bases = $this->cellBases($cells);

        $rows = [];
        for ($l = 1; $l <= $layers; $l++) {
            for ($d = 1; $d <= $depth; $d++) {
                for ($p = 1; $p <= $width; $p++) {
                    if (isset($have[$this->cellKey($p, $d, $l)])) {
                        continue;
                    }
                    $rows[] = [
                        'code' => $this->layerCode($bases[$p . ':' . $d] ?? $this->locationCode($tierCode, $p, $d), $l, $layers),
                        'department_id' => $context['department_id'],
                        'warehouse_id' => $context['warehouse_id'],
                        'shelf_id' => $shelfId,
                        'column_id' => $columnId,
                        'tier_id' => $tierId,
                        'position' => $p,
                        'depth' => $d,
                        'layer' => $l,
                        'status_id' => 1,
                        'created_by' => $context['actor'],
                        'created_at' => $context['now'],
                        'updated_at' => $context['now'],
                    ];
                }
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('locations')->insert($chunk);
        }
        $changes['created'] = count($rows);

        $stamp = ['updated_by' => $context['actor'], 'updated_at' => $context['now']];

        $changes['unlocked'] = DB::table('locations')
            ->where('tier_id', $tierId)
            ->where('status_id', '<>', 1)
            ->where('position', '<=', $width)
            ->where('depth', '<=', $depth)
            ->where('layer', '<=', $layers)
            ->where(fn ($q) => $q->where('position', '>', $oldWidth)
                ->orWhere('depth', '>', $oldDepth)
                ->orWhere('layer', '>', $oldLayers))
            ->update(['status_id' => 1] + $stamp);

        $changes['locked'] = DB::table('locations')
            ->where('tier_id', $tierId)
            ->where('status_id', 1)
            ->where(fn ($q) => $q->where('position', '>', $width)
                ->orWhere('depth', '>', $depth)
                ->orWhere('layer', '>', $layers))
            ->update(['status_id' => 0] + $stamp);

        foreach ($this->layerRenames($cells, $width, $depth, $layers) as $id => $code) {
            DB::table('locations')->where('id', $id)->update(['code' => $code] + $stamp);
            $changes['renamed_codes']++;
        }

        return $changes;
    }

    /** Khoá của một ô trên lưới tầng: "<ô ngang>:<dãy sâu>", lớp chồng từ 2 trở lên thêm ":<lớp>". */
    private function cellKey(int $position, int $depth, int $layer = 1): string
    {
        return $position . ':' . $depth . ($layer > 1 ? ':' . $layer : '');
    }

    private function keyOf($cell): string
    {
        return $this->cellKey((int) $cell->position, $this->depthOf($cell), $this->layerOf($cell));
    }

    /** Tập khoá ô đã có của một tầng (kể cả ô đang khoá). */
    private function cellKeys($cells): array
    {
        $keys = [];
        foreach ($cells as $cell) {
            $keys[$this->keyOf($cell)] = true;
        }

        return $keys;
    }

    private function depthOf($cell): int
    {
        return max(1, (int) ($cell->depth ?? 1));
    }

    private function layerOf($cell): int
    {
        return max(1, (int) ($cell->layer ?? 1));
    }

    /** Bản sao các ô của tầng mang mã đã đổi tiền tố theo mã tầng mới ($oldCode null = giữ nguyên). */
    private function retagged($cells, ?string $oldCode, string $tierCode)
    {
        if (! $oldCode) {
            return $cells;
        }

        return $cells->map(function ($cell) use ($oldCode, $tierCode) {
            $copy = clone $cell;
            $copy->code = $this->retag((string) $cell->code, $oldCode, $tierCode);

            return $copy;
        });
    }

    /**
     * Mã gốc (chưa có đoạn lớp) của từng ô "<ngang>:<sâu>" lấy từ vị trí lớp 1 đang có, để các lớp trên
     * nối tiếp đúng mã ô kể cả mã cũ tự đặt. Lớp 1 mang dạng dài "<gốc>.1" khi lớp 2 cùng ô là "<gốc>.2".
     */
    private function cellBases($cells): array
    {
        $codes = [];
        foreach ($cells as $cell) {
            $codes[$this->keyOf($cell)] = (string) $cell->code;
        }

        $bases = [];
        foreach ($cells as $cell) {
            if ($this->layerOf($cell) !== 1) {
                continue;
            }
            $p = (int) $cell->position;
            $d = $this->depthOf($cell);
            $code = (string) $cell->code;
            $upper = $codes[$this->cellKey($p, $d, 2)] ?? null;

            if ($upper !== null && str_ends_with($code, '.1') && $upper === substr($code, 0, -2) . '.2') {
                $code = substr($code, 0, -2);
            }
            $bases[$p . ':' . $d] = $code;
        }

        return $bases;
    }

    /** Mã vị trí của lớp $layer trong ô có mã gốc $base: tầng nhiều lớp thì mọi lớp có đoạn ".<lớp>". */
    private function layerCode(string $base, int $layer, int $layers): string
    {
        return $layers > 1 || $layer > 1 ? $base . '.' . $layer : $base;
    }

    /** [id => mã mới] các ô lớp 1 còn trong lưới cần đổi mã vì tầng chuyển giữa 1 lớp và nhiều lớp. */
    private function layerRenames($cells, int $width, int $depth, int $layers): array
    {
        $bases = $this->cellBases($cells);
        $renames = [];

        foreach ($cells as $cell) {
            $p = (int) $cell->position;
            $d = $this->depthOf($cell);
            if ($this->layerOf($cell) !== 1 || $p > $width || $d > $depth || ! isset($bases[$p . ':' . $d])) {
                continue;
            }
            $code = $this->layerCode($bases[$p . ':' . $d], 1, $layers);
            if ($code !== (string) $cell->code) {
                $renames[$cell->id] = $code;
            }
        }

        return $renames;
    }

    /** Mã vị trí: <mã tầng>/<số ô ngang 2 chữ số>-<số dãy sâu>, ví dụ 01/01/01/03/05.2. */
    private function locationCode(string $tierCode, int $position, int $depth): string
    {
        return $tierCode . '/' . str_pad((string) $position, 2, '0', STR_PAD_LEFT) . '.' . $depth;
    }

    /** Khoá một tầng cùng các vị trí đang mở của nó, trả về số vị trí vừa khoá. */
    private function lockTier($tier, array $context): int
    {
        $stamp = ['status_id' => 0, 'updated_by' => $context['actor'], 'updated_at' => $context['now']];

        $locked = DB::table('locations')
            ->where('tier_id', $tier->id)
            ->where('status_id', 1)
            ->update($stamp);

        if ((int) $tier->status_id === 1) {
            DB::table('tiers')->where('id', $tier->id)->update($stamp);
        }

        return $locked;
    }

    /** Cột/tầng từng bị gỡ nay được thêm lại thì mở dùng trở lại. */
    private function reopen(string $table, $row, array $context): void
    {
        if ((int) $row->status_id !== 1) {
            DB::table($table)->where('id', $row->id)->update([
                'status_id' => 1,
                'updated_by' => $context['actor'],
                'updated_at' => $context['now'],
            ]);
        }
    }

    /** Các ô đang có lô hàng mà lượt lưu này sẽ khoá (thu nhỏ tầng, gỡ tầng, gỡ cột). */
    private function blockedCells(array $wanted, $columns, $tiers, $cells): array
    {
        $doomed = [];

        foreach ($columns as $colPos => $column) {
            foreach ($tiers->get($column->id) ?? collect() as $tierPos => $tier) {
                [$width, $depth, $layers] = $wanted[$colPos][$tierPos] ?? [0, 0, 0];

                foreach ($cells[$tier->id] ?? collect() as $cell) {
                    if ((int) $cell->status_id === 1
                        && ((int) $cell->position > $width || $this->depthOf($cell) > $depth || $this->layerOf($cell) > $layers)) {
                        $doomed[$cell->id] = $cell->code;
                    }
                }
            }
        }

        if (! $doomed) {
            return [];
        }

        $busy = $this->busyIds(array_keys($doomed));
        $codes = array_values(array_intersect_key($doomed, $busy));
        sort($codes);

        return $codes
            ? [count($codes) . ' vị trí (' . implode(', ', array_slice($codes, 0, 5)) . (count($codes) > 5 ? '...' : '') . ')']
            : [];
    }

    /** Tập id vị trí (trong $ids, hoặc toàn bộ nếu null) đang có lô hàng còn hiệu lực. */
    private function busyIds(?array $ids = null): array
    {
        if ($ids !== null && ! $ids) {
            return [];
        }

        $busy = [];

        foreach (self::LOT_TABLES as $table) {
            foreach (array_chunk($ids ?? [null], 1000) as $chunk) {
                $query = DB::table($table)->whereNotNull('location_id')->where('status_id', 1);
                if ($ids !== null) {
                    $query->whereIn('location_id', $chunk);
                }
                foreach ($query->distinct()->pluck('location_id') as $id) {
                    $busy[(int) $id] = true;
                }
            }
        }

        return $busy;
    }

    /** Số vị trí đang mở và số vị trí có hàng, gom theo $groupColumn (warehouse_id / shelf_id). */
    private function locationStats(string $groupColumn, array $groupIds): array
    {
        if (! $groupIds) {
            return [];
        }

        $locations = DB::table('locations')
            ->whereIn($groupColumn, $groupIds)
            ->where('status_id', 1)
            ->get(['id', $groupColumn]);

        $busy = $this->busyIds($locations->pluck('id')->all());
        $stats = [];

        foreach ($locations as $location) {
            $key = $location->$groupColumn;
            $stats[$key]['total'] = ($stats[$key]['total'] ?? 0) + 1;
            $stats[$key]['used'] = ($stats[$key]['used'] ?? 0) + (isset($busy[$location->id]) ? 1 : 0);
        }

        return $stats;
    }

    /** Mã kệ tiếp theo trong kho: <mã kho>/<số kệ lớn nhất + 1>, ví dụ 01/05 -> 01/06. */
    private function suggestShelfCode($warehouse, array $codes): string
    {
        $prefix = $warehouse->code . '/';
        $highest = 0;

        foreach ($codes as $code) {
            if (str_starts_with($code, $prefix) && preg_match('/^(\d+)$/', substr($code, strlen($prefix)), $m)) {
                $highest = max($highest, (int) $m[1]);
            }
        }

        $next = $prefix . $this->seg($highest + 1);

        return DB::table('shelves')->where('code', $next)->exists() ? '' : $next;
    }

    /** Đổi tên hiển thị của một cột/tầng có sẵn (mã giữ nguyên); trả về 1 nếu có đổi. */
    private function rename(string $table, $row, string $name, array $context): int
    {
        if ($name === '' || $name === (string) $row->name) {
            return 0;
        }

        DB::table($table)->where('id', $row->id)->update([
            'name' => $name,
            'updated_by' => $context['actor'],
            'updated_at' => $context['now'],
        ]);

        return 1;
    }

    private function describe(array $totals): string
    {
        $labels = [
            'code_changed' => 'đổi mã kệ',
            'renamed_codes' => 'đổi mã %d cột/tầng/vị trí con',
            'renamed' => 'đổi tên %d cột/tầng',
            'columns_added' => 'thêm %d cột',
            'columns_removed' => 'gỡ %d cột',
            'tiers_added' => 'thêm %d tầng',
            'tiers_removed' => 'gỡ %d tầng',
            'created' => 'tạo %d vị trí',
            'locked' => 'khoá %d vị trí',
            'unlocked' => 'mở lại %d vị trí',
        ];

        $parts = [];
        foreach ($labels as $key => $format) {
            if (! empty($totals[$key])) {
                $parts[] = sprintf($format, $totals[$key]);
            }
        }

        return implode(', ', $parts);
    }

    /** Số thứ tự trong mã: 2 chữ số (01..99), vượt 99 thì giữ nguyên (100, 101...). */
    private function seg(int $position): string
    {
        return str_pad((string) $position, 2, '0', STR_PAD_LEFT);
    }

    private function warehouse($id)
    {
        return DB::table('warehouses')
            ->where('id', $id)
            ->where('department_id', $this->departmentId())
            ->first();
    }

    private function shelf($id)
    {
        return DB::table('shelves')
            ->where('id', $id)
            ->where('department_id', $this->departmentId())
            ->first();
    }

    private function departmentId()
    {
        return session('user')['selected_department_id'];
    }

    private function actor(): string
    {
        return \App\Support\Signer::actor();
    }

    private function fail(string $message, int $status = 422)
    {
        return response()->json(['message' => $message], $status);
    }
}
