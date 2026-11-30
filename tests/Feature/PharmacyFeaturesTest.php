<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * المميزات: إيصال الكاشير، بلّغني لما يتوفر، اتشرى معاه، مناطق التوصيل،
 * نقاط الولاء، تذكير الأدوية، تحويل المخزون، صفحة المندوب.
 */
class PharmacyFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $nasr;
    protected Branch $maadi;
    protected Category $cat;
    protected Product $panadol;
    protected Product $probiotic;
    protected User $admin;
    protected User $pharmacist;
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Setting::set('min_order_total', 0);
        Setting::set('free_delivery_over', 0);

        $branch = fn ($slug, $fee) => Branch::create([
            'name_ar' => "فرع $slug", 'name_en' => $slug, 'slug' => $slug, 'delivery_fee' => $fee,
            'city_ar' => 'القاهرة', 'city_en' => 'Cairo', 'address_ar' => 'x', 'address_en' => 'x',
        ]);
        $this->nasr = $branch('nasr', 25);
        $this->maadi = $branch('maadi', 30);

        $this->cat = Category::create(['name_ar' => 'أدوية', 'name_en' => 'Meds', 'slug' => 'meds']);
        $this->panadol = $this->product('Panadol', 50, ['nasr' => 20, 'maadi' => 5]);
        $this->probiotic = $this->product('Probiotic', 80, ['nasr' => 10]);

        $this->admin = User::factory()->create(['role' => 'admin', 'phone' => '01000000001']);
        $this->pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->nasr->id, 'phone' => '01000000002']);
        $this->customer = User::factory()->create(['name' => 'كريم', 'phone' => '01012345678', 'email' => 'k@test.com']);
        Address::create(['user_id' => $this->customer->id, 'recipient_name' => 'كريم', 'phone' => '01012345678', 'city' => 'القاهرة', 'area' => 'مدينة نصر', 'street' => '9', 'is_default' => true]);
    }

    protected function product(string $en, float $price, array $stock = []): Product
    {
        $p = Product::create([
            'category_id' => $this->cat->id, 'name_ar' => $en.' ع', 'name_en' => $en,
            'slug' => \Illuminate\Support\Str::slug($en), 'sku' => strtoupper(substr(md5($en), 0, 8)), 'price' => $price,
        ]);
        foreach ($stock as $slug => $qty) {
            Stock::create(['branch_id' => $this->{$slug}->id, 'product_id' => $p->id, 'quantity' => $qty]);
        }

        return $p;
    }

    /** طلب من السلة لحد الدفع (كاش). $extra بيتضاف لبيانات الفورم */
    protected function checkout(array $items, array $extra = []): Order
    {
        foreach ($items as [$product, $qty]) {
            $this->actingAs($this->customer)->postJson('/cart', ['product_id' => $product->id, 'quantity' => $qty])->assertOk();
        }
        $this->actingAs($this->customer)->post(route('store.checkout.place'), array_merge([
            'branch_id' => $this->nasr->id, 'delivery_type' => 'delivery',
            'address_id' => $this->customer->addresses()->first()->id,
            'payment_method' => 'cash', 'agree' => '1',
        ], $extra))->assertSessionHasNoErrors();

        return Order::latest('id')->first();
    }

    // ===================== 5. Back in stock =====================

    public function test_back_in_stock_alert_is_sent_once_when_stock_returns(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $out = $this->product('Brufen', 40); // ملوش مخزون

        $this->get('/product/brufen')->assertOk()->assertSee(__('store.notify_me'));
        // زائر برقمه، وعميل مسجّل
        $this->post(route('store.stock-alert', $out), ['phone' => '01099998888'])->assertSessionHas('success');
        $this->post(route('store.stock-alert', $out), ['phone' => '01099998888'])->assertSessionHas('success'); // تكرار
        $this->actingAs($this->customer)->post(route('store.stock-alert', $out), ['phone' => $this->customer->phone]);
        $this->assertSame(2, \App\Models\StockAlert::count());
        $this->post(route('store.stock-alert', $out), ['phone' => '123'])->assertSessionHasErrors('phone');

        // لسه مفيش مخزون: مفيش رسايل
        $this->artisan('stock-alerts:send')->assertSuccessful();
        \Illuminate\Support\Facades\Notification::assertNothingSent();

        // الأدمن شايف إن فيه ناس مستنية
        $this->actingAs($this->admin)->get(route('admin.products.edit', $out))->assertSee(__('products.waiting_customers', ['count' => 2]));

        Stock::create(['branch_id' => $this->nasr->id, 'product_id' => $out->id, 'quantity' => 5]);
        $this->artisan('stock-alerts:send')->assertSuccessful();
        \Illuminate\Support\Facades\Notification::assertSentTo($this->customer, \App\Notifications\BackInStockNotification::class);
        \Illuminate\Support\Facades\Notification::assertSentOnDemand(\App\Notifications\BackInStockNotification::class,
            fn ($n, $channels, $notifiable) => $notifiable->routes['sms'] === '01099998888');
        $this->assertSame(0, \App\Models\StockAlert::whereNull('notified_at')->count());

        // التشغيل التاني ما يبعتش تاني
        $this->artisan('stock-alerts:send')->assertSuccessful();
        \Illuminate\Support\Facades\Notification::assertSentToTimes($this->customer, \App\Notifications\BackInStockNotification::class, 1);
    }

    // ===================== 6. Bought together =====================

    public function test_pharmacist_picks_and_customers_see_bought_together(): void
    {
        $vitamin = $this->product('VitaminC', 30, ['nasr' => 10]);

        // الأدمن بيختار البروبيوتيك مع البنادول من فورم المنتج
        $form = [
            'name_ar' => 'Panadol ع', 'name_en' => 'Panadol', 'category_id' => $this->cat->id, 'price' => 50,
            'is_active' => 1, 'suggestions' => [$this->probiotic->id, $this->panadol->id],
        ];
        $this->actingAs($this->admin)->put(route('admin.products.update', $this->panadol), $form)->assertSessionHasNoErrors();
        $this->assertSame([$this->probiotic->id], $this->panadol->suggestions()->pluck('products.id')->all()); // مش نفسه
        // الفورم الحقيقي بيبعت المخزون؛ هنا بنرجّعه بعد التعديل
        Stock::updateOrCreate(['branch_id' => $this->nasr->id, 'product_id' => $this->panadol->id], ['quantity' => 20]);

        // ومن مشتريات العملاء: فيتامين اتشرى مع البنادول
        $this->checkout([[$this->panadol, 1], [$vitamin, 1]]);

        $html = $this->get('/product/panadol')->assertOk()->assertSee(__('store.bought_together'))->getContent();
        $this->assertLessThan(strpos($html, 'VitaminC ع'), strpos($html, 'Probiotic ع')); // اختيار الصيدلي الأول

        // والسلة بتقترحهم
        $this->actingAs($this->customer)->postJson('/cart', ['product_id' => $this->panadol->id, 'quantity' => 1]);
        $this->actingAs($this->customer)->get('/cart')->assertOk()->assertSee('Probiotic ع');
    }

    // ===================== 8. Delivery zones =====================

    public function test_admin_manages_zones_and_checkout_uses_zone_fee(): void
    {
        $this->actingAs($this->admin)->post(route('admin.zones.store', $this->nasr), ['name_ar' => 'الحي السابع', 'name_en' => '7th District', 'fee' => 15])->assertRedirect();
        $this->actingAs($this->admin)->post(route('admin.zones.store', $this->nasr), ['name_ar' => 'التجمع', 'fee' => 45])->assertRedirect();
        $zones = $this->nasr->zones()->get();
        $this->assertCount(2, $zones);
        $this->actingAs($this->admin)->get(route('admin.branches.edit', $this->nasr))->assertOk()->assertSee('الحي السابع');
        $this->actingAs($this->pharmacist)->post(route('admin.zones.store', $this->nasr), ['name_ar' => 'x', 'fee' => 1])->assertForbidden();

        // صفحة الدفع بتعرض المناطق، والسعر في الحساب بيتبع المنطقة
        $this->actingAs($this->customer)->postJson('/cart', ['product_id' => $this->panadol->id, 'quantity' => 2]);
        $this->actingAs($this->customer)->get(route('store.checkout'))->assertOk()->assertSee('التجمع');
        $this->actingAs($this->customer)->postJson(route('store.checkout.quote'), ['branch_id' => $this->nasr->id, 'delivery_type' => 'delivery', 'delivery_zone_id' => $zones[1]->id])
            ->assertJson(['delivery_fee' => 45, 'total' => 145]);

        // من غير منطقة: الطلب بيترفض
        $this->actingAs($this->customer)->post(route('store.checkout.place'), [
            'branch_id' => $this->nasr->id, 'delivery_type' => 'delivery', 'address_id' => $this->customer->addresses()->first()->id,
            'payment_method' => 'cash', 'agree' => '1',
        ])->assertSessionHasErrors('delivery_zone_id');

        // منطقة فرع تاني ما تنفعش
        $other = $this->maadi->zones()->create(['name_ar' => 'دجلة', 'fee' => 5]);
        $this->actingAs($this->customer)->post(route('store.checkout.place'), [
            'branch_id' => $this->nasr->id, 'delivery_type' => 'delivery', 'address_id' => $this->customer->addresses()->first()->id,
            'payment_method' => 'cash', 'agree' => '1', 'delivery_zone_id' => $other->id,
        ])->assertSessionHasErrors('delivery_zone_id');

        $order = $this->checkout([], ['delivery_zone_id' => $zones[0]->id]);
        $this->assertSame('15.00', $order->delivery_fee);
        $this->assertSame('الحي السابع', $order->delivery_zone_name);
        $this->assertSame('115.00', $order->total);
    }

    // ===================== 7. Loyalty points =====================

    public function test_points_are_earned_on_delivery_and_redeemed_at_checkout(): void
    {
        $status = app(\App\Services\OrderStatusService::class);

        // طلب 4 × 50 = 200 + توصيل 25 → نقاط على 200 بس
        $order = $this->checkout([[$this->panadol, 4]]);
        $this->assertSame(0, $this->customer->fresh()->points);
        foreach (['confirmed', 'processing', 'shipped', 'delivered'] as $s) {
            $status->transition($order->fresh(), $s, $this->pharmacist);
        }
        $this->assertSame(200, $this->customer->fresh()->points);
        $this->assertSame(200, $order->fresh()->points_earned);

        // 200 نقطة × 0.05 = 10 جنيه، وأقصى 50% من 100 = 50 جنيه → يستخدم الـ 200 كلهم
        $this->actingAs($this->customer)->postJson('/cart', ['product_id' => $this->panadol->id, 'quantity' => 2]);
        $this->actingAs($this->customer)->postJson(route('store.checkout.quote'), ['branch_id' => $this->nasr->id, 'delivery_type' => 'delivery', 'use_points' => 1])
            ->assertJson(['points_used' => 200, 'points_discount' => 10, 'total' => 115]);
        $this->actingAs($this->customer)->get(route('store.checkout'))->assertSee(__('loyalty.points_discount'));

        $second = $this->checkout([], ['use_points' => 1]);
        $this->assertSame(200, $second->points_used);
        $this->assertSame('10.00', $second->points_discount);
        $this->assertSame('115.00', $second->total);
        $this->assertSame(0, $this->customer->fresh()->points);

        // اتلغى → النقاط ترجع (مرة واحدة)
        $status->transition($second->fresh(), 'cancelled', $this->pharmacist);
        $this->assertSame(200, $this->customer->fresh()->points);

        // الأول رجع → النقاط المكتسبة تتسحب
        $status->transition($order->fresh(), 'returned', $this->pharmacist);
        $this->assertSame(0, $this->customer->fresh()->points);
        $this->assertSame(['earn', 'redeem', 'refund', 'reverse'], \App\Models\LoyaltyTransaction::orderBy('id')->pluck('type')->all());

        $this->actingAs($this->customer)->get(route('store.account.points'))->assertOk()->assertSee(__('loyalty.type_refund'));
    }

    public function test_points_rate_per_category(): void
    {
        $status = app(\App\Services\OrderStatusService::class);

        // تجميل: 3 نقاط/جنيه، وفرع منه (من غير نسبة) بياخد من أبوه، وقسم من غير نقاط
        $beauty = Category::create(['name_ar' => 'تجميل', 'name_en' => 'Beauty', 'slug' => 'beauty', 'points_per_egp' => 3]);
        $lipsticks = Category::create(['name_ar' => 'روج', 'name_en' => 'Lipsticks', 'slug' => 'lipsticks', 'parent_id' => $beauty->id]);
        $noPoints = Category::create(['name_ar' => 'حليب أطفال', 'name_en' => 'Milk', 'slug' => 'milk', 'points_per_egp' => 0]);

        $lipstick = $this->product('Lipstick', 100, ['nasr' => 10]);
        $lipstick->update(['category_id' => $lipsticks->id]);
        $milk = $this->product('Milk', 40, ['nasr' => 10]);
        $milk->update(['category_id' => $noPoints->id]);

        $this->assertSame(3.0, \App\Services\Loyalty::rateFor($lipsticks->fresh()));
        $this->assertSame(0.0, \App\Services\Loyalty::rateFor($noPoints));
        $this->assertSame(1.0, \App\Services\Loyalty::rateFor($this->cat));
        $this->actingAs($this->customer)->get(route('store.product', $lipstick->slug))->assertOk()
            ->assertSee(__('loyalty.earn_chip', ['points' => 300]));

        // بانادول 2×50 (1) + روج 100 (3) + حليب 40 (0) = 100 + 300 + 0 = 400
        foreach ([[$this->panadol, 2], [$lipstick, 1], [$milk, 1]] as [$product, $qty]) {
            $this->actingAs($this->customer)->postJson('/cart', ['product_id' => $product->id, 'quantity' => $qty])->assertOk();
        }
        $this->actingAs($this->customer)->postJson(route('store.checkout.quote'), ['branch_id' => $this->nasr->id, 'delivery_type' => 'delivery'])
            ->assertJson(['points_to_earn' => 400]);

        // كوبون 10% → النقاط بتقل بنفس النسبة (360)
        \App\Models\Coupon::create(['code' => 'TEN', 'type' => 'percent', 'value' => 10, 'is_active' => true]);
        $this->actingAs($this->customer)->postJson(route('store.checkout.quote'), ['branch_id' => $this->nasr->id, 'delivery_type' => 'delivery', 'coupon' => 'TEN'])
            ->assertJson(['points_to_earn' => 360]);

        $order = $this->checkout([], ['coupon' => 'TEN']);
        foreach (['confirmed', 'processing', 'shipped', 'delivered'] as $s) {
            $status->transition($order->fresh(), $s, $this->pharmacist);
        }
        $this->assertSame(360, $order->fresh()->points_earned);
        $this->assertSame(360, $this->customer->fresh()->points);

        // صفحة النقاط بتعرض الأقسام اللي نسبتها مختلفة
        $this->actingAs($this->customer)->get(route('store.account.points'))->assertOk()
            ->assertSee(__('loyalty.category_rates'))->assertSee('تجميل')->assertSee(__('loyalty.rate_none'));
    }

    public function test_admin_sets_category_points_rate(): void
    {
        $this->actingAs($this->admin)->put(route('admin.categories.update', $this->cat), [
            'name_ar' => 'أدوية', 'name_en' => 'Meds', 'points_per_egp' => '2.5', 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertSame('2.50', (string) $this->cat->fresh()->points_per_egp);

        $this->actingAs($this->admin)->get(route('admin.categories.index'))->assertOk()->assertSee('2.5');
        $this->actingAs($this->admin)->get(route('admin.categories.edit', $this->cat))->assertOk()->assertSee('name="points_per_egp"', false);

        // فاضي = يرجع للعام
        $this->actingAs($this->admin)->put(route('admin.categories.update', $this->cat), [
            'name_ar' => 'أدوية', 'name_en' => 'Meds', 'points_per_egp' => '', 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertNull($this->cat->fresh()->points_per_egp);

        $this->actingAs($this->admin)->put(route('admin.categories.update', $this->cat), [
            'name_ar' => 'أدوية', 'name_en' => 'Meds', 'points_per_egp' => '-1', 'is_active' => 1,
        ])->assertSessionHasErrors('points_per_egp');
    }

    public function test_points_below_minimum_cannot_be_used_and_admin_can_adjust(): void
    {
        $this->actingAs($this->admin)->post(route('admin.customers.points', $this->customer), ['points' => 50, 'note' => 'هدية'])->assertSessionHas('success');
        $this->assertSame(50, $this->customer->fresh()->points);

        $this->actingAs($this->customer)->postJson('/cart', ['product_id' => $this->panadol->id, 'quantity' => 1]);
        $this->actingAs($this->customer)->postJson(route('store.checkout.quote'), ['branch_id' => $this->nasr->id, 'delivery_type' => 'delivery', 'use_points' => 1])
            ->assertJson(['points_used' => 0, 'points_available' => 0]);

        // الرصيد ما ينزلش تحت الصفر
        $this->actingAs($this->admin)->post(route('admin.customers.points', $this->customer), ['points' => -80, 'note' => 'تصحيح']);
        $this->assertSame(0, $this->customer->fresh()->points);
        $this->actingAs($this->pharmacist)->post(route('admin.customers.points', $this->customer), ['points' => 10, 'note' => 'x'])->assertForbidden();
    }

    // ===================== 4. Refill reminders =====================

    public function test_refill_reminder_flow(): void
    {
        \Illuminate\Support\Facades\Notification::fake();

        // من صفحة المنتج: كل شهر، علبتين
        $this->actingAs($this->customer)->get('/product/panadol')->assertSee(__('refill.remind_me'));
        $this->actingAs($this->customer)->post(route('store.account.refills.store', $this->panadol), ['quantity' => 2, 'interval_days' => 30])->assertSessionHas('success');
        $r = $this->customer->refillReminders()->first();
        $this->assertTrue($r->next_date->equalTo(today()->addDays(30)));

        // لسه بدري: مفيش تذكير
        $this->artisan('refills:remind')->assertSuccessful();
        \Illuminate\Support\Facades\Notification::assertNothingSent();

        // قبل الميعاد بيومين: تذكير واحد بس
        $r->update(['next_date' => today()->addDays(2)]);
        $this->artisan('refills:remind')->assertSuccessful();
        $this->artisan('refills:remind')->assertSuccessful();
        \Illuminate\Support\Facades\Notification::assertSentToTimes($this->customer, \App\Notifications\RefillReminderNotification::class, 1);

        // لينك التذكير بيحط الكمية في السلة
        $this->actingAs($this->customer)->get(route('store.account.refills.reorder', ['ids' => $r->id]))->assertRedirect(route('store.cart'));
        $this->assertSame([$this->panadol->id => 2], session('cart'));

        // لما يطلب، الميعاد الجاي بيبدأ من النهارده
        $this->checkout([]);
        $this->assertTrue($r->fresh()->next_date->equalTo(today()->addDays(30)));
        $this->assertNull($r->fresh()->last_notified_for);

        // صفحة "أدويتي الشهرية"، إيقاف، وعميل تاني ما يلمسهاش
        $this->actingAs($this->customer)->get(route('store.account.refills'))->assertOk()->assertSee('Panadol ع');
        $this->actingAs($this->customer)->patch(route('store.account.refills.toggle', $r));
        $this->assertFalse($r->fresh()->is_active);
        $other = User::factory()->create(['phone' => '01011112222']);
        $this->actingAs($other)->delete(route('store.account.refills.destroy', $r))->assertNotFound();
    }

    public function test_refill_from_order_and_overdue_rolls_forward(): void
    {
        $order = $this->checkout([[$this->panadol, 1], [$this->probiotic, 3]]);
        $this->actingAs($this->customer)->post(route('store.account.refills.order', $order))->assertRedirect(route('store.account.refills'));
        $this->assertSame(2, $this->customer->refillReminders()->count());
        $this->assertSame(3, $this->customer->refillReminders()->where('product_id', $this->probiotic->id)->value('quantity'));

        // فات الميعاد بأكتر من أسبوع من غير طلب → الدورة الجاية
        $r = $this->customer->refillReminders()->first();
        $r->update(['next_date' => today()->subDays(10)]);
        $this->artisan('refills:remind')->assertSuccessful();
        $this->assertTrue($r->fresh()->next_date->equalTo(today()->subDays(10)->addDays(30)));
    }

    // ===================== 10. Stock transfers =====================

    public function test_branch_requests_stock_and_other_branch_sends_it(): void
    {
        $maadiPh = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->maadi->id, 'phone' => '01000000005']);
        $stock = fn ($branch) => (int) Stock::where('branch_id', $branch->id)->where('product_id', $this->probiotic->id)->value('quantity');

        // المعادي (معندوش بروبيوتيك) بيطلب 4 من مدينة نصر
        $this->actingAs($maadiPh)->get(route('admin.transfers.stock', ['product_id' => $this->probiotic->id]))->assertJsonFragment(['qty' => 10]);
        $this->actingAs($maadiPh)->post(route('admin.transfers.store'), [
            'product_id' => $this->probiotic->id, 'from_branch_id' => $this->nasr->id, 'to_branch_id' => $this->nasr->id, 'quantity' => 4,
        ])->assertRedirect();
        $t = \App\Models\StockTransfer::first();
        $this->assertSame($this->maadi->id, $t->to_branch_id); // الصيدلي بيطلب لفرعه هو بس

        // في جرس مدينة نصر
        $this->assertTrue((new \App\Services\AdminAlerts($this->pharmacist))->all()->contains(fn ($a) => $a['key'] === 'transfers_to_send'));

        // المعادي ما يقدرش يبعت لنفسه، مدينة نصر بتبعت
        $this->actingAs($maadiPh)->post(route('admin.transfers.send', $t))->assertForbidden();
        $this->actingAs($this->pharmacist)->post(route('admin.transfers.send', $t))->assertSessionHas('success');
        $this->assertSame(6, $stock($this->nasr));
        $this->assertSame('in_transit', $t->fresh()->status);

        // المعادي بيستلم
        $this->actingAs($this->pharmacist)->post(route('admin.transfers.receive', $t))->assertForbidden();
        $this->actingAs($maadiPh)->post(route('admin.transfers.receive', $t))->assertSessionHas('success');
        $this->assertSame(4, $stock($this->maadi));
        $this->assertSame('received', $t->fresh()->status);
    }

    public function test_transfer_cannot_send_more_than_available_and_can_be_rejected(): void
    {
        $t = \App\Models\StockTransfer::create(['product_id' => $this->probiotic->id, 'from_branch_id' => $this->nasr->id, 'to_branch_id' => $this->maadi->id, 'quantity' => 50, 'status' => 'requested']);
        $this->actingAs($this->pharmacist)->post(route('admin.transfers.send', $t))->assertSessionHasErrors('quantity');
        $this->assertSame('requested', $t->fresh()->status);

        $this->actingAs($this->pharmacist)->post(route('admin.transfers.reject', $t), [])->assertSessionHasErrors('reply_note');
        $this->actingAs($this->pharmacist)->post(route('admin.transfers.reject', $t), ['reply_note' => 'مش متوفر عندنا كفاية'])->assertSessionHas('success');
        $this->assertSame('rejected', $t->fresh()->status);

        // صيدلي فرع مش طرف ما يشوفش التحويل
        $third = Branch::create(['name_ar' => 'فرع زايد', 'name_en' => 'Zayed', 'slug' => 'zayed', 'city_ar' => 'x', 'city_en' => 'x', 'address_ar' => 'x', 'address_en' => 'x']);
        $zayedPh = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $third->id, 'phone' => '01000000006']);
        $this->actingAs($zayedPh)->get(route('admin.transfers.index'))->assertOk()->assertDontSee($t->code);
    }

    // ===================== 9. Courier =====================

    public function test_courier_is_created_assigned_and_delivers_orders(): void
    {
        // الأدمن بيضيف مندوب لفرع مدينة نصر
        $this->actingAs($this->admin)->post(route('admin.staff.store'), [
            'name' => 'مندوب أحمد', 'phone' => '01055556666', 'role' => 'courier', 'branch_id' => $this->nasr->id,
            'password' => 'Secret!234', 'password_confirmation' => 'Secret!234', 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $courier = User::where('role', 'courier')->firstOrFail();
        $this->assertSame($this->nasr->id, $courier->branch_id);

        // بيدخل من صفحة دخول الموظفين ويروح على صفحته، ومايدخلش لوحة التحكم ولا المتجر كعميل
        \Illuminate\Support\Facades\Auth::logout();
        $this->post(route('admin.login.store'), ['login' => '01055556666', 'password' => 'Secret!234'])->assertRedirect(route('courier.home'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('courier.home'));
        $this->get(route('store.account'))->assertRedirect();
        $this->post(route('admin.logout'));

        $order = $this->checkout([[$this->panadol, 1]]);
        $status = app(\App\Services\OrderStatusService::class);
        $status->transition($order->fresh(), 'confirmed', $this->pharmacist);

        // الصيدلي بيسلّمه للمندوب (مندوب فرع تاني ما ينفعش)
        $otherCourier = User::factory()->create(['role' => 'courier', 'branch_id' => $this->maadi->id, 'phone' => '01055557777']);
        $this->actingAs($this->pharmacist)->patch(route('admin.orders.courier', $order), ['courier_id' => $otherCourier->id])->assertSessionHasErrors('courier_id');
        $this->actingAs($this->pharmacist)->patch(route('admin.orders.courier', $order), ['courier_id' => $courier->id])->assertSessionHas('success');

        $this->actingAs($courier)->get(route('courier.home'))->assertOk()->assertSee($order->number)->assertSee(__('courier.collect'));
        $this->actingAs($otherCourier)->post(route('courier.pickup', $order))->assertNotFound();

        $this->actingAs($courier)->post(route('courier.pickup', $order))->assertSessionHas('success');
        $this->assertSame('shipped', $order->fresh()->status);
        $this->actingAs($courier)->post(route('courier.delivered', $order))->assertSessionHas('success');
        $order->refresh();
        $this->assertSame('delivered', $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame($courier->id, $order->statusHistory()->latest('id')->value('changed_by'));
    }

    // ===================== 11. Thermal receipt =====================

    public function test_thermal_receipt_prints_in_80_and_58_mm(): void
    {
        $order = $this->checkout([[$this->panadol, 2]]);

        $this->actingAs($this->pharmacist)->get(route('admin.orders.receipt', $order))->assertOk()
            ->assertSee('size: 80mm auto', false)->assertSee($order->number)->assertSee('Panadol ع')->assertSee('100.00');
        $this->actingAs($this->pharmacist)->get(route('admin.orders.receipt', [$order, 'w' => 58]))->assertOk()->assertSee('size: 58mm auto', false);

        // صيدلي فرع تاني ما يطبعش طلب مش بتاعه
        $other = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->maadi->id, 'phone' => '01000000003']);
        $this->actingAs($other)->get(route('admin.orders.receipt', $order))->assertForbidden();
    }
}
