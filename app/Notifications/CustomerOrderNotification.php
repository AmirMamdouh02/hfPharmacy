<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\Setting;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * إشعار العميل بحالة طلبه: اتبعت، اتأكد، بيتجهز، في الطريق، وصل، اتلغى، مرتجع.
 * القنوات: داخل الموقع دايمًا + إيميل لو عنده + SMS للمراحل المهمة.
 */
class CustomerOrderNotification extends Notification
{
    /** المراحل اللي بيتبعت فيها SMS (علشان ما نزعجش العميل في كل خطوة) */
    public const SMS_EVENTS = ['placed', 'confirmed', 'shipped', 'delivered', 'cancelled'];

    public function __construct(public readonly Order $order, public readonly string $event) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if ($notifiable->email) {
            $channels[] = 'mail';
        }
        if ($notifiable->phone && in_array($this->event, self::SMS_EVENTS, true)) {
            $channels[] = SmsChannel::class;
        }

        return $channels;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'order',
            'event' => $this->event,
            'number' => $this->order->number,
            'total' => (float) $this->order->total,
            'delivery_type' => $this->order->delivery_type,
            'branch' => $this->order->branch_id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $params = $this->params();
        $url = route('store.account.order', $this->order);

        $mail = (new MailMessage)
            ->subject(__('notify.order_'.$this->event.'_title', $params).' — '.$params['store'])
            ->greeting(__('notify.hello', ['name' => $notifiable->name]))
            ->line(__('notify.order_'.$this->event.'_body', $params));

        if ($this->event === 'placed') {
            $mail->line(__('notify.mail_total', ['total' => number_format((float) $this->order->total, 2)]));
        }

        return $mail->action(__('notify.view_order'), $url)->salutation(__('notify.thanks', $params));
    }

    public function toSms(object $notifiable): string
    {
        return $this->params()['store'].': '.__('notify.order_'.$this->event.'_body', $this->params());
    }

    private function params(): array
    {
        $locale = app()->getLocale();

        return [
            'number' => $this->order->number,
            'branch' => $this->order->branch?->tr('name', $locale),
            'store' => Setting::get('store_name_'.$locale) ?: __('admin.brand'),
        ];
    }
}
