<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Cột "Bộ Phận Tạo" ở Danh mục công ty Vật Tư / Hoá Chất / Chất Chuẩn.
 *
 * Danh mục công ty dùng chung toàn công ty nhưng do từng phòng ban khai: mỗi dòng lịch sử
 * (*_category_histories) ghi phòng ban đang chọn lúc thao tác vào cột department_id
 * (currentDepartmentId(), gọi trong writeHistory() của từng controller).
 *
 * - Bộ phận tạo      : phòng của dòng lịch sử "Thêm mới" đầu tiên.
 * - Bộ phận cập nhật : các phòng đã sửa danh mục sau đó (Cập nhật, Điều chỉnh thời gian đặt hàng,
 *                      Khai báo / Sửa khai báo Cổng TTQG...). Phê duyệt, Khoá / Mở khoá không tính
 *                      là cập nhật nội dung nên không đưa vào.
 *
 * Lịch sử ghi trước 14/12/2026 không có phòng: dòng nạp từ phần mềm cũ hiện nguồn nạp
 * (CMS 3.0, SMS 2.0, Khởi tạo dữ liệu), còn lại hiện "Chưa ghi nhận".
 */
class CategoryDepartmentTrail
{
    /** Loại danh mục => [bảng lịch sử, cột khoá về danh mục] */
    private const HISTORIES = [
        'material' => ['material_category_histories', 'material_category_id'],
        'chemical' => ['chemical_category_histories', 'chemical_category_id'],
        'standard' => ['standard_category_histories', 'standard_category_id'],
    ];

    private const ACTION_CREATE = 'Thêm mới';

    /** Thao tác không phải cập nhật nội dung danh mục */
    private const NOT_UPDATE = ['Thêm mới', 'Phê duyệt', 'Từ chối', 'Khoá', 'Mở khoá'];

    /** Phòng ban đang chọn của người thao tác - ghi vào department_id của dòng lịch sử. */
    public static function currentDepartmentId(): ?int
    {
        $id = (int) (session('user')['selected_department_id'] ?? 0);

        return $id > 0 ? $id : null;
    }

    /**
     * Bộ phận tạo + các bộ phận cập nhật của từng mã danh mục.
     *
     * @param  string  $type  material | chemical | standard
     * @return array<int, array{creator: ?array, source: ?string, created_by: ?string, created_at: ?string, updaters: array}>
     */
    public static function byCategory(string $type): array
    {
        [$table, $foreignKey] = self::HISTORIES[$type];

        $rows = DB::table($table)
            ->leftJoin('deparments', $table.'.department_id', '=', 'deparments.id')
            ->select(
                $table.'.'.$foreignKey.' as category_id',
                $table.'.action',
                $table.'.department_id',
                $table.'.created_by',
                $table.'.created_at',
                $table.'.change_note',
                'deparments.name as department_name',
                'deparments.shortName as department_short'
            )
            ->where(function ($query) use ($table) {
                $query->where($table.'.action', self::ACTION_CREATE)
                    ->orWhere(function ($sub) use ($table) {
                        $sub->whereNotNull($table.'.department_id')
                            ->whereNotIn($table.'.action', self::NOT_UPDATE);
                    });
            })
            ->orderBy($table.'.id')
            ->get();

        $trail = [];

        foreach ($rows as $row) {
            $id = (int) $row->category_id;
            $trail[$id] ??= ['creator' => null, 'source' => null, 'created_by' => null, 'created_at' => null, 'updaters' => [], 'has_create' => false];

            if ($row->action === self::ACTION_CREATE) {
                // Chỉ lấy lần tạo đầu tiên
                if (! $trail[$id]['has_create']) {
                    $trail[$id]['has_create'] = true;
                    $trail[$id]['creator'] = $row->department_id ? self::department($row) : null;
                    $trail[$id]['source'] = $row->department_id ? null : self::sourceOf($row);
                    $trail[$id]['created_by'] = $row->created_by;
                    $trail[$id]['created_at'] = $row->created_at;
                }

                continue;
            }

            $deptId = (int) $row->department_id;
            $updater = $trail[$id]['updaters'][$deptId] ?? self::department($row) + ['times' => 0];
            $updater['times']++;
            $updater['last_by'] = $row->created_by;
            $updater['last_at'] = $row->created_at;
            $trail[$id]['updaters'][$deptId] = $updater;
        }

        foreach ($trail as $id => $entry) {
            // Phòng tạo sửa lại chính mã của mình thì không lặp thêm một chip cập nhật
            $creatorId = $entry['creator']['id'] ?? null;
            $trail[$id]['updaters'] = array_values(array_filter(
                $entry['updaters'],
                fn ($updater) => $updater['id'] !== $creatorId
            ));
            unset($trail[$id]['has_create']);
        }

        return $trail;
    }

    private static function department($row): array
    {
        return [
            'id' => (int) $row->department_id,
            'name' => $row->department_name ?: 'Phòng ban #'.$row->department_id,
            'short' => $row->department_short ?: ($row->department_name ?: '#'.$row->department_id),
        ];
    }

    /** Nguồn nạp của mã tạo không qua màn hình (không có phòng): "CMS 3.0", "SMS 2.0", "Khởi tạo dữ liệu". */
    private static function sourceOf($row): ?string
    {
        if (preg_match('/^Import (.+) \(system\)$/u', (string) $row->created_by, $match)) {
            return $match[1];
        }

        if (str_starts_with((string) $row->change_note, 'Khởi tạo dữ liệu')) {
            return 'Khởi tạo dữ liệu';
        }

        return null;
    }
}
