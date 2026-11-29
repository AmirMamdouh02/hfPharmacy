<?php

namespace App\Notifications;

use App\Models\Consultation;
use App\Models\Setting;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** العميل بيتبلغ إن الصيدلي رد على استشارته (نص الرد نفسه في الموقع بس، مش في الـ SMS) */
class CustomerConsultationNotification extends Notification
{
    public function __construct(public readonly Consultation $consultation) {}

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
        return ['kind' => 'consultation', 'event' => 'answered', 'id' => $this->consultation->id, 'code' => $this->consultation->code];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $p = $this->params();

        // الرد فيه معلومات صحية، فبنبعت لينك للحساب بدل ما نحط الرد في الإيميل
        return (new MailMessage)
            ->subject(__('notify.consult_answered_title', $p).' — '.$p['store'])
            ->greeting(__('notify.hello', ['name' => $notifiable->name]))
            ->line(__('notify.consult_answered_body', $p))
            ->action(__('notify.view_consultation'), route('store.account.consultations.show', $this->consultation))
            ->salutation(__('notify.thanks', $p));
    }

    public function toSms(object $notifiable): string
    {
        $p = $this->params();

        return $p['store'].': '.__('notify.consult_answered_body', $p);
    }

    private function params(): array
    {
        return [
            'code' => $this->consultation->code,
            'store' => Setting::get('store_name_'.app()->getLocale()) ?: __('admin.brand'),
        ];
    }
}
