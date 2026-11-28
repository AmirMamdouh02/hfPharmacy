<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Services\Sms\SmsSender;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/**
 * نسيت كلمة المرور (للعملاء بس):
 * - بالإيميل: لينك استرجاع (Laravel password broker).
 * - بالموبايل: كود 6 أرقام بالـ SMS، صالح 10 دقايق و5 محاولات.
 * الرد دايمًا واحد سواء الحساب موجود أو لأ (علشان محدش يعرف مين متسجّل).
 */
class PasswordResetController extends Controller
{
    private const CODE_MINUTES = 10;
    private const MAX_ATTEMPTS = 5;

    public function showForgot(): View
    {
        return view('store.auth.forgot');
    }

    public function sendForgot(Request $request, SmsSender $sms): RedirectResponse
    {
        $request->validate(['login' => ['required', 'string', 'max:255']], [], ['login' => __('account.login_field')]);
        $login = $this->normalize($request->input('login'));
        $isEmail = (bool) filter_var($login, FILTER_VALIDATE_EMAIL);

        // حد للطلبات لكل حساب: 3 كل 10 دقايق
        $key = 'pwd-forgot|'.$login;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw ValidationException::withMessages(['login' => __('admin.auth_throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }
        RateLimiter::hit($key, 600);

        $user = User::where($isEmail ? 'email' : 'phone', $login)->where('role', 'customer')->where('is_active', true)->first();

        if ($isEmail) {
            if ($user) {
                Password::broker()->sendResetLink(['email' => $user->email]);
            }

            return back()->with('success', __('reset.link_sent'));
        }

        if ($user) {
            $code = (string) random_int(100000, 999999);
            Cache::put($this->cacheKey($login), ['hash' => Hash::make($code), 'attempts' => 0], now()->addMinutes(self::CODE_MINUTES));
            $store = Setting::get('store_name_'.$user->preferredLocale()) ?: __('admin.brand');
            $sms->send($user->phone, __('reset.sms', ['store' => $store, 'code' => $code, 'minutes' => self::CODE_MINUTES], $user->preferredLocale()));
        }

        $request->session()->put('reset_phone', $login);

        return redirect()->route('store.password.code')->with('success', __('reset.code_sent'));
    }

    // ===================== بالموبايل (كود) =====================

    public function showCode(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('reset_phone')) {
            return redirect()->route('store.password.forgot');
        }

        return view('store.auth.reset-code', ['phone' => $request->session()->get('reset_phone')]);
    }

    public function resetWithCode(Request $request): RedirectResponse
    {
        $phone = $request->session()->get('reset_phone');
        abort_unless($phone, 419);

        $request->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ], [], ['code' => __('reset.code'), 'password' => __('account.new_password')]);

        $entry = Cache::get($this->cacheKey($phone));

        if (! $entry || $entry['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($this->cacheKey($phone));
            throw ValidationException::withMessages(['code' => __('reset.code_expired')]);
        }

        if (! Hash::check($request->input('code'), $entry['hash'])) {
            $entry['attempts']++;
            Cache::put($this->cacheKey($phone), $entry, now()->addMinutes(self::CODE_MINUTES));
            throw ValidationException::withMessages(['code' => __('reset.code_wrong', ['left' => self::MAX_ATTEMPTS - $entry['attempts']])]);
        }

        $user = User::where('phone', $phone)->where('role', 'customer')->firstOrFail();
        $this->setPassword($user, $request->input('password'));

        Cache::forget($this->cacheKey($phone));
        $request->session()->forget('reset_phone');

        return redirect()->route('store.login')->with('success', __('reset.done'));
    }

    // ===================== بالإيميل (لينك) =====================

    public function showReset(Request $request, string $token): View
    {
        return view('store.auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ], [], ['password' => __('account.new_password')]);

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            fn (User $user, string $password) => $user->role === 'customer' ? $this->setPassword($user, $password) : null,
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __('reset.link_invalid')]);
        }

        return redirect()->route('store.login')->with('success', __('reset.done'));
    }

    private function setPassword(User $user, string $password): void
    {
        $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        event(new PasswordReset($user));
    }

    private function cacheKey(string $phone): string
    {
        return 'pwd-otp|'.$phone;
    }

    private function normalize(string $value): string
    {
        $value = strtr(trim($value), ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);

        return filter_var($value, FILTER_VALIDATE_EMAIL) ? Str::lower($value) : preg_replace('/[\s\-]/', '', $value);
    }
}
