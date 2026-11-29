<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * تسجيل ودخول العملاء في المتجر (منفصل عن دخول الموظفين في لوحة التحكم).
 * السلة بتفضل زي ما هي بعد الدخول لأنها في نفس الـ session.
 */
class AuthController extends Controller
{
    /** موبايل مصري: 010/011/012/015 + 8 أرقام */
    public const PHONE_REGEX = '/^01[0125][0-9]{8}$/';

    public function showLogin(): View
    {
        return view('store.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [], [
            'login' => __('account.login_field'),
            'password' => __('staff.fields.password'),
        ]);

        $key = 'store-login|'.Str::lower($data['login']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            event(new Lockout($request));
            throw ValidationException::withMessages([
                'login' => __('admin.auth_throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        $login = $this->normalizeLogin($data['login']);
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $user = User::where($field, $login)->first();

        if (! $user || ! Auth::validate([$field => $login, 'password' => $data['password']])) {
            RateLimiter::hit($key);
            throw ValidationException::withMessages(['login' => __('account.login_failed')]);
        }

        if (! $user->isCustomer()) {
            throw ValidationException::withMessages(['login' => __('account.staff_use_admin')]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages(['login' => __('account.blocked')]);
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('store.account'))
            ->with('success', __('account.welcome_back', ['name' => $user->name]));
    }

    public function showRegister(): View
    {
        return view('store.auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge([
            'phone' => $this->normalizeLogin((string) $request->input('phone')),
            'email' => $request->filled('email') ? Str::lower(trim($request->input('email'))) : null,
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'regex:'.self::PHONE_REGEX, Rule::unique('users', 'phone')],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'terms' => ['accepted'],
        ], [
            'phone.regex' => __('account.err_phone'),
            'phone.unique' => __('account.err_phone_taken'),
        ], [
            'name' => __('staff.fields.name'),
            'phone' => __('staff.fields.phone'),
            'email' => __('staff.fields.email'),
            'password' => __('staff.fields.password'),
            'terms' => __('account.terms'),
        ]);

        $user = User::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'customer',
        ]);

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('store.account'))
            ->with('success', __('account.registered', ['name' => $user->name]));
    }

    public function logout(Request $request): RedirectResponse
    {
        // نحافظ على اللغة والسلة بعد الخروج
        $keep = $request->session()->only(['locale', 'cart']);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put($keep);

        return redirect()->route('store.home');
    }

    /** يحوّل الأرقام العربية لإنجليزي ويشيل المسافات (للموبايل) */
    private function normalizeLogin(string $value): string
    {
        $value = strtr(trim($value), ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);

        return filter_var($value, FILTER_VALIDATE_EMAIL) ? Str::lower($value) : preg_replace('/[\s\-]/', '', $value);
    }
}
