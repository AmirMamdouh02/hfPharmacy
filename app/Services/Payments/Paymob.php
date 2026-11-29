<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * التعامل مع Paymob (Intention API + Unified Checkout).
 * المرجع: https://developers.paymob.com/paymob-docs (create intention, HMAC, refund)
 *
 * - المبالغ بالقروش.
 * - التوقيع (HMAC-SHA512 بالـ HMAC secret) على 20 حقل بترتيب ثابت، القيم ورا بعض من غير فواصل.
 * - المفاتيح كلها من .env (config/services.php)، ومفيش أي مفتاح في الكود.
 */
class Paymob
{
    /** ترتيب حقول التوقيع زي ما في الدوكيومنتيشن (callback الـ POST) */
    private const HMAC_FIELDS = [
        'amount_cents', 'created_at', 'currency', 'error_occured', 'has_parent_transaction', 'id',
        'integration_id', 'is_3d_secure', 'is_auth', 'is_capture', 'is_refunded', 'is_standalone_payment',
        'is_voided', 'order.id', 'owner', 'pending', 'source_data.pan', 'source_data.sub_type',
        'source_data.type', 'success',
    ];

    public static function configured(): bool
    {
        $c = config('services.paymob');

        return filled($c['secret_key'] ?? null) && filled($c['public_key'] ?? null) && filled($c['hmac_secret'] ?? null)
            && (filled($c['card_integration_id'] ?? null) || filled($c['wallet_integration_id'] ?? null));
    }

    /** أرقام الـ integrations (بطاقات / محافظ) كأرقام صحيحة */
    public static function integrationIds(): array
    {
        return array_values(array_map('intval', array_filter([
            config('services.paymob.card_integration_id'),
            config('services.paymob.wallet_integration_id'),
        ])));
    }

    /**
     * بيعمل intention لمحاولة الدفع ويرجّع لينك صفحة الدفع.
     * بيحفظ intention_id ورقم الطلب عند Paymob في الـ Payment.
     */
    public function createIntention(Payment $payment, string $notificationUrl, string $redirectionUrl): string
    {
        $order = $payment->order;
        [$first, $last] = $this->splitName($order->customer_name);
        $cents = $payment->amountCents();

        $response = Http::baseUrl(config('services.paymob.base_url'))
            ->withHeaders(['Authorization' => 'Token '.config('services.paymob.secret_key')])
            ->acceptJson()->asJson()->timeout(20)
            ->post('/v1/intention/', [
                'amount' => $cents,
                'currency' => $payment->currency,
                'payment_methods' => self::integrationIds(),
                // بند واحد بإجمالي الطلب (الخصم والتوصيل جواه) علشان مجموع البنود يساوي المبلغ
                'items' => [[
                    'name' => Str::limit(__('orders.order').' '.$order->number, 45, ''),
                    'amount' => $cents,
                    'quantity' => 1,
                ]],
                'billing_data' => [
                    'first_name' => $first,
                    'last_name' => $last,
                    'email' => $order->user?->email ?: config('mail.from.address'),
                    'phone_number' => $this->internationalPhone($order->customer_phone),
                    'apartment' => 'NA', 'floor' => 'NA', 'street' => 'NA', 'building' => 'NA',
                    'city' => 'NA', 'state' => 'NA', 'country' => 'EG',
                ],
                'special_reference' => $payment->reference,
                'expiration' => 3600,
                'notification_url' => $notificationUrl,
                'redirection_url' => $redirectionUrl,
            ]);

        if (! $response->successful() || ! $response->json('client_secret')) {
            throw new RuntimeException('Paymob intention failed: HTTP '.$response->status().' '.Str::limit($response->body(), 300));
        }

        $payment->update([
            'intention_id' => $response->json('id'),
            'provider_order_id' => (string) $response->json('intention_order_id'),
        ]);

        return rtrim(config('services.paymob.checkout_url'), '/').'/?'.http_build_query([
            'publicKey' => config('services.paymob.public_key'),
            'clientSecret' => $response->json('client_secret'),
        ]);
    }

    /** استرداد مبلغ (كله أو جزء) لعملية ناجحة. بيرجّع رد Paymob أو بيرمي Exception برسالة الخطأ. */
    public function refund(Payment $payment, ?int $amountCents = null): array
    {
        $response = Http::baseUrl(config('services.paymob.base_url'))
            ->withHeaders(['Authorization' => 'Token '.config('services.paymob.secret_key')])
            ->acceptJson()->asJson()->timeout(20)
            ->post('/api/acceptance/void_refund/refund', [
                'transaction_id' => (int) $payment->transaction_id,
                'amount_cents' => $amountCents ?? $payment->amountCents(),
            ]);

        if (! $response->successful() || $response->json('success') === false) {
            $reason = $response->json('message') ?? $response->json('detail') ?? $response->json('data.message') ?? ('HTTP '.$response->status());
            throw new RuntimeException(is_string($reason) ? $reason : json_encode($reason));
        }

        return $response->json() ?? [];
    }

    // ===================== التوقيع =====================

    /** توقيع الـ callback اللي جاي من سيرفر Paymob (JSON: obj) */
    public function signProcessed(array $obj): string
    {
        return $this->sign(fn (string $field) => data_get($obj, $field));
    }

    /** توقيع رجوع العميل من صفحة الدفع (query string). order.id بييجي باسم order (أو order_id). */
    public function signResponse(array $query): string
    {
        return $this->sign(function (string $field) use ($query) {
            if ($field === 'order.id') {
                return $query['order'] ?? $query['order_id'] ?? null;
            }

            return $query[$field] ?? null;
        });
    }

    public function validSignature(?string $given, string $expected): bool
    {
        return is_string($given) && $given !== '' && hash_equals($expected, strtolower($given));
    }

    /** النص اللي بيتوقّع (القيم ورا بعض بالترتيب) — public علشان نختبره على مثال الدوكيومنتيشن */
    public function processedText(array $obj): string
    {
        return $this->text(fn (string $field) => data_get($obj, $field));
    }

    private function sign(callable $value): string
    {
        return hash_hmac('sha512', $this->text($value), (string) config('services.paymob.hmac_secret'));
    }

    private function text(callable $value): string
    {
        $text = '';
        foreach (self::HMAC_FIELDS as $field) {
            $v = $value($field);
            $text .= is_bool($v) ? ($v ? 'true' : 'false') : (string) ($v ?? '');
        }

        return $text;
    }

    // ===================== مساعدات =====================

    private function splitName(string $name): array
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $first = Str::limit($parts[0] ?? 'Customer', 45, '');
        $last = Str::limit(trim(implode(' ', array_slice($parts, 1))) ?: $first, 45, '');

        return [$first, $last];
    }

    private function internationalPhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        return str_starts_with($digits, '0') ? '+2'.$digits : '+'.ltrim($digits, '+');
    }
}
