<?php

namespace App\Notifications;

use App\Models\Setting;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(#[\SensitiveParameter] public readonly string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $store = Setting::get('store_name_'.app()->getLocale()) ?: __('admin.brand');
        $minutes = config('auth.passwords.users.expire', 60);

        return (new MailMessage)
            ->subject(__('notify.reset_title').' — '.$store)
            ->greeting(__('notify.hello', ['name' => $notifiable->name]))
            ->line(__('notify.reset_body'))
            ->action(__('notify.reset_btn'), route('store.password.reset', ['token' => $this->token, 'email' => $notifiable->email]))
            ->line(__('notify.reset_expire', ['minutes' => $minutes]))
            ->line(__('notify.reset_ignore'))
            ->salutation(__('notify.thanks', ['store' => $store]));
    }
}
