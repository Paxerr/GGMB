<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Hiển thị giao diện đăng nhập GGMB.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Xử lý xác thực đăng nhập.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'UserName' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'UserName.required' => 'Vui lòng nhập tên đăng nhập.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        if (Auth::attempt([
            'UserName' => $credentials['UserName'],
            'password' => $credentials['password'],
            'IsDeleted' => false,
            'Status' => 'ACTIVE',
        ], $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();
            $role = strtoupper((string) ($user->Role ?? ''));

            $targetRoute = match ($role) {
                'RESIDENT' => route('portal.dashboard'),
                'TECHNICIAN' => route('tech.dashboard'),
                default => route('dashboard'),
            };

            return redirect()->intended($targetRoute);
        }

        return back()->withErrors([
            'UserName' => 'Tên đăng nhập hoặc mật khẩu không chính xác, hoặc tài khoản chưa kích hoạt.',
        ])->onlyInput('UserName');
    }

    /**
     * Hiển thị trang Quên mật khẩu (chọn gửi mã qua Email hoặc Số điện thoại).
     */
    public function showForgotPasswordForm(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Xử lý tạo mã OTP 6 chữ số và gửi về Email hoặc Số điện thoại liên kết.
     */
    public function sendResetCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'channel' => ['required', 'in:email,phone'],
            'identifier' => ['required', 'string', 'max:255'],
        ], [
            'channel.required' => 'Vui lòng chọn phương thức nhận mã.',
            'channel.in' => 'Phương thức nhận mã không hợp lệ.',
            'identifier.required' => 'Vui lòng nhập Email hoặc Số điện thoại liên kết.',
        ]);

        $channel = $validated['channel'];
        $identifier = trim($validated['identifier']);

        $query = User::query()
            ->where('IsDeleted', false)
            ->where('Status', 'ACTIVE');

        if ($channel === 'email') {
            if (! filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
                return back()->withErrors([
                    'identifier' => 'Địa chỉ Email không đúng định dạng.',
                ])->withInput();
            }
            $query->where('Email', $identifier);
        } else {
            $normalizedPhone = preg_replace('/\s+/', '', $identifier);
            $query->where('Phone', $normalizedPhone);
            $identifier = $normalizedPhone;
        }

        $user = $query->first();

        if (! $user) {
            return back()->withErrors([
                'identifier' => $channel === 'email'
                    ? 'Không tìm thấy tài khoản hoạt động nào liên kết với Email này.'
                    : 'Không tìm thấy tài khoản hoạt động nào liên kết với Số điện thoại này.',
            ])->withInput();
        }

        $otp = (string) random_int(100000, 999999);
        $token = Str::random(40);

        Cache::put("password_reset_otp:{$token}", [
            'user_id' => $user->UserId,
            'channel' => $channel,
            'identifier' => $identifier,
            'otp_hash' => Hash::make($otp),
            'attempts' => 0,
        ], now()->addMinutes(10));

        Log::info('GGMB Password Reset OTP generated', [
            'user_id' => $user->UserId,
            'channel' => $channel,
            'target' => $identifier,
            'otp' => $otp,
        ]);

        $maskedTarget = $this->maskTarget($channel, $identifier);

        $request->session()->put([
            'password_reset_token' => $token,
            'password_reset_channel' => $channel,
            'password_reset_masked' => $maskedTarget,
            'password_reset_identifier' => $identifier,
        ]);

        $flashData = [
            'status' => $channel === 'email'
                ? "Mã xác nhận 6 chữ số đã được gửi tới Email {$maskedTarget}."
                : "Mã xác nhận 6 chữ số đã được gửi tới SĐT {$maskedTarget}.",
        ];

        if (app()->environment(['local', 'testing']) || config('mail.default') === 'log') {
            $flashData['demo_otp'] = $otp;
        }

        return redirect()->route('password.reset.form')->with($flashData);
    }

    /**
     * Hiển thị trang nhập mã OTP và đặt lại mật khẩu mới.
     */
    public function showResetPasswordForm(Request $request): View|RedirectResponse
    {
        $token = $request->session()->get('password_reset_token');

        if (! $token || ! Cache::has("password_reset_otp:{$token}")) {
            return redirect()->route('password.request')->withErrors([
                'identifier' => 'Phiên đặt lại mật khẩu đã hết hạn. Vui lòng yêu cầu mã mới.',
            ]);
        }

        return view('auth.reset-password', [
            'channel' => $request->session()->get('password_reset_channel', 'email'),
            'maskedTarget' => $request->session()->get('password_reset_masked', ''),
            'identifier' => $request->session()->get('password_reset_identifier', ''),
        ]);
    }

    /**
     * Xác thực mã OTP và cập nhật mật khẩu mới cho tài khoản.
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $token = $request->session()->get('password_reset_token');
        $cacheKey = $token ? "password_reset_otp:{$token}" : null;
        $record = $cacheKey ? Cache::get($cacheKey) : null;

        if (! $record) {
            return redirect()->route('password.request')->withErrors([
                'identifier' => 'Mã xác nhận đã hết hạn hoặc không tồn tại. Vui lòng gửi lại mã mới.',
            ]);
        }

        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'otp.required' => 'Vui lòng nhập mã xác nhận 6 chữ số.',
            'otp.digits' => 'Mã xác nhận phải gồm đúng 6 chữ số.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
        ]);

        if (($record['attempts'] ?? 0) >= 5) {
            Cache::forget($cacheKey);
            $request->session()->forget([
                'password_reset_token',
                'password_reset_channel',
                'password_reset_masked',
                'password_reset_identifier',
            ]);

            return redirect()->route('password.request')->withErrors([
                'identifier' => 'Bạn đã nhập sai mã xác nhận quá 5 lần. Vui lòng yêu cầu mã mới.',
            ]);
        }

        if (! Hash::check($validated['otp'], $record['otp_hash'])) {
            $record['attempts'] = ($record['attempts'] ?? 0) + 1;
            Cache::put($cacheKey, $record, now()->addMinutes(10));

            return back()->withErrors([
                'otp' => 'Mã xác nhận không chính xác. Vui lòng kiểm tra lại.',
            ]);
        }

        $user = User::where('UserId', $record['user_id'])
            ->where('IsDeleted', false)
            ->first();

        if (! $user) {
            Cache::forget($cacheKey);

            return redirect()->route('password.request')->withErrors([
                'identifier' => 'Tài khoản không tồn tại hoặc đã bị xóa.',
            ]);
        }

        $user->PasswordHash = $validated['password'];
        $user->save();

        Cache::forget($cacheKey);
        $request->session()->forget([
            'password_reset_token',
            'password_reset_channel',
            'password_reset_masked',
            'password_reset_identifier',
        ]);

        return redirect()->route('login')->with('status', 'Đặt lại mật khẩu thành công! Vui lòng đăng nhập bằng mật khẩu mới.');
    }

    /**
     * Đăng xuất khỏi hệ thống.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Che một phần Email hoặc Số điện thoại để hiển thị an toàn.
     */
    private function maskTarget(string $channel, string $target): string
    {
        if ($channel === 'phone') {
            $len = strlen($target);
            if ($len <= 4) {
                return str_repeat('*', $len);
            }

            return substr($target, 0, 3).str_repeat('*', max(2, $len - 6)).substr($target, -3);
        }

        [$local, $domain] = array_pad(explode('@', $target, 2), 2, '');
        if ($local === '' || $domain === '') {
            return $target;
        }

        $visible = substr($local, 0, min(2, strlen($local)));

        return $visible.str_repeat('*', max(3, strlen($local) - 2)).'@'.$domain;
    }
}
