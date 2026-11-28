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
        //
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
                ],
                'navCategories' => \App\Models\Category::whereNull('parent_id')->where('is_active', true)
                    ->with(['children' => fn ($q) => $q->where('is_active', true)])
                    ->orderBy('sort_order')->get(),
                'footerBranches' => \App\Models\Branch::where('is_active', true)->orderBy('id')->get(),
                'cartCount' => app(\App\Services\Cart::class)->count(),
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
