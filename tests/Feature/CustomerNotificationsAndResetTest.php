<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Order;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use App\Notifications\CustomerOrderNotification;
use App\Notifications\CustomerPrescriptionNotification;
use App\Notifications\ResetPasswordNotification;
use App\Services\OrderStatusService;
use App\Services\PrescriptionService;
use App\Services\Sms\LogSmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CustomerNotificationsAndResetTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $pharmacist;
    private Branch $branch;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        LogSmsSender::$sent = [];

        $this->branch = Branch::create([
            'name_ar' => 'فرع نصر', 'name_en' => 'Nasr', 'slug' => 'nasr', 'delivery_fee' => 20,
            'city_ar' => 'x', 'city_en' => 'x', 'address_ar' => 'x', 'address_en' => 'x',
        ]);
        $cat = Category::create(['name_ar' => 'x', 'name_en' => 'x', 'slug' => 'x']);
        $this->product = Product::create(['category_id' => $cat->id, 'name_ar' => 'بنادول', 'name_en' => 'Panadol', 'slug' => 'p', 'sku' => 'P', 'price' => 50]);
        Stock::create(['branch_id' => $this->branch->id, 'product_id' => $this->product->id, 'quantity' => 50]);

        $this->customer = User::factory()->create(['role' => 'customer', 'phone' => '01012345678', 'email' => 'mona@test.com', 'password' => 'oldpass123']);
        $this->pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->branch->id]);
    }

    private function order(string $status = 'pending'): Order
    {
        $o = Order::create([
            'user_id' => $this->customer->id, 'branch_id' => $this->branch->id, 'status' => $status,
            'customer_name' => 'منى', 'customer_phone' => '010', 'subtotal' => 100, 'total' => 120,
        ]);
        $o->items()->create(['product_id' => $this->product->id, 'product_name' => 'بنادول', 'unit_price' => 50, 'quantity' => 2, 'total' => 100]);

        return $o;
    }

    // ===================== Order notifications =====================

    public function test_status_change_notifies_customer_on_all_channels(): void
    {
        $order = $this->order();

        app(OrderStatusService::class)->transition($order, 'confirmed', $this->pharmacist);

        $n = $this->customer->notifications()->first();
        $this->assertSame('order', $n->data['kind']);
        $this->assertSame('confirmed', $n->data['event']);
        $this->assertSame($order->fresh()->number, $n->data['number']);

        // SMS وصل للرقم بصيغة دولية وفيه رقم الطلب
        $this->assertSame('+201012345678', LogSmsSender::$sent[0]['to']);
        $this->assertStringContainsString($order->fresh()->number, LogSmsSender::$sent[0]['message']);
    }

    public function test_channels_depend_on_event_and_contact_details(): void
    {
        Notification::fake();
        $order = $this->order();

        app(OrderStatusService::class)->transition($order, 'confirmed', $this->pharmacist);
        Notification::assertSentTo($this->customer, CustomerOrderNotification::class,
            fn ($n, $channels) => $n->event === 'confirmed' && in_array('mail', $channels) && in_array('database', $channels) && in_array(\App\Notifications\Channels\SmsChannel::class, $channels));

        app(OrderStatusService::class)->transition($order->fresh(), 'processing', $this->pharmacist);
        Notification::assertSentTo($this->customer, CustomerOrderNotification::class,
            fn ($n, $channels) => $n->event === 'processing' && ! in_array(\App\Notifications\Channels\SmsChannel::class, $channels));

        // عميل من غير إيميل: من غير mail
        $this->customer->update(['email' => null]);
        app(OrderStatusService::class)->transition($order->fresh(), 'shipped', $this->pharmacist);
        Notification::assertSentTo($this->customer, CustomerOrderNotification::class,
            fn ($n, $channels) => $n->event === 'shipped' && ! in_array('mail', $channels));
    }

    public function test_customer_is_not_notified_of_own_cancellation(): void
    {
        $order = $this->order();

        $this->actingAs($this->customer)->post(route('store.account.order.cancel', $order->fresh()));

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(0, $this->customer->notifications()->count());
    }

    public function test_mail_and_sms_are_sent_in_customer_language(): void
    {
        $this->customer->update(['locale' => 'en']);
        $order = $this->order();

        app()->setLocale('ar'); // الصيدلي فاتح لوحة التحكم بالعربي
        app(OrderStatusService::class)->transition($order, 'confirmed', $this->pharmacist);

        $sent = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $this->assertStringContainsString('Order '.$order->fresh()->number.' confirmed', $sent[0]->getOriginalMessage()->getSubject());
        $this->assertStringContainsString('confirmed your order', LogSmsSender::$sent[0]['message']);
        $this->assertSame('ar', app()->getLocale()); // لغة الصيدلي ما اتغيرتش
    }

    public function test_checkout_sends_placed_notification(): void
    {
        $this->customer->addresses()->create(['recipient_name' => 'منى', 'phone' => '01012345678', 'city' => 'x', 'area' => 'x', 'street' => 'x', 'is_default' => true]);
        $this->postJson('/cart', ['product_id' => $this->product->id, 'quantity' => 1]);

        $this->actingAs($this->customer)->post('/checkout', [
            'branch_id' => $this->branch->id, 'delivery_type' => 'delivery', 'payment_method' => 'cash', 'agree' => '1',
            'address_id' => $this->customer->addresses()->first()->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame('placed', $this->customer->notifications()->first()->data['event']);
    }

    // ===================== Prescription notifications =====================

    public function test_prescription_review_notifications(): void
    {
        $rx = Prescription::create(['user_id' => $this->customer->id, 'branch_id' => $this->branch->id, 'image' => 'x.jpg']);
        $service = app(PrescriptionService::class);

        $service->review($rx, 'reviewing', $this->pharmacist);
        $this->assertSame(0, $this->customer->notifications()->count()); // بدء المراجعة مش بيتبعت

        $service->review($rx->fresh(), 'rejected', $this->pharmacist, 'الصورة مش واضحة');
        $n = $this->customer->notifications()->first();
        $this->assertSame('rejected', $n->data['event']);
        $this->assertSame('الصورة مش واضحة', $n->data['reason']);
        $this->assertStringContainsString('الصورة مش واضحة', end(LogSmsSender::$sent)['message']);
    }

    public function test_converted_prescription_notifies_with_order_number(): void
    {
        $rx = Prescription::create(['user_id' => $this->customer->id, 'branch_id' => $this->branch->id, 'image' => 'x.jpg', 'status' => 'approved']);

        $order = app(PrescriptionService::class)->convertToOrder($rx, [
            'branch_id' => $this->branch->id, 'delivery_type' => 'pickup', 'payment_method' => 'cash',
            'customer_phone' => '01012345678', 'shipping_address' => null, 'notes' => null,
            'items' => [['product_id' => $this->product->id, 'quantity' => 1]],
        ], $this->pharmacist);

        $n = $this->customer->notifications()->first();
        $this->assertSame('prescription', $n->data['kind']);
        $this->assertSame('converted', $n->data['event']);
        $this->assertSame($order->number, $n->data['number']);
    }

    // ===================== Store UI =====================

    public function test_bell_page_and_open_marks_read(): void
    {
        $order = $this->order();
        app(OrderStatusService::class)->transition($order, 'confirmed', $this->pharmacist);
        app(OrderStatusService::class)->transition($order->fresh(), 'processing', $this->pharmacist);

        $this->actingAs($this->customer)->get('/')
            ->assertSee(__('notify.order_processing_title', ['number' => $order->fresh()->number]))
            ->assertSee('<span class="cart-badge">2</span>', false); // جرس الإشعارات

        $id = $this->customer->notifications()->latest()->first()->id;
        $this->actingAs($this->customer)->get(route('store.account.notifications.open', $id))
            ->assertRedirect(route('store.account.order', ['order' => $order->fresh()->number]));
        $this->assertSame(1, $this->customer->fresh()->unreadNotifications()->count());

        $this->actingAs($this->customer)->get('/account/notifications')->assertOk()->assertSee(__('notify.order_confirmed_title', ['number' => $order->fresh()->number]));
        $this->assertSame(0, $this->customer->fresh()->unreadNotifications()->count());

        // إشعار عميل تاني ما يتفتحش
        $other = User::factory()->create();
        $this->actingAs($other)->get(route('store.account.notifications.open', $id))->assertNotFound();
    }

    public function test_language_switch_is_saved_for_logged_in_user(): void
    {
        $this->actingAs($this->customer)->get('/lang/en');
        $this->assertSame('en', $this->customer->fresh()->locale);
    }

    // ===================== Password reset =====================

    public function test_reset_by_email_link(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['login' => 'MONA@test.com'])->assertSessionHas('success', __('reset.link_sent'));

        $token = null;
        Notification::assertSentTo($this->customer, ResetPasswordNotification::class, function ($n) use (&$token) {
            $token = $n->token;

            return str_contains($n->toMail($this->customer)->actionUrl, '/reset-password/');
        });

        $this->get('/reset-password/'.$token.'?email=mona@test.com')->assertOk();
        $this->post('/reset-password', ['token' => $token, 'email' => 'mona@test.com', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertRedirect(route('store.login'));

        $this->assertTrue(Hash::check('newpass123', $this->customer->fresh()->password));

        // اللينك ما يشتغلش تاني
        $this->post('/reset-password', ['token' => $token, 'email' => 'mona@test.com', 'password' => 'other123x', 'password_confirmation' => 'other123x'])
            ->assertSessionHasErrors('email');
    }

    public function test_reset_by_phone_code(): void
    {
        $this->post('/forgot-password', ['login' => '٠١٠١٢٣٤٥٦٧٨'])->assertRedirect(route('store.password.code'));

        preg_match('/\b(\d{6})\b/', LogSmsSender::$sent[0]['message'], $m);
        $code = $m[1];
        $this->assertSame('+201012345678', LogSmsSender::$sent[0]['to']);

        $wrong = $code === '000000' ? '111111' : '000000';
        $this->post('/reset-password/code', ['code' => $wrong, 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertSessionHasErrors(['code' => __('reset.code_wrong', ['left' => 4])]);

        $this->post('/reset-password/code', ['code' => $code, 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertRedirect(route('store.login'));

        $this->assertTrue(Hash::check('newpass123', $this->customer->fresh()->password));
        $this->post('/login', ['login' => '01012345678', 'password' => 'newpass123'])->assertRedirect();
        $this->assertAuthenticatedAs($this->customer);
    }

    public function test_code_locks_after_five_wrong_attempts(): void
    {
        $this->post('/forgot-password', ['login' => '01012345678']);
        preg_match('/\b(\d{6})\b/', LogSmsSender::$sent[0]['message'], $m);
        $wrong = $m[1] === '000000' ? '111111' : '000000';

        foreach (range(1, 5) as $_) {
            $this->post('/reset-password/code', ['code' => $wrong, 'password' => 'newpass123', 'password_confirmation' => 'newpass123']);
        }

        // حتى الكود الصح ما يشتغلش بعد كده
        $this->post('/reset-password/code', ['code' => $m[1], 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertSessionHasErrors(['code' => __('reset.code_expired')]);
        $this->assertTrue(Hash::check('oldpass123', $this->customer->fresh()->password));
    }

    public function test_unknown_or_staff_accounts_get_same_response_and_nothing_sent(): void
    {
        Notification::fake();
        $staff = User::factory()->create(['role' => 'admin', 'email' => 'boss@test.com', 'phone' => '01111111111']);

        $this->post('/forgot-password', ['login' => 'nobody@test.com'])->assertSessionHas('success', __('reset.link_sent'));
        $this->post('/forgot-password', ['login' => 'boss@test.com'])->assertSessionHas('success', __('reset.link_sent'));
        $this->post('/forgot-password', ['login' => '01199999999'])->assertRedirect(route('store.password.code'));
        $this->post('/forgot-password', ['login' => '01111111111'])->assertRedirect(route('store.password.code'));

        Notification::assertNothingSent();
        $this->assertSame([], LogSmsSender::$sent);
    }

    public function test_forgot_is_rate_limited_per_account(): void
    {
        foreach (range(1, 3) as $_) {
            $this->post('/forgot-password', ['login' => '01012345678']);
        }
        $this->post('/forgot-password', ['login' => '01012345678'])->assertSessionHasErrors('login');
        $this->assertCount(3, LogSmsSender::$sent);
    }
}
