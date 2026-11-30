<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoctorPanelTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private User $doctor;
    private User $admin;
    private Product $panadol;
    private Product $augmentin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->branch = Branch::create([
            'name_ar' => 'فرع مدينة نصر', 'name_en' => 'Nasr City', 'slug' => 'nasr',
            'city_ar' => 'القاهرة', 'city_en' => 'Cairo', 'address_ar' => 'x', 'address_en' => 'x',
        ]);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->doctor = User::factory()->create([
            'role' => 'doctor', 'name' => 'Hany', 'specialty' => 'باطنة', 'branch_id' => $this->branch->id,
            'email' => 'doc@hf.test', 'password' => 'secret123',
        ]);
        $cat = Category::create(['name_ar' => 'أدوية', 'name_en' => 'Medicines', 'slug' => 'medicines']);
        $this->panadol = Product::create(['category_id' => $cat->id, 'name_ar' => 'بانادول', 'name_en' => 'Panadol', 'slug' => 'panadol', 'sku' => 'PAN1', 'price' => 40, 'strength' => '500mg']);
        $this->augmentin = Product::create(['category_id' => $cat->id, 'name_ar' => 'أوجمنتين', 'name_en' => 'Augmentin', 'slug' => 'augmentin', 'sku' => 'AUG1', 'price' => 90, 'active_ingredient' => 'Amoxicillin']);
        Stock::create(['branch_id' => $this->branch->id, 'product_id' => $this->panadol->id, 'quantity' => 10]);
    }

    private function payload(array $extra = []): array
    {
        return array_merge([
            'patient_name' => 'منى علي', 'patient_phone' => '+20 100 123 4567', 'patient_age' => 34, 'patient_gender' => 'female',
            'visit_date' => today()->format('Y-m-d'), 'diagnosis' => 'التهاب حلق', 'notes' => 'راحة وسوائل',
            'follow_up_date' => today()->addWeek()->format('Y-m-d'),
            'items' => [
                ['product_id' => $this->augmentin->id, 'dosage' => 'قرص', 'frequency' => 'مرتين يوميًا', 'duration' => '7 أيام', 'instructions' => 'بعد الأكل'],
                ['product_id' => $this->panadol->id, 'dosage' => 'قرص', 'frequency' => 'عند اللزوم'],
                ['product_id' => '', 'dosage' => 'سطر فاضي'],
            ],
        ], $extra);
    }

    public function test_doctor_logs_in_to_own_panel_and_cannot_open_admin(): void
    {
        $this->post(route('admin.login.store'), ['login' => 'doc@hf.test', 'password' => 'secret123'])
            ->assertRedirect(route('doctor.home'));

        $this->get(route('doctor.home'))->assertOk()->assertSee(__('visits.new'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('doctor.home'));
        $this->get(route('admin.orders.index'))->assertRedirect(route('doctor.home'));
    }

    public function test_others_cannot_open_doctor_panel(): void
    {
        $this->get(route('doctor.home'))->assertRedirect(route('admin.login'));
        $this->actingAs($this->admin)->get(route('doctor.home'))->assertRedirect(route('admin.dashboard'));
        $this->actingAs(User::factory()->create())->get(route('doctor.home'))->assertRedirect(route('admin.login'));

        $this->doctor->update(['is_active' => false]);
        $this->actingAs($this->doctor)->get(route('doctor.home'))->assertRedirect(route('admin.login'));
    }

    public function test_doctor_creates_visit_with_medicines_and_prints_prescription(): void
    {
        $customer = User::factory()->create(['phone' => '01001234567']);

        $res = $this->actingAs($this->doctor)->post(route('doctor.visits.store'), $this->payload(['print' => '1']))
            ->assertSessionHasNoErrors();

        $visit = Visit::firstOrFail();
        $res->assertRedirect(route('doctor.visits.show', [$visit, 'print' => 1]));

        $this->assertSame($this->doctor->id, $visit->doctor_id);
        $this->assertSame($this->branch->id, $visit->branch_id);
        $this->assertSame('01001234567', $visit->patient_phone);
        $this->assertSame($customer->id, $visit->user_id);
        $this->assertCount(2, $visit->items);
        $this->assertSame('أوجمنتين', $visit->items[0]->product_name);
        $this->assertSame('بانادول 500mg', $visit->items[1]->product_name);

        $this->actingAs($this->doctor)->get(route('doctor.visits.show', $visit))->assertOk()
            ->assertSee('منى علي')->assertSee('التهاب حلق')->assertSee('أوجمنتين')->assertSee('مرتين يوميًا')
            ->assertSee('rx-paper', false)->assertSee($visit->number);
    }

    public function test_visit_validation(): void
    {
        $this->actingAs($this->doctor)->post(route('doctor.visits.store'), $this->payload([
            'patient_name' => '', 'diagnosis' => '', 'items' => [], 'visit_date' => today()->addDay()->format('Y-m-d'),
        ]))->assertSessionHasErrors(['patient_name', 'diagnosis', 'items', 'visit_date']);

        $this->actingAs($this->doctor)->post(route('doctor.visits.store'), $this->payload([
            'items' => [['product_id' => 999999]],
        ]))->assertSessionHasErrors('items.0.product_id');

        $this->actingAs($this->doctor)->post(route('doctor.visits.store'), $this->payload([
            'follow_up_date' => today()->subDay()->format('Y-m-d'),
        ]))->assertSessionHasErrors('follow_up_date');

        $this->assertSame(0, Visit::count());
    }

    public function test_doctor_only_sees_and_edits_own_visits(): void
    {
        $this->actingAs($this->doctor)->post(route('doctor.visits.store'), $this->payload());
        $mine = Visit::firstOrFail();

        $other = User::factory()->create(['role' => 'doctor', 'name' => 'Other Doc']);
        $theirs = $other->visits()->create([
            'patient_name' => 'Secret Patient', 'patient_phone' => '01099999999', 'visit_date' => today(), 'diagnosis' => 'x',
        ]);

        $this->actingAs($this->doctor)->get(route('doctor.visits.index'))->assertOk()
            ->assertSee('منى علي')->assertDontSee('Secret Patient');
        $this->actingAs($this->doctor)->get(route('doctor.visits.show', $theirs))->assertForbidden();
        $this->actingAs($this->doctor)->get(route('doctor.visits.edit', $theirs))->assertForbidden();
        $this->actingAs($this->doctor)->put(route('doctor.visits.update', $theirs), $this->payload())->assertForbidden();

        // تعديل الكشف بتاعه: العلاج بيتبدّل
        $this->actingAs($this->doctor)->get(route('doctor.visits.edit', $mine))->assertOk()->assertSee('أوجمنتين');
        $this->actingAs($this->doctor)->put(route('doctor.visits.update', $mine), $this->payload([
            'diagnosis' => 'نزلة برد', 'items' => [['product_id' => $this->panadol->id, 'frequency' => '3 مرات يوميًا']],
        ]))->assertSessionHasNoErrors()->assertRedirect(route('doctor.visits.show', $mine));
        $this->assertSame('نزلة برد', $mine->fresh()->diagnosis);
        $this->assertSame(['بانادول 500mg'], $mine->fresh()->items->pluck('product_name')->all());

        // بحث
        $this->actingAs($this->doctor)->get(route('doctor.visits.index', ['q' => $mine->number]))->assertOk()->assertSee('منى علي');
        $this->actingAs($this->doctor)->get(route('doctor.visits.index', ['q' => 'مش موجود']))->assertOk()->assertDontSee('منى علي');
    }

    public function test_medicine_search_and_returning_patient_lookup(): void
    {
        $this->actingAs($this->doctor)->getJson(route('doctor.products.search', ['q' => 'amox']))->assertOk()
            ->assertJsonCount(1)->assertJsonPath('0.name', 'أوجمنتين')->assertJsonPath('0.stock', 0);
        $this->actingAs($this->doctor)->getJson(route('doctor.products.search', ['q' => 'بانا']))->assertOk()
            ->assertJsonPath('0.stock', 10);
        $this->actingAs($this->doctor)->getJson(route('doctor.products.search', ['q' => 'a']))->assertOk()->assertJsonCount(0);

        $this->actingAs($this->doctor)->getJson(route('doctor.patient', ['phone' => '01001234567']))->assertOk()->assertExactJson([]);
        $this->actingAs($this->doctor)->post(route('doctor.visits.store'), $this->payload());
        $this->actingAs($this->doctor)->getJson(route('doctor.patient', ['phone' => '+201001234567']))->assertOk()
            ->assertJsonPath('name', 'منى علي')->assertJsonPath('count', 1)->assertJsonPath('gender', 'female');

        // دكتور تاني ما يشوفش مرضى زميله
        $other = User::factory()->create(['role' => 'doctor']);
        $this->actingAs($other)->getJson(route('doctor.patient', ['phone' => '01001234567']))->assertOk()->assertExactJson([]);
    }

    public function test_admin_sees_doctors_with_details_and_all_visits(): void
    {
        $this->actingAs($this->doctor)->post(route('doctor.visits.store'), $this->payload());
        $visit = Visit::firstOrFail();

        $this->actingAs($this->admin)->get(route('admin.doctors.index'))->assertOk()
            ->assertSee('Hany')->assertSee('باطنة');
        $this->actingAs($this->admin)->get(route('admin.doctors.show', $this->doctor))->assertOk()
            ->assertSee('منى علي')->assertSee('أوجمنتين')->assertSee($visit->number);
        $this->actingAs($this->admin)->get(route('admin.visits.index', ['doctor_id' => $this->doctor->id]))->assertOk()->assertSee('منى علي');
        $this->actingAs($this->admin)->get(route('admin.visits.show', $visit))->assertOk()
            ->assertSee('التهاب حلق')->assertSee('بعد الأكل')->assertSee('rx-paper', false);
        $this->actingAs($this->admin)->get(route('admin.doctors.show', $this->admin))->assertNotFound();

        // مدير الفرع والصيدلي ما يشوفوش صفحة الأطباء
        $manager = User::factory()->create(['role' => 'manager', 'branch_id' => $this->branch->id]);
        $this->actingAs($manager)->get(route('admin.doctors.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.visits.show', $visit))->assertForbidden();
    }

    public function test_admin_creates_doctor_account_from_staff_page(): void
    {
        $this->actingAs($this->admin)->get(route('admin.staff.create', ['role' => 'doctor']))->assertOk()
            ->assertSee('id="role-doctor"', false)->assertSee('name="specialty"', false);

        $this->actingAs($this->admin)->post(route('admin.staff.store'), [
            'name' => 'د. سامي', 'email' => 'sami@hf.test', 'role' => 'doctor', 'specialty' => 'أطفال',
            'password' => 'secret123', 'password_confirmation' => 'secret123', 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $sami = User::where('email', 'sami@hf.test')->firstOrFail();
        $this->assertSame('doctor', $sami->role);
        $this->assertSame('أطفال', $sami->specialty);
        $this->assertNull($sami->branch_id);
        $this->assertNull($sami->permissions);

        // مدير الفرع ما يقدرش يعمل دكتور
        $manager = User::factory()->create(['role' => 'manager', 'branch_id' => $this->branch->id]);
        $this->actingAs($manager)->post(route('admin.staff.store'), [
            'name' => 'x', 'email' => 'x@hf.test', 'role' => 'doctor', 'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors('role');
    }
}
