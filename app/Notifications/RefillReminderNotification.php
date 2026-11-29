<?php

namespace App\Notifications;

use App\Models\RefillReminder;
use App\Models\Setting;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/** تذكير بإن أدوية العميل الشهرية قربت تخلص (ممكن أكتر من دوا في رسالة واحدة) */
class RefillReminderNotification extends Notification
{
    /** @param  Collection<int, RefillReminder>  $reminders */
    public function __construct(public readonly Collection $reminders) {}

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

    private function names(): string
    {
        $en = app()->getLocale() === 'en';

        return $this->reminders->map(fn ($r) => $en ? $r->product->name_en : $r->product->name_ar)->implode('، ');
    }

    private function link(): string
    {
        return route('store.account.refills.reorder', ['ids' => $this->reminders->pluck('id')->implode(',')]);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'refill', 'event' => 'due',
            'ids' => $this->reminders->pluck('id')->all(),
            'names_ar' => $this->reminders->map(fn ($r) => $r->product->name_ar)->implode('، '),
            'names_en' => $this->reminders->map(fn ($r) => $r->product->name_en)->implode(', '),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $store = Setting::get('store_name_'.app()->getLocale()) ?: __('admin.brand');

        return (new MailMessage)
            ->subject(__('refill.notify_title').' — '.$store)
            ->greeting(__('notify.hello', ['name' => $notifiable->name]))
            ->line(__('refill.notify_body', ['names' => $this->names()]))
            ->action(__('refill.order_now'), $this->link())
            ->line(__('refill.notify_manage'))
            ->salutation(__('notify.thanks', ['store' => $store]));
    }

    public function toSms(object $notifiable): string
    {
        $store = Setting::get('store_name_'.app()->getLocale()) ?: __('admin.brand');

        return $store.': '.__('refill.notify_body', ['names' => $this->names()]).' '.$this->link();
    }
}
