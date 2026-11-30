<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use App\Services\DrugInfo\OpenFda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DrugInfoTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private Category $cat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->branch = Branch::create([
            'name_ar' => 'فرع', 'name_en' => 'Branch', 'slug' => 'b', 'city_ar' => 'x', 'city_en' => 'x', 'address_ar' => 'x', 'address_en' => 'x',
        ]);
        $this->cat = Category::create(['name_ar' => 'أدوية', 'name_en' => 'Meds', 'slug' => 'meds']);
    }

    private function product(string $en, ?string $ingredient, string $form = 'Tablets'): Product
    {
        $p = Product::create([
            'category_id' => $this->cat->id, 'name_ar' => $en.' ع', 'name_en' => $en, 'slug' => \Illuminate\Support\Str::slug($en),
            'sku' => strtoupper(substr(md5($en), 0, 8)), 'price' => 50, 'active_ingredient' => $ingredient, 'dosage_form' => $form,
        ]);
        Stock::create(['branch_id' => $this->branch->id, 'product_id' => $p->id, 'quantity' => 10]);

        return $p;
    }

    /** نشرة openFDA وهمية */
    private function label(array $substances, array $fields = [], string $route = 'ORAL'): array
    {
        return array_merge([
            'set_id' => 'abc-123',
            'effective_time' => '20250306',
            'openfda' => [
                'generic_name' => [implode(' AND ', $substances)],
                'substance_name' => $substances,
                'route' => [$route],
                'product_type' => ['HUMAN PRESCRIPTION DRUG'],
            ],
            'dosage_and_administration' => ['2 DOSAGE AND ADMINISTRATION Take one tablet every 12 hours.'],
            'indications_and_usage' => ['Used for infections.'],
        ], $fields);
    }

    /** بيرد بالنشرات حسب المادة اللي في البحث */
    private function fakeFda(array $bySubstance): void
    {
        Http::fake(function (Request $request) use ($bySubstance) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY), $q);
            foreach ($bySubstance as $substance => $results) {
                if (str_contains($q['search'] ?? '', 'substance_name:"'.$substance.'"')) {
                    return Http::response(['results' => $results]);
                }
            }

            return Http::response(['error' => ['code' => 'NOT_FOUND']], 404);
        });
    }

    public function test_ingredient_names_and_routes_are_mapped_for_fda(): void
    {
        $this->assertSame(['acetaminophen', 'caffeine'], OpenFda::ingredients($this->product('Panadol Extra', 'Paracetamol + Caffeine')));
        $this->assertSame(['amoxicillin', 'clavulanate'], OpenFda::ingredients($this->product('Augmentin', 'Amoxicillin + Clavulanic acid')));
        $this->assertSame([], OpenFda::ingredients($this->product('Centrum', 'Multivitamins')));
        $this->assertSame([], OpenFda::ingredients($this->product('Bebelac', null)));

        $custom = $this->product('Custom', 'Paracetamol');
        $custom->update(['fda_query' => '-']);
        $this->assertSame([], OpenFda::ingredients($custom));

        $this->assertSame('ORAL', OpenFda::routeFor('Suspension'));
        $this->assertSame('ORAL', OpenFda::routeFor('Softgels'));
        $this->assertSame('SUBCUTANEOUS', OpenFda::routeFor('Pen'));
        $this->assertSame('NASAL', OpenFda::routeFor('Nasal Spray'));
        $this->assertSame('TOPICAL', OpenFda::routeFor('Cream'));
    }

    public function test_product_page_shows_leaflet_tab_and_leaflet_loads_from_fda(): void
    {
        $cipro = $this->product('Ciprobay', 'Ciprofloxacin');
        $this->fakeFda(['ciprofloxacin' => [
            // دوا مركّب بمواد زيادة: لازم يتجاهل
            $this->label(['CIPROFLOXACIN', 'DEXAMETHASONE']),
            $this->label(['CIPROFLOXACIN HYDROCHLORIDE'], [
                'drug_interactions' => ['7 DRUG INTERACTIONS Ciprofloxacin may increase the effect of warfarin.'],
                'information_for_patients' => ['Avoid taking with milk or yogurt alone because absorption is reduced.'],
                'warnings_and_cautions' => ['Tendon rupture may occur.'],
            ]),
        ]]);

        $this->get(route('store.product', $cipro->slug))->assertOk()
            ->assertSee(__('drug.leaflet'))->assertSee(route('store.product.leaflet', $cipro), false);

        $this->get(route('store.product.leaflet', $cipro))->assertOk()
            ->assertSee('Ciprofloxacin Hydrochloride')
            ->assertSee('Take one tablet every 12 hours.')
            ->assertDontSee('2 DOSAGE AND ADMINISTRATION')
            ->assertSee('increase the effect of warfarin')
            ->assertSee(__('drug.sec.warnings'))
            ->assertSee('dailymed.nlm.nih.gov', false);

        // متخزنة: الطلب التاني ما يكلّمش الـ API
        Http::assertSentCount(1);
        $this->get(route('store.product.leaflet', $cipro))->assertOk();
        Http::assertSentCount(1);
    }

    public function test_leaflet_handles_missing_label_and_api_errors(): void
    {
        $antinal = $this->product('Antinal', 'Nifuroxazide', 'Capsules');
        $this->fakeFda([]);
        $this->get(route('store.product.leaflet', $antinal))->assertOk()->assertSee(__('drug.not_found'));

        // منتج من غير مادة فعالة: مفيش تاب
        $milk = $this->product('Milk', null, 'Powder');
        $this->get(route('store.product', $milk->slug))->assertOk()->assertDontSee(__('drug.leaflet'));

        // الـ API واقع: الصفحة ما تقعش
        $nexium = $this->product('Nexium', 'Esomeprazole');
        Http::fake(['*' => Http::response('down', 500)]);
        $this->get(route('store.product.leaflet', $nexium))->assertOk()->assertSee(__('drug.not_found'));
    }

    public function test_cart_warns_about_interactions_and_duplicate_ingredients(): void
    {
        $aspirin = $this->product('Aspirin Protect', 'Acetylsalicylic acid');
        $ketofan = $this->product('Ketofan', 'Ketoprofen', 'Capsules');
        $panadol = $this->product('Panadol', 'Paracetamol');
        $congestal = $this->product('Congestal', 'Paracetamol + Pseudoephedrine');
        $this->fakeFda([
            'aspirin' => [$this->label(['ASPIRIN'], ['warnings' => ['Stomach bleeding warning: This product contains an NSAID, which may cause severe stomach bleeding.']])],
            'ketoprofen' => [$this->label(['KETOPROFEN'])],
            'acetaminophen' => [$this->label(['ACETAMINOPHEN'])],
        ]);

        foreach ([$aspirin, $ketofan, $panadol, $congestal] as $p) {
            $this->postJson('/cart', ['product_id' => $p->id, 'quantity' => 1])->assertOk();
        }

        $this->get(route('store.cart'))->assertOk()->assertSee('data-interactions-url', false);

        $this->get(route('store.cart.interactions'))->assertOk()
            ->assertSee('Aspirin Protect ع')->assertSee('Ketofan ع')->assertSee(__('drug.ix_interaction'))
            ->assertSee('This product contains an NSAID')
            ->assertSee(__('drug.ix_duplicate'))->assertSee('Acetaminophen');
    }

    public function test_cart_without_interactions_shows_nothing(): void
    {
        $a = $this->product('Nexium', 'Esomeprazole');
        $b = $this->product('Concor', 'Bisoprolol');
        $this->fakeFda([
            'esomeprazole' => [$this->label(['ESOMEPRAZOLE MAGNESIUM'], ['drug_interactions' => ['May interact with clopidogrel.']])],
            'bisoprolol' => [$this->label(['BISOPROLOL FUMARATE'])],
        ]);
        foreach ([$a, $b] as $p) {
            $this->postJson('/cart', ['product_id' => $p->id, 'quantity' => 1])->assertOk();
        }

        $this->assertSame('', trim($this->get(route('store.cart.interactions'))->assertOk()->getContent()));
    }

    public function test_admin_can_set_fda_query_on_product(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => 'admin']);
        $p = $this->product('Panadol', 'Paracetamol');

        $this->actingAs($admin)->get(route('admin.products.edit', $p))->assertOk()->assertSee('name="fda_query"', false);
        $this->actingAs($admin)->put(route('admin.products.update', $p), [
            'name_ar' => 'بنادول', 'name_en' => 'Panadol', 'category_id' => $this->cat->id, 'price' => 50, 'is_active' => 1,
            'active_ingredient' => 'Paracetamol', 'fda_query' => '-',
        ])->assertSessionHasNoErrors();
        $this->assertSame('-', $p->fresh()->fda_query);
    }
}
