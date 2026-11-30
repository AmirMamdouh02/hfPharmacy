<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * بيسمح بدخول لوحة التحكم للأدمن والصيدلي بس، ولازم الحساب يكون مفعّل.
 * لو اتمرّر role معيّن (staff:admin) بيسمح للدور ده بس.
 */
class EnsureUserIsStaff
{
    public function handle(Request $request, Closure $next, ?string $role = null): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('admin.login'));
        }

        // المندوب ما يدخلش لوحة التحكم، بيروح على صفحته
        if ($user->is_active && $user->isCourier()) {
            return redirect()->route('courier.home');
        }
        // والدكتور على لوحته
        if ($user->is_active && $user->isDoctor()) {
            return redirect()->route('doctor.home');
        }

        if (! $user->is_active || ! $user->isStaff()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->withErrors(['login' => __('admin.auth_not_allowed')]);
        }

        if ($role && $user->role !== $role) {
            abort(403);
        }

        return $next($request);
    }
}
