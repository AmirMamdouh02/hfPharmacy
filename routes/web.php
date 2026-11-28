<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// تبديل اللغة (عربي / إنجليزي)
Route::get('/lang/{locale}', function (string $locale) {
    abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);
    session(['locale' => $locale]);

    return back();
})->name('lang.switch');

// لوحة تحكم الأدمن (هنضيف تسجيل الدخول والصلاحيات في خطوة جاية)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
});
