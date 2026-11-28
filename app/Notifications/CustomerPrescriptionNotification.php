<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\Prescription;
use App\Models\Setting;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * إشعار العميل بنتيجة مراجعة الروشتة: اتوافق عليها / اترفضت (والسبب) / اتحولت لطلب.
 */
class CustomerPrescriptionNotification extends Notification
{
    public function __construct(
        public readonly Prescription $prescription,
        public readonly string $event,          // approved | rejected | converted
        public readonly ?Order $order = null,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if ($notifiable->email) {
            $channels[] = 'mail';
        }
        if ($notifiable->phone) {
            $channels[] = SmsChannel::class;
        }

        return $channels;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'prescription',
            'event' => $this->event,
            'code' => $this->prescription->code,
            'reason' => $this->event === 'rejected' ? $this->prescription->pharmacist_notes : null,
            'number' => $this->order?->number,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $p = $this->params();
        $mail = (new MailMessage)
            ->subject(__('notify.rx_'.$this->event.'_title', $p).' — '.$p['store'])
            ->greeting(__('notify.hello', ['name' => $notifiable->name]))
            ->line(__('notify.rx_'.$this->event.'_body', $p));

        if ($this->event === 'rejected' && $p['reason']) {
            $mail->line(__('notify.reason', ['reason' => $p['reason']]));
        }

        $url = $this->order
            ? route('store.account.order', $this->order)
            : ($this->event === 'rejected' ? route('store.prescriptions.upload') : route('store.account.prescriptions'));

        return $mail->action(__($this->event === 'rejected' ? 'notify.upload_again' : ($this->order ? 'notify.view_order' : 'notify.view_prescriptions')), $url)
            ->salutation(__('notify.thanks', $p));
    }

    public function toSms(object $notifiable): string
    {
        $p = $this->params();
        $text = $p['store'].': '.__('notify.rx_'.$this->event.'_body', $p);

        return $this->event === 'rejected' && $p['reason'] ? $text.' '.__('notify.reason', ['reason' => $p['reason']]) : $text;
    }

    private function params(): array
    {
        return [
            'code' => $this->prescription->code,
            'number' => $this->order?->number,
            'reason' => $this->prescription->pharmacist_notes,
            'store' => Setting::get('store_name_'.app()->getLocale()) ?: __('admin.brand'),
        ];
    }
}
