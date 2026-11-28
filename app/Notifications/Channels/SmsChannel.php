<?php

namespace App\Notifications\Channels;

use App\Services\Sms\SmsSender;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * قناة SMS للإشعارات: الإشعار بيعرّف toSms($notifiable) ويرجّع نص الرسالة.
 * فشل الإرسال ما بيوقفش العملية (بيتسجّل في اللوج بس).
 */
class SmsChannel
{
    public function __construct(private readonly SmsSender $sender) {}

    public function send(object $notifiable, Notification $notification): void
    {
        $to = $notifiable->routeNotificationFor('sms', $notification);
        if (! $to || ! method_exists($notification, 'toSms')) {
            return;
        }

        try {
            $this->sender->send($to, $notification->toSms($notifiable));
        } catch (Throwable $e) {
            Log::warning('SMS failed: '.$e->getMessage());
        }
    }
}
