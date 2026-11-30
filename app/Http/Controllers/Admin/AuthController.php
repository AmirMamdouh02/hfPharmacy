<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** عدد المحاولات الغلط المسموح بيها قبل القفل المؤقت */
    private const MAX_ATTEMPTS = 5;

    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [], [
            'login' => __('admin.auth_login_field'),
            'password' => __('admin.auth_password'),
        ]);

        $throttleKey = Str::transliterate(Str::lower($data['login']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            event(new Lockout($request));

            throw ValidationException::withMessages([
                'login' => __('admin.auth_throttle', ['seconds' => RateLimiter::availableIn($throttleKey)]),
            ]);
        }

        // الدخول بالإيميل أو رقم الموبايل
        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $credentials = [
            $field => $data['login'],
            'password' => $data['password'],
            // مش هيدخل غير موظف مفعّل
            fn ($query) => $query->whereIn('role', ['admin', 'manager', 'pharmacist', 'courier', 'doctor'])->where('is_active', true),
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'login' => __('admin.auth_failed'),
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        // المندوب ليه صفحته الخاصة
        if ($request->user()->isCourier()) {
            return redirect()->route('courier.home');
        }
        if ($request->user()->isDoctor()) {
            return redirect()->intended(route('doctor.home'));
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $locale = $request->session()->get('locale');

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // نحافظ على اللغة اللي كان مختارها
        if ($locale) {
            $request->session()->put('locale', $locale);
        }

        return redirect()->route('admin.login');
    }
}
