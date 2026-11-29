<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * صفحات "حسابي" وإتمام الطلب: للعميل المفعّل بس.
 * العميل اللي اتحظر وهو داخل بيتطلع فورًا.
 */
class EnsureActiveCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('store.login'));
        }

        if (! $user->isCustomer()) {
            return redirect()->route('store.home')->with('error', __('account.staff_use_admin'));
        }

        if (! $user->is_active) {
            $keep = $request->session()->only(['locale', 'cart']);
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put($keep);

            return redirect()->route('store.login')->withErrors(['login' => __('account.blocked')]);
        }

        return $next($request);
    }
}
