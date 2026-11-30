<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Paymob بيبعت الإشعار من سيرفره (مفيش CSRF token)، والحماية هنا بتوقيع HMAC
        $middleware->validateCsrfTokens(except: ['payments/paymob/webhook']);
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
        ]);

        $middleware->alias([
            'staff' => \App\Http\Middleware\EnsureUserIsStaff::class,
            'customer' => \App\Http\Middleware\EnsureActiveCustomer::class,
            'courier' => \App\Http\Middleware\EnsureCourier::class,
            'permission' => \App\Http\Middleware\EnsurePermission::class,
            'doctor' => \App\Http\Middleware\EnsureDoctor::class,
        ]);

        // الزائر اللي مش مسجّل دخول: لوحة التحكم -> دخول الأدمن، المتجر -> دخول العملاء
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*', 'doctor', 'doctor/*', 'courier', 'courier/*')
            ? route('admin.login')
            : route('store.login'));

        // المسجّل دخول لو فتح صفحة الدخول تاني
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->isCourier()
            ? route('courier.home')
            : ($request->user()?->isDoctor() ? route('doctor.home') : ($request->is('admin', 'admin/*')
                ? ($request->user()?->isStaff() ? route('admin.dashboard') : route('store.home'))
                : route('store.account'))));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
