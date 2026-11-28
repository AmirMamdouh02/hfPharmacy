<?php

namespace App\Services\Sms;

/**
 * أي مزوّد رسائل (SMS / واتساب) بيطبق الـ interface ده.
 * المزوّد بيتحدد من .env: SMS_DRIVER=log (للتطوير) أو اسم المزوّد لما يتضاف.
 */
interface SmsSender
{
    /** @param string $to رقم دولي بصيغة +201xxxxxxxxx */
    public function send(string $to, string $message): void;

    /** 01012345678 -> +201012345678 */
    public static function normalize(string $phone): string;
}
