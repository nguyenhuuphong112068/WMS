<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pages\AuditTrail\AuditTrialController;
use App\Support\CompanyContext;
use App\Support\LoginHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class LoginController extends Controller
{
    /** §11.300(d), QA-SOP-081 Phụ lục 6 (sai < 3 lần) - khoá tài khoản ở lần nhập sai thứ 3. */
    private const MAX_FAILED_ATTEMPTS = 3;

    /** §11.300(d) - thời gian khoá, tự mở sau khoảng này (phút). */
    private const LOCK_MINUTES = 15;

    /** §11.300(b) - mật khẩu có hạn dùng bao nhiêu ngày kể từ lần đổi. */
    private const PASSWORD_VALIDITY_DAYS = 90;

    /** §11.300(b) - không cho trùng với bấy nhiêu mật khẩu gần nhất (kể cả hiện tại). */
    private const PASSWORD_HISTORY_DEPTH = 5;

    public function showLogin()
    {
        session()->put(['title' => 'CMS - QUẢN LÝ VẬT TƯ TIÊU HAO']);

        return view('login', []);
    }

    public function login(Request $request)
    {
        $username = trim((string) $request->username);

        $getUser = DB::table('user_management')->where('userName', '=', $username)->first();

        if (is_null($getUser)) {
            AuditTrialController::log(
                'Đăng nhập thất bại', 'user_management', 0,
                'userName: '.$username, 'Tài khoản không tồn tại',
                $username !== '' ? $username : 'NA'
            );
            LoginHistory::failure('failed', $username, null, 'Tài khoản không tồn tại');

            return redirect()->route('login')->with('error', 'User Không Tồn Tại, Vui Lòng Đăng Nhập Lại!')->with('activeForm', 'login');
        }

        if (! $getUser->isActive) {
            AuditTrialController::log(
                'Đăng nhập bị chặn', 'user_management', $getUser->id,
                'isActive: 0', 'Tài khoản đã bị vô hiệu hoá', $getUser->userName
            );
            LoginHistory::failure('disabled', $getUser->userName, $getUser->id, 'Tài khoản đã bị vô hiệu hoá');

            return redirect()->route('login')->with('error', 'Tài khoản đã bị vô hiệu hoá, vui lòng liên hệ quản trị hệ thống!')->with('activeForm', 'login');
        }

        // Đang trong thời gian bị khoá tạm thời
        if (! empty($getUser->locked_until) && now()->lt(Carbon::parse($getUser->locked_until))) {
            $minutesLeft = now()->diffInMinutes(Carbon::parse($getUser->locked_until)) + 1;
            LoginHistory::failure('locked', $getUser->userName, $getUser->id, 'Đăng nhập khi tài khoản đang bị khoá (còn khoảng '.(int) $minutesLeft.' phút)');

            return redirect()->route('login')
                ->with('error', 'Tài khoản đang bị khoá do nhập sai quá nhiều lần. Vui lòng thử lại sau '.$minutesLeft.' phút.')
                ->with('activeForm', 'login');
        }

        // Sai mật khẩu -> tăng bộ đếm, khoá khi chạm ngưỡng
        if (! Hash::check($request->passWord, $getUser->passWord)) {
            return $this->handleFailedPassword($getUser);
        }

        // Đúng mật khẩu -> xoá bộ đếm / mở khoá
        DB::table('user_management')->where('id', $getUser->id)->update([
            'failed_login_attempts' => 0,
            'locked_until'          => null,
        ]);

        // §11.300(b) - mật khẩu hết hạn thì buộc đổi trước khi vào hệ thống
        if ($this->passwordExpired($getUser)) {
            AuditTrialController::log(
                'Yêu cầu đổi mật khẩu', 'user_management', $getUser->id,
                'changePWdate: '.$getUser->changePWdate, 'Mật khẩu hết hạn sử dụng', $getUser->userName
            );
            LoginHistory::failure('pwchange', $getUser->userName, $getUser->id, 'Mật khẩu hết hạn sử dụng');

            return redirect()->route('login')
                ->with('error', 'Mật khẩu đã hết hạn sử dụng. Vui lòng đổi mật khẩu mới để tiếp tục đăng nhập.')
                ->with('activeForm', 'changePass')
                ->with('pwExpiredUser', $getUser->userName);
        }

        // §11.300(b) - mật khẩu do quản trị đặt (tài khoản mới / vừa reset):
        // buộc đổi ngay ở lần đăng nhập đầu tiên trước khi vào hệ thống.
        if (! empty($getUser->must_change_password)) {
            AuditTrialController::log(
                'Yêu cầu đổi mật khẩu', 'user_management', $getUser->id,
                'must_change_password: 1', 'Lần đăng nhập đầu tiên - buộc đổi mật khẩu', $getUser->userName
            );
            LoginHistory::failure('pwchange', $getUser->userName, $getUser->id, 'Lần đăng nhập đầu tiên - buộc đổi mật khẩu');

            return redirect()->route('login')
                ->with('error', 'Đây là lần đăng nhập đầu tiên. Vui lòng đổi mật khẩu mới để tiếp tục.')
                ->with('activeForm', 'changePass')
                ->with('pwExpiredUser', $getUser->userName);
        }

        $request->session()->regenerate();
        $this->establishSession($request, $getUser);
        LoginHistory::success($getUser->id, $getUser->userName);

        AuditTrialController::log('Login', 'NA', 0, 'NA', 'Đăng Nhập Thành Công');

        return redirect()->route('pages.home');
    }

    public function logout(Request $request)
    {
        AuditTrialController::log('Log Out', 'NA', 0, 'NA', 'Đăng Xuất');
        LoginHistory::end('manual');
        $request->session()->flush();

        return redirect()->route('login');
    }

    public function changePassword(Request $request)
    {
        // 1️⃣ Kiểm tra dữ liệu nhập
        $validator = Validator::make($request->all(), [
            'newPassword' => [
                'required',
                'string',
                'min:6',
                'max:255',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/',
            ],
            'confirmPassword' => 'required|same:newPassword',
        ], [
            'newPassword.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự',
            'newPassword.regex' => 'Mật khẩu mới không đảm bảo độ phức tạp',
            'confirmPassword.required' => 'Vui lòng xác nhận mật khẩu mới',
            'confirmPassword.same' => 'Xác nhận mật khẩu không khớp',
        ]);

        if ($validator->fails()) {
            return $this->backToChangePass($request)->withErrors($validator, 'changePasswordErrors');
        }

        if ($request->oldPassword === $request->newPassword) {
            return $this->backToChangePass($request, 'Mật khẩu mới trùng mật khẩu hiện tại!');
        }

        // 2️⃣ Lấy thông tin người dùng
        // Đang bị buộc đổi (lần đăng nhập đầu / hết hạn): dùng đúng tài khoản vừa đăng nhập, không lấy ô có thể bị trình duyệt tự điền
        $changeUserName = $request->filled('forcedUser') ? trim((string) $request->forcedUser) : trim((string) $request->username);
        $getUser = DB::table('user_management')->where('userName', '=', $changeUserName)->first();

        if (! $getUser) {
            return $this->backToChangePass($request, 'User Không tồn tại');
        }

        // 3️⃣ Xác thực mật khẩu cũ
        if (! Hash::check($request->oldPassword, $getUser->passWord)) {
            return $this->backToChangePass($request, 'Mật khẩu hiện tại không đúng.');
        }

        // 4️⃣ §11.300(b) - không cho dùng lại mật khẩu cũ
        if ($this->passwordRecentlyUsed($getUser, $request->newPassword)) {
            return $this->backToChangePass($request, 'Mật khẩu mới trùng với một trong '.self::PASSWORD_HISTORY_DEPTH.' mật khẩu đã dùng gần đây. Vui lòng chọn mật khẩu khác.');
        }

        // 5️⃣ Cập nhật mật khẩu mới (hash) + gia hạn + mở khoá
        $newHash = Hash::make($request->newPassword);

        DB::table('user_management')
            ->where('id', $getUser->id)
            ->update([
                'passWord'              => $newHash,
                'changePWdate'          => today()->addDays(self::PASSWORD_VALIDITY_DAYS),
                'failed_login_attempts' => 0,
                'locked_until'          => null,
                'must_change_password'  => false,
            ]);

        $this->recordPasswordHistory($getUser->id, $newHash, $getUser->userName);

        $request->session()->regenerate();
        $this->establishSession($request, $getUser);
        LoginHistory::end('manual');
        LoginHistory::success($getUser->id, $getUser->userName);

        AuditTrialController::log('ChangePassword', 'user_management', $getUser->id, 'NA', 'Đổi mật khẩu thành công', $getUser->userName);

        return redirect()->route('pages.home');
    }

    /* ==========================================================
     |  HÀM DÙNG CHUNG
     ========================================================== */

    /**
     * Quay lại form Đổi mật khẩu khi lỗi: giữ tên tài khoản đã nhập; nếu đang bị buộc đổi
     * (lần đăng nhập đầu / hết hạn) thì giữ luôn tài khoản bị buộc để ô Tên tài khoản vẫn khoá,
     * trình duyệt không tự điền tài khoản đã lưu khác (vd. Admin) vào.
     */
    private function backToChangePass(Request $request, ?string $error = null)
    {
        $response = redirect()->route('login')
            ->withInput($request->only('username'))
            ->with('activeForm', 'changePass');

        if ($request->filled('forcedUser')) {
            $response->with('pwExpiredUser', trim((string) $request->forcedUser));
        }

        return $error !== null ? $response->with('error', $error) : $response;
    }

    /** Dựng session người dùng - KHÔNG lưu mật khẩu vào session (§11.300). */
    private function establishSession(Request $request, $getUser): void
    {
        $departmentId = $getUser->deparment_id ? (int) $getUser->deparment_id : null;
        $department = $departmentId
            ? DB::table('deparments')->where('id', $departmentId)->first()
            : null;

        // Nếu user chưa được gán bộ phận hoặc bộ phận không còn tồn tại, fallback về bộ phận đầu tiên đang hoạt động
        if (! $department) {
            $department = DB::table('deparments')->where('isActive', 1)->orderBy('id', 'asc')->first();
            $departmentId = $department->id ?? null;
        }

        $departmentShort = $department->shortName ?? null;
        $roleName = $getUser->role_id
            ? DB::table('roles')->where('id', $getUser->role_id)->value('name')
            : null;
        $companyId = CompanyContext::resolveForDepartment($departmentId);

        $request->session()->put('user', [
            'userId'                 => $getUser->id,
            'userName'               => $getUser->userName,
            'fullName'               => $getUser->fullName,
            'userGroup'              => $roleName,
            'department'             => $departmentShort,
            'department_id'          => $departmentId,
            'selected_department'    => $departmentShort,
            'selected_department_id' => $departmentId,
            'company_id'             => $companyId,
            'company_name'           => CompanyContext::name($companyId),
            // §11.10(d) - mốc hoạt động gần nhất để tự đăng xuất khi để trống 15 phút
            'last_activity_ts'       => now()->timestamp,
        ]);
    }

    /** Xử lý một lần nhập sai mật khẩu: tăng đếm, khoá 15' khi chạm ngưỡng, ghi log. */
    private function handleFailedPassword($getUser)
    {
        $attempts = (int) $getUser->failed_login_attempts + 1;

        if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
            $lockedUntil = now()->addMinutes(self::LOCK_MINUTES);

            DB::table('user_management')->where('id', $getUser->id)->update([
                'failed_login_attempts' => 0,
                'locked_until'          => $lockedUntil,
            ]);

            AuditTrialController::log(
                'Khoá tài khoản', 'user_management', $getUser->id,
                'Nhập sai '.self::MAX_FAILED_ATTEMPTS.' lần liên tiếp',
                'locked_until: '.$lockedUntil->format('Y-m-d H:i:s'),
                $getUser->userName
            );
            LoginHistory::failure('locked', $getUser->userName, $getUser->id, 'Sai mật khẩu '.self::MAX_FAILED_ATTEMPTS.' lần liên tiếp - khoá '.self::LOCK_MINUTES.' phút');

            return redirect()->route('login')
                ->with('error', 'Bạn đã nhập sai mật khẩu '.self::MAX_FAILED_ATTEMPTS.' lần. Tài khoản bị khoá '.self::LOCK_MINUTES.' phút, sau đó tự mở lại.')
                ->with('activeForm', 'login');
        }

        DB::table('user_management')->where('id', $getUser->id)->update([
            'failed_login_attempts' => $attempts,
        ]);

        AuditTrialController::log(
            'Đăng nhập thất bại', 'user_management', $getUser->id,
            'Lần sai thứ '.$attempts.'/'.self::MAX_FAILED_ATTEMPTS, 'Sai mật khẩu', $getUser->userName
        );
        LoginHistory::failure('failed', $getUser->userName, $getUser->id, 'Sai mật khẩu (lần '.$attempts.'/'.self::MAX_FAILED_ATTEMPTS.')');

        return redirect()->route('login')
            ->with('error', 'PassWord Không Chính Xác, Vui Lòng Đăng Nhập Lại! (sai '.$attempts.'/'.self::MAX_FAILED_ATTEMPTS.' lần)')
            ->with('activeForm', 'login');
    }

    /** Mật khẩu đã quá hạn changePWdate chưa. Dữ liệu cũ chưa có hạn thì bỏ qua. */
    private function passwordExpired($getUser): bool
    {
        if (empty($getUser->changePWdate)) {
            return false;
        }

        return now()->startOfDay()->gte(Carbon::parse($getUser->changePWdate)->startOfDay());
    }

    /** Mật khẩu mới có trùng N hash gần nhất (kể cả hash hiện tại) không. */
    private function passwordRecentlyUsed($getUser, string $newPassword): bool
    {
        if (Hash::check($newPassword, $getUser->passWord)) {
            return true;
        }

        $recent = DB::table('password_histories')
            ->where('user_id', $getUser->id)
            ->orderByDesc('id')
            ->limit(self::PASSWORD_HISTORY_DEPTH)
            ->pluck('password_hash');

        foreach ($recent as $hash) {
            if (Hash::check($newPassword, $hash)) {
                return true;
            }
        }

        return false;
    }

    /** Ghi thêm một dòng lịch sử mật khẩu (bảng chỉ ghi thêm). */
    private function recordPasswordHistory($userId, string $hash, ?string $actor = null): void
    {
        DB::table('password_histories')->insert([
            'user_id'       => $userId,
            'password_hash' => $hash,
            'created_by'    => $actor ?? 'self',
            'created_at'    => now(),
        ]);
    }
}
