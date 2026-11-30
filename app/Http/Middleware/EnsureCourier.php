<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** صفحة المندوب: لازم يكون مندوب ومفعّل */
class EnsureCourier
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('admin.login'));
        }
        if (! $user->is_active || ! $user->isCourier()) {
            if ($user->is_active && $user->isStaff()) {
                return redirect()->route('admin.dashboard');
            }
            if ($user->is_active && $user->isDoctor()) {
                return redirect()->route('doctor.home');
            }
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->withErrors(['login' => __('admin.auth_not_allowed')]);
        }

        return $next($request);
    }
}
