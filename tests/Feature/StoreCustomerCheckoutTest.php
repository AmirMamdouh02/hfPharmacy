<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Stock;
use App\Models\User;
use App\Services\AdminAlerts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreCustomerCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Branch $nasr;
    private Branch $maadi;
    private Product $panadol;
    private Product $augmentin;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $branch = fn ($slug, $fee) => Branch::create([
            'name_ar' => "فرع $slug", 'name_en' => $slug, 'slug' => $slug, 'delivery_fee' => $fee,
            'city_ar' => 'القاهرة', 'city_en' => 'Cairo', 'address_ar' => 'x', 'address_en' => 'x',
        ]);
        $this->nasr = $branch('nasr', 25);
        $this->maadi = $branch('maadi', 30);

        $cat = Category::create(['name_ar' => 'أدوية', 'name_en' => 'Meds', 'slug' => 'meds']);
        $this->panadol = Product::create(['category_id' => $cat->id, 'name_ar' => 'بنادول', 'name_en' => 'Panadol', 'slug' => 'panadol', 'sku' => 'P1', 'price' => 60, 'sale_price' => 50]);
        $this->augmentin = Product::create(['category_id' => $cat->id, 'name_ar' => 'أوجمنتين', 'name_en' => 'Augmentin', 'slug' => 'augmentin', 'sku' => 'A1', 'price' => 150, 'requires_prescription' => true]);

        Stock::create(['branch_id' => $this->nasr->id, 'product_id' => $this->panadol->id, 'quantity' => 10]);
        Stock::create(['branch_id' => $this->nasr->id, 'product_id' => $this->augmentin->id, 'quantity' => 5]);
        Stock::create(['branch_id' => $this->maadi->id, 'product_id' => $this->panadol->id, 'quantity' => 10]);
        // المعادي ما عندوش أوجمنتين

        Setting::set('free_delivery_over', 500);
        Setting::set('min_order_total', 0);

        $this->customer = User::factory()->create(['role' => 'customer', 'name' => 'كريم', 'phone' => '01012345678', 'email' => 'karim@test.com', 'password' => 'secret123']);
    }

    private function addressFor(User $u): Address
    {
        return Address::create(['user_id' => $u->id, 'recipient_name' => 'كريم', 'phone' => '01012345678', 'city' => 'القاهرة', 'area' => 'مدينة نصر', 'street' => 'شارع 9', 'is_default' => true]);
    }

    private function cart(array $items): void
    {
        foreach ($items as [$product, $qty]) {
            $this->postJson('/cart', ['product_id' => $product->id, 'quantity' => $qty])->assertOk();
        }
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'branch_id' => $this->nasr->id, 'delivery_type' => 'delivery', 'payment_method' => 'cash', 'agree' => '1',
        ], $overrides);
    }

    // ===================== Register / login =====================

    public function test_register_with_phone_only_and_arabic_digits(): void
    {
        $this->post('/register', [
            'name' => 'منى علي', 'phone' => '٠١١٢٣٤٥٦٧٨٩', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => '1',
        ])->assertRedirect(route('store.account'));

        $user = User::where('phone', '01123456789')->firstOrFail();
        $this->assertSame('customer', $user->role);
        $this->assertNull($user->email);
        $this->assertAuthenticatedAs($user);
    }

    public function test_register_validation(): void
    {
        $this->post('/register', [
            'name' => 'x', 'phone' => '0123', 'email' => 'karim@test.com', 'password' => 'short', 'password_confirmation' => 'other',
        ])->assertSessionHasErrors(['name', 'phone', 'email', 'password', 'terms']);

        $this->post('/register', [
            'name' => 'Someone', 'phone' => '01012345678', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => '1',
        ])->assertSessionHasErrors(['phone' => __('account.err_phone_taken')]);

        $this->assertGuest();
    }

    public function test_login_with_phone_or_email(): void
    {
        $this->post('/login', ['login' => '010 1234 5678', 'password' => 'secret123'])->assertRedirect(route('store.account'));
        $this->assertAuthenticatedAs($this->customer);

        $this->post('/logout');
        $this->post('/login', ['login' => 'KARIM@test.com', 'password' => 'secret123'])->assertRedirect();
        $this->assertAuthenticatedAs($this->customer);
    }

    public function test_wrong_password_staff_and_blocked_cannot_log_in(): void
    {
        $this->post('/login', ['login' => '01012345678', 'password' => 'nope'])->assertSessionHasErrors('login');

        User::factory()->create(['role' => 'pharmacist', 'phone' => '01099999999', 'password' => 'secret123']);
        $this->post('/login', ['login' => '01099999999', 'password' => 'secret123'])
            ->assertSessionHasErrors(['login' => __('account.staff_use_admin')]);

        $this->customer->update(['is_active' => false]);
        $this->post('/login', ['login' => '01012345678', 'password' => 'secret123'])
            ->assertSessionHasErrors(['login' => __('account.blocked')]);

        $this->assertGuest();
    }

    public function test_blocked_customer_is_kicked_out_and_cart_kept_on_logout(): void
    {
        $this->cart([[$this->panadol, 2]]);
        $this->actingAs($this->customer)->get('/account')->assertOk();

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/cart')->assertSee('بنادول');

        $this->customer->update(['is_active' => false]);
        $this->actingAs($this->customer)->get('/account')->assertRedirect(route('store.login'));
        $this->assertGuest();
    }

    public function test_guest_checkout_redirects_to_login_then_back(): void
    {
        $this->cart([[$this->panadol, 1]]);

        $this->get('/checkout')->assertRedirect(route('store.login'));
        $this->post('/login', ['login' => '01012345678', 'password' => 'secret123'])->assertRedirect(route('store.checkout'));
    }

    // ===================== Checkout =====================

    public function test_full_checkout_with_new_address_and_coupon(): void
    {
        Coupon::create(['code' => 'SAVE10', 'type' => 'percent', 'value' => 10]);
        $this->cart([[$this->panadol, 3]]); // 3 × 50 = 150

        $this->actingAs($this->customer)->get('/checkout')->assertOk()->assertSee('فرع nasr');

        $this->actingAs($this->customer)->postJson('/checkout/quote', ['branch_id' => $this->nasr->id, 'delivery_type' => 'delivery', 'coupon' => 'save10'])
            ->assertJsonPath('discount', 15)->assertJsonPath('delivery_fee', 25)->assertJsonPath('total', 160);

        $response = $this->actingAs($this->customer)->post('/checkout', $this->payload([
            'address_id' => 'new', 'coupon' => 'save10', 'notes' => 'اتصل قبل ما توصل',
            'new_recipient_name' => 'كريم', 'new_phone' => '01012345678', 'new_city' => 'القاهرة',
            'new_area' => 'مدينة نصر', 'new_street' => 'شارع 10', 'new_building' => '5',
        ]));

        $order = Order::firstOrFail();
        $response->assertRedirect(route('store.account.order', ['order' => $order, 'placed' => 1]));

        $this->assertSame('pending', $order->status);
        $this->assertSame('150.00', $order->subtotal);
        $this->assertSame('15.00', $order->discount);
        $this->assertSame('25.00', $order->delivery_fee);
        $this->assertSame('160.00', $order->total);
        $this->assertStringContainsString('شارع 10', $order->shipping_address);
        $this->assertSame('SAVE10', $order->coupon->code);
        $this->assertSame(1, $this->customer->addresses()->count());

        // السلة فضيت، والمخزون لسه ما اتخصمش (لحد ما الصيدلية تأكد)
        $this->get('/cart')->assertSee(__('store.cart_empty'));
        $this->assertSame(10, (int) Stock::where('branch_id', $this->nasr->id)->where('product_id', $this->panadol->id)->value('quantity'));

        // العميل يشوف طلبه، والأدمن يشوف التنبيه
        $this->get(route('store.account.order', ['order' => $order, 'placed' => 1]))->assertOk()->assertSee(__('account.placed_title'))->assertSee($order->number);
        $alerts = (new AdminAlerts(User::factory()->create(['role' => 'admin'])))->toArray();
        $this->assertSame('orders_pending', $alerts['items'][0]['key']);
    }

    public function test_free_delivery_and_pickup(): void
    {
        $this->addressFor($this->customer);
        $this->cart([[$this->panadol, 10]]); // 500 => توصيل مجاني

        $this->actingAs($this->customer)->post('/checkout', $this->payload(['address_id' => $this->customer->addresses()->first()->id]))
            ->assertSessionHasNoErrors();
        $this->assertSame('0.00', Order::latest('id')->first()->delivery_fee);

        $this->cart([[$this->panadol, 1]]);
        $this->actingAs($this->customer)->post('/checkout', $this->payload(['delivery_type' => 'pickup', 'branch_id' => $this->maadi->id, 'address_id' => 'new']))
            ->assertSessionHasNoErrors();
        $order = Order::latest('id')->first();
        $this->assertSame('pickup', $order->delivery_type);
        $this->assertSame('0.00', $order->delivery_fee);
        $this->assertNull($order->shipping_address);
    }

    public function test_rx_items_require_prescription_and_branch_must_have_everything(): void
    {
        $this->addressFor($this->customer);
        $this->cart([[$this->augmentin, 1], [$this->panadol, 1]]);
        $address = $this->customer->addresses()->first()->id;

        // من غير روشتة
        $this->actingAs($this->customer)->post('/checkout', $this->payload(['address_id' => $address]))
            ->assertSessionHasErrors('prescription');

        // المعادي ما عندوش أوجمنتين
        $this->actingAs($this->customer)->post('/checkout', $this->payload([
            'address_id' => $address, 'branch_id' => $this->maadi->id, 'prescription_image' => UploadedFile::fake()->image('rx.jpg'),
        ]))->assertSessionHasErrors('branch_id');

        // ما اترفعتش صورة روشتة يتيمة من المحاولة الفاشلة
        $this->assertSame(0, Prescription::count());

        $this->actingAs($this->customer)->post('/checkout', $this->payload([
            'address_id' => $address, 'prescription_image' => UploadedFile::fake()->image('rx.jpg'),
        ]))->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $rx = Prescription::firstOrFail();
        $this->assertSame($rx->id, $order->prescription_id);
        $this->assertSame($this->nasr->id, $rx->branch_id);
        $this->assertSame('pending', $rx->status);
        Storage::disk('local')->assertExists($rx->image);
        $this->assertFalse(Storage::disk('public')->exists($rx->image));
    }

    public function test_existing_prescription_can_be_used_once(): void
    {
        $this->addressFor($this->customer);
        $rx = Prescription::create(['user_id' => $this->customer->id, 'image' => 'x.jpg', 'status' => 'approved']);
        $other = Prescription::create(['user_id' => User::factory()->create()->id, 'image' => 'y.jpg', 'status' => 'approved']);

        $this->cart([[$this->augmentin, 1]]);
        // روشتة عميل تاني ما تنفعش
        $this->actingAs($this->customer)->post('/checkout', $this->payload(['address_id' => $this->customer->addresses()->first()->id, 'prescription_id' => $other->id]))
            ->assertSessionHasErrors('prescription');

        $this->actingAs($this->customer)->post('/checkout', $this->payload(['address_id' => $this->customer->addresses()->first()->id, 'prescription_id' => $rx->id]))
            ->assertSessionHasNoErrors();
        $this->assertSame($rx->id, Order::firstOrFail()->prescription_id);

        // نفس الروشتة مرة تانية لأ
        $this->cart([[$this->augmentin, 1]]);
        $this->actingAs($this->customer)->post('/checkout', $this->payload(['address_id' => $this->customer->addresses()->first()->id, 'prescription_id' => $rx->id]))
            ->assertSessionHasErrors('prescription');
    }

    public function test_checkout_guards(): void
    {
        $this->addressFor($this->customer);
        $addr = $this->customer->addresses()->first()->id;

        // سلة فاضية
        $this->actingAs($this->customer)->get('/checkout')->assertRedirect(route('store.cart'));
        $this->actingAs($this->customer)->post('/checkout', $this->payload(['address_id' => $addr]))->assertSessionHasErrors('cart');

        $this->cart([[$this->panadol, 1]]);

        // حد أدنى
        Setting::set('min_order_total', 100);
        $this->actingAs($this->customer)->post('/checkout', $this->payload(['address_id' => $addr]))->assertSessionHasErrors('cart');
        Setting::set('min_order_total', 0);

        // طريقة دفع مقفولة، كوبون غلط، عنوان عميل تاني، من غير موافقة
        Setting::set('payment_card', '0');
        $foreign = $this->addressFor(User::factory()->create());
        $this->actingAs($this->customer)->post('/checkout', $this->payload([
            'payment_method' => 'card', 'coupon' => 'NOPE', 'address_id' => $foreign->id, 'agree' => null,
        ]))->assertSessionHasErrors(['payment_method', 'address_id', 'agree']);

        $this->actingAs($this->customer)->post('/checkout', $this->payload(['address_id' => $addr, 'coupon' => 'NOPE']))
            ->assertSessionHasErrors(['coupon' => __('checkout.coupon_invalid')]);

        // الاستلام مقفول من الإعدادات
        Setting::set('allow_pickup', '0');
        $this->actingAs($this->customer)->post('/checkout', $this->payload(['delivery_type' => 'pickup']))->assertSessionHasErrors('delivery_type');

        $this->assertSame(0, Order::count());
    }

    public function test_staff_cannot_use_checkout(): void
    {
        $this->cart([[$this->panadol, 1]]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/checkout')->assertRedirect(route('store.home'));
    }

    // ===================== Account =====================

    public function test_customer_sees_only_own_orders_and_can_cancel_pending(): void
    {
        $mine = Order::create(['user_id' => $this->customer->id, 'branch_id' => $this->nasr->id, 'status' => 'pending', 'customer_name' => 'x', 'customer_phone' => '0', 'subtotal' => 10, 'total' => 10]);
        $theirs = Order::create(['user_id' => User::factory()->create()->id, 'branch_id' => $this->nasr->id, 'status' => 'pending', 'customer_name' => 'y', 'customer_phone' => '0', 'subtotal' => 10, 'total' => 10]);

        $this->actingAs($this->customer)->get('/account')->assertOk()->assertSee($mine->fresh()->number)->assertDontSee($theirs->fresh()->number);
        $this->actingAs($this->customer)->get(route('store.account.order', $theirs->fresh()))->assertNotFound();
        $this->actingAs($this->customer)->post(route('store.account.order.cancel', $theirs->fresh()))->assertNotFound();

        $this->actingAs($this->customer)->post(route('store.account.order.cancel', $mine->fresh()))->assertSessionHas('success');
        $this->assertSame('cancelled', $mine->fresh()->status);

        $confirmed = Order::create(['user_id' => $this->customer->id, 'branch_id' => $this->nasr->id, 'status' => 'confirmed', 'customer_name' => 'x', 'customer_phone' => '0', 'subtotal' => 10, 'total' => 10]);
        $this->actingAs($this->customer)->post(route('store.account.order.cancel', $confirmed->fresh()))->assertSessionHas('error');
        $this->assertSame('confirmed', $confirmed->fresh()->status);
    }

    public function test_upload_prescription_and_view_only_own_image(): void
    {
        $this->actingAs($this->customer)->post('/prescriptions', [
            'image' => UploadedFile::fake()->image('my-rx.png'), 'customer_notes' => 'محتاج البديل', 'branch_id' => $this->maadi->id,
        ])->assertRedirect(route('store.account.prescriptions'));

        $rx = Prescription::firstOrFail();
        $this->assertStringNotContainsString('my-rx', $rx->image); // اسم عشوائي
        $this->actingAs($this->customer)->get(route('store.account.prescriptions.image', $rx))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('store.account.prescriptions.image', $rx))->assertNotFound();
        $this->actingAs($this->customer)->get('/account/prescriptions')->assertSee($rx->code);

        // ملف مش صورة
        $this->actingAs($this->customer)->post('/prescriptions', ['image' => UploadedFile::fake()->create('virus.pdf', 10)])
            ->assertSessionHasErrors('image');
    }

    public function test_profile_password_and_addresses(): void
    {
        $this->actingAs($this->customer)->put('/account/profile', ['name' => 'كريم سعيد', 'phone' => '01112223334', 'email' => ''])
            ->assertSessionHasNoErrors();
        $this->assertSame('01112223334', $this->customer->fresh()->phone);
        $this->assertNull($this->customer->fresh()->email);

        $this->actingAs($this->customer)->put('/account/password', ['current_password' => 'wrong', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($this->customer)->put('/account/password', ['current_password' => 'secret123', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertSessionHasNoErrors();

        $first = $this->addressFor($this->customer);
        $this->actingAs($this->customer)->post('/account/addresses', [
            'new_recipient_name' => 'كريم', 'new_phone' => '01012345678', 'new_city' => 'الجيزة', 'new_area' => 'الدقي', 'new_street' => 'التحرير', 'new_is_default' => '1',
        ])->assertSessionHasNoErrors();
        $second = Address::latest('id')->first();
        $this->assertTrue($second->is_default);
        $this->assertFalse($first->fresh()->is_default);

        $this->actingAs($this->customer)->delete(route('store.account.addresses.destroy', $second));
        $this->assertTrue($first->fresh()->is_default);

        $foreign = $this->addressFor(User::factory()->create());
        $this->actingAs($this->customer)->delete(route('store.account.addresses.destroy', $foreign))->assertNotFound();
    }
}
