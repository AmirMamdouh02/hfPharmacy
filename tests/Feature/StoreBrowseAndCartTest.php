<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreBrowseAndCartTest extends TestCase
{
    use RefreshDatabase;

    private Branch $nasr;
    private Branch $maadi;
    private Category $meds;
    private Category $painRelief;
    private Brand $gsk;

    protected function setUp(): void
    {
        parent::setUp();
        $branch = fn ($slug) => Branch::create([
            'name_ar' => "فرع $slug", 'name_en' => $slug, 'slug' => $slug,
            'city_ar' => 'القاهرة', 'city_en' => 'Cairo', 'address_ar' => 'x', 'address_en' => 'x',
        ]);
        $this->nasr = $branch('nasr');
        $this->maadi = $branch('maadi');
        $this->meds = Category::create(['name_ar' => 'الأدوية', 'name_en' => 'Medicines', 'slug' => 'medicines', 'icon' => 'bi-capsule']);
        $this->painRelief = Category::create(['parent_id' => $this->meds->id, 'name_ar' => 'المسكنات', 'name_en' => 'Pain Relief', 'slug' => 'pain-relief']);
        $this->gsk = Brand::create(['name_ar' => 'جي إس كي', 'name_en' => 'GSK', 'slug' => 'gsk']);
    }

    private function product(string $en, array $attrs = [], array $stock = []): Product
    {
        $p = Product::create(array_merge([
            'category_id' => $this->painRelief->id, 'brand_id' => $this->gsk->id,
            'name_ar' => $en.' عربي', 'name_en' => $en, 'slug' => \Illuminate\Support\Str::slug($en), 'sku' => strtoupper(substr(md5($en), 0, 8)),
            'price' => 100,
        ], $attrs));
        foreach ($stock as $branchSlug => $qty) {
            Stock::create(['branch_id' => $this->{$branchSlug}->id, 'product_id' => $p->id, 'quantity' => $qty]);
        }

        return $p;
    }

    // ===================== Browsing =====================

    public function test_home_page(): void
    {
        $this->product('Panadol Extra', ['sale_price' => 80], ['nasr' => 10]);

        $this->get('/')->assertOk()
            ->assertSee('الأدوية')
            ->assertSee('Panadol Extra عربي')
            ->assertSee('-20%')
            ->assertSee('فرع nasr');
    }

    public function test_hidden_products_never_show(): void
    {
        $this->product('Visible One', [], ['nasr' => 5]);
        $this->product('Inactive One', ['is_active' => false], ['nasr' => 5]);
        $offBrand = Brand::create(['name_ar' => 'x', 'name_en' => 'Off Brand', 'slug' => 'off', 'is_active' => false]);
        $this->product('Off Brand Product', ['brand_id' => $offBrand->id], ['nasr' => 5]);
        $offCat = Category::create(['name_ar' => 'y', 'name_en' => 'Off Cat', 'slug' => 'off-cat', 'is_active' => false]);
        $this->product('Off Cat Product', ['category_id' => $offCat->id], ['nasr' => 5]);
        $this->product('Deleted One', [], ['nasr' => 5])->delete();

        $this->get('/shop')->assertOk()
            ->assertSee('Visible One عربي')
            ->assertDontSee('Inactive One')
            ->assertDontSee('Off Brand Product')
            ->assertDontSee('Off Cat Product')
            ->assertDontSee('Deleted One');

        $this->get('/product/inactive-one')->assertNotFound();
        $this->get('/product/deleted-one')->assertNotFound();
        $this->get('/category/off-cat')->assertNotFound();
        $this->get('/brand/off')->assertNotFound();
    }

    public function test_parent_category_includes_children(): void
    {
        $this->product('Child Product', [], ['nasr' => 1]);

        $this->get('/category/medicines')->assertOk()->assertSee('Child Product عربي')->assertSee('المسكنات');
        $this->get('/category/pain-relief')->assertOk()->assertSee('Child Product عربي');
    }

    public function test_search_by_name_ingredient_and_barcode(): void
    {
        $this->product('Panadol', ['active_ingredient' => 'Paracetamol', 'barcode' => '6221234567890'], ['nasr' => 1]);
        $this->product('Brufen', ['active_ingredient' => 'Ibuprofen'], ['nasr' => 1]);

        $this->get('/shop?q=paracet')->assertSee('Panadol عربي')->assertDontSee('Brufen عربي');
        $this->get('/shop?q=Panadol عربي')->assertSee('Panadol عربي');
        $this->get('/shop?q=6221234567890')->assertSee('Panadol عربي')->assertDontSee('Brufen عربي');
        $this->get('/shop?q=zzz')->assertSee(__('store.no_products'));
    }

    public function test_filters_and_sorting(): void
    {
        $this->product('Cheap', ['price' => 20], ['nasr' => 5]);
        $this->product('Pricey', ['price' => 900], ['nasr' => 5]);
        $this->product('OnSale', ['price' => 200, 'sale_price' => 100], ['nasr' => 5]);
        $this->product('OutOfStock', ['price' => 50], ['nasr' => 0]);
        $this->product('RxOnly', ['price' => 60, 'requires_prescription' => true], ['nasr' => 5]);

        $names = fn ($r) => $r->viewData('products')->pluck('name_en')->all();

        // المتوفر الأول، وبعدين بالسعر
        $this->assertSame(['Cheap', 'RxOnly', 'OnSale', 'Pricey', 'OutOfStock'], $names($this->get('/shop?sort=price_asc')));
        $this->assertSame(['OnSale'], $names($this->get('/shop?offers=1')));
        $this->assertNotContains('OutOfStock', $names($this->get('/shop?in_stock=1')));
        $this->assertNotContains('RxOnly', $names($this->get('/shop?rx=0')));
        $this->assertSame(['RxOnly', 'OnSale', 'OutOfStock'], $names($this->get('/shop?min=50&max=150&sort=price_asc')));
    }

    public function test_popular_sort_puts_in_stock_featured_and_best_sellers_first_and_hides_inactive(): void
    {
        $this->product('OutOfStock', [], []);
        $this->product('Plain', [], ['nasr' => 5]);
        $seller = $this->product('Seller', [], ['nasr' => 5]);
        $this->product('Featured', ['is_featured' => true], ['nasr' => 5]);
        $order = \App\Models\Order::create(['user_id' => \App\Models\User::factory()->create()->id, 'branch_id' => $this->nasr->id, 'status' => 'delivered',
            'customer_name' => 'x', 'customer_phone' => '010', 'subtotal' => 300, 'total' => 300]);
        \App\Models\OrderItem::create(['order_id' => $order->id, 'product_id' => $seller->id, 'product_name' => 'Seller', 'unit_price' => 100, 'quantity' => 3, 'total' => 300]);

        $offBrand = Brand::create(['name_ar' => 'قديمة', 'name_en' => 'Old', 'slug' => 'old', 'is_active' => false]);
        $this->product('HiddenBrand', ['brand_id' => $offBrand->id], ['nasr' => 5]);
        $offParent = Category::create(['name_ar' => 'مقفول', 'name_en' => 'Closed', 'slug' => 'closed', 'is_active' => false]);
        $child = Category::create(['parent_id' => $offParent->id, 'name_ar' => 'فرعي', 'name_en' => 'Child', 'slug' => 'child']);
        $this->product('HiddenCategory', ['category_id' => $child->id], ['nasr' => 5]);
        $this->product('NoBrand', ['brand_id' => null], ['nasr' => 5]);

        $names = $this->get('/shop')->assertOk()->viewData('products')->pluck('name_en')->all();

        $this->assertSame(['Featured', 'Seller'], array_slice($names, 0, 2));
        $this->assertSame('OutOfStock', end($names));
        $this->assertContains('NoBrand', $names);
        $this->assertNotContains('HiddenBrand', $names);
        $this->assertNotContains('HiddenCategory', $names);
        $this->assertSame(5, $this->get('/shop')->viewData('products')->total());
    }

    public function test_search_suggest_json(): void
    {
        $this->product('Panadol Advance', [], ['nasr' => 3]);

        $this->getJson('/search/suggest?q=pana')->assertOk()
            ->assertJsonPath('products.0.name', 'Panadol Advance عربي')
            ->assertJsonPath('products.0.in_stock', true)
            ->assertJsonPath('products.0.url', route('store.product', 'panadol-advance'));

        $this->getJson('/search/suggest?q=المسك')->assertJsonPath('categories.0.name', 'المسكنات');
        $this->getJson('/search/suggest?q=a')->assertExactJson(['products' => [], 'categories' => []]);
    }

    public function test_product_page_and_branch_availability(): void
    {
        $this->product('Augmentin', ['requires_prescription' => true, 'active_ingredient' => 'Amoxicillin', 'strength' => '1g'], ['nasr' => 12, 'maadi' => 2]);
        $this->product('Hibiotic', ['active_ingredient' => 'Amoxicillin'], ['nasr' => 3]);

        $this->get('/product/augmentin')->assertOk()
            ->assertSee('Augmentin عربي')
            ->assertSee(__('store.rx_required'))
            ->assertSee('1g')
            ->assertSee(__('store.available'))
            ->assertSee(__('store.limited'))
            ->assertSee('Hibiotic عربي'); // بديل بنفس المادة الفعالة
    }

    public function test_expired_or_inactive_branch_stock_is_not_available(): void
    {
        $p = $this->product('Old Stock');
        Stock::create(['branch_id' => $this->nasr->id, 'product_id' => $p->id, 'quantity' => 50, 'expiry_date' => now()->subDay()]);
        $this->maadi->update(['is_active' => false]);
        Stock::create(['branch_id' => $this->maadi->id, 'product_id' => $p->id, 'quantity' => 50]);

        $this->assertSame(0, Product::withAvailability()->find($p->id)->availableQty());
        $this->get('/product/old-stock')->assertSee(__('store.out_of_stock'));
    }

    // ===================== Cart =====================

    public function test_add_update_remove_cart(): void
    {
        $p = $this->product('Panadol', ['price' => 54, 'sale_price' => 50], ['nasr' => 10, 'maadi' => 4]);

        $this->postJson('/cart', ['product_id' => $p->id, 'quantity' => 2])
            ->assertOk()->assertJsonPath('count', 2)->assertJsonPath('subtotal', 100);

        $this->postJson('/cart', ['product_id' => $p->id])->assertJsonPath('count', 3);

        $this->get('/cart')->assertOk()
            ->assertSee('Panadol عربي')
            ->assertViewHas('subtotal', 150.0)
            ->assertViewHas('savings', 12.0);

        $this->patchJson('/cart/'.$p->id, ['quantity' => 5])->assertJsonPath('line_qty', 5);
        $this->deleteJson('/cart/'.$p->id)->assertOk()->assertJsonPath('count', 0);
        $this->get('/cart')->assertSee(__('store.cart_empty'));
    }

    public function test_cart_is_capped_by_single_branch_stock(): void
    {
        // 6 في فرع و4 في فرع: الطلب من فرع واحد، فالحد 6 مش 10
        $p = $this->product('Limited', [], ['nasr' => 6, 'maadi' => 4]);

        $this->postJson('/cart', ['product_id' => $p->id, 'quantity' => 9])
            ->assertOk()->assertJsonPath('line_qty', 6)->assertJsonPath('message', __('store.cart_limited', ['qty' => 6]));
    }

    public function test_cannot_add_out_of_stock_or_hidden(): void
    {
        $out = $this->product('Gone', [], ['nasr' => 0]);
        $hidden = $this->product('Hidden', ['is_active' => false], ['nasr' => 5]);

        $this->postJson('/cart', ['product_id' => $out->id])->assertStatus(422)->assertJsonPath('count', 0);
        $this->postJson('/cart', ['product_id' => $hidden->id])->assertStatus(422);
        $this->postJson('/cart', ['product_id' => 99999])->assertStatus(422);
    }

    public function test_cart_drops_items_that_became_unavailable(): void
    {
        $p = $this->product('Fading', [], ['nasr' => 5]);
        $this->postJson('/cart', ['product_id' => $p->id, 'quantity' => 3]);

        $p->update(['is_active' => false]);

        $this->get('/cart')->assertOk()
            ->assertSee(__('store.cart_removed_unavailable', ['name' => 'Fading عربي']))
            ->assertSee(__('store.cart_empty'));
    }

    public function test_cart_shows_rx_notice_and_header_count(): void
    {
        $rx = $this->product('RxDrug', ['requires_prescription' => true], ['nasr' => 5]);
        $this->postJson('/cart', ['product_id' => $rx->id, 'quantity' => 2]);

        $this->get('/cart')->assertSee(__('store.cart_has_rx'));
        $this->get('/')->assertSee('data-cart-count>2<', false);
    }

    public function test_cart_works_without_javascript(): void
    {
        $p = $this->product('NoJs', [], ['nasr' => 5]);

        $this->from('/product/nojs')->post('/cart', ['product_id' => $p->id])
            ->assertRedirect('/product/nojs')
            ->assertSessionHas('success');
    }

    public function test_english_storefront(): void
    {
        $this->product('Panadol', [], ['nasr' => 5]);

        $this->withSession(['locale' => 'en'])->get('/')
            ->assertOk()
            ->assertSee('dir="ltr"', false)
            ->assertSee('Medicines')
            ->assertSee(__('store.shop_by_category', [], 'en'));
    }
}
