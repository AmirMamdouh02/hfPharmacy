<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCouponTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->branch = Branch::create([
            'name_ar' => 'فرع', 'name_en' => 'B', 'slug' => 'b',
            'city_ar' => 'x', 'city_en' => 'x', 'address_ar' => 'x', 'address_en' => 'x',
        ]);
    }

    private function coupon(array $attrs = []): Coupon
    {
        static $n = 0;
        $n++;

        return Coupon::create(array_merge(['code' => "CODE$n", 'type' => 'percent', 'value' => 10], $attrs));
    }

    private function useCoupon(Coupon $coupon, ?User $user = null, string $status = 'delivered', float $discount = 20, float $total = 180): Order
    {
        $user ??= User::factory()->create();

        return Order::create([
            'user_id' => $user->id, 'branch_id' => $this->branch->id, 'coupon_id' => $coupon->id, 'status' => $status,
            'customer_name' => $user->name, 'customer_phone' => '010', 'subtotal' => $total + $discount, 'discount' => $discount, 'total' => $total,
        ]);
    }

    // ===================== Access =====================

    public function test_only_admin_can_manage_coupons(): void
    {
        $pharmacist = User::factory()->create(['role' => 'pharmacist']);

        $this->actingAs($pharmacist)->get(route('admin.coupons.index'))->assertForbidden();
        $this->actingAs($pharmacist)->post(route('admin.coupons.store'), ['code' => 'X1', 'type' => 'fixed', 'value' => 5])->assertForbidden();
    }

    // ===================== Create / validate =====================

    public function test_admin_creates_percent_coupon(): void
    {
        $this->actingAs($this->admin)->post(route('admin.coupons.store'), [
            'code' => ' summer20 ', 'type' => 'percent', 'value' => 20, 'max_discount' => 150,
            'min_order_total' => 300, 'usage_limit' => 100, 'per_user_limit' => 2,
            'expires_at' => now()->addMonth()->format('Y-m-d\TH:i'), 'is_active' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.coupons.index'));

        $c = Coupon::firstOrFail();
        $this->assertSame('SUMMER20', $c->code);
        $this->assertSame('150.00', $c->max_discount);
        $this->assertSame(2, $c->per_user_limit);
        $this->assertSame('active', $c->state());
    }

    public function test_fixed_coupon_drops_max_discount(): void
    {
        $this->actingAs($this->admin)->post(route('admin.coupons.store'), [
            'code' => 'HF50', 'type' => 'fixed', 'value' => 50, 'max_discount' => 999,
        ])->assertSessionHasNoErrors();

        $this->assertNull(Coupon::firstOrFail()->max_discount);
    }

    public function test_validation(): void
    {
        $this->coupon(['code' => 'TAKEN']);
        $this->actingAs($this->admin);

        $this->post(route('admin.coupons.store'), ['code' => 'taken', 'type' => 'fixed', 'value' => 5])
            ->assertSessionHasErrors('code');
        $this->post(route('admin.coupons.store'), ['code' => 'BAD CODE!', 'type' => 'fixed', 'value' => 5])
            ->assertSessionHasErrors('code');
        $this->post(route('admin.coupons.store'), ['code' => 'PCT', 'type' => 'percent', 'value' => 150])
            ->assertSessionHasErrors('value');
        $this->post(route('admin.coupons.store'), ['code' => 'ZERO', 'type' => 'fixed', 'value' => 0])
            ->assertSessionHasErrors('value');
        $this->post(route('admin.coupons.store'), [
            'code' => 'DATES', 'type' => 'fixed', 'value' => 5,
            'starts_at' => now()->addDays(5)->format('Y-m-d\TH:i'), 'expires_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('expires_at');
        $this->post(route('admin.coupons.store'), [
            'code' => 'PAST', 'type' => 'fixed', 'value' => 5, 'expires_at' => now()->subDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('expires_at');

        $this->assertSame(1, Coupon::count());
    }

    public function test_update_keeps_own_code_allowed(): void
    {
        $c = $this->coupon(['code' => 'KEEP']);

        $this->actingAs($this->admin)->put(route('admin.coupons.update', $c), [
            'code' => 'KEEP', 'type' => 'fixed', 'value' => 30,
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.coupons.edit', $c));

        $this->assertSame('fixed', $c->fresh()->type);
    }

    // ===================== States =====================

    public function test_states(): void
    {
        $this->assertSame('active', $this->coupon()->state());
        $this->assertSame('inactive', $this->coupon(['is_active' => false])->state());
        $this->assertSame('scheduled', $this->coupon(['starts_at' => now()->addDay()])->state());
        $this->assertSame('expired', $this->coupon(['expires_at' => now()->subMinute()])->state());

        $limited = $this->coupon(['usage_limit' => 2]);
        $this->useCoupon($limited);
        $this->useCoupon($limited, status: 'cancelled'); // الملغي ما بيتحسبش
        $this->assertSame('active', $limited->fresh()->state());
        $this->useCoupon($limited);
        $this->assertSame('exhausted', $limited->fresh()->state());
    }

    public function test_index_filters_by_state_and_shows_totals(): void
    {
        $active = $this->coupon(['code' => 'ACTIVE1']);
        $this->coupon(['code' => 'OLD1', 'expires_at' => now()->subDay()]);
        $this->useCoupon($active, discount: 40, total: 360);

        $this->actingAs($this->admin)->get(route('admin.coupons.index', ['state' => 'expired']))
            ->assertOk()
            ->assertViewHas('coupons', fn ($c) => $c->pluck('code')->all() === ['OLD1'])
            ->assertViewHas('totals', fn ($t) => $t['uses'] === 1 && (float) $t['discount'] === 40.0);
    }

    // ===================== Discount math =====================

    public function test_discount_calculation(): void
    {
        $pct = $this->coupon(['type' => 'percent', 'value' => 10, 'max_discount' => 100, 'min_order_total' => 200]);
        $this->assertSame(0.0, $pct->discountFor(150));    // أقل من الحد الأدنى
        $this->assertSame(30.0, $pct->discountFor(300));   // 10%
        $this->assertSame(100.0, $pct->discountFor(5000)); // السقف

        $fixed = $this->coupon(['type' => 'fixed', 'value' => 50]);
        $this->assertSame(50.0, $fixed->discountFor(400));
        $this->assertSame(30.0, $fixed->discountFor(30));  // ما يزيدش عن قيمة الطلب
    }

    public function test_per_user_limit(): void
    {
        $c = $this->coupon(['per_user_limit' => 1]);
        $user = User::factory()->create();

        $this->assertTrue($c->isValidFor(100, $user));
        $this->useCoupon($c, $user);
        $this->assertFalse($c->fresh()->isValidFor(100, $user));
        $this->assertTrue($c->fresh()->isValidFor(100, User::factory()->create()));
    }

    // ===================== Delete / toggle =====================

    public function test_cannot_delete_used_coupon(): void
    {
        $c = $this->coupon();
        $this->useCoupon($c, status: 'cancelled');

        $this->actingAs($this->admin)->delete(route('admin.coupons.destroy', $c))->assertSessionHas('error');
        $this->assertModelExists($c);
    }

    public function test_delete_unused_and_toggle(): void
    {
        $c = $this->coupon();

        $this->actingAs($this->admin)->patch(route('admin.coupons.toggle', $c));
        $this->assertFalse($c->fresh()->is_active);

        $this->actingAs($this->admin)->delete(route('admin.coupons.destroy', $c))->assertSessionHas('success');
        $this->assertModelMissing($c);
    }

    public function test_edit_page_shows_stats(): void
    {
        $c = $this->coupon(['code' => 'STATS']);
        $order = $this->useCoupon($c, discount: 25, total: 275);

        $this->actingAs($this->admin)->get(route('admin.coupons.edit', $c))
            ->assertOk()
            ->assertSee('STATS')
            ->assertSee($order->fresh()->number)
            ->assertSee('275');
    }
}
