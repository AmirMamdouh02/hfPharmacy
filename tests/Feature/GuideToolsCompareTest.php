<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\HealthConcern;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use App\Support\Compare;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuideToolsCompareTest extends TestCase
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
            'working_hours' => '24/7', 'delivery_fee' => 25,
        ]);
        $parent = Category::create(['name_ar' => 'الأدوية', 'name_en' => 'Medicines', 'slug' => 'medicines', 'icon' => 'bi-capsule']);
        $this->cat = Category::create(['parent_id' => $parent->id, 'name_ar' => 'البرد والإنفلونزا', 'name_en' => 'Cold & Flu', 'slug' => 'cold-flu-cat']);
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

    private function concern(array $attrs = []): HealthConcern
    {
        return HealthConcern::create(array_merge([
            'slug' => 'cold-flu', 'name_ar' => 'البرد', 'name_en' => 'Cold', 'icon' => 'bi-lungs',
            'summary_ar' => 'ملخص البرد', 'body_ar' => "## نصيحة مهمة\n\nاشرب سوايل.", 'sort_order' => 1,
        ], $attrs));
    }

    // ===================== Guide =====================

    public function test_guide_lists_active_concerns_only(): void
    {
        $this->concern();
        $this->concern(['slug' => 'secret', 'name_ar' => 'مخفية', 'is_active' => false]);

        $this->get(route('store.guide'))->assertOk()
            ->assertSee('البرد')->assertDontSee('مخفية')
            ->assertSee(route('store.guide.show', 'cold-flu'), false);
    }

    public function test_concern_page_shows_advice_and_only_visible_products(): void
    {
        $c = $this->concern();
        $shown = $this->product('Congestal');
        $off = $this->product('Old Syrup', ['is_active' => false]);
        $c->products()->sync([$shown->id => ['sort' => 0], $off->id => ['sort' => 1]]);

        $this->get(route('store.guide.show', 'cold-flu'))->assertOk()
            ->assertSee('<h2>نصيحة مهمة</h2>', false)
            ->assertSee('Congestal عربي')
            ->assertDontSee('Old Syrup عربي')
            ->assertSee('MedicalWebPage', false);
    }

    public function test_concern_body_html_is_stripped(): void
    {
        $this->concern(['body_ar' => "<script>alert(1)</script>\n\n**آمن**"]);

        $this->get(route('store.guide.show', 'cold-flu'))->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('<strong>آمن</strong>', false);
    }

    public function test_hidden_or_missing_concern_is_404(): void
    {
        $this->concern(['is_active' => false]);
        $this->get(route('store.guide.show', 'cold-flu'))->assertNotFound();
        $this->get(route('store.guide.show', 'nope'))->assertNotFound();
    }

    public function test_home_shows_concerns_and_sitemap_lists_guide(): void
    {
        $this->concern();

        $this->get(route('store.home'))->assertOk()->assertSee(route('store.guide.show', 'cold-flu'), false);
        $this->get(route('sitemap'))->assertOk()
            ->assertSee(route('store.guide.show', 'cold-flu'), false)
            ->assertSee(route('store.tools'), false);
    }

    public function test_admin_can_create_update_and_delete_a_concern(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $a = $this->product('Panadol');
        $b = $this->product('Otrivin');

        $this->actingAs($admin)->get(route('admin.concerns.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.concerns.create'))->assertOk();

        $this->actingAs($admin)->post(route('admin.concerns.store'), [
            'name_ar' => 'الصداع', 'name_en' => 'Headache', 'icon' => 'bi-emoji-dizzy',
            'summary_ar' => 'ملخص', 'body_ar' => 'نص', 'post_category' => 'medicines',
            'is_active' => '1', 'sort_order' => 3, 'products' => [$b->id, $a->id],
        ])->assertRedirect();

        $c = HealthConcern::where('slug', 'headache')->firstOrFail();
        $this->assertSame([$b->id, $a->id], $c->products->pluck('id')->all());

        $this->actingAs($admin)->get(route('admin.concerns.edit', $c))->assertOk()->assertSee('Otrivin عربي');

        $this->actingAs($admin)->put(route('admin.concerns.update', $c), [
            'name_ar' => 'الصداع', 'icon' => 'bi-emoji-dizzy', 'slug' => 'headache-tips', 'is_active' => '0', 'products' => [$a->id],
        ])->assertRedirect();
        $c->refresh();
        $this->assertSame('headache-tips', $c->slug);
        $this->assertFalse($c->is_active);
        $this->assertSame([$a->id], $c->products()->pluck('products.id')->all());

        $this->actingAs($admin)->patch(route('admin.concerns.toggle', $c))->assertRedirect();
        $this->assertTrue($c->fresh()->is_active);

        $this->actingAs($admin)->delete(route('admin.concerns.destroy', $c))->assertRedirect(route('admin.concerns.index'));
        $this->assertDatabaseMissing('health_concerns', ['id' => $c->id]);
    }

    public function test_concern_validation_rejects_unknown_icon(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.concerns.store'), ['name_ar' => 'x', 'icon' => 'bi-evil'])
            ->assertSessionHasErrors('icon');
    }

    public function test_pharmacist_cannot_manage_concerns(): void
    {
        $ph = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->branch->id]);

        $this->actingAs($ph)->get(route('admin.concerns.index'))->assertForbidden();
    }

    // ===================== Tools =====================

    public function test_health_tools_page_renders_all_three_calculators(): void
    {
        $this->get(route('store.tools'))->assertOk()
            ->assertSee('data-calc="bmi"', false)
            ->assertSee('data-calc="water"', false)
            ->assertSee('data-calc="due"', false)
            ->assertSee('WebApplication', false);
    }

    // ===================== Compare =====================

    public function test_guest_can_add_and_remove_products_from_compare(): void
    {
        $p = $this->product('Panadol', ['pack_size' => '24 Tab']);

        $this->postJson(route('store.compare.toggle', $p))->assertOk()
            ->assertJson(['ok' => true, 'on' => true])
            ->assertJsonPath('items.0.id', $p->id);
        $this->assertSame([$p->id], Compare::ids());

        $this->postJson(route('store.compare.toggle', $p))->assertOk()->assertJson(['on' => false, 'items' => []]);
    }

    public function test_compare_is_limited_to_four_products(): void
    {
        $ids = collect(range(1, 4))->map(fn ($i) => $this->product('Item '.$i)->id)->all();
        $this->withSession(['compare' => $ids]);

        $this->postJson(route('store.compare.toggle', $this->product('Fifth')))
            ->assertStatus(422)->assertJson(['ok' => false]);
    }

    public function test_compare_page_shows_table_cheapest_and_unit_price(): void
    {
        $a = $this->product('Panadol', ['price' => 60, 'pack_size' => '24 Tab', 'active_ingredient' => 'Paracetamol']);
        $b = $this->product('Adol', ['price' => 30, 'pack_size' => '20 Tab', 'active_ingredient' => 'Paracetamol']);

        $this->withSession(['compare' => [$a->id, $b->id]])
            ->get(route('store.compare'))->assertOk()
            ->assertSee('Panadol عربي')->assertSee('Adol عربي')
            ->assertSee(__('compare.cheapest'))
            ->assertSee('1.50')            // 30 / 20 قرص
            ->assertSee('noindex', false);
    }

    public function test_hidden_products_cannot_be_compared_and_are_dropped(): void
    {
        $hidden = $this->product('Hidden', ['is_active' => false]);
        $this->postJson(route('store.compare.toggle', $hidden))->assertNotFound();

        $p = $this->product('Shown');
        $this->withSession(['compare' => [$p->id, $hidden->id]])
            ->get(route('store.compare'))->assertOk()->assertDontSee('Hidden عربي');
        $this->assertSame([$p->id], Compare::ids());
    }

    public function test_compare_can_be_cleared_and_robots_blocks_it(): void
    {
        $p = $this->product('Panadol');
        $this->withSession(['compare' => [$p->id]])->delete(route('store.compare.clear'))->assertRedirect(route('store.compare'));
        $this->assertSame([], Compare::ids());

        $this->get(route('robots'))->assertSee('Disallow: /compare');
    }

    public function test_product_card_has_compare_button(): void
    {
        $p = $this->product('Panadol');

        $this->get(route('store.shop'))->assertOk()
            ->assertSee('data-compare="'.route('store.compare.toggle', $p).'"', false);
    }
}
