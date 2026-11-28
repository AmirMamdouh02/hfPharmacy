<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use App\Services\OrderStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;
    private Branch $nasr;
    private Branch $maadi;
    private Product $panadol;
    private Product $vitamin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->customer = User::factory()->create(['role' => 'customer', 'name' => 'أحمد محمود']);

        $branch = fn ($slug) => Branch::create([
            'name_ar' => "فرع $slug", 'name_en' => "$slug", 'slug' => $slug,
            'city_ar' => 'القاهرة', 'city_en' => 'Cairo', 'address_ar' => 'x', 'address_en' => 'x',
        ]);
        $this->nasr = $branch('nasr');
        $this->maadi = $branch('maadi');

        $cat = Category::create(['name_ar' => 'أدوية', 'name_en' => 'Meds', 'slug' => 'meds']);
        $product = fn ($en, $sku) => Product::create([
            'category_id' => $cat->id, 'name_ar' => $en, 'name_en' => $en, 'slug' => strtolower($sku), 'sku' => $sku, 'price' => 50,
        ]);
        $this->panadol = $product('Panadol', 'P1');
        $this->vitamin = $product('Vitamin D', 'V1');

        $this->setStock($this->nasr, $this->panadol, 10);
        $this->setStock($this->nasr, $this->vitamin, 5);
    }

    private function setStock(Branch $branch, Product $product, int $qty): void
    {
        Stock::updateOrCreate(
            ['branch_id' => $branch->id, 'product_id' => $product->id],
            ['quantity' => $qty, 'low_stock_threshold' => 2],
        );
    }

    private function stockOf(Branch $branch, Product $product): int
    {
        return (int) Stock::where('branch_id', $branch->id)->where('product_id', $product->id)->value('quantity');
    }

    private function order(array $attrs = [], ?array $items = null): Order
    {
        $order = Order::create(array_merge([
            'user_id' => $this->customer->id,
            'branch_id' => $this->nasr->id,
            'status' => 'pending',
            'customer_name' => $this->customer->name,
            'customer_phone' => '01012345678',
            'shipping_address' => 'شارع 9، المعادي',
            'subtotal' => 150, 'delivery_fee' => 25, 'total' => 175,
        ], $attrs));

        foreach ($items ?? [[$this->panadol, 2], [$this->vitamin, 1]] as [$product, $qty]) {
            $order->items()->create([
                'product_id' => $product->id, 'product_name' => $product->name_ar,
                'unit_price' => 50, 'quantity' => $qty, 'total' => 50 * $qty,
            ]);
        }

        return $order;
    }

    private function changeStatus(Order $order, string $status, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->admin)
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), ['status' => $status, 'note' => 'ملاحظة']);
    }

    // ===================== Numbering =====================

    public function test_order_number_is_generated(): void
    {
        $order = $this->order();
        $this->assertSame('HF-'.str_pad($order->id, 6, '0', STR_PAD_LEFT), $order->fresh()->number);
    }

    // ===================== List & filters =====================

    public function test_index_lists_and_filters(): void
    {
        $a = $this->order(['customer_phone' => '01099999999']);
        $b = $this->order(['status' => 'delivered', 'branch_id' => $this->maadi->id]);

        $this->actingAs($this->admin);

        $this->get(route('admin.orders.index'))->assertOk()->assertSee($a->fresh()->number)->assertSee($b->fresh()->number);
        $this->get(route('admin.orders.index', ['status' => 'delivered']))->assertSee($b->fresh()->number)->assertDontSee($a->fresh()->number);
        $this->get(route('admin.orders.index', ['q' => '0109999']))->assertSee($a->fresh()->number)->assertDontSee($b->fresh()->number);
        $this->get(route('admin.orders.index', ['branch_id' => $this->maadi->id]))->assertSee($b->fresh()->number)->assertDontSee($a->fresh()->number);
    }

    // ===================== Branch scoping =====================

    public function test_pharmacist_sees_only_own_branch(): void
    {
        $pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->nasr->id]);
        $mine = $this->order();
        $other = $this->order(['branch_id' => $this->maadi->id]);

        $this->actingAs($pharmacist)->get(route('admin.orders.index'))
            ->assertSee($mine->fresh()->number)->assertDontSee($other->fresh()->number);

        $this->actingAs($pharmacist)->get(route('admin.orders.show', $mine))->assertOk();
        $this->actingAs($pharmacist)->get(route('admin.orders.show', $other))->assertForbidden();
        $this->actingAs($pharmacist)->get(route('admin.orders.invoice', $other))->assertForbidden();
        $this->changeStatus($other, 'confirmed', $pharmacist)->assertForbidden();

        // وتقدر تغيّر حالة طلبات فرعها
        $this->changeStatus($mine, 'confirmed', $pharmacist)->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $mine->fresh()->status);
    }

    public function test_pharmacist_without_branch_sees_nothing(): void
    {
        $pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => null]);
        $order = $this->order();

        $this->actingAs($pharmacist)->get(route('admin.orders.index'))->assertDontSee($order->fresh()->number);
        $this->actingAs($pharmacist)->get(route('admin.orders.show', $order))->assertForbidden();
    }

    // ===================== Stock rules =====================

    public function test_confirm_deducts_stock_and_cancel_restores_it(): void
    {
        $order = $this->order();

        $this->changeStatus($order, 'confirmed')->assertSessionHasNoErrors();
        $this->assertSame(8, $this->stockOf($this->nasr, $this->panadol));
        $this->assertSame(4, $this->stockOf($this->nasr, $this->vitamin));

        // التجهيز ما بيخصمش تاني
        $this->changeStatus($order, 'processing');
        $this->assertSame(8, $this->stockOf($this->nasr, $this->panadol));

        $this->changeStatus($order, 'cancelled')->assertSessionHasNoErrors();
        $this->assertSame(10, $this->stockOf($this->nasr, $this->panadol));
        $this->assertSame(5, $this->stockOf($this->nasr, $this->vitamin));
    }

    public function test_cancelling_pending_order_does_not_touch_stock(): void
    {
        $order = $this->order();

        $this->changeStatus($order, 'cancelled');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(10, $this->stockOf($this->nasr, $this->panadol));
    }

    public function test_confirm_blocked_when_stock_insufficient_and_nothing_is_deducted(): void
    {
        $this->setStock($this->nasr, $this->vitamin, 0);
        $order = $this->order();

        $this->changeStatus($order, 'confirmed')->assertSessionHasErrors('status');

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(10, $this->stockOf($this->nasr, $this->panadol)); // ما اتخصمش جزئيًا
    }

    public function test_stock_is_taken_from_the_order_branch_only(): void
    {
        $this->setStock($this->maadi, $this->panadol, 50);
        $order = $this->order(['branch_id' => $this->maadi->id], [[$this->panadol, 3]]);

        $this->changeStatus($order, 'confirmed');

        $this->assertSame(47, $this->stockOf($this->maadi, $this->panadol));
        $this->assertSame(10, $this->stockOf($this->nasr, $this->panadol));
    }

    // ===================== Transitions =====================

    public function test_invalid_transitions_are_rejected(): void
    {
        $order = $this->order();

        $this->changeStatus($order, 'delivered')->assertSessionHasErrors('status');
        $this->changeStatus($order, 'nonsense')->assertSessionHasErrors('status');
        $this->assertSame('pending', $order->fresh()->status);

        $cancelled = $this->order(['status' => 'cancelled']);
        $this->changeStatus($cancelled, 'confirmed')->assertSessionHasErrors('status');
    }

    public function test_pickup_orders_skip_shipping(): void
    {
        $order = $this->order(['delivery_type' => 'pickup', 'status' => 'processing']);

        $this->assertNotContains('shipped', OrderStatusService::allowedNext($order));
        $this->changeStatus($order, 'shipped')->assertSessionHasErrors('status');
        $this->changeStatus($order, 'delivered')->assertSessionHasNoErrors();
    }

    public function test_full_delivery_flow_marks_paid_and_records_history(): void
    {
        $order = $this->order();

        foreach (['confirmed', 'processing', 'shipped', 'delivered'] as $s) {
            $this->changeStatus($order, $s)->assertSessionHasNoErrors();
        }

        $order->refresh();
        $this->assertSame('delivered', $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->delivered_at);
        $this->assertSame(4, $order->statusHistory()->count());
        $this->assertDatabaseHas('order_status_history', [
            'order_id' => $order->id, 'status' => 'delivered', 'changed_by' => $this->admin->id, 'note' => 'ملاحظة',
        ]);

        // مرتجع بعد التسليم: يرجّع المخزون ويسجّل استرداد
        $this->changeStatus($order, 'returned')->assertSessionHasNoErrors();
        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertSame(10, $this->stockOf($this->nasr, $this->panadol));
    }

    // ===================== Pages =====================

    public function test_show_page_renders_details_and_actions(): void
    {
        $order = $this->order();

        $this->actingAs($this->admin)->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee($order->fresh()->number)
            ->assertSee('أحمد محمود')
            ->assertSee('Panadol')
            ->assertSee(__('orders.action_confirmed'))
            ->assertSee(__('orders.action_cancelled'))
            ->assertDontSee(__('orders.action_delivered'));
    }

    public function test_invoice_renders(): void
    {
        $order = $this->order();

        $this->actingAs($this->admin)->get(route('admin.orders.invoice', $order))
            ->assertOk()->assertSee($order->fresh()->number)->assertSee('Vitamin D')->assertSee('175.00');
    }
}
