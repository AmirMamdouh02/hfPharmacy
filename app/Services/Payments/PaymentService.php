<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * منطق الدفع الأونلاين على مستوى الطلب:
 * - بدء محاولة دفع (Payment جديد + intention عند Paymob).
 * - تطبيق نتيجة العملية (من الـ webhook أو من رجوع العميل) — بأمان لو اتكررت.
 * - الاسترداد.
 */
class PaymentService
{
    public function __construct(private readonly Paymob $paymob) {}

    /** محاولة دفع جديدة للطلب. بيرجّع لينك صفحة Paymob. */
    public function start(Order $order): string
    {
        if (! $order->awaitingOnlinePayment() || ! Paymob::configured()) {
            throw new RuntimeException('Order is not awaiting online payment.');
        }

        // المحاولات القديمة اللي لسه pending بتتقفل (العميل بدأ واحدة جديدة)
        $order->payments()->where('status', 'pending')->update(['status' => 'failed', 'failure_reason' => 'superseded']);

        $payment = $order->payments()->create([
            'provider' => 'paymob',
            'reference' => $order->number.'-'.Str::upper(Str::random(6)),
            'amount' => $order->total,
            'currency' => 'EGP',
            'status' => 'pending',
        ]);

        try {
            return $this->paymob->createIntention(
                $payment,
                route('payments.paymob.webhook'),
                route('store.payments.paymob.return'),
            );
        } catch (RuntimeException $e) {
            $payment->update(['status' => 'failed', 'failure_reason' => 'intention_error']);
            Log::warning('Paymob intention failed', ['order' => $order->number, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * يطبّق نتيجة عملية Paymob على الـ Payment والطلب. آمن لو نفس النتيجة وصلت أكتر من مرة.
     * $tx: بيانات العملية بعد التحقق من التوقيع (success, pending, amount_cents, id, source_data ...).
     */
    public function applyTransaction(Payment $payment, array $tx): Payment
    {
        return DB::transaction(function () use ($payment, $tx) {
            /** @var Payment $payment */
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            /** @var Order $order */
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();

            $bool = fn ($v) => $v === true || $v === 'true' || $v === 1 || $v === '1';
            $success = $bool($tx['success'] ?? false);
            $pending = $bool($tx['pending'] ?? false);
            $refunded = $bool($tx['is_refunded'] ?? false);
            $voided = $bool($tx['is_voided'] ?? false);

            $detail = trim(implode(' ', array_filter([
                data_get($tx, 'source_data.type'),
                data_get($tx, 'source_data.sub_type'),
                ($pan = data_get($tx, 'source_data.pan')) ? '••'.substr((string) $pan, -4) : null,
            ])));

            $common = [
                'transaction_id' => (string) ($tx['id'] ?? $payment->transaction_id),
                'method_detail' => $detail ?: $payment->method_detail,
                // نحفظ الحقول المفيدة بس (من غير بيانات العميل)
                'payload' => array_intersect_key($tx, array_flip(['id', 'success', 'pending', 'amount_cents', 'currency', 'is_refunded', 'is_voided', 'is_live', 'created_at', 'integration_id'])),
            ];

            // استرداد/إلغاء لعملية كانت ناجحة
            if (($refunded || $voided) && $payment->status === 'paid') {
                $payment->update($common + ['status' => 'refunded', 'refunded_at' => now()]);
                $order->update(['payment_status' => 'refunded']);

                return $payment;
            }

            if ($payment->status === 'paid' || $payment->status === 'refunded') {
                return $payment; // اتطبّق قبل كده
            }

            if ($pending) {
                $payment->update($common);

                return $payment;
            }

            if (! $success) {
                $payment->update($common + [
                    'status' => 'failed',
                    'failure_reason' => Str::limit((string) (data_get($tx, 'data.message') ?: 'declined'), 190),
                ]);

                return $payment;
            }

            // نجاح: لازم المبلغ يطابق اللي طلبناه
            if ((int) ($tx['amount_cents'] ?? -1) !== $payment->amountCents()) {
                Log::error('Paymob amount mismatch', ['payment' => $payment->reference, 'got' => $tx['amount_cents'] ?? null]);
                $payment->update($common + ['status' => 'failed', 'failure_reason' => 'amount_mismatch']);

                return $payment;
            }

            $payment->update($common + ['status' => 'paid', 'paid_at' => now(), 'failure_reason' => null]);

            // لو الطلب اتلغى في الوقت ده (مثلًا انتهت المهلة) يبقى الفلوس لازم ترجع
            $order->update([
                'payment_status' => $order->status === 'cancelled' ? 'refund_pending' : 'paid',
                'payment_method' => 'online',
            ]);

            return $payment;
        });
    }

    /** الأدمن بيرجّع الفلوس لعميل طلبه اتلغى بعد ما دفع أونلاين */
    public function refund(Order $order): Payment
    {
        $payment = $order->payments()->where('status', 'paid')->latest('id')->first();
        if (! $payment || ! $payment->transaction_id) {
            throw new RuntimeException('No paid online payment for this order.');
        }

        $this->paymob->refund($payment);

        // Paymob بيبعت callback بعد الاسترداد كمان؛ هنا بنعلّمه فورًا علشان الأدمن يشوف النتيجة
        $payment->update(['status' => 'refunded', 'refunded_at' => now()]);
        $order->update(['payment_status' => 'refunded']);

        return $payment;
    }

    /** العميل غيّر رأيه وهيدفع كاش */
    public function switchToCash(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order->payments()->where('status', 'pending')->update(['status' => 'failed', 'failure_reason' => 'switched_to_cash']);
            $order->update(['payment_method' => 'cash']);
        });
    }
}
