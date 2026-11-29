<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\Payments\PaymentService;
use App\Services\Payments\Paymob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * الحاجات اللي Paymob بيكلمنا عليها:
 * - webhook: سيرفر Paymob بيبعت نتيجة العملية (المصدر الأساسي للحقيقة).
 * - return: المتصفح بيرجع من صفحة الدفع. لو التوقيع سليم بنطبّق النتيجة برضه
 *   (مفيد لما الـ webhook ما يقدرش يوصل، زي وإحنا شغالين على localhost)، وبعدين نودّي العميل على طلبه.
 * أي طلب توقيعه مش مظبوط بيترفض.
 */
class PaymobController extends Controller
{
    public function __construct(private readonly Paymob $paymob, private readonly PaymentService $payments) {}

    public function webhook(Request $request): JsonResponse
    {
        $obj = $request->json('obj');
        if ($request->json('type') !== 'TRANSACTION' || ! is_array($obj)) {
            return response()->json(['ok' => true]); // أنواع تانية (زي حفظ كارت) مش بنستخدمها
        }

        if (! $this->paymob->validSignature($request->query('hmac'), $this->paymob->signProcessed($obj))) {
            Log::warning('Paymob webhook with bad signature', ['ip' => $request->ip()]);

            return response()->json(['ok' => false], 403);
        }

        $payment = $this->findPayment(data_get($obj, 'order.merchant_order_id'), data_get($obj, 'order.id'));
        if (! $payment) {
            Log::warning('Paymob webhook for unknown payment', ['order' => data_get($obj, 'order.id')]);

            return response()->json(['ok' => true]); // مش بتاعنا، ما نخليهوش يعيد
        }

        $this->payments->applyTransaction($payment, $obj);

        return response()->json(['ok' => true]);
    }

    public function return(Request $request): RedirectResponse
    {
        // PHP بيحوّل النقط في أسماء الـ query لـ "_" (source_data.pan)، فبنقرا الـ query الخام بنفسنا
        $query = $this->rawQuery((string) $request->server('QUERY_STRING'));

        if (! $this->paymob->validSignature($query['hmac'] ?? null, $this->paymob->signResponse($query))) {
            return redirect()->route('store.account')->with('error', __('payments.failed'));
        }

        $payment = $this->findPayment($query['merchant_order_id'] ?? null, $query['order'] ?? $query['order_id'] ?? null);
        if (! $payment) {
            return redirect()->route('store.account')->with('error', __('payments.failed'));
        }

        $payment = $this->payments->applyTransaction($payment, $this->nest($query));

        $message = match ($payment->status) {
            'paid' => ['success', __('payments.success')],
            'pending' => ['success', __('payments.pending_check')],
            default => ['error', __('payments.failed')],
        };

        return redirect()->route('store.account.order', $payment->order)->with(...$message);
    }

    private function findPayment(?string $reference, $providerOrderId): ?Payment
    {
        if ($reference) {
            if ($p = Payment::where('reference', $reference)->first()) {
                return $p;
            }
        }

        return $providerOrderId ? Payment::where('provider_order_id', (string) $providerOrderId)->latest('id')->first() : null;
    }

    /** "a=1&source_data.pan=2" → ['a' => '1', 'source_data.pan' => '2'] من غير ما النقط تتغير */
    private function rawQuery(string $qs): array
    {
        $out = [];
        foreach (explode('&', $qs) as $pair) {
            if ($pair === '') {
                continue;
            }
            [$k, $v] = array_pad(explode('=', $pair, 2), 2, '');
            $out[urldecode($k)] = urldecode($v);
        }

        return $out;
    }

    /** "source_data.pan" → ['source_data' => ['pan' => ...]] علشان نفس الكود يقرا الحالتين */
    private function nest(array $flat): array
    {
        $out = [];
        foreach ($flat as $k => $v) {
            data_set($out, $k, $v);
        }

        return $out;
    }
}
