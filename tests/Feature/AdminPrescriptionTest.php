<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Order;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPrescriptionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pharmacist;
    private User $customer;
    private Branch $nasr;
    private Branch $maadi;
    private Product $augmentin;
    private Product $panadol;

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

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->nasr->id, 'name' => 'د. سارة']);
        $this->customer = User::factory()->create(['role' => 'customer', 'name' => 'كريم سعيد', 'phone' => '01055555555']);
        Address::create([
            'user_id' => $this->customer->id, 'recipient_name' => 'كريم', 'phone' => '01055555555',
            'city' => 'القاهرة', 'area' => 'مدينة نصر', 'street' => 'شارع 10', 'is_default' => true,
        ]);

        $cat = Category::create(['name_ar' => 'أدوية', 'name_en' => 'Meds', 'slug' => 'meds']);
        $this->augmentin = Product::create(['category_id' => $cat->id, 'name_ar' => 'أوجمنتين', 'name_en' => 'Augmentin', 'slug' => 'augmentin', 'sku' => 'A1', 'price' => 152, 'requires_prescription' => true, 'active_ingredient' => 'Amoxicillin']);
        $this->panadol = Product::create(['category_id' => $cat->id, 'name_ar' => 'بنادول', 'name_en' => 'Panadol', 'slug' => 'panadol', 'sku' => 'P1', 'price' => 54, 'sale_price' => 50]);
        Stock::create(['branch_id' => $this->nasr->id, 'product_id' => $this->augmentin->id, 'quantity' => 7]);
    }

    private function rx(array $attrs = []): Prescription
    {
        $path = 'prescriptions/'.uniqid().'.png';
        Storage::disk('local')->put($path, UploadedFile::fake()->image('rx.png')->getContent());

        return Prescription::create(array_merge([
            'user_id' => $this->customer->id, 'branch_id' => $this->nasr->id, 'image' => $path,
        ], $attrs));
    }

    private function convertPayload(array $overrides = []): array
    {
        return array_merge([
            'branch_id' => $this->nasr->id,
            'delivery_type' => 'delivery',
            'payment_method' => 'cash',
            'customer_phone' => '01055555555',
            'shipping_address' => 'شارع 10، مدينة نصر',
            'items' => [
                ['product_id' => $this->augmentin->id, 'quantity' => 2],
                ['product_id' => $this->panadol->id, 'quantity' => 1],
            ],
        ], $overrides);
    }

    // ===================== Access & privacy =====================

    public function test_image_is_private_and_served_only_to_allowed_staff(): void
    {
        $rx = $this->rx();

        // مش على الـ disk العام
        $this->assertFalse(Storage::disk('public')->exists($rx->image));

        $this->get(route('admin.prescriptions.image', $rx))->assertRedirect(route('admin.login'));

        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->get(route('admin.prescriptions.image', $rx))->assertRedirect(route('admin.login'));

        $other = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->maadi->id]);
        $this->actingAs($other)->get(route('admin.prescriptions.image', $rx))->assertForbidden();

        $this->actingAs($this->pharmacist)->get(route('admin.prescriptions.image', $rx))
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_pharmacist_sees_own_branch_and_unassigned_only(): void
    {
        $mine = $this->rx();
        $unassigned = $this->rx(['branch_id' => null]);
        $other = $this->rx(['branch_id' => $this->maadi->id]);

        $this->actingAs($this->pharmacist)->get(route('admin.prescriptions.index'))
            ->assertOk()
            ->assertSee($mine->code)->assertSee($unassigned->code)->assertDontSee('RX-'.$other->id.'<');

        $this->actingAs($this->pharmacist)->get(route('admin.prescriptions.show', $other))->assertForbidden();
        $this->actingAs($this->pharmacist)->get(route('admin.prescriptions.show', $unassigned))->assertOk();
    }

    public function test_index_filters_by_status_and_search(): void
    {
        $pending = $this->rx();
        $rejected = $this->rx(['status' => 'rejected']);

        $this->actingAs($this->admin)->get(route('admin.prescriptions.index', ['status' => 'rejected']))
            ->assertViewHas('prescriptions', fn ($p) => $p->pluck('id')->all() === [$rejected->id]);

        $this->actingAs($this->admin)->get(route('admin.prescriptions.index', ['q' => 'RX-'.$pending->id]))
            ->assertViewHas('prescriptions', fn ($p) => $p->pluck('id')->contains($pending->id));

        $this->actingAs($this->admin)->get(route('admin.prescriptions.index', ['q' => '0105555']))
            ->assertViewHas('prescriptions', fn ($p) => $p->count() === 2);
    }

    // ===================== Review =====================

    public function test_review_flow_and_unassigned_gets_reviewer_branch(): void
    {
        $rx = $this->rx(['branch_id' => null]);

        $this->actingAs($this->pharmacist)
            ->patch(route('admin.prescriptions.review', $rx), ['status' => 'reviewing'])
            ->assertSessionHasNoErrors();

        $rx->refresh();
        $this->assertSame('reviewing', $rx->status);
        $this->assertSame($this->pharmacist->id, $rx->reviewed_by);
        $this->assertSame($this->nasr->id, $rx->branch_id);

        $this->actingAs($this->pharmacist)
            ->patch(route('admin.prescriptions.review', $rx), ['status' => 'approved', 'pharmacist_notes' => 'تمام'])
            ->assertSessionHasNoErrors();
        $this->assertSame('approved', $rx->fresh()->status);
        $this->assertNotNull($rx->fresh()->reviewed_at);
    }

    public function test_reject_requires_reason(): void
    {
        $rx = $this->rx();

        $this->actingAs($this->pharmacist)
            ->patch(route('admin.prescriptions.review', $rx), ['status' => 'rejected'])
            ->assertSessionHasErrors('pharmacist_notes');
        $this->assertSame('pending', $rx->fresh()->status);

        $this->actingAs($this->pharmacist)
            ->patch(route('admin.prescriptions.review', $rx), ['status' => 'rejected', 'pharmacist_notes' => 'الصورة مش واضحة'])
            ->assertSessionHasNoErrors();
        $this->assertSame('rejected', $rx->fresh()->status);
        $this->assertSame('الصورة مش واضحة', $rx->fresh()->pharmacist_notes);
    }

    public function test_invalid_transition_rejected(): void
    {
        $rx = $this->rx(['status' => 'rejected']);

        $this->actingAs($this->admin)
            ->patch(route('admin.prescriptions.review', $rx), ['status' => 'approved'])
            ->assertSessionHasErrors('status');
    }

    // ===================== Convert to order =====================

    public function test_convert_to_order(): void
    {
        $rx = $this->rx(['status' => 'approved']);

        $response = $this->actingAs($this->pharmacist)
            ->post(route('admin.prescriptions.convert', $rx), $this->convertPayload())
            ->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $response->assertRedirect(route('admin.orders.show', $order));

        $this->assertSame($rx->id, $order->prescription_id);
        $this->assertSame('pending', $order->status);
        $this->assertSame($this->customer->id, $order->user_id);
        $this->assertSame('كريم سعيد', $order->customer_name);
        // 152*2 + 50 (سعر العرض) = 354، + توصيل 25
        $this->assertSame('354.00', $order->subtotal);
        $this->assertSame('25.00', $order->delivery_fee);
        $this->assertSame('379.00', $order->total);
        $this->assertCount(2, $order->items);
        $this->assertSame('converted', $rx->fresh()->status);

        // ما بيخصمش مخزون قبل التأكيد
        $this->assertSame(7, (int) Stock::where('product_id', $this->augmentin->id)->value('quantity'));

        $this->assertDatabaseHas('order_status_history', ['order_id' => $order->id, 'changed_by' => $this->pharmacist->id]);

        // ما ينفعش يتحوّل مرتين
        $this->actingAs($this->pharmacist)
            ->post(route('admin.prescriptions.convert', $rx), $this->convertPayload())
            ->assertSessionHasErrors('status');
        $this->assertSame(1, Order::count());
    }

    public function test_convert_pickup_has_no_fee_and_free_delivery_threshold(): void
    {
        Setting::set('free_delivery_over', 300);

        $rx1 = $this->rx(['status' => 'reviewing']);
        $this->actingAs($this->admin)->post(route('admin.prescriptions.convert', $rx1), $this->convertPayload([
            'delivery_type' => 'pickup', 'shipping_address' => '',
            'items' => [['product_id' => $this->panadol->id, 'quantity' => 1]],
        ]))->assertSessionHasNoErrors();
        $this->assertSame('0.00', Order::latest('id')->first()->delivery_fee);
        $this->assertNull(Order::latest('id')->first()->shipping_address);

        $rx2 = $this->rx(['status' => 'reviewing']);
        $this->actingAs($this->admin)->post(route('admin.prescriptions.convert', $rx2), $this->convertPayload())
            ->assertSessionHasNoErrors();
        $this->assertSame('0.00', Order::latest('id')->first()->delivery_fee); // 354 ≥ 300
    }

    public function test_convert_validation(): void
    {
        $rx = $this->rx(['status' => 'approved']);

        // من غير منتجات
        $this->actingAs($this->pharmacist)
            ->post(route('admin.prescriptions.convert', $rx), $this->convertPayload(['items' => []]))
            ->assertSessionHasErrors('items');

        // توصيل من غير عنوان
        $this->actingAs($this->pharmacist)
            ->post(route('admin.prescriptions.convert', $rx), $this->convertPayload(['shipping_address' => '']))
            ->assertSessionHasErrors('shipping_address');

        // الصيدلي ما يحوّلش لفرع تاني
        $this->actingAs($this->pharmacist)
            ->post(route('admin.prescriptions.convert', $rx), $this->convertPayload(['branch_id' => $this->maadi->id]))
            ->assertSessionHasErrors('branch_id');

        // منتج متوقف
        $this->panadol->update(['is_active' => false]);
        $this->actingAs($this->pharmacist)
            ->post(route('admin.prescriptions.convert', $rx), $this->convertPayload())
            ->assertSessionHasErrors('items');

        $this->assertSame(0, Order::count());
        $this->assertSame('approved', $rx->fresh()->status);
    }

    public function test_pending_prescription_cannot_be_converted(): void
    {
        $rx = $this->rx();

        $this->actingAs($this->admin)
            ->post(route('admin.prescriptions.convert', $rx), $this->convertPayload())
            ->assertSessionHasErrors('status');
    }

    // ===================== Pages & search =====================

    public function test_show_page_renders_with_convert_form(): void
    {
        $rx = $this->rx(['status' => 'reviewing', 'customer_notes' => 'محتاج البديل']);

        $this->actingAs($this->pharmacist)->get(route('admin.prescriptions.show', $rx))
            ->assertOk()
            ->assertSee('كريم سعيد')
            ->assertSee('محتاج البديل')
            ->assertSee(route('admin.prescriptions.image', $rx))
            ->assertSee(__('prescriptions.convert_title'))
            ->assertSee('شارع 10');
    }

    public function test_product_search_returns_branch_stock(): void
    {
        $this->actingAs($this->pharmacist)
            ->getJson(route('admin.products.search', ['q' => 'amoxi', 'branch_id' => $this->nasr->id]))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $this->augmentin->id)
            ->assertJsonPath('0.stock', 7)
            ->assertJsonPath('0.rx', true);

        $this->actingAs($this->pharmacist)
            ->getJson(route('admin.products.search', ['q' => 'pana', 'branch_id' => $this->nasr->id]))
            ->assertJsonPath('0.price', 50)
            ->assertJsonPath('0.stock', 0);

        $this->actingAs($this->pharmacist)->getJson(route('admin.products.search', ['q' => 'a']))->assertExactJson([]);
    }
}
