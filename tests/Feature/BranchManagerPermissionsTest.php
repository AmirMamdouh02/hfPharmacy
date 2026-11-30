<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchManagerPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Branch $nasr;
    private Branch $zayed;
    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->nasr = $this->branch('nasr');
        $this->zayed = $this->branch('zayed');
        $this->manager = User::factory()->create(['role' => 'manager', 'branch_id' => $this->nasr->id, 'name' => 'Manager Nasr']);
    }

    private function branch(string $slug): Branch
    {
        return Branch::create([
            'name_ar' => "فرع $slug", 'name_en' => "$slug Branch", 'slug' => $slug,
            'city_ar' => 'القاهرة', 'city_en' => 'Cairo', 'address_ar' => 'x', 'address_en' => 'x',
        ]);
    }

    private function staffPayload(array $extra = []): array
    {
        return array_merge([
            'name' => 'د. منى', 'email' => 'mona@hf.test', 'role' => 'pharmacist', 'branch_id' => $this->nasr->id,
            'password' => 'secret123', 'password_confirmation' => 'secret123', 'is_active' => '1',
        ], $extra);
    }

    public function test_role_defaults_and_custom_permissions(): void
    {
        $pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->nasr->id]);
        $this->assertTrue($pharmacist->hasPermission('orders'));
        $this->assertFalse($pharmacist->hasPermission('reports'));
        $this->assertFalse($pharmacist->hasPermission('staff'));

        $this->assertTrue($this->manager->hasPermission('reports'));
        $this->assertTrue($this->manager->hasPermission('staff'));
        $this->assertTrue($this->admin->hasPermission('staff'));

        // صلاحيات مخصوصة، و"staff" ما ينفعش لصيدلي حتى لو اتحطت
        $pharmacist->update(['permissions' => ['consultations', 'staff']]);
        $this->assertSame(['consultations'], $pharmacist->fresh()->permissionList());

        $this->assertSame([], User::factory()->create(['role' => 'courier'])->permissionList());
    }

    public function test_routes_follow_permissions(): void
    {
        $limited = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->nasr->id, 'permissions' => ['consultations']]);

        $this->actingAs($limited)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($limited)->get(route('admin.consultations.index'))->assertOk();
        foreach (['admin.orders.index', 'admin.prescriptions.index', 'admin.transfers.index', 'admin.products.index', 'admin.reports.index', 'admin.staff.index'] as $route) {
            $this->actingAs($limited)->get(route($route))->assertForbidden();
        }

        foreach (['admin.orders.index', 'admin.reports.index', 'admin.staff.index', 'admin.products.index'] as $route) {
            $this->actingAs($this->manager)->get(route($route))->assertOk();
        }
        // حاجات الأدمن بس
        foreach (['admin.customers.index', 'admin.branches.index', 'admin.settings.edit', 'admin.products.create', 'admin.coupons.index'] as $route) {
            $this->actingAs($this->manager)->get(route($route))->assertForbidden();
        }
    }

    public function test_manager_can_log_in(): void
    {
        $this->manager->update(['email' => 'boss@hf.test', 'password' => 'secret123']);

        $this->post(route('admin.login.store'), ['login' => 'boss@hf.test', 'password' => 'secret123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->manager->fresh());
    }

    public function test_manager_sees_and_manages_only_own_branch_staff(): void
    {
        $mine = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->nasr->id, 'name' => 'Mine Pharmacist']);
        $other = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->zayed->id, 'name' => 'Other Pharmacist']);
        $otherManager = User::factory()->create(['role' => 'manager', 'branch_id' => $this->nasr->id, 'name' => 'Peer Manager']);

        $this->actingAs($this->manager)->get(route('admin.staff.index'))->assertOk()
            ->assertSee('Mine Pharmacist')->assertSee('Manager Nasr')
            ->assertDontSee('Other Pharmacist')->assertDontSee('Peer Manager')->assertDontSee($this->admin->name);

        $this->actingAs($this->manager)->get(route('admin.staff.edit', $mine))->assertOk();
        $this->actingAs($this->manager)->get(route('admin.staff.edit', $other))->assertForbidden();
        $this->actingAs($this->manager)->get(route('admin.staff.edit', $otherManager))->assertForbidden();
        $this->actingAs($this->manager)->get(route('admin.staff.edit', $this->admin))->assertForbidden();
        $this->actingAs($this->manager)->get(route('admin.staff.edit', $this->manager))->assertForbidden();
        $this->actingAs($this->manager)->patch(route('admin.staff.toggle', $other))->assertForbidden();

        $this->actingAs($this->manager)->patch(route('admin.staff.toggle', $mine))->assertRedirect();
        $this->assertFalse($mine->fresh()->is_active);
    }

    public function test_manager_creates_pharmacist_in_own_branch_with_limited_permissions(): void
    {
        // حتى لو بعت فرع تاني، بيتضاف لفرعه
        $this->actingAs($this->manager)->post(route('admin.staff.store'), $this->staffPayload([
            'branch_id' => $this->zayed->id, 'permissions_sent' => '1', 'permissions' => ['orders', 'consultations'],
        ]))->assertSessionHasNoErrors()->assertRedirect(route('admin.staff.index'));

        $mona = User::where('email', 'mona@hf.test')->firstOrFail();
        $this->assertSame($this->nasr->id, $mona->branch_id);
        $this->assertSame(['orders', 'consultations'], $mona->permissionList());

        // ما يقدرش يعمل أدمن أو مدير، ولا يدّي صلاحية إدارة الموظفين
        $this->actingAs($this->manager)->post(route('admin.staff.store'), $this->staffPayload(['email' => 'x@hf.test', 'role' => 'admin']))
            ->assertSessionHasErrors('role');
        $this->actingAs($this->manager)->post(route('admin.staff.store'), $this->staffPayload(['email' => 'y@hf.test', 'role' => 'manager']))
            ->assertSessionHasErrors('role');
        $this->actingAs($this->manager)->post(route('admin.staff.store'), $this->staffPayload([
            'email' => 'z@hf.test', 'permissions_sent' => '1', 'permissions' => ['orders', 'staff'],
        ]))->assertSessionHasErrors('permissions.1');
        $this->assertDatabaseMissing('users', ['email' => 'z@hf.test']);
    }

    public function test_manager_cannot_grant_what_they_lack_and_keeps_admin_grants(): void
    {
        $this->manager->update(['permissions' => ['orders', 'staff']]);
        $mine = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->nasr->id, 'permissions' => ['orders', 'reports']]);

        $payload = ['name' => $mine->name, 'email' => $mine->email, 'role' => 'pharmacist', 'is_active' => '1', 'permissions_sent' => '1'];

        $this->actingAs($this->manager)->put(route('admin.staff.update', $mine), $payload + ['permissions' => ['orders', 'prescriptions']])
            ->assertSessionHasErrors('permissions.1');

        // شال "الطلبات"، لكن "التقارير" اللي الأدمن ادّاها تفضل
        $this->actingAs($this->manager)->put(route('admin.staff.update', $mine), $payload)->assertSessionHasNoErrors();
        $this->assertSame(['reports'], $mine->fresh()->permissionList());
    }

    public function test_admin_creates_manager_and_custom_pharmacist_permissions(): void
    {
        $this->actingAs($this->admin)->post(route('admin.staff.store'), $this->staffPayload([
            'email' => 'mgr@hf.test', 'role' => 'manager', 'branch_id' => $this->zayed->id,
        ]))->assertSessionHasNoErrors();
        $mgr = User::where('email', 'mgr@hf.test')->firstOrFail();
        $this->assertSame('manager', $mgr->role);
        $this->assertSame($this->zayed->id, $mgr->branch_id);
        $this->assertNull($mgr->permissions);
        $this->assertTrue($mgr->hasPermission('staff'));

        // كل الصلاحيات متشالة = ولا صلاحية (مش الافتراضي)
        $this->actingAs($this->admin)->post(route('admin.staff.store'), $this->staffPayload(['permissions_sent' => '1']))
            ->assertSessionHasNoErrors();
        $this->assertSame([], User::where('email', 'mona@hf.test')->first()->permissionList());

        // تعديل من غير فورم الصلاحيات ما يمسحهاش
        $p = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->nasr->id, 'permissions' => ['transfers']]);
        $this->actingAs($this->admin)->put(route('admin.staff.update', $p), [
            'name' => 'New Name', 'email' => $p->email, 'role' => 'pharmacist', 'branch_id' => $this->nasr->id, 'is_active' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame(['transfers'], $p->fresh()->permissionList());

        // التحويل لمندوب بيمسح الصلاحيات
        $this->actingAs($this->admin)->put(route('admin.staff.update', $p), [
            'name' => 'New Name', 'phone' => '01055554444', 'role' => 'courier', 'branch_id' => $this->nasr->id, 'is_active' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertNull($p->fresh()->permissions);

        $maadi = $this->branch('maadi');
        $this->actingAs($this->admin)->get(route('admin.staff.index'))->assertOk()
            ->assertSee(__('staff.warn_no_manager', ['branch' => $maadi->name]), false)
            ->assertDontSee(__('staff.warn_no_manager', ['branch' => $this->nasr->name]), false);
    }

    public function test_manager_reports_are_locked_to_their_branch(): void
    {
        $customer = User::factory()->create();
        foreach ([[$this->nasr, 150], [$this->zayed, 999]] as [$b, $total]) {
            Order::create([
                'user_id' => $customer->id, 'branch_id' => $b->id, 'status' => 'delivered',
                'customer_name' => 'x', 'customer_phone' => '010', 'subtotal' => $total, 'total' => $total,
            ]);
        }

        $res = $this->actingAs($this->manager)->get(route('admin.reports.index', ['branch_id' => $this->zayed->id]))->assertOk();
        $this->assertSame($this->nasr->id, $res->viewData('filters')['branch_id']);
        $this->assertSame(150.0, (float) $res->viewData('kpis')['revenue']);
        $res->assertDontSee(__('admin.all_branches'));
    }

    public function test_refund_needs_permission_and_own_branch(): void
    {
        $customer = User::factory()->create();
        $make = fn (Branch $b) => Order::create([
            'user_id' => $customer->id, 'branch_id' => $b->id, 'status' => 'cancelled', 'payment_method' => 'card', 'payment_status' => 'paid',
            'customer_name' => 'x', 'customer_phone' => '010', 'subtotal' => 100, 'total' => 100,
        ]);
        $mine = $make($this->nasr);
        $theirs = $make($this->zayed);
        $pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->nasr->id]);

        $this->actingAs($pharmacist)->post(route('admin.orders.refund', $mine))->assertForbidden();
        $this->actingAs($this->manager)->post(route('admin.orders.refund', $theirs))->assertForbidden();
        $this->actingAs($this->manager)->post(route('admin.orders.refund', $mine))->assertRedirect();
    }
}
