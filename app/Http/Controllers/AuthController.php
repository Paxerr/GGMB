<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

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

            $targetRoute = route($this->authService->resolveHomeRouteName(Auth::user()));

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

        $result = $this->authService->initiatePasswordReset(
            $validated['channel'],
            $validated['identifier']
        );

        if (! $result['ok']) {
            return back()->withErrors([
                'identifier' => $result['error'] ?? 'Không thể gửi mã xác nhận.',
            ])->withInput();
        }

        $channel = $result['channel'];
        $maskedTarget = $result['masked'];

        $request->session()->put([
            'password_reset_token' => $result['token'],
            'password_reset_channel' => $channel,
            'password_reset_masked' => $maskedTarget,
            'password_reset_identifier' => $result['identifier'],
        ]);

        $flashData = [
            'status' => $channel === 'email'
                ? "Mã xác nhận 6 chữ số đã được gửi tới Email {$maskedTarget}."
                : "Mã xác nhận 6 chữ số đã được gửi tới SĐT {$maskedTarget}.",
        ];

        if (app()->environment(['local', 'testing']) || config('mail.default') === 'log') {
            $flashData['demo_otp'] = $result['otp'];
        }

        return redirect()->route('password.reset.form')->with($flashData);
    }

    /**
     * Hiển thị trang nhập mã OTP và đặt lại mật khẩu mới.
     */
    public function showResetPasswordForm(Request $request): View|RedirectResponse
    {
        $token = $request->session()->get('password_reset_token');

        if (! $this->authService->hasValidResetToken(is_string($token) ? $token : null)) {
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
        if (! $this->authService->hasValidResetToken(is_string($token) ? $token : null)) {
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

        $result = $this->authService->verifyOtpAndResetPassword(
            is_string($token) ? $token : null,
            $validated['otp'],
            $validated['password']
        );

        if (! $result['ok']) {
            if (! empty($result['expired'])) {
                $this->forgetResetSession($request);

                return redirect()->route('password.request')->withErrors([
                    $result['field'] ?? 'identifier' => $result['error'] ?? 'Phiên đặt lại mật khẩu đã hết hạn.',
                ]);
            }

            return back()->withErrors([
                $result['field'] ?? 'otp' => $result['error'] ?? 'Mã xác nhận không chính xác.',
            ]);
        }

        $this->forgetResetSession($request);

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
     * Xóa dữ liệu phiên đặt lại mật khẩu khỏi session.
     */
    private function forgetResetSession(Request $request): void
    {
        $request->session()->forget([
            'password_reset_token',
            'password_reset_channel',
            'password_reset_masked',
            'password_reset_identifier',
        ]);
    }
}
