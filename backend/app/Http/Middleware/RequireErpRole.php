<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireErpRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'error' => 'Authentication required. Please log in.',
                'error_ar' => 'يجب تسجيل الدخول أولاً للوصول إلى النظام.',
            ], 401);
        }

        if (!$user->is_active) {
            $user->currentAccessToken()?->delete();
            return response()->json([
                'error' => 'Your account has been deactivated by an administrator.',
                'error_ar' => 'تم إيقاف هذا الحساب من قبل مدير النظام.',
            ], 403);
        }

        if (!empty($roles) && !$user->hasAnyRole($roles)) {
            return response()->json([
                'error' => "Access denied for role '{$user->role}'. Required: " . implode(', ', $roles),
                'error_ar' => "غير مصرح لدور '{$user->role}' بتنفيذ هذه العملية.",
            ], 403);
        }

        return $next($request);
    }
}
