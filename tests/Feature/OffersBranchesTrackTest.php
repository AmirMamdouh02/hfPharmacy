<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OffersBranchesTrackTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private Category $cat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->branch = Branch::create([
            'name_ar' => 'فرع مدينة نصر', 'name_en' => 'Nasr City', 'slug' => 'nasr',
            'city_ar' => 'القاهرة', 'city_en' => 'Cairo', 'address_ar' => 'شارع عباس العقاد', 'address_en' => 'Abbas El Akkad St',
            'working_hours' => '24/7', 'delivery_fee' => 25, 'phone' => '0222222222', 'latitude' => 30.05, 'longitude' => 31.34,
        ]);
        $parent = Category::create(['name_ar' => 'العناية بالبشرة', 'name_en' => 'Skin Care', 'slug' => 'skincare', 'icon' => 'bi-droplet']);
        $this->cat = Category::create(['parent_id' => $parent->id, 'name_ar' => 'واقي الشمس', 'name_en' => 'Sunscreen', 'slug' => 'sunscreen']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function product(string $en, array $attrs = []): Product
    {
        $p = Product::create(array_merge([
            'category_id' => $this->cat->id,
            'name_ar' => $en.' عربي', 'name_en' => $en, 'slug' => \Illuminate\Support\Str::slug($en), 'sku' => strtoupper(substr(md5($en), 0, 8)),
            'price' => 100,
        ], $attrs));
        Stock::create(['branch_id' => $this->branch->id, 'product_id' => $p->id, 'quantity' => 20]);

        return $p;
    }

    // ===================== Offers =====================

    public function test_offers_page_lists_only_live_discounts(): void
    {
        $this->product('Big Deal', ['sale_price' => 50]);
        $this->product('Timed Deal', ['sale_price' => 80, 'sale_ends_at' => now()->addDay()]);
        $this->product('Expired Deal', ['sale_price' => 70, 'sale_ends_at' => now()->subMinute()]);
        $this->product('Full Price');

        $this->get(route('store.offers'))->assertOk()
            ->assertSee('Big Deal عربي')->assertSee('Timed Deal عربي')
            ->assertDontSee('Expired Deal عربي')->assertDontSee('Full Price عربي')
            ->assertSee('50%')                       // أعلى خصم
            ->assertSee('data-countdown=', false)    // عداد للعرض اللي بيخلص
            ->assertSee('OfferCatalog', false);
    }

    public function test_offers_can_be_filtered_by_category_and_sorted(): void
    {
        $this->product('Sun Deal', ['sale_price' => 90]);
        $other = Category::create(['name_ar' => 'الأدوية', 'name_en' => 'Medicines', 'slug' => 'medicines']);
        $this->product('Pill Deal', ['category_id' => $other->id, 'sale_price' => 40]);

        $this->get(route('store.offers', ['category' => 'skincare']))->assertOk()
            ->assertSee('Sun Deal عربي')->assertDontSee('Pill Deal عربي');

        $this->get(route('store.offers', ['sort' => 'price_asc']))->assertOk()
            ->assertSeeInOrder(['Pill Deal عربي', 'Sun Deal عربي']);

        $this->get(route('store.offers', ['sort' => 'bogus']))->assertSessionHasErrors('sort');
    }

    public function test_expired_sale_price_is_not_charged_and_command_clears_it(): void
    {
        $p = $this->product('Ending', ['sale_price' => 60, 'sale_ends_at' => now()->addHour()]);
        $this->assertTrue($p->isOnSale());
        $this->assertSame('60.00', (string) $p->final_price);

        Carbon::setTestNow(now()->addHours(2));
        $p->refresh();
        $this->assertFalse($p->isOnSale());
        $this->assertSame('100.00', (string) $p->final_price);
        $this->assertNull($p->discountPercent());

        $this->artisan('offers:expire')->assertSuccessful();
        $p->refresh();
        $this->assertNull($p->sale_price);
        $this->assertNull($p->sale_ends_at);
    }

    public function test_admin_can_set_sale_end_date_and_it_is_dropped_without_sale_price(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $p = $this->product('Editable');
        $payload = fn (array $extra) => array_merge([
            'name_ar' => 'منتج', 'name_en' => 'Editable', 'category_id' => $this->cat->id, 'price' => 100, 'is_active' => 1,
        ], $extra);

        $this->actingAs($admin)->put(route('admin.products.update', $p), $payload([
            'sale_price' => 75, 'sale_ends_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
        ]))->assertSessionHasNoErrors();
        $this->assertNotNull($p->fresh()->sale_ends_at);

        $this->actingAs($admin)->put(route('admin.products.update', $p), $payload([
            'sale_price' => 75, 'sale_ends_at' => now()->subDay()->format('Y-m-d\TH:i'),
        ]))->assertSessionHasErrors('sale_ends_at');

        $this->actingAs($admin)->put(route('admin.products.update', $p), $payload([
            'sale_price' => '', 'sale_ends_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
        ]))->assertSessionHasNoErrors();
        $this->assertNull($p->fresh()->sale_ends_at);
    }

    public function test_nav_and_sitemap_point_to_new_pages(): void
    {
        $this->get(route('store.home'))->assertOk()
            ->assertSee(route('store.offers'), false)
            ->assertSee(route('store.branches'), false)
            ->assertSee(route('store.track'), false);

        $this->get(route('sitemap'))->assertOk()
            ->assertSee(route('store.offers'), false)
            ->assertSee(route('store.branches'), false);
    }

    // ===================== Branches =====================

    public function test_branches_page_shows_active_branches_hours_and_zones(): void
    {
        DeliveryZone::create(['branch_id' => $this->branch->id, 'name_ar' => 'الحي السابع', 'name_en' => '7th District', 'fee' => 20]);
        Branch::create([
            'name_ar' => 'فرع مقفول', 'name_en' => 'Closed', 'slug' => 'closed', 'city_ar' => 'الجيزة', 'city_en' => 'Giza',
            'address_ar' => 'x', 'address_en' => 'x', 'is_active' => false,
        ]);

        $this->get(route('store.branches'))->assertOk()
            ->assertSee('فرع مدينة نصر')->assertDontSee('فرع مقفول')
            ->assertSee('الحي السابع')
            ->assertSee(__('store_branches.open_247'))
            ->assertSee('maps.google.com/maps?q=30.05', false)
            ->assertSee('"@type":"Pharmacy"', false);
    }

    public function test_branch_open_status_handles_overnight_hours(): void
    {
        $b = new Branch(['working_hours' => '09:00 - 03:00']);
        $at = fn (string $t) => Carbon::parse('2026-11-29 '.$t, config('app.timezone'));

        $this->assertTrue($b->openStatus($at('10:00'))['open']);
        $this->assertTrue($b->openStatus($at('01:30'))['open']);
        $this->assertFalse($b->openStatus($at('05:00'))['open']);
        $this->assertSame('09:00', $b->openStatus($at('05:00'))['opens']);

        $this->assertTrue((new Branch(['working_hours' => '24/7']))->openStatus()['always']);
        $this->assertNull((new Branch(['working_hours' => 'كل يوم']))->openStatus());
    }

    // ===================== Track =====================

    private function order(array $attrs = []): Order
    {
        $user = User::factory()->create(['phone' => '01011112222']);

        return Order::create(array_merge([
            'user_id' => $user->id, 'branch_id' => $this->branch->id, 'status' => 'shipped', 'delivery_type' => 'delivery',
            'payment_method' => 'cash', 'payment_status' => 'unpaid',
            'customer_name' => 'سمير أحمد', 'customer_phone' => '01011112222', 'shipping_address' => '5 شارع سري جدًا',
            'subtotal' => 150, 'total' => 175, 'delivery_fee' => 25,
        ], $attrs));
    }

    public function test_guest_can_track_order_with_number_and_phone(): void
    {
        $o = $this->order();
        $o->items()->create(['product_name' => 'Panadol', 'unit_price' => 75, 'quantity' => 2, 'total' => 150]);
        $digits = (string) $o->id;

        $this->post(route('store.track.lookup'), ['number' => $digits, 'phone' => '+20 10 1111 2222'])
            ->assertRedirect(route('store.track').'#result');

        $this->get(route('store.track'))->assertOk()
            ->assertSee($o->number)
            ->assertSee(__('account.status_shipped'))
            ->assertSee('Panadol')
            ->assertSee('سمير')->assertDontSee('سمير أحمد')     // الاسم الأول بس
            ->assertDontSee('شارع سري جدًا')                  // العنوان ما يظهرش
            ->assertSee('noindex, nofollow', false);

        $this->post(route('store.track.forget'))->assertRedirect(route('store.track'));
        $this->get(route('store.track'))->assertOk()->assertDontSee($o->number);
    }

    public function test_wrong_phone_or_number_shows_same_error(): void
    {
        $o = $this->order();

        $this->from(route('store.track'))->post(route('store.track.lookup'), ['number' => $o->number, 'phone' => '01099999999'])
            ->assertRedirect(route('store.track'))->assertSessionHasErrors(['number' => __('track.not_found')]);

        $this->from(route('store.track'))->post(route('store.track.lookup'), ['number' => 'HF-999999', 'phone' => '01011112222'])
            ->assertSessionHasErrors(['number' => __('track.not_found')]);

        $this->get(route('store.track'))->assertDontSee($o->number);
    }

    public function test_track_lookup_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('store.track.lookup'), ['number' => 'HF-1', 'phone' => '0100']);
        }

        $this->post(route('store.track.lookup'), ['number' => 'HF-1', 'phone' => '0100'])->assertStatus(429);
    }
}
