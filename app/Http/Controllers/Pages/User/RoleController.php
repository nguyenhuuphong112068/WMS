<?php

namespace App\Http\Controllers\Pages\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pages\AuditTrail\AuditTrialController;
use App\Support\PermissionMatrix;
use App\Support\Signer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RoleController extends Controller
{
    public function index()
    {
        session()->put(['title' => 'DANH SÁCH NHÓM QUYỀN']);

        // roles, tree (model -> nhóm chức năng -> quyền), assigned ("roleId-permissionId")
        return view('pages.user.role.list', PermissionMatrix::build());
    }

    /**
     * Bật / tắt một quyền cho một nhóm quyền (checkbox trên ma trận).
     */
    public function store_or_update(Request $request)
    {
        // Ô tick chỉ đọc trên giao diện không chặn được gửi tay, kiểm tra lại ở server
        if (!user_can('role_update')) {
            return response()->json(['error' => 'Bạn không có quyền Phân Quyền Cho Nhóm'], 403);
        }

        try {
            $roleId = $request->input('role_id');
            $permissionId = $request->input('permission_id');
            $checked = filter_var($request->input('checked'), FILTER_VALIDATE_BOOLEAN);

            if (!$roleId || !$permissionId) {
                return response()->json(['error' => 'Thiếu dữ liệu nhóm quyền hoặc quyền'], 400);
            }

            $exists = DB::table('role_permission')
                ->where('role_id', $roleId)
                ->where('permission_id', $permissionId)
                ->exists();

            if ($checked) {
                if (!$exists) {
                    DB::table('role_permission')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                    ]);
                    self::recordHistory('grant', $roleId, null, $permissionId);
                }
            } else {
                // Nhóm quyền Admin (id = 1) luôn giữ toàn quyền, không cho gỡ
                if ($roleId == 1) {
                    return response()->json(['error' => 'Không thể gỡ quyền của nhóm Admin'], 400);
                }

                if ($exists) {
                    DB::table('role_permission')
                        ->where('role_id', $roleId)
                        ->where('permission_id', $permissionId)
                        ->delete();
                    self::recordHistory('revoke', $roleId, null, $permissionId);
                }
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            report($e);

            return response()->json(['error' => 'Không lưu được phân quyền, vui lòng thử lại hoặc báo quản trị viên'], 500);
        }
    }

    /**
     * Thêm mới hoặc đổi tên / diễn giải một nhóm quyền.
     * Có 'id' -> cập nhật, không có -> tạo mới.
     */
    public function saveRole(Request $request)
    {
        if (!user_can('role_manage')) {
            return redirect()->back()->with('error', 'Bạn không có quyền Tạo / Sửa Nhóm Quyền');
        }

        $id = $request->input('id');

        if ($id && (int) $id === 1) {
            return redirect()->back()
                ->withErrors(['name' => 'Không thể chỉnh sửa nhóm quyền Admin.'], 'roleErrors')
                ->withInput();
        }

        $validator = Validator::make($request->all(), [
            'name' => [
                'required', 'string', 'max:100',
                $id ? 'unique:roles,name,' . (int) $id : 'unique:roles,name',
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'kinds' => ['required', 'array', 'min:1'],
            'kinds.*' => ['in:' . implode(',', array_keys(PermissionMatrix::ROLE_KINDS))],
        ], [
            // Liệt kê theo ROLE_KINDS để câu báo luôn khớp các ô Loại Phụ Trách (kể cả VPP)
            'kinds.required' => 'Vui lòng chọn ít nhất một loại phụ trách (' . implode(' / ', PermissionMatrix::ROLE_KINDS) . ').',
            'kinds.min' => 'Vui lòng chọn ít nhất một loại phụ trách (' . implode(' / ', PermissionMatrix::ROLE_KINDS) . ').',
            'kinds.*.in' => 'Loại phụ trách không hợp lệ.',
            'name.required' => 'Vui lòng nhập tên nhóm quyền.',
            'name.unique' => 'Tên nhóm quyền này đã tồn tại.',
            'name.max' => 'Tên nhóm quyền không vượt quá :max ký tự.',
            'description.max' => 'Diễn giải không vượt quá :max ký tự.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator, 'roleErrors')->withInput();
        }

        if ($id) {
            $old = DB::table('roles')->where('id', $id)->first();

            DB::table('roles')->where('id', $id)->update([
                'name' => $request->name,
                'description' => $request->description,
                'kinds' => implode(',', $request->kinds),
                'updated_at' => now(),
            ]);

            AuditTrialController::log(
                'Cập nhật', 'roles', $id,
                $old->name ?? '',
                'Sửa nhóm quyền: ' . $request->name
            );

            $changes = [];
            if (($old->name ?? '') !== $request->name) {
                $changes[] = 'Tên: ' . ($old->name ?? '') . ' → ' . $request->name;
            }
            if ((string) ($old->description ?? '') !== (string) $request->description) {
                $changes[] = 'Diễn giải: ' . ($old->description ?: '(trống)') . ' → ' . ($request->description ?: '(trống)');
            }
            $newKinds = implode(',', $request->kinds);
            if ((string) ($old->kinds ?? '') !== $newKinds) {
                $changes[] = 'Loại phụ trách: ' . self::kindLabels($old->kinds ?? '') . ' → ' . self::kindLabels($newKinds);
            }
            if ($changes) {
                self::recordHistory('role_update', $id, $request->name, null, implode('; ', $changes));
            }

            return redirect()->back()->with('success', 'Đã cập nhật nhóm quyền!');
        }

        $newId = DB::table('roles')->insertGetId([
            'name' => $request->name,
            'description' => $request->description,
            'kinds' => implode(',', $request->kinds),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditTrialController::log('Thêm mới', 'roles', $newId, 'NA', 'Tạo nhóm quyền: ' . $request->name);
        self::recordHistory('role_create', $newId, $request->name, null,
            'Loại phụ trách: ' . self::kindLabels(implode(',', $request->kinds))
            . ($request->description ? '; Diễn giải: ' . $request->description : ''));

        return redirect()->back()->with('success', 'Đã thêm nhóm quyền!');
    }

    /**
     * Xoá một nhóm quyền chưa được gán cho người dùng nào.
     */
    public function deleteRole($id)
    {
        if (!user_can('role_manage')) {
            return redirect()->back()->with('error', 'Bạn không có quyền Tạo / Sửa Nhóm Quyền');
        }

        $id = (int) $id;

        if ($id === 1) {
            return redirect()->back()->withErrors(['name' => 'Không thể xoá nhóm quyền Admin.'], 'roleErrors');
        }

        $role = DB::table('roles')->where('id', $id)->first();

        if (!$role) {
            return redirect()->back()->withErrors(['name' => 'Nhóm quyền không tồn tại.'], 'roleErrors');
        }

        $inUse = DB::table('user_role')->where('role_id', $id)->exists()
            || DB::table('user_management')->where('role_id', $id)->exists();

        if ($inUse) {
            return redirect()->back()->withErrors(
                ['name' => 'Nhóm quyền "' . $role->name . '" đang được gán cho người dùng, không thể xoá.'],
                'roleErrors'
            );
        }

        $grantedCount = DB::table('role_permission')->where('role_id', $id)->count();

        DB::table('role_permission')->where('role_id', $id)->delete();
        DB::table('roles')->where('id', $id)->delete();

        self::recordHistory('role_delete', $id, $role->name, null, 'Gỡ kèm ' . $grantedCount . ' quyền đã cấp');

        AuditTrialController::log('Xoá', 'roles', $id, $role->name, 'Xoá nhóm quyền');

        return redirect()->back()->with('success', 'Đã xoá nhóm quyền!');
    }

    /**
     * Lịch sử phân quyền (modal "Lịch Sử Phân Quyền" trên trang Nhóm Quyền), mới nhất trước.
     */
    public function history(Request $request)
    {
        $query = DB::table('role_permission_histories')
            ->leftJoin('permissions', 'role_permission_histories.permission_id', '=', 'permissions.id')
            ->select(
                'role_permission_histories.*',
                'permissions.name as permission_code',
                'permissions.display_name as permission_display'
            )
            ->orderBy('role_permission_histories.id', 'desc')
            ->limit(5000);

        if ($request->filled('role_id')) {
            $query->where('role_permission_histories.role_id', (int) $request->role_id);
        }

        $labels = self::HISTORY_ACTIONS;

        $rows = $query->get()->map(function ($row) use ($labels) {
            return [
                'at' => $row->created_at ? \Carbon\Carbon::parse($row->created_at)->format('d/m/Y H:i:s') : '',
                'by' => $row->created_by,
                'action' => $row->action,
                'action_label' => $labels[$row->action] ?? $row->action,
                'role' => $row->role_name,
                'permission' => $row->permission_display ?: $row->permission_name,
                'permission_code' => $row->permission_code,
                'note' => $row->note,
                'ip' => $row->ip_address,
            ];
        });

        return response()->json(['rows' => $rows]);
    }

    /** Nhãn hành động trong lịch sử phân quyền. */
    public const HISTORY_ACTIONS = [
        'grant' => 'Cấp quyền',
        'revoke' => 'Gỡ quyền',
        'role_create' => 'Thêm nhóm quyền',
        'role_update' => 'Sửa nhóm quyền',
        'role_delete' => 'Xoá nhóm quyền',
    ];

    /**
     * Ghi 1 dòng lịch sử phân quyền. Tên nhóm quyền / quyền lưu kèm để vẫn đọc được khi đã xoá / đổi tên.
     */
    private static function recordHistory(string $action, $roleId, ?string $roleName = null, $permissionId = null, ?string $note = null): void
    {
        if ($roleName === null) {
            $roleName = DB::table('roles')->where('id', $roleId)->value('name');
        }

        $permissionName = null;
        if ($permissionId) {
            $permission = DB::table('permissions')->where('id', $permissionId)->first();
            $permissionName = $permission ? ($permission->display_name ?: $permission->name) : null;
        }

        DB::table('role_permission_histories')->insert([
            'role_id' => (int) $roleId,
            'role_name' => $roleName,
            'action' => $action,
            'permission_id' => $permissionId ?: null,
            'permission_name' => $permissionName,
            'note' => $note,
            'created_by' => Signer::actor(),
            'created_by_user' => Signer::userName(),
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }

    /** "material,chemical" -> "Vật Tư, Hoá Chất". */
    private static function kindLabels(string $kinds): string
    {
        $labels = [];
        foreach (array_filter(explode(',', $kinds)) as $kind) {
            $labels[] = PermissionMatrix::ROLE_KINDS[$kind] ?? $kind;
        }

        return $labels ? implode(', ', $labels) : '(trống)';
    }
}
