<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PrescriptionController;
use App\Http\Controllers\Admin\ProductController;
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

// ===== لوحة تحكم الأدمن =====
Route::prefix('admin')->name('admin.')->group(function () {

    // تسجيل الدخول (للزوار بس)
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'create'])->name('login');
        Route::post('login', [AuthController::class, 'store'])->name('login.store');
    });

    // صفحات محمية: أدمن أو صيدلي
    Route::middleware(['auth', 'staff'])->group(function () {
        Route::post('logout', [AuthController::class, 'destroy'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // الطلبات: الأدمن كل الفروع، والصيدلي فرعه بس
        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
        Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');

        // الروشتات: الأدمن كل الفروع، والصيدلي فرعه + الروشتات اللي ملهاش فرع
        Route::get('prescriptions', [PrescriptionController::class, 'index'])->name('prescriptions.index');
        Route::get('prescriptions/{prescription}', [PrescriptionController::class, 'show'])->name('prescriptions.show');
        Route::get('prescriptions/{prescription}/image', [PrescriptionController::class, 'image'])->name('prescriptions.image');
        Route::patch('prescriptions/{prescription}/review', [PrescriptionController::class, 'review'])->name('prescriptions.review');
        Route::post('prescriptions/{prescription}/convert', [PrescriptionController::class, 'convert'])->name('prescriptions.convert');

        // المنتجات: العرض للأدمن والصيدلي، والتعديل للأدمن بس
        Route::get('products', [ProductController::class, 'index'])->name('products.index');
        Route::get('products/search', [ProductController::class, 'search'])->name('products.search');
        Route::middleware('staff:admin')->group(function () {
            Route::resource('products', ProductController::class)->except(['index', 'show']);
            Route::patch('products/{product}/toggle', [ProductController::class, 'toggle'])->name('products.toggle');

            // الأقسام والماركات (أدمن بس)
            Route::resource('categories', CategoryController::class)->except(['create', 'show']);
            Route::patch('categories/{category}/toggle', [CategoryController::class, 'toggle'])->name('categories.toggle');
            Route::resource('brands', BrandController::class)->except(['create', 'show']);
            Route::patch('brands/{brand}/toggle', [BrandController::class, 'toggle'])->name('brands.toggle');

            // الكوبونات (أدمن بس)
            Route::resource('coupons', CouponController::class)->except(['show']);
            Route::patch('coupons/{coupon}/toggle', [CouponController::class, 'toggle'])->name('coupons.toggle');
        });
    });
});
