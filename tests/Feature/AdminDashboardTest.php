<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Order;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Branch $nasr;
    private Branch $maadi;
    private Product $nasrOnly;
    private Product $maadiOnly;

    protected function setUp(): void
    {
        parent::setUp();

        $branch = fn ($slug, $ar) => Branch::create([
            'name_ar' => $ar, 'name_en' => $slug, 'slug' => $slug,
            'city_ar' => 'القاهرة', 'city_en' => 'Cairo', 'address_ar' => 'x', 'address_en' => 'x',
        ]);
        $this->nasr = $branch('nasr', 'فرع مدينة نصر');
        $this->maadi = $branch('maadi', 'فرع المعادي');

        $cat = Category::create(['name_ar' => 'أدوية', 'name_en' => 'Meds', 'slug' => 'meds']);
        $product = fn ($name, $sku) => Product::create([
            'category_id' => $cat->id, 'name_ar' => $name, 'name_en' => $name, 'slug' => strtolower($sku), 'sku' => $sku, 'price' => 100,
        ]);
        $this->nasrOnly = $product('NasrProduct', 'N1');
        $this->maadiOnly = $product('MaadiProduct', 'M1');

        // منتج خلصان في كل فرع (مخزون منخفض)
        Stock::create(['branch_id' => $this->nasr->id, 'product_id' => $this->nasrOnly->id, 'quantity' => 1, 'low_stock_threshold' => 10]);
        Stock::create(['branch_id' => $this->maadi->id, 'product_id' => $this->maadiOnly->id, 'quantity' => 1, 'low_stock_threshold' => 10]);

        // طلب النهارده في كل فرع: مدينة نصر 1000، المعادي 3000
        $this->orderAt($this->nasr, $this->nasrOnly, 1000, 'أحمد');
        $this->orderAt($this->maadi, $this->maadiOnly, 3000, 'منى');
    }

    private function orderAt(Branch $branch, Product $product, float $total, string $name): Order
    {
        $customer = User::factory()->create(['role' => 'customer', 'name' => $name]);
        $order = Order::create([
            'user_id' => $customer->id, 'branch_id' => $branch->id, 'status' => 'pending',
            'customer_name' => $name, 'customer_phone' => '010', 'subtotal' => $total, 'total' => $total,
        ]);
        $order->items()->create([
            'product_id' => $product->id, 'product_name' => $product->name_ar,
            'unit_price' => $total, 'quantity' => 1, 'total' => $total,
        ]);
        Prescription::create(['user_id' => $customer->id, 'branch_id' => $branch->id, 'image' => 'x.jpg']);

        return $order;
    }

    public function test_admin_sees_all_branches(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['orders_today'] === 2 && $s['revenue_month'] == 4000 && $s['customers'] === 2)
            ->assertViewHas('lowStockCount', 2)
            ->assertViewHas('isBranchScoped', false)
            ->assertSee('NasrProduct')->assertSee('MaadiProduct')
            ->assertSee(__('admin.all_branches'));
    }

    public function test_deleted_products_drop_out_of_low_stock(): void
    {
        $this->maadiOnly->delete(); // soft delete، ومخزونه لسه موجود

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.dashboard'))->assertOk()
            ->assertSee('NasrProduct')->assertViewHas('lowStockCount', 1);
    }

    public function test_pharmacist_sees_only_own_branch(): void
    {
        $pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->nasr->id]);

        $response = $this->actingAs($pharmacist)->get(route('admin.dashboard'))->assertOk();

        $response
            ->assertViewHas('stats', fn ($s) => $s['orders_today'] === 1 && $s['revenue_month'] == 1000 && $s['customers'] === 1 && $s['customers_new'] === 1)
            ->assertViewHas('lowStockCount', 1)
            ->assertViewHas('recentOrders', fn ($orders) => $orders->pluck('branch_id')->unique()->all() === [$this->nasr->id])
            ->assertViewHas('topProducts', fn ($rows) => $rows->pluck('product_id')->all() === [$this->nasrOnly->id])
            ->assertViewHas('chart', fn ($c) => array_sum($c['orders']->all()) === 1)
            ->assertViewHas('activity', fn ($a) => $a->where('key', 'act_new_customer')->isEmpty() && $a->where('key', 'act_prescription')->count() === 1)
            ->assertSee(__('admin.dashboard_branch_scope', ['branch' => 'فرع مدينة نصر']))
            ->assertSee('NasrProduct')
            ->assertDontSee('MaadiProduct')
            ->assertDontSee('منى');
    }

    public function test_pharmacist_without_branch_sees_no_data(): void
    {
        $pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => null]);

        $this->actingAs($pharmacist)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['orders_today'] === 0 && $s['revenue_month'] == 0 && $s['customers'] === 0)
            ->assertViewHas('lowStockCount', 0)
            ->assertSee(__('admin.dashboard_no_branch'))
            ->assertDontSee('NasrProduct')
            ->assertDontSee('MaadiProduct');
    }
}
