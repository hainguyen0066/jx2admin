<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware bảo vệ các chức năng chỉ dành riêng cho Admin cấp cao (role = admin),
 * chặn các tài khoản Support (role = support) truy cập báo cáo tổng hợp, quản lý admin, cấu hình.
 */
class EnsureAdminRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user('admin');

        if (! $admin || ! $admin->isAdmin()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Bạn không có quyền truy cập chức năng này (chỉ dành cho Quản trị viên).',
                ], 403);
            }

            return redirect()->route('admin.users.index')
                ->with('error', 'Bạn không có quyền truy cập chức năng này (chỉ dành riêng cho Quản trị viên).');
        }

        return $next($request);
    }
}
