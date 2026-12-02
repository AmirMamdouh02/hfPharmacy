<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],


    // مزوّد الرسائل: log (للتطوير) — لما نربط مزوّد حقيقي بنضيف اسمه هنا
    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
    ],

    // الدفع الأونلاين (Paymob). القيم بتتحط في .env من لوحة Paymob، ومفيش أي مفتاح بيتكتب في الكود.
    // نشرات الأدوية (مجاني؛ المفتاح اختياري بيزوّد الحد اليومي)
    'openfda' => [
        'key' => env('OPENFDA_API_KEY'),
    ],

    // دليل الأدوية المصري (مجاني، من غير مفتاح)
    'eg_drugs' => [
        'url' => env('EG_DRUGS_API_URL', 'https://eg-drugs-api.mahmoudfalous.workers.dev'),
        'csv_url' => env('EG_DRUGS_CSV_URL', 'https://raw.githubusercontent.com/mahmoudfalous/eg-drugs/main/data/eg_drugs.csv'),
    ],

    'paymob' => [
        'base_url' => env('PAYMOB_BASE_URL', 'https://accept.paymob.com'),
        'checkout_url' => env('PAYMOB_CHECKOUT_URL', 'https://eg.checkout.paymob.com'),
        'secret_key' => env('PAYMOB_SECRET_KEY'),
        'public_key' => env('PAYMOB_PUBLIC_KEY'),
        'hmac_secret' => env('PAYMOB_HMAC_SECRET'),
        // أرقام الـ integrations من لوحة Paymob (بطاقات / محافظ). ممكن واحد بس منهم.
        'card_integration_id' => env('PAYMOB_CARD_INTEGRATION_ID'),
        'wallet_integration_id' => env('PAYMOB_WALLET_INTEGRATION_ID'),
        // الطلب اللي ما اتدفعش أونلاين بيتلغي بعد كام دقيقة
        'unpaid_timeout_minutes' => (int) env('PAYMOB_UNPAID_TIMEOUT', 120),
    ],

];
