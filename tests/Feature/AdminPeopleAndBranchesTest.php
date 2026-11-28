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
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPeopleAndBranchesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Main Admin']);
        $this->branch = $this->makeBranch('nasr');
    }

    private function makeBranch(string $slug, array $attrs = []): Branch
    {
        return Branch::create(array_merge([
            'name_ar' => "فرع $slug", 'name_en' => "$slug Branch", 'slug' => $slug,
            'city_ar' => 'القاهرة', 'city_en' => 'Cairo', 'address_ar' => 'x', 'address_en' => 'x',
        ], $attrs));
    }

    private function orderFor(User $customer, string $status = 'delivered', float $total = 100, ?Branch $branch = null): Order
    {
        return Order::create([
            'user_id' => $customer->id, 'branch_id' => ($branch ?? $this->branch)->id, 'status' => $status,
            'customer_name' => $customer->name, 'customer_phone' => '010', 'subtotal' => $total, 'total' => $total,
        ]);
    }

    public function test_all_three_sections_are_admin_only(): void
    {
        $pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->branch->id]);

        foreach (['admin.customers.index', 'admin.branches.index', 'admin.staff.index'] as $route) {
            $this->actingAs($pharmacist)->get(route($route))->assertForbidden();
            $this->actingAs($this->admin)->get(route($route))->assertOk();
        }
    }

    // ===================== Customers =====================

    public function test_customer_list_stats_search_and_sort(): void
    {
        $big = User::factory()->create(['name' => 'Big Spender', 'phone' => '01011112222']);
        $small = User::factory()->create(['name' => 'Small Buyer']);
        $this->orderFor($big, total: 900);
        $this->orderFor($big, total: 600);
        $this->orderFor($big, 'cancelled', 5000); // الملغي ما بيتحسبش
        $this->orderFor($small, total: 50);

        $this->actingAs($this->admin)->get(route('admin.customers.index', ['sort' => 'spent']))
            ->assertOk()
            ->assertSeeInOrder(['Big Spender', 'Small Buyer'])
            ->assertViewHas('customers', fn ($p) => (float) $p->first()->spent === 1500.0 && $p->first()->orders_count === 3);

        $this->actingAs($this->admin)->get(route('admin.customers.index', ['q' => '0101111']))
            ->assertViewHas('customers', fn ($p) => $p->pluck('id')->all() === [$big->id]);

        // الموظفين مش بيظهروا في العملاء
        $this->actingAs($this->admin)->get(route('admin.customers.index'))
            ->assertViewHas('customers', fn ($p) => ! $p->pluck('id')->contains($this->admin->id));
    }

    public function test_customer_profile(): void
    {
        $customer = User::factory()->create(['name' => 'Mona']);
        $order = $this->orderFor($customer, total: 300);
        $order->items()->create(['product_name' => 'Concor 5mg', 'unit_price' => 100, 'quantity' => 3, 'total' => 300]);
        Prescription::create(['user_id' => $customer->id, 'branch_id' => $this->branch->id, 'image' => 'x.png']);

        $this->actingAs($this->admin)->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Mona')
            ->assertSee($order->fresh()->number)
            ->assertSee('Concor 5mg')
            ->assertSee('RX-')
            ->assertViewHas('stats', fn ($s) => $s['orders'] === 1 && (float) $s['spent'] === 300.0);

        // صفحة العميل مش بتفتح لحساب موظف
        $this->actingAs($this->admin)->get(route('admin.customers.show', $this->admin))->assertNotFound();
    }

    public function test_block_and_unblock_customer(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.customers.toggle', $customer))->assertSessionHas('success');
        $this->assertFalse($customer->fresh()->is_active);

        $this->actingAs($this->admin)->patch(route('admin.customers.toggle', $customer));
        $this->assertTrue($customer->fresh()->is_active);
    }

    // ===================== Branches =====================

    public function test_create_branch_creates_zero_stock_rows(): void
    {
        $cat = Category::create(['name_ar' => 'x', 'name_en' => 'x', 'slug' => 'x']);
        $p = Product::create(['category_id' => $cat->id, 'name_ar' => 'a', 'name_en' => 'a', 'slug' => 'a', 'sku' => 'A', 'price' => 1]);

        $this->actingAs($this->admin)->post(route('admin.branches.store'), [
            'name_ar' => 'فرع التجمع', 'name_en' => 'Fifth Settlement', 'city_ar' => 'القاهرة', 'city_en' => 'Cairo',
            'address_ar' => 'التسعين', 'address_en' => '90th St', 'phone' => '0225000000',
            'delivery_fee' => 40, 'latitude' => 30.0, 'longitude' => 31.4, 'is_active' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.branches.index'));

        $branch = Branch::where('slug', 'fifth-settlement')->firstOrFail();
        $this->assertSame('40.00', $branch->delivery_fee);
        $this->assertDatabaseHas('branch_product', ['branch_id' => $branch->id, 'product_id' => $p->id, 'quantity' => 0]);
    }

    public function test_branch_validation(): void
    {
        $this->actingAs($this->admin)->post(route('admin.branches.store'), [
            'name_ar' => '', 'name_en' => 'X', 'city_ar' => 'x', 'city_en' => 'x', 'address_ar' => 'x', 'address_en' => 'x',
            'latitude' => 120, 'phone' => 'abc',
        ])->assertSessionHasErrors(['name_ar', 'latitude', 'longitude', 'phone']);
    }

    public function test_branch_index_shows_stats(): void
    {
        $this->orderFor(User::factory()->create(), 'pending', 250);
        User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->branch->id]);

        $this->actingAs($this->admin)->get(route('admin.branches.index'))
            ->assertOk()
            ->assertViewHas('branches', fn ($b) => $b->first()->orders_month === 1
                && $b->first()->pending_orders === 1
                && $b->first()->pharmacists_count === 1
                && (float) $b->first()->revenue_month === 250.0);
    }

    public function test_branch_delete_rules(): void
    {
        $this->orderFor(User::factory()->create());
        $this->actingAs($this->admin)->delete(route('admin.branches.destroy', $this->branch))->assertSessionHas('error');
        $this->assertModelExists($this->branch);

        $withStaff = $this->makeBranch('maadi');
        User::factory()->create(['role' => 'pharmacist', 'branch_id' => $withStaff->id]);
        $this->actingAs($this->admin)->delete(route('admin.branches.destroy', $withStaff))->assertSessionHas('error');

        $empty = $this->makeBranch('empty');
        Stock::create(['branch_id' => $empty->id, 'product_id' => Product::create([
            'category_id' => Category::create(['name_ar' => 'c', 'name_en' => 'c', 'slug' => 'c'])->id,
            'name_ar' => 'p', 'name_en' => 'p', 'slug' => 'p', 'sku' => 'P', 'price' => 1,
        ])->id, 'quantity' => 5]);
        $this->actingAs($this->admin)->delete(route('admin.branches.destroy', $empty))->assertSessionHas('success');
        $this->assertModelMissing($empty);
        $this->assertDatabaseMissing('branch_product', ['branch_id' => $empty->id]);
    }

    // ===================== Staff =====================

    public function test_create_pharmacist_who_can_then_log_in(): void
    {
        $this->actingAs($this->admin)->post(route('admin.staff.store'), [
            'name' => 'د. سارة', 'email' => 'Sara@HF.test', 'phone' => '01099998888', 'role' => 'pharmacist',
            'branch_id' => $this->branch->id, 'password' => 'secret123', 'password_confirmation' => 'secret123', 'is_active' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.staff.index'));

        $sara = User::where('email', 'sara@hf.test')->firstOrFail();
        $this->assertSame('pharmacist', $sara->role);
        $this->assertSame($this->branch->id, $sara->branch_id);
        $this->assertTrue(Hash::check('secret123', $sara->password));

        auth()->logout();
        $this->post(route('admin.login.store'), ['login' => '01099998888', 'password' => 'secret123'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_staff_validation(): void
    {
        $this->actingAs($this->admin);

        // صيدلي من غير فرع
        $this->post(route('admin.staff.store'), [
            'name' => 'x', 'email' => 'x@hf.test', 'role' => 'pharmacist', 'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors('branch_id');

        // باسورد ضعيف / مش متطابق / إيميل مكرر
        $this->post(route('admin.staff.store'), [
            'name' => 'x', 'email' => $this->admin->email, 'role' => 'admin', 'password' => 'short', 'password_confirmation' => 'other',
        ])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_admin_role_clears_branch_and_password_optional_on_edit(): void
    {
        $p = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->branch->id, 'password' => 'oldpass123']);

        $this->actingAs($this->admin)->put(route('admin.staff.update', $p), [
            'name' => $p->name, 'email' => $p->email, 'role' => 'admin', 'branch_id' => $this->branch->id, 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertSame('admin', $p->role);
        $this->assertNull($p->branch_id);
        $this->assertTrue(Hash::check('oldpass123', $p->password)); // الباسورد ما اتغيرش
    }

    public function test_admin_cannot_lock_themselves_out(): void
    {
        // يوقف نفسه
        $this->actingAs($this->admin)->patch(route('admin.staff.toggle', $this->admin))->assertSessionHasErrors('staff');
        $this->assertTrue($this->admin->fresh()->is_active);

        // يشيل الأدمن من نفسه
        $this->actingAs($this->admin)->put(route('admin.staff.update', $this->admin), [
            'name' => 'x', 'email' => $this->admin->email, 'role' => 'pharmacist', 'branch_id' => $this->branch->id, 'is_active' => '1',
        ])->assertSessionHasErrors('role');
        $this->assertSame('admin', $this->admin->fresh()->role);
    }

    public function test_last_active_admin_is_protected_but_others_can_be_disabled(): void
    {
        $second = User::factory()->create(['role' => 'admin']);

        // فيه أدمن تاني، فينفع نوقف الأول
        $this->actingAs($second)->patch(route('admin.staff.toggle', $this->admin))->assertSessionHasNoErrors();
        $this->assertFalse($this->admin->fresh()->is_active);

        // دلوقتي $second هو آخر أدمن مفعّل: أدمن تالت (متوقف) ما يقدرش... نجرب من أدمن جديد
        $third = User::factory()->create(['role' => 'admin']);
        $third->update(['is_active' => true]);
        $this->actingAs($third)->patch(route('admin.staff.toggle', $second))->assertSessionHasNoErrors();
        $this->actingAs($third)->put(route('admin.staff.update', $third), [
            'name' => 'x', 'email' => $third->email, 'role' => 'admin', 'is_active' => '0',
        ])->assertSessionHasErrors('role');
    }

    public function test_staff_edit_is_not_for_customers(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($this->admin)->get(route('admin.staff.edit', $customer))->assertNotFound();
    }
}
