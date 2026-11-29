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
