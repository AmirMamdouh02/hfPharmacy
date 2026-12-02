<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// الطلبات الأونلاين اللي ما اتدفعتش في الوقت المحدد بتتلغي (محتاج "php artisan schedule:work" أو cron على السيرفر)
Schedule::command('orders:cancel-unpaid')->everyTenMinutes()->withoutOverlapping();
// "بلّغني لما يتوفر"
Schedule::command('stock-alerts:send')->everyTenMinutes()->withoutOverlapping();
// تذكير الأدوية الشهرية (الساعة 10 الصبح بتوقيت القاهرة)
Schedule::command('refills:remind')->dailyAt('10:00')->timezone('Africa/Cairo')->withoutOverlapping();
// العروض اللي ميعاد انتهائها عدّى: السعر بيرجع الأصلي
Schedule::command('offers:expire')->everyMinute()->withoutOverlapping();
// دليل الأدوية المصري: تحديث الأسعار الرسمية + الأصناف الجديدة (الساعة 4 الفجر)
Schedule::command('drugs:import-eg')->dailyAt('04:00')->timezone('Africa/Cairo')->withoutOverlapping();
