<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('login');
        }

        if (empty($roles)) {
            return $next($request);
        }

        $allowedRoles = array_map('strtoupper', $roles);
        $userRole = strtoupper((string) ($user->Role ?? ''));

        // Quản lý (MANAGER hoặc ADMIN) có toàn quyền quản trị và giám sát các phân hệ
        if (in_array($userRole, ['MANAGER', 'ADMIN'], true)) {
            return $next($request);
        }

        if (! in_array($userRole, $allowedRoles, true)) {
            $roleLabels = [
                'MANAGER' => 'Quản lý',
                'ADMIN' => 'Quản trị viên',
                'SUPPORT' => 'Nhân viên hỗ trợ',
                'TECHNICIAN' => 'Nhân viên kỹ thuật',
                'RESIDENT' => 'Cư dân',
            ];

            $currentRoleText = $roleLabels[$userRole] ?? ($userRole ?: 'Hiện tại');
            $requiredRolesText = implode(' hoặc ', array_map(
                fn (string $r) => $roleLabels[$r] ?? $r,
                $allowedRoles
            ));

            $message = "Tài khoản của bạn đang ở vai trò \"{$currentRoleText}\", không có quyền truy cập khu vực này (yêu cầu quyền: {$requiredRolesText}).";

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 403);
            }

            abort(403, $message);
        }

        return $next($request);
    }
}
