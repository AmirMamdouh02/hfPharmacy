<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * لغة الصفحة:
 * 1) ?lang=en في اللينك (ده اللي بيخلي جوجل يشوف النسخة الإنجليزي لأن ملهاش session)،
 * 2) وإلا اللغة المحفوظة في الـ session،
 * 3) وإلا العربي.
 */
class SetLocale
{
    public const SUPPORTED = ['ar', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $fromUrl = $request->query('lang');

        if (is_string($fromUrl) && in_array($fromUrl, self::SUPPORTED, true)) {
            $locale = $fromUrl;
            if ($request->hasSession() && session('locale') !== $locale) {
                session(['locale' => $locale]);
                // نحفظها للمستخدم علشان الإيميلات والرسائل توصله بلغته
                $user = $request->user();
                if ($user && $user->locale !== $locale) {
                    $user->update(['locale' => $locale]);
                }
            }
        } else {
            $locale = $request->hasSession() ? session('locale', config('app.locale')) : config('app.locale');
        }

        if (! in_array($locale, self::SUPPORTED, true)) {
            $locale = config('app.fallback_locale');
        }

        App::setLocale($locale);

        return $next($request);
    }
}
