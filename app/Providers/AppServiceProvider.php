<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // مزوّد الرسائل حسب SMS_DRIVER (log للتطوير)
        $this->app->bind(\App\Services\Sms\SmsSender::class, fn () => match (config('services.sms.driver')) {
            default => new \App\Services\Sms\LogSmsSender,
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // الترقيم بستايل Bootstrap 5 (متوافق مع لوحة التحكم)
        \Illuminate\Pagination\Paginator::useBootstrapFive();

        // بيانات مشتركة لكل صفحات المتجر (الإعدادات، الأقسام، عدد السلة)
        \Illuminate\Support\Facades\View::composer('store.layouts.app', function ($view) {
            $get = fn (string $k, $d = null) => \App\Models\Setting::get($k, $d);
            $locale = app()->getLocale();

            $view->with([
                'storeSettings' => [
                    'name' => $get('store_name_'.$locale) ?: __('admin.brand'),
                    'logo' => \App\Support\ImageField::url($get('store_logo')),
                    'hotline' => $get('hotline'),
                    'whatsapp' => $get('whatsapp'),
                    'email' => $get('email'),
                    'free_over' => (float) $get('free_delivery_over', 0),
                    'facebook' => $get('facebook'),
                    'instagram' => $get('instagram'),
                    'tiktok' => $get('tiktok'),
                    'seo_description' => $get('seo_description_'.$locale),
                    'google_verification' => $get('google_site_verification'),
                    // طرق الدفع المفعّلة من الإعدادات (للفوتر)
                    'payments' => array_filter([
                        'cash' => $get('payment_cash', '1') ? 'bi-cash-coin' : null,
                        'card' => $get('payment_card', '0') ? 'bi-credit-card' : null,
                        'wallet' => $get('payment_wallet', '0') ? 'bi-phone' : null,
                        'online' => $get('payment_online', '0') && \App\Services\Payments\Paymob::configured() ? 'bi-shield-lock' : null,
                    ]),
                ],
                'wishlistCount' => count(\App\Support\Wishlist::ids()),
                'compareItems' => \App\Support\Compare::items(),
                'navCategories' => \App\Models\Category::whereNull('parent_id')->where('is_active', true)
                    ->with(['children' => fn ($q) => $q->where('is_active', true)])
                    ->orderBy('sort_order')->get(),
                'footerBranches' => \App\Models\Branch::where('is_active', true)->orderBy('id')->get(),
                'cartCount' => app(\App\Services\Cart::class)->count(),
                'customerAlerts' => ($u = auth()->user()) && ! $u->isStaff()
                    ? [
                        'unread' => $u->unreadNotifications()->count(),
                        'latest' => $u->notifications()->latest()->limit(5)->get()->map(fn ($n) => \App\Support\CustomerNotificationView::present($n)),
                    ]
                    : ['unread' => 0, 'latest' => collect()],
            ]);
        });

        // تنبيهات الجرس في هيدر لوحة التحكم
        \Illuminate\Support\Facades\View::composer('admin.partials.header', function ($view) {
            if ($user = auth()->user()) {
                $view->with('alerts', (new \App\Services\AdminAlerts($user))->toArray());
            }
        });
    }
}
