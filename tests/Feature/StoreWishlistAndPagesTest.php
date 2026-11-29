<?php

namespace Tests\Feature;

use App\Http\Controllers\Store\PageController;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreWishlistAndPagesTest extends TestCase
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
        $this->cat = Category::create(['parent_id' => $parent->id, 'name_ar' => 'البرد والإنفلونزا', 'name_en' => 'Cold & Flu', 'slug' => 'cold-flu']);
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

    private function customer(): User
    {
        return User::factory()->create(['phone' => '01000000001']);
    }

    // ===================== Wishlist =====================

    public function test_customer_can_add_and_remove_wishlist_items_via_ajax(): void
    {
        $user = $this->customer();
        $p = $this->product('Panadol');

        $this->actingAs($user)->postJson(route('store.wishlist.toggle', $p))
            ->assertOk()->assertJson(['ok' => true, 'saved' => true, 'count' => 1]);
        $this->assertTrue($user->wishlist()->whereKey($p->id)->exists());

        $this->actingAs($user)->postJson(route('store.wishlist.toggle', $p))
            ->assertOk()->assertJson(['ok' => true, 'saved' => false, 'count' => 0]);
        $this->assertFalse($user->wishlist()->exists());
    }

    public function test_wishlist_page_lists_saved_products_and_hearts_are_filled(): void
    {
        $user = $this->customer();
        $saved = $this->product('Panadol');
        $other = $this->product('Brufen');
        $user->wishlist()->attach($saved->id);

        $this->actingAs($user)->get(route('store.account.wishlist'))
            ->assertOk()
            ->assertSee('Panadol عربي')
            ->assertDontSee('Brufen عربي');

        // الكارت في المتجر بيبان عليه القلب مليان للمنتج المحفوظ بس
        $html = $this->actingAs($user)->get(route('store.shop'))->assertOk()->getContent();
        $this->assertStringContainsString('data-wishlist="'.route('store.wishlist.toggle', $saved).'"'."\n            aria-pressed=\"true\"", $html);
        $this->assertStringContainsString('data-wishlist="'.route('store.wishlist.toggle', $other).'"'."\n            aria-pressed=\"false\"", $html);
    }

    public function test_empty_wishlist_shows_hint(): void
    {
        $this->actingAs($this->customer())->get(route('store.account.wishlist'))
            ->assertOk()->assertSee(__('store.wishlist_empty'));
    }

    public function test_guest_is_sent_to_login_and_hidden_products_cannot_be_saved(): void
    {
        $p = $this->product('Panadol');
        $this->post(route('store.wishlist.toggle', $p))->assertRedirect(route('store.login'));

        $hidden = $this->product('Old', ['is_active' => false]);
        $this->actingAs($this->customer())->postJson(route('store.wishlist.toggle', $hidden))->assertNotFound();
    }

    public function test_wishlist_hides_deactivated_products(): void
    {
        $user = $this->customer();
        $p = $this->product('Panadol');
        $user->wishlist()->attach($p->id);
        $p->update(['is_active' => false]);

        $this->actingAs($user)->get(route('store.account.wishlist'))
            ->assertOk()->assertDontSee('Panadol عربي')->assertSee(__('store.wishlist_empty'));
    }

    // ===================== Recently viewed =====================

    public function test_recently_viewed_shows_on_home_and_other_product_pages(): void
    {
        $a = $this->product('Panadol');
        $b = $this->product('Brufen');

        $this->get(route('store.product', $a->slug))->assertOk()->assertDontSee(__('store.recently_viewed'));
        $this->get(route('store.product', $b->slug))->assertOk()->assertSee(__('store.recently_viewed'))->assertSee('Panadol عربي');
        $this->assertSame([$b->id, $a->id], session('recently_viewed'));

        $this->get('/')->assertOk()->assertSee(__('store.recently_viewed'));
    }

    // ===================== Home sections =====================

    public function test_home_shows_new_sections(): void
    {
        $this->product('Panadol', ['sale_price' => 70]);

        $this->get('/')->assertOk()
            ->assertSee(__('store.shop_by_need'))
            ->assertSee('البرد والإنفلونزا')
            ->assertSee(__('store.hx_title_1'))
            ->assertSee('<b dir="ltr">30%</b>', false)
            ->assertSee('data-count="1"', false)
            ->assertSee('class="hx-card-in hx-product', false)
            ->assertSee(__('store.how_title'))
            ->assertSee(__('pages.faq_page.items.0.q'))
            ->assertSee('فرع مدينة نصر');
    }

    // ===================== Info pages =====================

    public function test_all_info_pages_render_in_both_languages(): void
    {
        foreach (['ar', 'en'] as $locale) {
            foreach (PageController::PAGES as $page) {
                $key = str_replace('-', '_', $page);
                $this->withSession(['locale' => $locale])->get(route('store.page', $page))
                    ->assertOk()
                    ->assertSee(trans('pages.'.$key, [], $locale));
            }
        }
    }

    public function test_contact_page_lists_branches_and_unknown_pages_404(): void
    {
        $this->get(route('store.page', 'contact'))->assertOk()->assertSee('فرع مدينة نصر')->assertSee('24/7');
        $this->get('/not-a-page')->assertNotFound();
    }

    // ===================== Cart / account pages =====================

    public function test_guest_cart_survives_sign_in_and_cart_shows_progress_and_suggestions(): void
    {
        $p = $this->product('Panadol');
        $this->product('Brufen');
        User::factory()->create(['phone' => '01000000009']);

        $this->post(route('store.cart.add'), ['product_id' => $p->id, 'quantity' => 2]);
        $this->post(route('store.login.store'), ['login' => '01000000009', 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticated();

        $this->get(route('store.cart'))->assertOk()
            ->assertSee('Panadol عربي')
            ->assertSee(__('store.step_details'))
            ->assertSee(__('store.you_may_need'))
            ->assertSee('Brufen عربي');
    }

    public function test_account_orders_page_shows_stats(): void
    {
        $user = $this->customer();
        $user->wishlist()->attach($this->product('Panadol')->id);

        $this->actingAs($user)->get(route('store.account'))->assertOk()
            ->assertSee(__('store.stat_orders'))
            ->assertSee(__('store.stat_wishlist'))
            ->assertSee('data-count="1"', false);
    }

    public function test_register_page_links_to_terms(): void
    {
        $this->get(route('store.register'))->assertOk()->assertSee(route('store.page', 'terms'));
    }
}
