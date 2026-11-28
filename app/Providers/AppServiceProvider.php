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

        // تنبيهات الجرس في هيدر لوحة التحكم
        \Illuminate\Support\Facades\View::composer('admin.partials.header', function ($view) {
            if ($user = auth()->user()) {
                $view->with('alerts', (new \App\Services\AdminAlerts($user))->toArray());
            }
        });
    }
}
