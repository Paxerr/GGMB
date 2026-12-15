<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthService
{
    private const string OTP_CACHE_PREFIX = 'password_reset_otp:';

    private const int OTP_TTL_MINUTES = 10;

    private const int MAX_OTP_ATTEMPTS = 5;

    /**
     * Xác định route đích sau khi đăng nhập theo vai trò người dùng.
     */
    public function resolveHomeRouteName(?User $user): string
    {
        $role = strtoupper((string) ($user?->Role ?? ''));

        return match ($role) {
            'RESIDENT' => 'portal.dashboard',
            'TECHNICIAN' => 'tech.dashboard',
            default => 'dashboard',
        };
    }

    /**
     * Tạo mã OTP 6 chữ số đặt lại mật khẩu và lưu vào cache.
     *
     * @return array{ok: bool, error?: string, token?: string, channel?: string, identifier?: string, masked?: string, otp?: string}
     */
    public function initiatePasswordReset(string $channel, string $rawIdentifier): array
    {
        if ($channel !== 'email') {
            return [
                'ok' => false,
                'error' => 'Hệ thống hiện chỉ hỗ trợ đặt lại mật khẩu qua Email.',
            ];
        }

        if (app()->isProduction()) {
            $mailer = strtolower(trim((string) config('mail.default', '')));
            $smtpHost = trim((string) config('mail.mailers.smtp.host', ''));
            $fromAddress = strtolower(trim((string) config('mail.from.address', '')));

            $invalidMailer = in_array($mailer, ['log', 'array', ''], true);
            $invalidSmtpHost = $mailer === 'smtp' && ($smtpHost === '' || $smtpHost === '127.0.0.1' || $smtpHost === 'localhost');
            $invalidFrom = $fromAddress === ''
                || $fromAddress === 'hello@example.com'
                || $fromAddress === 'noreply@ggmb.local'
                || str_ends_with($fromAddress, '.local');

            if ($invalidMailer || $invalidSmtpHost || $invalidFrom) {
                Log::error('GGMB Password Reset blocked: incomplete production mail configuration', [
                    'mailer' => $mailer,
                    'has_smtp_host' => $smtpHost !== '',
                    'has_valid_from' => ! $invalidFrom,
                ]);

                return [
                    'ok' => false,
                    'error' => 'Hệ thống chưa cấu hình máy chủ SMTP hợp lệ cho môi trường production. Vui lòng liên hệ quản trị viên.',
                ];
            }
        }

        $identifier = trim($rawIdentifier);

        $query = User::query()
            ->where('IsDeleted', false)
            ->where('Status', 'ACTIVE');

        if ($channel === 'email') {
            if (! filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
                return [
                    'ok' => false,
                    'error' => 'Địa chỉ Email không đúng định dạng.',
                ];
            }
            $query->where('Email', $identifier);
        } else {
            $identifier = (string) preg_replace('/\s+/', '', $identifier);
            $query->where('Phone', $identifier);
        }

        $user = $query->first();
        if (! $user) {
            return [
                'ok' => false,
                'error' => $channel === 'email'
                    ? 'Không tìm thấy tài khoản hoạt động nào liên kết với Email này.'
                    : 'Không tìm thấy tài khoản hoạt động nào liên kết với Số điện thoại này.',
            ];
        }

        $otp = (string) random_int(100000, 999999);
        $token = Str::random(40);

        $expiresAt = now()->addMinutes(self::OTP_TTL_MINUTES);

        Cache::put(self::OTP_CACHE_PREFIX.$token, [
            'user_id' => $user->UserId,
            'channel' => $channel,
            'identifier' => $identifier,
            'otp_hash' => Hash::make($otp),
            'attempts' => 0,
            'expires_at' => $expiresAt->timestamp,
        ], $expiresAt);

        if ($channel === 'email') {
            try {
                Mail::raw(
                    "Mã xác nhận đặt lại mật khẩu GGMB của bạn là: {$otp}. Mã có hiệu lực trong ".self::OTP_TTL_MINUTES.' phút.',
                    function ($message) use ($identifier): void {
                        $message->to($identifier)->subject('GGMB - Mã xác nhận đặt lại mật khẩu');
                    }
                );
            } catch (\Throwable $e) {
                Cache::forget(self::OTP_CACHE_PREFIX.$token);
                Log::error('GGMB Password Reset email dispatch failed', [
                    'user_id' => $user->UserId,
                    'error' => $e->getMessage(),
                ]);

                return [
                    'ok' => false,
                    'error' => 'Không thể gửi email xác nhận lúc này. Vui lòng thử lại sau.',
                ];
            }
        }

        Log::info('GGMB Password Reset OTP generated', [
            'user_id' => $user->UserId,
            'channel' => $channel,
        ]);

        $response = [
            'ok' => true,
            'token' => $token,
            'channel' => $channel,
            'identifier' => $identifier,
            'masked' => $this->maskTarget($channel, $identifier),
        ];

        if (app()->environment(['local', 'testing'])) {
            $response['otp'] = $otp;
        }

        return $response;
    }

    /**
     * Kiểm tra phiên đặt lại mật khẩu còn hiệu lực trong cache hay không.
     */
    public function hasValidResetToken(?string $token): bool
    {
        return $token !== null && $token !== '' && Cache::has(self::OTP_CACHE_PREFIX.$token);
    }

    /**
     * Xác thực OTP và cập nhật mật khẩu mới cho tài khoản.
     *
     * @return array{ok: bool, expired?: bool, field?: string, error?: string}
     */
    public function verifyOtpAndResetPassword(?string $token, string $otp, string $newPassword): array
    {
        $cacheKey = ($token !== null && $token !== '') ? self::OTP_CACHE_PREFIX.$token : null;
        $record = $cacheKey ? Cache::get($cacheKey) : null;

        if (! $record) {
            return [
                'ok' => false,
                'expired' => true,
                'field' => 'identifier',
                'error' => 'Mã xác nhận đã hết hạn hoặc không tồn tại. Vui lòng gửi lại mã mới.',
            ];
        }

        if (($record['attempts'] ?? 0) >= self::MAX_OTP_ATTEMPTS) {
            Cache::forget($cacheKey);

            return [
                'ok' => false,
                'expired' => true,
                'field' => 'identifier',
                'error' => 'Bạn đã nhập sai mã xác nhận quá 5 lần. Vui lòng yêu cầu mã mới.',
            ];
        }

        if (! Hash::check($otp, $record['otp_hash'])) {
            $record['attempts'] = ($record['attempts'] ?? 0) + 1;
            $expiresAt = isset($record['expires_at'])
                ? Carbon::createFromTimestamp((int) $record['expires_at'])
                : now()->addMinutes(self::OTP_TTL_MINUTES);
            Cache::put($cacheKey, $record, $expiresAt);

            return [
                'ok' => false,
                'expired' => false,
                'field' => 'otp',
                'error' => 'Mã xác nhận không chính xác. Vui lòng kiểm tra lại.',
            ];
        }

        $user = User::where('UserId', $record['user_id'])
            ->where('Status', 'ACTIVE')
            ->where('IsDeleted', false)
            ->first();

        if (! $user) {
            Cache::forget($cacheKey);

            return [
                'ok' => false,
                'expired' => true,
                'field' => 'identifier',
                'error' => 'Tài khoản không tồn tại hoặc đã bị xóa.',
            ];
        }

        $user->PasswordHash = $newPassword;
        $user->save();

        Cache::forget($cacheKey);

        return ['ok' => true];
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
