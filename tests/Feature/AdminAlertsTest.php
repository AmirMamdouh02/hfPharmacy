<?php

namespace Tests\Feature;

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
use Tests\TestCase;

class AdminAlertsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pharmacist;
    private Branch $nasr;
    private Branch $maadi;
    private Category $cat;

    protected function setUp(): void
    {
        parent::setUp();
        $branch = fn ($slug) => Branch::create([
            'name_ar' => "فرع $slug", 'name_en' => $slug, 'slug' => $slug,
            'city_ar' => 'x', 'city_en' => 'x', 'address_ar' => 'x', 'address_en' => 'x',
        ]);
        $this->nasr = $branch('nasr');
        $this->maadi = $branch('maadi');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->nasr->id]);
        $this->cat = Category::create(['name_ar' => 'x', 'name_en' => 'x', 'slug' => 'x']);
    }

    private function product(string $name): Product
    {
        return Product::create(['category_id' => $this->cat->id, 'name_ar' => $name, 'name_en' => $name, 'slug' => strtolower($name), 'sku' => $name, 'price' => 10]);
    }

    private function stock(Product $p, Branch $b, int $qty, ?string $expiry = null, int $threshold = 10): void
    {
        Stock::create(['branch_id' => $b->id, 'product_id' => $p->id, 'quantity' => $qty, 'low_stock_threshold' => $threshold, 'expiry_date' => $expiry]);
    }

    private function order(Branch $b, string $status = 'pending', $at = null): Order
    {
        $u = User::factory()->create();
        $o = Order::create(['user_id' => $u->id, 'branch_id' => $b->id, 'status' => $status, 'customer_name' => 'x', 'customer_phone' => '0', 'subtotal' => 1, 'total' => 1]);
        $o->forceFill(['created_at' => $at ?? now()])->saveQuietly();

        return $o;
    }

    private function alerts(User $u): array
    {
        return collect((new AdminAlerts($u))->all())->keyBy('key')->all();
    }

    public function test_no_alerts_when_everything_is_fine(): void
    {
        $this->stock($this->product('OK'), $this->nasr, 50, now()->addYear()->toDateString());

        $this->assertSame(0, (new AdminAlerts($this->admin))->toArray()['count']);
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertSee(__('alerts.empty'));
    }

    public function test_pending_orders_with_late_flag(): void
    {
        $this->order($this->nasr);
        $this->order($this->nasr, at: now()->subHours(2));
        $this->order($this->nasr, 'delivered');

        $a = $this->alerts($this->admin)['orders_pending'];
        $this->assertSame(2, $a['count']);
        $this->assertTrue($a['urgent']);
        $this->assertSame(__('alerts.late', ['count' => 1]), $a['sub']);
    }

    public function test_stock_conditions(): void
    {
        $this->stock($this->product('Out'), $this->nasr, 0);
        $this->stock($this->product('Low'), $this->nasr, 3);
        $this->stock($this->product('Expiring'), $this->nasr, 20, now()->addDays(30)->toDateString());
        $this->stock($this->product('Expired'), $this->nasr, 5, now()->subDay()->toDateString(), 2);
        $this->stock($this->product('ExpiredEmpty'), $this->nasr, 0, now()->subDay()->toDateString()); // خلص ومنتهي: يتحسب نفد بس

        $a = $this->alerts($this->admin);
        $this->assertSame(2, $a['out_of_stock']['count']);
        $this->assertSame(1, $a['low_stock']['count']);
        $this->assertSame(1, $a['expiring']['count']);
        $this->assertSame(1, $a['expired']['count']);
        $this->assertTrue($a['expired']['urgent']);

        // المدة من الإعدادات
        Setting::set('expiry_alert_days', 10);
        $this->assertArrayNotHasKey('expiring', $this->alerts($this->admin));
    }

    public function test_product_counted_once_across_branches_and_inactive_ignored(): void
    {
        $p = $this->product('Multi');
        $this->stock($p, $this->nasr, 0);
        $this->stock($p, $this->maadi, 0);
        $off = $this->product('Off');
        $off->update(['is_active' => false]);
        $this->stock($off, $this->nasr, 0);

        $this->assertSame(1, $this->alerts($this->admin)['out_of_stock']['count']);
    }

    public function test_pharmacist_only_sees_own_branch(): void
    {
        $this->order($this->maadi);
        $this->stock($this->product('MaadiOut'), $this->maadi, 0);
        Prescription::create(['user_id' => User::factory()->create()->id, 'branch_id' => $this->maadi->id, 'image' => 'x']);
        User::factory()->create(['role' => 'pharmacist', 'branch_id' => null]);

        $this->assertSame([], $this->alerts($this->pharmacist));

        // روشتة من غير فرع بتظهر له
        Prescription::create(['user_id' => User::factory()->create()->id, 'branch_id' => null, 'image' => 'x']);
        $this->assertSame(1, $this->alerts($this->pharmacist)['prescriptions']['count']);

        // والأدمن بيشوف كله + تنبيهات الأدمن
        $a = $this->alerts($this->admin);
        $this->assertSame(1, $a['orders_pending']['count']);
        $this->assertSame(2, $a['prescriptions']['count']);
        $this->assertSame(1, $a['staff_no_branch']['count']);
    }

    public function test_expiring_coupons_for_admin(): void
    {
        Coupon::create(['code' => 'SOON', 'type' => 'fixed', 'value' => 5, 'expires_at' => now()->addDays(2)]);
        Coupon::create(['code' => 'LATER', 'type' => 'fixed', 'value' => 5, 'expires_at' => now()->addDays(20)]);

        $this->assertSame(1, $this->alerts($this->admin)['coupons_expiring']['count']);
        $this->assertArrayNotHasKey('coupons_expiring', $this->alerts($this->pharmacist));
    }

    public function test_urgent_alerts_come_first(): void
    {
        $this->stock($this->product('Low'), $this->nasr, 3);
        $this->stock($this->product('Out'), $this->nasr, 0);

        $items = (new AdminAlerts($this->admin))->all();
        $this->assertSame('out_of_stock', $items->first()['key']);
    }

    public function test_json_endpoint_and_header(): void
    {
        $this->order($this->nasr, at: now()->subHours(3));

        $this->actingAs($this->admin)->getJson(route('admin.alerts'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('count', 1)
            ->assertJsonPath('urgent', 1)
            ->assertJsonPath('items.0.key', 'orders_pending')
            ->assertJsonPath('items.0.url', route('admin.orders.index', ['status' => 'pending']));

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertSee('id="alerts-badge"', false)
            ->assertSee(__('alerts.orders_pending', ['count' => 1]));

        $this->get(route('admin.alerts'))->assertOk(); // لسه مسجّل
        auth()->logout();
        $this->getJson(route('admin.alerts'))->assertUnauthorized();
    }

    public function test_alert_links_match_product_filters(): void
    {
        $out = $this->product('OutP');
        $low = $this->product('LowP');
        $exp = $this->product('ExpP');
        $this->stock($out, $this->nasr, 0);
        $this->stock($low, $this->nasr, 3);
        $this->stock($exp, $this->nasr, 30, now()->addDays(20)->toDateString());
        $this->stock($this->product('FineP'), $this->nasr, 100, now()->addYear()->toDateString());

        foreach (['out' => $out, 'low' => $low, 'expiring' => $exp] as $filter => $p) {
            $this->actingAs($this->admin)->get(route('admin.products.index', ['stock' => $filter]))
                ->assertViewHas('products', fn ($list) => $list->pluck('id')->all() === [$p->id]);
        }
    }

    public function test_pharmacist_product_stock_is_own_branch(): void
    {
        $p = $this->product('Shared');
        $this->stock($p, $this->nasr, 4);
        $this->stock($p, $this->maadi, 100);

        $this->actingAs($this->pharmacist)->get(route('admin.products.index'))
            ->assertViewHas('products', fn ($list) => (int) $list->first()->total_stock === 4);

        $this->actingAs($this->admin)->get(route('admin.products.index'))
            ->assertViewHas('products', fn ($list) => (int) $list->first()->total_stock === 104);
    }
}
