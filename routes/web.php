<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PrescriptionController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Store\AccountController;
use App\Http\Controllers\Store\AuthController as StoreAuthController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\PrescriptionController as StorePrescriptionController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\NotificationController;
use App\Http\Controllers\Store\PasswordResetController;
use App\Http\Controllers\Store\ProductController as StoreProductController;
use App\Http\Controllers\Store\ShopController;
use App\Http\Controllers\Store\PageController;
use App\Http\Controllers\Store\BlogController;
use App\Http\Controllers\Store\ConsultationController as StoreConsultationController;
use App\Http\Controllers\Admin\ConsultationController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Store\PaymentController;
use App\Http\Controllers\PaymobController;
use App\Http\Controllers\Store\WishlistController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

// ===== المتجر =====
Route::name('store.')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('shop', [ShopController::class, 'index'])->name('shop');
    Route::get('category/{category:slug}', [ShopController::class, 'category'])->name('category');
    Route::get('brands', [ShopController::class, 'brands'])->name('brands');
    Route::get('brand/{brand:slug}', [ShopController::class, 'brand'])->name('brand');
    Route::get('search/suggest', [ShopController::class, 'suggest'])->name('search.suggest')->middleware('throttle:60,1');
    Route::get('product/{slug}', [StoreProductController::class, 'show'])->name('product');
    Route::post('product/{product}/notify-me', [\App\Http\Controllers\Store\StockAlertController::class, 'store'])->name('stock-alert')->middleware('throttle:10,1');

    // المدونة والاستشارات
    Route::get('blog', [BlogController::class, 'index'])->name('blog');
    Route::get('blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
    Route::get('consultations', [StoreConsultationController::class, 'create'])->name('consultations');

    // العروض + الفروع + تتبع الطلب من غير تسجيل دخول
    Route::get('offers', [\App\Http\Controllers\Store\OffersController::class, 'index'])->name('offers');
    Route::get('branches', [\App\Http\Controllers\Store\BranchesController::class, 'index'])->name('branches');
    Route::get('track', [\App\Http\Controllers\Store\TrackController::class, 'show'])->name('track');
    Route::post('track', [\App\Http\Controllers\Store\TrackController::class, 'lookup'])->name('track.lookup')->middleware('throttle:10,1');
    Route::post('track/forget', [\App\Http\Controllers\Store\TrackController::class, 'forget'])->name('track.forget');

    // الدليل حسب المشكلة + الحاسبات الصحية + المقارنة
    Route::get('guide', [\App\Http\Controllers\Store\GuideController::class, 'index'])->name('guide');
    Route::get('guide/{slug}', [\App\Http\Controllers\Store\GuideController::class, 'show'])->name('guide.show');
    Route::view('health-tools', 'store.tools')->name('tools');
    Route::get('compare', [\App\Http\Controllers\Store\CompareController::class, 'index'])->name('compare');
    Route::post('compare/{product}', [\App\Http\Controllers\Store\CompareController::class, 'toggle'])->name('compare.toggle')->middleware('throttle:60,1');
    Route::delete('compare', [\App\Http\Controllers\Store\CompareController::class, 'clear'])->name('compare.clear');

    // معلومات الأدوية من openFDA
    Route::get('product/{product}/leaflet', [\App\Http\Controllers\Store\DrugInfoController::class, 'leaflet'])->name('product.leaflet')->whereNumber('product')->middleware('throttle:60,1');
    Route::get('cart/interactions', [\App\Http\Controllers\Store\DrugInfoController::class, 'cartCheck'])->name('cart.interactions')->middleware('throttle:30,1');

    Route::get('cart', [CartController::class, 'index'])->name('cart');
    Route::post('cart', [CartController::class, 'add'])->name('cart.add');
    Route::patch('cart/{product}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('cart/{productId}', [CartController::class, 'remove'])->name('cart.remove')->whereNumber('productId');

    // تسجيل ودخول العملاء
    Route::middleware('guest')->group(function () {
        Route::get('login', [StoreAuthController::class, 'showLogin'])->name('login');
        Route::post('login', [StoreAuthController::class, 'login'])->name('login.store')->middleware('throttle:20,1');
        Route::get('register', [StoreAuthController::class, 'showRegister'])->name('register');
        Route::post('register', [StoreAuthController::class, 'register'])->name('register.store')->middleware('throttle:10,1');

        // نسيت كلمة المرور
        Route::get('forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.forgot');
        Route::post('forgot-password', [PasswordResetController::class, 'sendForgot'])->name('password.send')->middleware('throttle:6,1');
        Route::get('reset-password/code', [PasswordResetController::class, 'showCode'])->name('password.code');
        Route::post('reset-password/code', [PasswordResetController::class, 'resetWithCode'])->name('password.code.reset')->middleware('throttle:10,1');
        Route::get('reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
        Route::post('reset-password', [PasswordResetController::class, 'reset'])->name('password.update')->middleware('throttle:10,1');
    });
    Route::post('logout', [StoreAuthController::class, 'logout'])->name('logout')->middleware('auth');

    // للعميل المسجّل بس
    Route::middleware('customer')->group(function () {
        Route::get('checkout', [CheckoutController::class, 'show'])->name('checkout');
        Route::post('checkout/quote', [CheckoutController::class, 'quote'])->name('checkout.quote');
        Route::post('checkout', [CheckoutController::class, 'place'])->name('checkout.place')->middleware('throttle:10,1');

        Route::post('consultations', [StoreConsultationController::class, 'store'])->name('consultations.store')->middleware('throttle:6,1');

        // الدفع الأونلاين (Paymob)
        Route::post('orders/{order:number}/pay', [PaymentController::class, 'start'])->name('payments.start')->middleware('throttle:10,1');
        Route::post('orders/{order:number}/pay-cash', [PaymentController::class, 'cash'])->name('payments.cash');

        Route::post('wishlist/{product}', [WishlistController::class, 'toggle'])->name('wishlist.toggle')->middleware('throttle:60,1');

        Route::get('prescriptions/upload', [StorePrescriptionController::class, 'create'])->name('prescriptions.upload');
        Route::post('prescriptions', [StorePrescriptionController::class, 'store'])->name('prescriptions.store')->middleware('throttle:10,1');

        Route::prefix('account')->name('account')->group(function () {
            Route::get('/', [AccountController::class, 'orders']);
            Route::get('orders/{order:number}', [AccountController::class, 'order'])->name('.order');
            Route::post('orders/{order:number}/cancel', [AccountController::class, 'cancel'])->name('.order.cancel');
            Route::get('notifications', [NotificationController::class, 'index'])->name('.notifications');
            Route::get('notifications/{id}', [NotificationController::class, 'open'])->name('.notifications.open');
            Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('.notifications.read');
            Route::get('prescriptions', [StorePrescriptionController::class, 'index'])->name('.prescriptions');
            Route::get('prescriptions/{prescription}/image', [StorePrescriptionController::class, 'image'])->name('.prescriptions.image');
            Route::get('wishlist', [WishlistController::class, 'index'])->name('.wishlist');
            Route::get('points', [\App\Http\Controllers\Store\LoyaltyController::class, 'index'])->name('.points');
            Route::get('refills', [\App\Http\Controllers\Store\RefillController::class, 'index'])->name('.refills');
            Route::get('refills/reorder', [\App\Http\Controllers\Store\RefillController::class, 'reorder'])->name('.refills.reorder');
            Route::post('refills/product/{product}', [\App\Http\Controllers\Store\RefillController::class, 'store'])->name('.refills.store');
            Route::post('refills/order/{order:number}', [\App\Http\Controllers\Store\RefillController::class, 'fromOrder'])->name('.refills.order');
            Route::put('refills/{refill}', [\App\Http\Controllers\Store\RefillController::class, 'update'])->name('.refills.update');
            Route::patch('refills/{refill}/toggle', [\App\Http\Controllers\Store\RefillController::class, 'toggle'])->name('.refills.toggle');
            Route::delete('refills/{refill}', [\App\Http\Controllers\Store\RefillController::class, 'destroy'])->name('.refills.destroy');
            Route::get('consultations', [StoreConsultationController::class, 'index'])->name('.consultations');
            Route::get('consultations/{consultation}', [StoreConsultationController::class, 'show'])->name('.consultations.show');
            Route::get('consultations/{consultation}/attachment', [StoreConsultationController::class, 'attachment'])->name('.consultations.attachment');
            Route::get('profile', [AccountController::class, 'profile'])->name('.profile');
            Route::put('profile', [AccountController::class, 'updateProfile'])->name('.profile.update');
            Route::put('password', [AccountController::class, 'updatePassword'])->name('.password.update');
            Route::post('addresses', [AccountController::class, 'storeAddress'])->name('.addresses.store');
            Route::patch('addresses/{address}/default', [AccountController::class, 'defaultAddress'])->name('.addresses.default');
            Route::delete('addresses/{address}', [AccountController::class, 'destroyAddress'])->name('.addresses.destroy');
        });
    });

    // رجوع العميل من صفحة Paymob (التوقيع بيتراجع جوه الكنترولر)
    Route::get('payments/paymob/return', [PaymobController::class, 'return'])->name('payments.paymob.return');

    // الصفحات الثابتة: /about, /faq, /contact ...
    Route::get('{page}', PageController::class)->whereIn('page', PageController::PAGES)->name('page');
});

// إشعار Paymob من سيرفر لسيرفر (من غير CSRF ولا تسجيل دخول؛ التوقيع HMAC هو الحماية)
Route::post('payments/paymob/webhook', [PaymobController::class, 'webhook'])->name('payments.paymob.webhook')->middleware('throttle:120,1');

// SEO: خريطة الموقع وملف robots
Route::get('sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('sitemap-pages.xml', [\App\Http\Controllers\SitemapController::class, 'pages'])->name('sitemap.pages');
Route::get('sitemap-products-{page}.xml', [\App\Http\Controllers\SitemapController::class, 'products'])->name('sitemap.products')->whereNumber('page');
Route::get('robots.txt', [\App\Http\Controllers\SitemapController::class, 'robots'])->name('robots');

// تبديل اللغة (عربي / إنجليزي)
Route::get('/lang/{locale}', function (string $locale) {
    abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);
    session(['locale' => $locale]);
    // نحفظها للمستخدم علشان الإيميلات والرسائل توصله بلغته
    auth()->user()?->update(['locale' => $locale]);

    return back();
})->name('lang.switch');

// ===== صفحة المندوب =====
Route::prefix('courier')->name('courier.')->middleware(['auth', 'courier'])->group(function () {
    Route::get('/', [\App\Http\Controllers\CourierController::class, 'home'])->name('home');
    Route::post('orders/{order}/pickup', [\App\Http\Controllers\CourierController::class, 'pickup'])->name('pickup');
    Route::post('orders/{order}/delivered', [\App\Http\Controllers\CourierController::class, 'delivered'])->name('delivered');
    Route::post('logout', [AuthController::class, 'destroy'])->name('logout');
});

// ===== لوحة الدكتور =====
Route::prefix('doctor')->name('doctor.')->middleware(['auth', 'doctor'])->group(function () {
    Route::get('/', [\App\Http\Controllers\Doctor\VisitController::class, 'home'])->name('home');
    Route::get('visits', [\App\Http\Controllers\Doctor\VisitController::class, 'index'])->name('visits.index');
    Route::get('visits/create', [\App\Http\Controllers\Doctor\VisitController::class, 'create'])->name('visits.create');
    Route::post('visits', [\App\Http\Controllers\Doctor\VisitController::class, 'store'])->name('visits.store');
    Route::get('visits/{visit}', [\App\Http\Controllers\Doctor\VisitController::class, 'show'])->name('visits.show');
    Route::get('visits/{visit}/edit', [\App\Http\Controllers\Doctor\VisitController::class, 'edit'])->name('visits.edit');
    Route::put('visits/{visit}', [\App\Http\Controllers\Doctor\VisitController::class, 'update'])->name('visits.update');
    Route::get('medicines', [\App\Http\Controllers\Doctor\VisitController::class, 'products'])->name('products.search')->middleware('throttle:120,1');
    Route::get('patient', [\App\Http\Controllers\Doctor\VisitController::class, 'patient'])->name('patient')->middleware('throttle:60,1');
    Route::post('logout', [AuthController::class, 'destroy'])->name('logout');
});

// ===== لوحة تحكم الأدمن =====
Route::prefix('admin')->name('admin.')->group(function () {

    // تسجيل الدخول (للزوار بس)
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'create'])->name('login');
        Route::post('login', [AuthController::class, 'store'])->name('login.store');
    });

    // صفحات محمية: أدمن أو مدير فرع أو صيدلي
    Route::middleware(['auth', 'staff'])->group(function () {
        Route::post('logout', [AuthController::class, 'destroy'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('alerts', [DashboardController::class, 'alerts'])->name('alerts');

        // كل جزء له صلاحية؛ الأدمن كل الفروع، ومدير الفرع والصيدلي فرعهم بس
        Route::middleware('permission:orders')->group(function () {
            Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
            Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
            Route::get('orders/{order}/receipt', [OrderController::class, 'receipt'])->name('orders.receipt');
            Route::patch('orders/{order}/courier', [OrderController::class, 'assignCourier'])->name('orders.courier');
        });
        Route::post('orders/{order}/refund', [OrderController::class, 'refund'])->name('orders.refund')->middleware('permission:refunds');

        // الروشتات: فرع الموظف + الروشتات اللي ملهاش فرع
        Route::middleware('permission:prescriptions')->group(function () {
            Route::get('prescriptions', [PrescriptionController::class, 'index'])->name('prescriptions.index');
            Route::get('prescriptions/{prescription}', [PrescriptionController::class, 'show'])->name('prescriptions.show');
            Route::get('prescriptions/{prescription}/image', [PrescriptionController::class, 'image'])->name('prescriptions.image');
            Route::patch('prescriptions/{prescription}/review', [PrescriptionController::class, 'review'])->name('prescriptions.review');
            Route::post('prescriptions/{prescription}/convert', [PrescriptionController::class, 'convert'])->name('prescriptions.convert');
        });

        // تحويل المخزون بين الفروع
        Route::middleware('permission:transfers')->group(function () {
            Route::get('transfers', [\App\Http\Controllers\Admin\StockTransferController::class, 'index'])->name('transfers.index');
            Route::get('transfers/stock', [\App\Http\Controllers\Admin\StockTransferController::class, 'stock'])->name('transfers.stock');
            Route::post('transfers', [\App\Http\Controllers\Admin\StockTransferController::class, 'store'])->name('transfers.store');
            Route::post('transfers/{transfer}/send', [\App\Http\Controllers\Admin\StockTransferController::class, 'send'])->name('transfers.send');
            Route::post('transfers/{transfer}/reject', [\App\Http\Controllers\Admin\StockTransferController::class, 'reject'])->name('transfers.reject');
            Route::post('transfers/{transfer}/receive', [\App\Http\Controllers\Admin\StockTransferController::class, 'receive'])->name('transfers.receive');
            Route::post('transfers/{transfer}/cancel', [\App\Http\Controllers\Admin\StockTransferController::class, 'cancel'])->name('transfers.cancel');
        });

        // استشارات العملاء
        Route::middleware('permission:consultations')->group(function () {
            Route::get('consultations', [ConsultationController::class, 'index'])->name('consultations.index');
            Route::get('consultations/{consultation}', [ConsultationController::class, 'show'])->name('consultations.show');
            Route::post('consultations/{consultation}/take', [ConsultationController::class, 'take'])->name('consultations.take');
            Route::post('consultations/{consultation}/reply', [ConsultationController::class, 'reply'])->name('consultations.reply');
            Route::post('consultations/{consultation}/close', [ConsultationController::class, 'close'])->name('consultations.close');
            Route::get('consultations/{consultation}/attachment', [ConsultationController::class, 'attachment'])->name('consultations.attachment');
        });

        // المنتجات: العرض لأي حد عنده الصلاحية، والتعديل للأدمن بس
        Route::get('products', [ProductController::class, 'index'])->name('products.index')->middleware('permission:products');
        Route::get('products/search', [ProductController::class, 'search'])->name('products.search');

        // موظفين الفرع (الأدمن كل الموظفين، ومدير الفرع صيادلة ومناديب فرعه)
        Route::middleware('permission:staff')->group(function () {
            Route::resource('staff', StaffController::class)->except(['show', 'destroy']);
            Route::patch('staff/{staff}/toggle', [StaffController::class, 'toggle'])->name('staff.toggle');
        });

        // التقارير (مدير الفرع بيشوف فرعه بس)
        Route::middleware('permission:reports')->group(function () {
            Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
        });

        Route::middleware('staff:admin')->group(function () {
            // دليل الأدوية المصري: البحث من فورم المنتج + مقارنة الأسعار الرسمية
            Route::get('products/eg-drugs', [\App\Http\Controllers\Admin\EgDrugController::class, 'search'])->name('products.eg-search')->middleware('throttle:40,1');
            Route::get('products/official-prices', [\App\Http\Controllers\Admin\EgDrugController::class, 'prices'])->name('products.official-prices');
            Route::post('products/official-prices/sync', [\App\Http\Controllers\Admin\EgDrugController::class, 'sync'])->name('products.official-prices.sync')->middleware('throttle:3,1');
            // صور المنتجات بالجملة (ZIP باسم الباركود / SKU)
            Route::get('products/images', [\App\Http\Controllers\Admin\ProductImageController::class, 'create'])->name('products.images');
            Route::get('products/image-requests', [\App\Http\Controllers\Admin\ImageRequestController::class, 'index'])->name('products.image-requests');
            Route::get('products/image-requests/export', [\App\Http\Controllers\Admin\ImageRequestController::class, 'export'])->name('products.image-requests.export');
            Route::post('products/images', [\App\Http\Controllers\Admin\ProductImageController::class, 'store'])->name('products.images.store')->middleware('throttle:20,1');
            // رفع المنتجات بالجملة من Excel
            Route::get('products/import', [\App\Http\Controllers\Admin\ProductImportController::class, 'create'])->name('products.import');
            Route::post('products/import', [\App\Http\Controllers\Admin\ProductImportController::class, 'analyze'])->name('products.import.analyze')->middleware('throttle:20,1');
            Route::get('products/import/preview', [\App\Http\Controllers\Admin\ProductImportController::class, 'preview'])->name('products.import.preview');
            Route::post('products/import/confirm', [\App\Http\Controllers\Admin\ProductImportController::class, 'store'])->name('products.import.store');
            Route::get('products/import/template', [\App\Http\Controllers\Admin\ProductImportController::class, 'template'])->name('products.import.template');
            Route::get('products/export', [\App\Http\Controllers\Admin\ProductImportController::class, 'export'])->name('products.export');

            Route::resource('products', ProductController::class)->except(['index', 'show']);
            Route::patch('products/{product}/toggle', [ProductController::class, 'toggle'])->name('products.toggle');

            // الأقسام والماركات (أدمن بس)
            Route::resource('categories', CategoryController::class)->except(['create', 'show']);
            Route::patch('categories/{category}/toggle', [CategoryController::class, 'toggle'])->name('categories.toggle');
            Route::resource('brands', BrandController::class)->except(['create', 'show']);
            Route::patch('brands/{brand}/toggle', [BrandController::class, 'toggle'])->name('brands.toggle');

            // الكوبونات (أدمن بس)
            Route::resource('coupons', CouponController::class)->except(['show']);
            Route::resource('posts', PostController::class)->except(['show']);
            Route::resource('concerns', \App\Http\Controllers\Admin\HealthConcernController::class)->except(['show']);
            Route::patch('concerns/{concern}/toggle', [\App\Http\Controllers\Admin\HealthConcernController::class, 'toggle'])->name('concerns.toggle');
            Route::patch('coupons/{coupon}/toggle', [CouponController::class, 'toggle'])->name('coupons.toggle');

            // العملاء والفروع (أدمن بس)
            Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
            Route::get('customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
            Route::patch('customers/{customer}/toggle', [CustomerController::class, 'toggle'])->name('customers.toggle');
            Route::post('customers/{customer}/points', [CustomerController::class, 'points'])->name('customers.points');

            Route::resource('branches', BranchController::class)->except(['show']);
            Route::post('branches/{branch}/zones', [\App\Http\Controllers\Admin\DeliveryZoneController::class, 'store'])->name('zones.store');
            Route::put('zones/{zone}', [\App\Http\Controllers\Admin\DeliveryZoneController::class, 'update'])->name('zones.update');
            Route::delete('zones/{zone}', [\App\Http\Controllers\Admin\DeliveryZoneController::class, 'destroy'])->name('zones.destroy');
            Route::patch('branches/{branch}/toggle', [BranchController::class, 'toggle'])->name('branches.toggle');

            // الأطباء وكشوفاتهم (أدمن بس)
            Route::get('doctors', [\App\Http\Controllers\Admin\DoctorController::class, 'index'])->name('doctors.index');
            Route::get('doctors/{doctor}', [\App\Http\Controllers\Admin\DoctorController::class, 'show'])->name('doctors.show');
            Route::get('visits', [\App\Http\Controllers\Admin\DoctorController::class, 'visits'])->name('visits.index');
            Route::get('visits/{visit}', [\App\Http\Controllers\Admin\DoctorController::class, 'visit'])->name('visits.show');

            // الإعدادات (أدمن بس)
            Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        });
    });
});
