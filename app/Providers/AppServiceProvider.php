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
    }
}
