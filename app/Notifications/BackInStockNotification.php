<?php

namespace App\Notifications;

use App\Models\Product;
use App\Models\Setting;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification;

/** المنتج اللي العميل طلب يتبلّغ بيه رجع متوفر */
class BackInStockNotification extends Notification
{
    public function __construct(public readonly Product $product, public readonly string $phoneLocale = 'ar') {}

    public function via(object $notifiable): array
    {
        // الزائر (رقم بس) بياخد SMS، وصاحب الحساب كمان بيلاقيها في جرس الموقع
        return $notifiable instanceof AnonymousNotifiable ? [SmsChannel::class] : ['database', SmsChannel::class];
    }

    public function toArray(object $notifiable): array
    {
        return ['kind' => 'stock', 'event' => 'back', 'product_id' => $this->product->id, 'slug' => $this->product->slug,
            'name_ar' => $this->product->name_ar, 'name_en' => $this->product->name_en];
    }

    public function toSms(object $notifiable): string
    {
        $locale = $notifiable instanceof AnonymousNotifiable ? $this->phoneLocale : null;

        return __('store.notify_sms', [
            'store' => Setting::get('store_name_'.($locale ?? app()->getLocale())) ?: __('admin.brand', [], $locale),
            'name' => $locale === 'en' ? $this->product->name_en : $this->product->name_ar,
            'url' => route('store.product', $this->product->slug),
        ], $locale);
    }
}
