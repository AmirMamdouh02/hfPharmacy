<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/**
 * للتطوير: الرسائل بتتكتب في storage/logs/sms.log بدل ما تتبعت فعلاً.
 */
class LogSmsSender implements SmsSender
{
    /** @var array<int, array{to: string, message: string}> آخر الرسائل (بتفيد في الاختبارات) */
    public static array $sent = [];

    public function send(string $to, string $message): void
    {
        $to = static::normalize($to);
        static::$sent[] = ['to' => $to, 'message' => $message];
        Log::channel('sms')->info("SMS to {$to}: {$message}");
    }

    public static function normalize(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        return match (true) {
            str_starts_with($digits, '20') => '+'.$digits,
            str_starts_with($digits, '0') => '+2'.$digits,
            default => '+'.$digits,
        };
    }
}
