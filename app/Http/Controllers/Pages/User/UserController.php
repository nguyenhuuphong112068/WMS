<?php

namespace App\Http\Controllers\Pages\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pages\AuditTrail\AuditTrialController;
use App\Support\Signer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
         public function index(){

                // Ô chọn Phòng Ban / Tổ lấy mọi công ty (gom theo công ty) - quản trị tạo user cho cả NM1 lẫn NM2
                $deparments = DB::table('deparments')
                    ->leftJoin('companies', 'deparments.company_id', '=', 'companies.id')
                    ->where('deparments.isActive', true)
                    ->orderBy('companies.name', 'asc')
                    ->select('deparments.*', 'companies.name as company_name', 'companies.short_name as company_short')
                    ->get();
                $roles = DB::table('roles')->get();

                // Danh sách phòng ban để gán phạm vi cho từng role (mọi công ty, chỉ phòng nghiệp vụ)
                $allDepartments = DB::table('deparments')
                    ->leftJoin('companies', 'deparments.company_id', '=', 'companies.id')
                    ->where('deparments.isActive', true)
                    ->where('deparments.is_general', 1)
                    ->orderBy('companies.name', 'asc')
                    ->orderBy('deparments.shortName', 'asc')
                    ->get([
                        'deparments.id', 'deparments.shortName', 'deparments.name', 'deparments.company_id',
                        'companies.name as company_name', 'companies.short_name as company_short',
                    ]);

                // Công ty để lọc nhanh phòng ban trong phạm vi từng quyền
                $scopeCompanies = $allDepartments
                    ->filter(fn ($d) => $d->company_id)
                    ->unique('company_id')
                    ->map(fn ($d) => (object) ['id' => $d->company_id, 'name' => $d->company_name, 'short' => $d->company_short])
                    ->values();

                $groups = DB::table('groups')
                    ->leftJoin('deparments', 'groups.department_id', '=', 'deparments.id')
                    ->where('groups.status_id', 1)
                    ->orderBy('groups.name', 'asc')
                    ->get(['groups.id', 'groups.name', 'groups.department_id']);

                $datas = DB::table('user_management')
                    ->leftJoin('companies', 'user_management.company_id', '=', 'companies.id')
                    ->leftJoin('deparments', 'user_management.deparment_id', '=', 'deparments.id')
                    ->leftJoin('roles', 'user_management.role_id', '=', 'roles.id')
                    ->where('user_management.isActive', 1)
                    ->orderBy('user_management.created_at','desc')
                    ->select(
                        'user_management.*',
                        'companies.name as company_name',
                        'companies.short_name as company_short',
                        'deparments.shortName as deparment',
                        'deparments.name as deparment_name',
                        'roles.name as primary_role_name'
                    )
                    ->get()
                    ->map(function($user) {
                        // Lấy danh sách roles cho mỗi user
                        $roles = DB::table('roles')
                            ->join('user_role', 'roles.id', '=', 'user_role.role_id')
                            ->where('user_id', $user->id)
                            ->get();

                        $user->role_ids = $roles->pluck('role_id')->unique()->values()->toArray();
                        $user->role_names = $roles->pluck('name')->unique()->join(', ');

                        // Phạm vi phòng ban của từng role: { roleId: [deptId, ...] } (rỗng = mọi phòng)
                        $user->role_dept_map = DB::table('user_role')
                            ->where('user_id', $user->id)
                            ->whereNotNull('department_id')
                            ->get(['role_id', 'department_id'])
                            ->groupBy('role_id')
                            ->map(fn ($rows) => $rows->pluck('department_id')->map(fn ($d) => (int) $d)->values())
                            ->toArray();

                        // Tổ của user (một user có thể ở nhiều tổ)
                        $user->group_ids = DB::table('user_group')
                            ->where('user_id', $user->id)
                            ->pluck('group_id')
                            ->toArray();

                        return $user;
                    });
               
                session()->put(['title'=> 'DANH SÁCH NGƯỜI DÙNG']);
           
                return view('pages.user.user.list',[
                        'datas' => $datas,
                        'deparments' => $deparments,
                        'allDepartments' => $allDepartments,
                        'scopeCompanies' => $scopeCompanies,
                        'roles' => $roles,
                        'groups' => $groups]);
        }

        /**
         * In danh sách user kèm cấp độ (QA-SOP-081, biểu mẫu QA/F/067-03): trang in độc lập, lọc theo
         * phòng ban (phòng chính của user), tuỳ chọn kèm tài khoản đã vô hiệu. Mỗi lần mở ghi audit trail.
         */
        public function printList(Request $request)
        {
                abort_unless(user_can('user_view'), 403);

                $departmentId = $request->integer('department_id') ?: null;
                $withInactive = $request->boolean('inactive');

                $users = DB::table('user_management')
                    ->leftJoin('deparments', 'user_management.deparment_id', '=', 'deparments.id')
                    ->when(! $withInactive, fn ($q) => $q->where('user_management.isActive', 1))
                    ->when($departmentId, fn ($q) => $q->where('user_management.deparment_id', $departmentId))
                    ->orderBy('deparments.shortName')
                    ->orderBy('user_management.fullName')
                    ->select(
                        'user_management.id',
                        'user_management.userName',
                        'user_management.fullName',
                        'user_management.isActive',
                        'user_management.locked_until',
                        'user_management.created_at',
                        'user_management.updated_at',
                        'deparments.shortName as department'
                    )
                    ->get();

                // Cấp độ = các nhóm quyền của user, kèm phạm vi phòng ban (không ghi = mọi phòng)
                $roleRows = DB::table('user_role')
                    ->join('roles', 'roles.id', '=', 'user_role.role_id')
                    ->leftJoin('deparments', 'deparments.id', '=', 'user_role.department_id')
                    ->whereIn('user_role.user_id', $users->pluck('id'))
                    ->orderBy('roles.name')
                    ->get(['user_role.user_id', 'roles.name as role', 'deparments.shortName as scope']);

                $levels = $roleRows->groupBy('user_id')->map(function ($rows) {
                        return $rows->groupBy('role')->map(function ($byRole, $role) {
                                $scopes = $byRole->pluck('scope')->filter()->unique()->sort()->values();
                                return $scopes->isEmpty() ? $role : $role . ' (' . $scopes->join(', ') . ')';
                        })->values();
                });

                $departments = DB::table('deparments')
                    ->where('isActive', true)
                    ->orderBy('shortName')
                    ->get(['id', 'shortName', 'name']);

                $department = $departmentId ? $departments->firstWhere('id', $departmentId) : null;

                AuditTrialController::log(
                        'In danh sách user',
                        'user_management',
                        'NA',
                        'NA',
                        'Phòng ban: ' . ($department->shortName ?? 'Tất cả') . '; ' . $users->count() . ' user'
                                . ($withInactive ? ' (kèm tài khoản đã vô hiệu)' : '')
                );

                return view('pages.user.user.print', [
                        'users' => $users,
                        'levels' => $levels,
                        'departments' => $departments,
                        'department' => $department,
                        'departmentId' => $departmentId,
                        'withInactive' => $withInactive,
                ]);
        }
    

        public function store (Request $request) {
                $validator = Validator::make($request->all(), [
                'userName' => 'required|string|max:10|min:5|unique:user_management,userName',
                'passWord' => [
                        'required','string','min:6','max:255',
                        'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/',],
                'fullName' => 'required|string|max:255|min:5',
                'userGroup' => 'required|array', // Chấp nhận mảng
                'deparment' => 'required|integer|exists:deparments,id',
                'group_id' => 'nullable|array',
                'group_id.*' => 'integer|exists:groups,id',
                'mail' => 'required',

                ], [
                'userName.required' => 'Vui lòng nhập tên đăng nhập.',
                'userName.unique' => 'Tên đăng nhập đã tồn tại.',
                'userName.min' => 'Tên đăng nhập phải có ít nhất :min ký tự.',
                'userName.max' => 'Tên đăng nhập không vượt quá :max ký tự.',

                'passWord.required' => 'Vui lòng nhập mật khẩu.',
                'passWord.min' => 'Mật khẩu phải có ít nhất :min ký tự.',
                'passWord.regex' => 'Mật khẩu phải chứa ít nhất 1 chữ hoa, 1 chữ thường, 1 số và 1 ký tự đặc biệt.',
                
                'fullName.required' => 'Vui lòng nhập tên đăng nhập.',
                'fullName.min' => 'Tên người dùng phải có ít nhất :min ký tự.',
                'fullName.max' => 'Tên người dùng không vượt quá :max ký tự.',
                
                'userGroup.required' => 'Vui lòng chọn ít nhất một phân quyền',

                'deparment.required' => 'Vui chọn Phòng Ban',
                'deparment.exists' => 'Phòng Ban không hợp lệ.',

                'mail.required' => 'Nếu Không Có Mail Vui Lòng Nhập NA',

                ]);

                // Tổ phải thuộc đúng phòng ban đã chọn
                $validator->after(function ($v) use ($request) {
                        $this->assertGroupsMatchDepartment($v, $request);
                });

                if ($validator->fails()) {
                        return redirect()->back()->withErrors($validator, 'createErrors')->withInput();
                }

                $userGroups = $request->userGroup; // Mảng role IDs
                $primaryRoleId = $userGroups[0] ?? null; // Role đầu tiên làm role chính

                // Phòng ban + công ty suy từ id gửi lên (shortName được phép trùng giữa 2 công ty)
                $department = DB::table('deparments')
                        ->where('id', $request->deparment)
                        ->first(['id', 'company_id']);
                $departmentId = $department->id ?? null;
                $companyId = $department->company_id ?? null;

                // Tổ chính = tổ đầu tiên được chọn (đa tổ vẫn lưu ở user_group)
                $primaryGroupId = collect($request->group_id ?? [])
                        ->filter(fn ($id) => is_numeric($id))
                        ->map(fn ($id) => (int) $id)
                        ->first();

                $pwHash = Hash::make($request->passWord);

                $user_id = DB::table('user_management')->insertGetId([
                        'userName' => $request->userName,
                        'passWord' => $pwHash,
                        'fullName' => $request->fullName,
                        'role_id' => $primaryRoleId,
                        'deparment_id' => $departmentId,
                        'group_id' => $primaryGroupId,
                        'company_id' => $companyId,
                        'mail' => $request->mail,
                        'changePWdate' => today()->addDays(90),
                        // §11.300(b) - mật khẩu do quản trị đặt: buộc đổi ở lần đăng nhập đầu tiên
                        'must_change_password' => true,
                        'prepareBy' => \App\Support\Signer::actor(),
                        'created_at' => now(),
                ]);

                // §11.300(b) - lưu hash để chặn dùng lại mật khẩu cũ
                DB::table('password_histories')->insert([
                        'user_id' => $user_id,
                        'password_hash' => $pwHash,
                        'created_by' => Signer::actor(),
                        'created_at' => now(),
                ]);

                $this->syncUserRoles($user_id, $userGroups, $request->input('roleDept', []));

                $this->syncUserGroups($user_id, $request->group_id);

                AuditTrialController::log('Thêm mới', 'user_management', $user_id, 'NA', 'Tạo tài khoản: '.$request->userName.' ('.$request->fullName.')');

                return redirect()->back()->with('success', 'Đã thêm thành công!');
        }

        public function update(Request $request){
               
                $rules = [
                    'fullName' => 'required|string|max:255|min:5',
                    'userGroup' => 'required|array',
                    'deparment' => 'required|integer|exists:deparments,id',
                    'group_id' => 'nullable|array',
                    'group_id.*' => 'integer|exists:groups,id',
                    'mail' => 'required',
                ];

                $messages = [
                    'fullName.required' => 'Vui lòng nhập tên người dùng.',
                    'userGroup.required' => 'Vui lòng chọn ít nhất một phân quyền',
                    'passWord.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự',
                    'passWord.regex' => 'Mật khẩu phải chứa ít nhất 1 chữ hoa, 1 chữ thường, 1 số và 1 ký tự đặc biệt.',
                ];

                // Nếu có nhập mật khẩu mới thì mới validate mật khẩu
                if ($request->filled('passWord')) {
                    $rules['passWord'] = [
                        'required', 'string', 'min:6', 'max:255',
                        'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/',
                    ];
                }

                $validator = Validator::make($request->all(), $rules, $messages);

                // Tổ phải thuộc đúng phòng ban đã chọn
                $validator->after(function ($v) use ($request) {
                    $this->assertGroupsMatchDepartment($v, $request);
                });

                if ($validator->fails()) {
                    return redirect()->back()->withErrors($validator, 'updateErrors')->withInput();
                }

                $userGroups = $request->userGroup;
                $primaryRoleId = $userGroups[0] ?? null;

                // Phòng ban + công ty suy từ id gửi lên (shortName được phép trùng giữa 2 công ty)
                $department = DB::table('deparments')
                    ->where('id', $request->deparment)
                    ->first(['id', 'company_id']);
                $departmentId = $department->id ?? null;
                $companyId = $department->company_id ?? null;

                $updateData = [
                    'fullName' => $request->fullName,
                    'role_id' => $primaryRoleId,
                    'deparment_id' => $departmentId,
                    'company_id' => $companyId,
                    'mail' => $request->mail,
                    'prepareBy' => \App\Support\Signer::actor(),
                    'updated_at' => now(),
                ];

                // Chỉ cập nhật mật khẩu nếu có nhập mới
                $pwChanged = false;
                if ($request->filled('passWord')) {
                    $pwHash = Hash::make($request->passWord);
                    $updateData['passWord'] = $pwHash;
                    // §11.300(b) - đặt lại hạn dùng mật khẩu + mở khoá tài khoản
                    $updateData['changePWdate'] = today()->addDays(90);
                    $updateData['failed_login_attempts'] = 0;
                    $updateData['locked_until'] = null;
                    // Mật khẩu do quản trị đặt: buộc user đổi ở lần đăng nhập kế tiếp
                    $updateData['must_change_password'] = true;
                    $pwChanged = true;
                }

                DB::table('user_management')->where('id', $request->id)->update($updateData);

                if ($pwChanged) {
                    DB::table('password_histories')->insert([
                        'user_id' => $request->id,
                        'password_hash' => $pwHash,
                        'created_by' => Signer::actor(),
                        'created_at' => now(),
                    ]);
                }

                // Sync roles + phạm vi phòng ban của từng role
                $this->syncUserRoles($request->id, $userGroups, $request->input('roleDept', []));

                // Sync tổ (một user có thể ở nhiều tổ)
                $this->syncUserGroups($request->id, $request->group_id);

                AuditTrialController::log(
                    'Cập nhật', 'user_management', $request->id, 'NA',
                    'Sửa tài khoản: '.$request->fullName.($pwChanged ? ' (có đặt lại mật khẩu)' : '')
                );

                return redirect()->back()->with('success', 'Đã cập nhật thành công!');
        }

        /**
         * Ghi lại role của user vào user_role, kèm phạm vi phòng ban cho từng role.
         *  - $roleIds     : mảng id role được chọn
         *  - $roleDeptMap : [roleId => [deptId, ...]]; role không có trong map (hoặc mảng rỗng)
         *                   -> lưu 1 dòng department_id = NULL (role áp cho mọi phòng ban)
         */
        private function syncUserRoles($userId, $roleIds, $roleDeptMap): void
        {
                DB::table('user_role')->where('user_id', $userId)->delete();

                $roleIds = collect($roleIds ?? [])
                        ->filter(fn ($id) => is_numeric($id))
                        ->map(fn ($id) => (int) $id)
                        ->unique();

                if ($roleIds->isEmpty()) {
                        return;
                }

                $rows = [];
                foreach ($roleIds as $roleId) {
                        $deptIds = collect($roleDeptMap[$roleId] ?? [])
                                ->filter(fn ($d) => is_numeric($d))
                                ->map(fn ($d) => (int) $d)
                                ->unique()
                                ->values();

                        if ($deptIds->isEmpty()) {
                                $rows[] = ['user_id' => $userId, 'role_id' => $roleId, 'department_id' => null];
                                continue;
                        }

                        foreach ($deptIds as $deptId) {
                                $rows[] = ['user_id' => $userId, 'role_id' => $roleId, 'department_id' => $deptId];
                        }
                }

                DB::table('user_role')->insert($rows);
        }

        /**
         * Ghi lại danh sách tổ của user vào bảng trung gian user_group.
         */
        private function syncUserGroups($userId, $groupIds): void
        {
                DB::table('user_group')->where('user_id', $userId)->delete();

                $groupIds = collect($groupIds ?? [])
                        ->filter(fn($id) => is_numeric($id))
                        ->map(fn($id) => (int) $id)
                        ->unique()
                        ->values();

                // Tổ chính trên user_management.group_id = tổ đầu tiên (hoặc null nếu bỏ hết)
                DB::table('user_management')->where('id', $userId)->update([
                        'group_id' => $groupIds->first(),
                ]);

                if ($groupIds->isEmpty()) {
                        return;
                }

                DB::table('user_group')->insert(
                        $groupIds->map(fn($id) => [
                                'user_id' => $userId,
                                'group_id' => $id,
                                'created_at' => now(),
                                'updated_at' => now(),
                        ])->all()
                );
        }

        /**
         * Bắt buộc mọi tổ được chọn phải thuộc phòng ban đã chọn.
         * Không chọn phòng ban thì không được chọn tổ.
         */
        private function assertGroupsMatchDepartment($validator, Request $request): void
        {
                $groupIds = collect($request->group_id ?? [])->filter(fn($id) => is_numeric($id));

                if ($groupIds->isEmpty()) {
                        return;
                }

                $departmentId = DB::table('deparments')
                        ->where('id', $request->deparment)
                        ->value('id');

                if (!$departmentId) {
                        $validator->errors()->add('group_id', 'Vui lòng chọn phòng ban trước khi chọn tổ.');
                        return;
                }

                $valid = DB::table('groups')
                        ->where('department_id', $departmentId)
                        ->whereIn('id', $groupIds->all())
                        ->count();

                if ($valid !== $groupIds->unique()->count()) {
                        $validator->errors()->add('group_id', 'Tổ được chọn không thuộc phòng ban đã chọn.');
                }
        }

        /**
         * Reset mật khẩu cho một tài khoản (nút "Reset Mật Khẩu" trên danh sách).
         * Đặt mật khẩu tạm do quản trị nhập, buộc user đổi ở lần đăng nhập kế tiếp.
         * §11.300(b): không cho trùng 5 mật khẩu gần nhất, ghi lịch sử + audit trail.
         */
        public function resetPassword(Request $request){

                $validator = Validator::make($request->all(), [
                    'id' => 'required|integer|exists:user_management,id',
                    'newPassword' => [
                        'required', 'string', 'min:6', 'max:255',
                        'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/',
                    ],
                    'confirmPassword' => 'required|same:newPassword',
                ], [
                    'newPassword.required' => 'Vui lòng nhập mật khẩu tạm.',
                    'newPassword.min' => 'Mật khẩu phải có ít nhất :min ký tự.',
                    'newPassword.regex' => 'Mật khẩu phải chứa ít nhất 1 chữ hoa, 1 chữ thường, 1 số và 1 ký tự đặc biệt.',
                    'confirmPassword.required' => 'Vui lòng xác nhận mật khẩu tạm.',
                    'confirmPassword.same' => 'Xác nhận mật khẩu không khớp.',
                ]);

                if ($validator->fails()) {
                    return redirect()->back()->withErrors($validator, 'resetPasswordErrors')->withInput();
                }

                $target = DB::table('user_management')->where('id', $request->id)->first();

                if (! $target) {
                    return redirect()->back()->with('error', 'Không tìm thấy tài khoản.');
                }

                // §11.300(b) - không cho dùng lại mật khẩu cũ
                if ($this->passwordRecentlyUsed($target, $request->newPassword)) {
                    return redirect()->back()
                        ->withErrors(['newPassword' => 'Mật khẩu tạm trùng với một trong 5 mật khẩu đã dùng gần đây. Vui lòng chọn mật khẩu khác.'], 'resetPasswordErrors')
                        ->withInput();
                }

                $pwHash = Hash::make($request->newPassword);

                DB::table('user_management')->where('id', $target->id)->update([
                    'passWord' => $pwHash,
                    'changePWdate' => today()->addDays(90),
                    'must_change_password' => true,
                    'failed_login_attempts' => 0,
                    'locked_until' => null,
                    'prepareBy' => \App\Support\Signer::actor(),
                    'updated_at' => now(),
                ]);

                DB::table('password_histories')->insert([
                    'user_id' => $target->id,
                    'password_hash' => $pwHash,
                    'created_by' => Signer::actor(),
                    'created_at' => now(),
                ]);

                AuditTrialController::log(
                    'Reset mật khẩu', 'user_management', $target->id, 'NA',
                    'Reset mật khẩu tạm cho tài khoản: '.$target->userName.' ('.$target->fullName.') - buộc đổi ở lần đăng nhập kế tiếp'
                );

                return redirect()->back()->with('success', 'Đã reset mật khẩu. Người dùng phải đổi mật khẩu ở lần đăng nhập kế tiếp.');
        }

        /**
         * Mật khẩu mới có trùng hash hiện tại hoặc 5 hash gần nhất trong lịch sử không.
         */
        private function passwordRecentlyUsed($target, string $newPassword): bool
        {
                if (Hash::check($newPassword, $target->passWord)) {
                    return true;
                }

                $recent = DB::table('password_histories')
                    ->where('user_id', $target->id)
                    ->orderByDesc('id')
                    ->limit(5)
                    ->pluck('password_hash');

                foreach ($recent as $hash) {
                    if (Hash::check($newPassword, $hash)) {
                        return true;
                    }
                }

                return false;
        }

        public function deActive(string|int $id){

               $target = DB::table('user_management')->where('id', $id)->first();

               DB::table('user_management')->where('id', $id)->update([
                        'isActive' => 0,
                        'prepareBy' => \App\Support\Signer::actor(),
                        'updated_at' => now(),
                ]);

               AuditTrialController::log(
                    'Vô hiệu hoá', 'user_management', $id, 'isActive: 1',
                    'Vô hiệu hoá tài khoản: '.($target->userName ?? $id)
               );

                return redirect()->back()->with('success', 'Vô Hiệu Hóa thành công!');
        }
}
