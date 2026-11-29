<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Stock;
use App\Models\User;
use App\Services\OrderStatusService;
use App\Services\Payments\Paymob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OnlinePaymentTest extends TestCase
{
    use RefreshDatabase;

    private const HMAC = 'test-hmac-secret';

    private Branch $branch;
    private Product $panadol;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        // مفاتيح وهمية للاختبار بس (مفيش اتصال حقيقي بـ Paymob: كل الطلبات Http::fake)
        config([
            'services.paymob.secret_key' => 'sk_test_fake',
            'services.paymob.public_key' => 'egy_pk_test_fake',
            'services.paymob.hmac_secret' => self::HMAC,
            'services.paymob.card_integration_id' => '111',
            'services.paymob.wallet_integration_id' => '222',
        ]);
        Setting::set('payment_online', '1');
        Setting::set('min_order_total', 0);

        $this->branch = Branch::create([
            'name_ar' => 'فرع مدينة نصر', 'name_en' => 'Nasr', 'slug' => 'nasr', 'delivery_fee' => 25,
            'city_ar' => 'القاهرة', 'city_en' => 'Cairo', 'address_ar' => 'x', 'address_en' => 'x',
        ]);
        $cat = Category::create(['name_ar' => 'أدوية', 'name_en' => 'Meds', 'slug' => 'meds']);
        $this->panadol = Product::create(['category_id' => $cat->id, 'name_ar' => 'بنادول', 'name_en' => 'Panadol', 'slug' => 'panadol', 'sku' => 'P1', 'price' => 50]);
        Stock::create(['branch_id' => $this->branch->id, 'product_id' => $this->panadol->id, 'quantity' => 10]);

        $this->customer = User::factory()->create(['name' => 'كريم محمود', 'phone' => '01012345678', 'email' => 'karim@test.com']);
        Address::create(['user_id' => $this->customer->id, 'recipient_name' => 'كريم', 'phone' => '01012345678', 'city' => 'القاهرة', 'area' => 'نصر', 'street' => '9', 'is_default' => true]);
    }

    private function fakeIntention(string $orderId = '9001'): void
    {
        Http::fake([
            'accept.paymob.com/v1/intention/' => Http::response([
                'id' => 'pi_test_abc', 'client_secret' => 'egy_csk_test_xyz', 'intention_order_id' => (int) $orderId, 'status' => 'intended',
            ], 201),
        ]);
    }

    /** يحط منتج في السلة ويعمل طلب أونلاين ويرجّع [الطلب، الـ response] */
    private function placeOnlineOrder(): array
    {
        $this->actingAs($this->customer)->postJson('/cart', ['product_id' => $this->panadol->id, 'quantity' => 2])->assertOk();
        $response = $this->actingAs($this->customer)->post(route('store.checkout.place'), [
            'branch_id' => $this->branch->id, 'delivery_type' => 'delivery',
            'address_id' => $this->customer->addresses()->first()->id,
            'payment_method' => 'online', 'agree' => '1',
        ]);

        return [Order::latest('id')->first(), $response];
    }

    /** callback زي اللي Paymob بيبعته (obj) */
    private function transaction(Payment $payment, array $over = []): array
    {
        return array_replace_recursive([
            'id' => 555001, 'pending' => false, 'amount_cents' => $payment->amountCents(), 'success' => true,
            'is_auth' => false, 'is_capture' => false, 'is_standalone_payment' => true, 'is_voided' => false,
            'is_refunded' => false, 'is_3d_secure' => true, 'integration_id' => 111, 'has_parent_transaction' => false,
            'created_at' => '2026-11-29T10:00:00.123456', 'currency' => 'EGP', 'error_occured' => false, 'owner' => 302852,
            'order' => ['id' => (int) $payment->provider_order_id, 'merchant_order_id' => $payment->reference],
            'source_data' => ['pan' => '2346', 'type' => 'card', 'sub_type' => 'MasterCard'],
            'data' => ['message' => 'Approved'],
        ], $over);
    }

    private function webhook(array $obj, ?string $hmac = null)
    {
        $hmac ??= app(Paymob::class)->signProcessed($obj);

        return $this->postJson(route('payments.paymob.webhook').'?hmac='.$hmac, ['type' => 'TRANSACTION', 'obj' => $obj]);
    }

    // ===================== Signature =====================

    public function test_signature_text_matches_paymob_documented_example(): void
    {
        // المثال من https://developers.paymob.com (HMAC transaction callback)
        $obj = [
            'amount_cents' => 100000, 'created_at' => '2024-06-13T11:33:44.592345', 'currency' => 'EGP',
            'error_occured' => false, 'has_parent_transaction' => false, 'id' => 192036465, 'integration_id' => 4097558,
            'is_3d_secure' => true, 'is_auth' => false, 'is_capture' => false, 'is_refunded' => false,
            'is_standalone_payment' => true, 'is_voided' => false, 'order' => ['id' => 217503754], 'owner' => 302852,
            'pending' => false, 'source_data' => ['pan' => '2346', 'sub_type' => 'MasterCard', 'type' => 'card'], 'success' => true,
        ];

        $this->assertSame(
            '1000002024-06-13T11:33:44.592345EGPfalsefalse1920364654097558truefalsefalsefalsetruefalse217503754302852false2346MasterCardcardtrue',
            app(Paymob::class)->processedText($obj),
        );
        $this->assertSame(hash_hmac('sha512', app(Paymob::class)->processedText($obj), self::HMAC), app(Paymob::class)->signProcessed($obj));
    }

    // ===================== Checkout → Paymob =====================

    public function test_online_checkout_creates_intention_and_redirects_to_paymob(): void
    {
        $this->fakeIntention();
        [$order, $response] = $this->placeOnlineOrder();

        $response->assertRedirect('https://eg.checkout.paymob.com/?publicKey=egy_pk_test_fake&clientSecret=egy_csk_test_xyz');
        $this->assertSame('online', $order->payment_method);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertTrue($order->awaitingOnlinePayment());

        $payment = $order->payments()->first();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('9001', $payment->provider_order_id);
        $this->assertSame('pi_test_abc', $payment->intention_id);

        Http::assertSent(function (HttpRequest $r) use ($order, $payment) {
            return $r->url() === 'https://accept.paymob.com/v1/intention/'
                && $r->hasHeader('Authorization', 'Token sk_test_fake')
                && $r['amount'] === (int) round((float) $order->total * 100)
                && $r['currency'] === 'EGP'
                && $r['payment_methods'] === [111, 222]
                && $r['items'][0]['amount'] === $r['amount']
                && $r['special_reference'] === $payment->reference
                && $r['billing_data']['phone_number'] === '+201012345678'
                && $r['billing_data']['first_name'] === 'كريم'
                && $r['notification_url'] === route('payments.paymob.webhook')
                && $r['redirection_url'] === route('store.payments.paymob.return');
        });
    }

    public function test_paymob_error_keeps_order_and_lets_customer_retry(): void
    {
        // أول مرة Paymob بيرد بخطأ، والمرة التانية بينجح
        Http::fake(['accept.paymob.com/v1/intention/' => Http::sequence()
            ->push(['detail' => 'Integration not found'], 404)
            ->push(['id' => 'pi_test_abc', 'client_secret' => 'egy_csk_test_xyz', 'intention_order_id' => 9002], 201)]);
        [$order, $response] = $this->placeOnlineOrder();

        $response->assertRedirect(route('store.account.order', ['order' => $order, 'placed' => 1]));
        $response->assertSessionHas('error', __('payments.unavailable'));
        $this->assertSame('failed', $order->payments()->first()->status);

        // صفحة الطلب فيها زرار الدفع
        $this->actingAs($this->customer)->get(route('store.account.order', $order))
            ->assertOk()->assertSee(__('payments.awaiting_title'))->assertSee(__('payments.pay_again'));

        // يحاول تاني بعد ما Paymob يرجع يشتغل
        $this->actingAs($this->customer)->post(route('store.payments.start', $order))
            ->assertRedirect('https://eg.checkout.paymob.com/?publicKey=egy_pk_test_fake&clientSecret=egy_csk_test_xyz');
        $this->assertSame(2, $order->payments()->count());
    }

    public function test_online_option_hidden_without_keys(): void
    {
        config(['services.paymob.secret_key' => null]);
        $this->actingAs($this->customer)->postJson('/cart', ['product_id' => $this->panadol->id, 'quantity' => 1]);

        $this->actingAs($this->customer)->get(route('store.checkout'))->assertOk()->assertDontSee('value="online"', false);
    }

    // ===================== Webhook =====================

    public function test_valid_webhook_marks_payment_and_order_paid_once(): void
    {
        $this->fakeIntention();
        [$order] = $this->placeOnlineOrder();
        $payment = $order->payments()->first();

        $this->webhook($this->transaction($payment))->assertOk();
        $this->webhook($this->transaction($payment))->assertOk(); // تكرار: مفيش تأثير

        $payment->refresh();
        $this->assertSame('paid', $payment->status);
        $this->assertSame('555001', $payment->transaction_id);
        $this->assertSame('card MasterCard ••2346', $payment->method_detail);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertFalse($order->fresh()->awaitingOnlinePayment());
    }

    public function test_webhook_with_bad_signature_is_rejected(): void
    {
        $this->fakeIntention();
        [$order] = $this->placeOnlineOrder();
        $payment = $order->payments()->first();

        $this->webhook($this->transaction($payment), str_repeat('a', 128))->assertForbidden();
        // حد غيّر المبلغ بعد التوقيع
        $obj = $this->transaction($payment);
        $sig = app(Paymob::class)->signProcessed($obj);
        $obj['amount_cents'] = 1;
        $this->webhook($obj, $sig)->assertForbidden();

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_failed_transaction_and_amount_mismatch_do_not_mark_paid(): void
    {
        $this->fakeIntention();
        [$order] = $this->placeOnlineOrder();
        $payment = $order->payments()->first();

        $this->webhook($this->transaction($payment, ['success' => false, 'data' => ['message' => 'Insufficient funds']]))->assertOk();
        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame('Insufficient funds', $payment->fresh()->failure_reason);

        $payment->update(['status' => 'pending']);
        $this->webhook($this->transaction($payment, ['amount_cents' => 100]))->assertOk();
        $this->assertSame('amount_mismatch', $payment->fresh()->failure_reason);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    // ===================== Browser return =====================

    public function test_return_with_valid_signature_shows_success(): void
    {
        $this->fakeIntention();
        [$order] = $this->placeOnlineOrder();
        $payment = $order->payments()->first();

        // نفس شكل الـ query اللي Paymob بيرجّعه (أسماء فيها نقط)
        $tx = $this->transaction($payment);
        $query = [
            'id' => $tx['id'], 'pending' => 'false', 'amount_cents' => $tx['amount_cents'], 'success' => 'true',
            'is_auth' => 'false', 'is_capture' => 'false', 'is_standalone_payment' => 'true', 'is_voided' => 'false',
            'is_refunded' => 'false', 'is_3d_secure' => 'true', 'integration_id' => 111, 'has_parent_transaction' => 'false',
            'order' => $payment->provider_order_id, 'created_at' => $tx['created_at'], 'currency' => 'EGP',
            'error_occured' => 'false', 'owner' => 302852, 'source_data.type' => 'card', 'source_data.pan' => '2346',
            'source_data.sub_type' => 'MasterCard', 'data.message' => 'Approved',
        ];
        $query['hmac'] = app(Paymob::class)->signResponse($query);
        $qs = implode('&', array_map(fn ($k, $v) => urlencode($k).'='.urlencode((string) $v), array_keys($query), $query));

        $this->actingAs($this->customer)->get(route('store.payments.paymob.return').'?'.$qs)
            ->assertRedirect(route('store.account.order', $order))
            ->assertSessionHas('success', __('payments.success'));
        $this->assertSame('paid', $order->fresh()->payment_status);

        // نفس الرجوع بتوقيع غلط
        $this->actingAs($this->customer)->get(route('store.payments.paymob.return').'?'.str_replace('success=true', 'success=false', $qs))
            ->assertSessionHas('error', __('payments.failed'));
    }

    // ===================== Order rules =====================

    public function test_pharmacy_cannot_confirm_unpaid_online_order(): void
    {
        $this->fakeIntention();
        [$order] = $this->placeOnlineOrder();

        try {
            app(OrderStatusService::class)->transition($order, 'confirmed');
            $this->fail('Should not confirm unpaid online order');
        } catch (ValidationException $e) {
            $this->assertSame(__('payments.err_not_paid'), $e->errors()['status'][0]);
        }

        $this->webhook($this->transaction($order->payments()->first()))->assertOk();
        app(OrderStatusService::class)->transition($order->fresh(), 'confirmed');
        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_cancelling_paid_order_needs_refund_and_admin_refunds_it(): void
    {
        $this->fakeIntention();
        [$order] = $this->placeOnlineOrder();
        $payment = $order->payments()->first();
        $this->webhook($this->transaction($payment))->assertOk();

        app(OrderStatusService::class)->transition($order->fresh(), 'cancelled');
        $this->assertSame('refund_pending', $order->fresh()->payment_status);

        $admin = User::factory()->create(['role' => 'admin', 'phone' => '01000000099']);
        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk()->assertSee(__('payments.refund'));

        // Paymob رافض الأول، وبعدين بيقبل
        Http::fake(['accept.paymob.com/api/acceptance/void_refund/refund' => Http::sequence()
            ->push(['message' => 'Requested Refund Amount is greater than the maximum'], 400)
            ->push(['id' => 555002, 'success' => true], 200)]);
        $this->actingAs($admin)->post(route('admin.orders.refund', $order))->assertSessionHas('error');
        $this->assertSame('refund_pending', $order->fresh()->payment_status);

        $this->actingAs($admin)->post(route('admin.orders.refund', $order))->assertSessionHas('success');
        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertSame('refunded', $payment->fresh()->status);
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/api/acceptance/void_refund/refund')
            && $r['transaction_id'] === 555001 && $r['amount_cents'] === $payment->amountCents());
    }

    public function test_pharmacist_cannot_refund(): void
    {
        $this->fakeIntention();
        [$order] = $this->placeOnlineOrder();
        $order->update(['payment_status' => 'refund_pending']);
        $pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->branch->id, 'phone' => '01000000098']);

        $this->actingAs($pharmacist)->post(route('admin.orders.refund', $order))->assertForbidden();
    }

    public function test_customer_can_switch_to_cash(): void
    {
        $this->fakeIntention();
        [$order] = $this->placeOnlineOrder();

        $this->actingAs($this->customer)->post(route('store.payments.cash', $order))
            ->assertSessionHas('success', __('payments.switched_to_cash'));
        $this->assertSame('cash', $order->fresh()->payment_method);
        $this->assertSame('failed', $order->payments()->first()->status);

        // ومش ممكن عميل تاني يلمس الطلب
        $other = User::factory()->create(['phone' => '01000000097']);
        $this->actingAs($other)->post(route('store.payments.start', $order))->assertNotFound();
    }

    public function test_unpaid_online_orders_are_cancelled_after_timeout(): void
    {
        $this->fakeIntention();
        [$order] = $this->placeOnlineOrder();
        $order->payments()->update(['updated_at' => now()->subHours(3)]);
        $order->forceFill(['created_at' => now()->subHours(3)])->save();

        $this->artisan('orders:cancel-unpaid')->assertSuccessful();

        $this->assertSame('cancelled', $order->fresh()->status);
    }
}
