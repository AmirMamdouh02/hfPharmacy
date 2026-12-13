<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::forget('sitemap.xml');
        Setting::set('store_name_ar', 'صيدليات H&F');
        Setting::set('store_name_en', 'H&F Pharmacies');

        $branch = Branch::create([
            'name_ar' => 'فرع مدينة نصر', 'name_en' => 'Nasr City', 'slug' => 'nasr', 'working_hours' => '24/7', 'phone' => '0222222222',
            'city_ar' => 'القاهرة', 'city_en' => 'Cairo', 'address_ar' => 'عباس العقاد', 'address_en' => 'Abbas El Akkad',
        ]);
        $parent = Category::create(['name_ar' => 'الأدوية', 'name_en' => 'Medicines', 'slug' => 'medicines']);
        $cat = Category::create(['parent_id' => $parent->id, 'name_ar' => 'المسكنات', 'name_en' => 'Pain Relief', 'slug' => 'pain-relief']);
        $brand = Brand::create(['name_ar' => 'جي إس كي', 'name_en' => 'GSK', 'slug' => 'gsk']);
        $this->product = Product::create([
            'category_id' => $cat->id, 'brand_id' => $brand->id, 'name_ar' => 'بنادول إكسترا', 'name_en' => 'Panadol Extra',
            'slug' => 'panadol-extra', 'sku' => 'P-1', 'price' => 60, 'sale_price' => 54, 'strength' => '500mg',
        ]);
        Stock::create(['branch_id' => $branch->id, 'product_id' => $this->product->id, 'quantity' => 10]);
        Product::create(['category_id' => $cat->id, 'name_ar' => 'مخفي', 'name_en' => 'Hidden', 'slug' => 'hidden-one', 'sku' => 'H-1', 'price' => 10, 'is_active' => false]);
    }

    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return array_map(fn ($j) => json_decode($j, true, flags: JSON_THROW_ON_ERROR), $m[1]);
    }

    public function test_product_page_has_meta_canonical_hreflang_and_product_schema(): void
    {
        $html = $this->get('/product/panadol-extra')->assertOk()->getContent();

        $this->assertStringContainsString('<title>بنادول إكسترا 500mg - جي إس كي | صيدليات H&amp;F</title>', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/product/panadol-extra').'">', $html);
        $this->assertStringContainsString('hreflang="en" href="'.url('/product/panadol-extra').'?lang=en"', $html);
        $this->assertStringContainsString('<meta property="og:type" content="product">', $html);
        $this->assertStringContainsString('content="index, follow', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);

        $graph = collect($this->jsonLd($html))->pluck('@graph')->flatten(1);
        $product = $graph->firstWhere('@type', 'Product');
        $this->assertSame('54.00', $product['offers']['price']);
        $this->assertSame('EGP', $product['offers']['priceCurrency']);
        $this->assertSame('https://schema.org/InStock', $product['offers']['availability']);
        $this->assertSame('جي إس كي', $product['brand']['name']);
        $this->assertCount(4, $graph->firstWhere('@type', 'BreadcrumbList')['itemListElement']);
    }

    public function test_english_version_is_reachable_by_url(): void
    {
        $html = $this->get('/product/panadol-extra?lang=en')->assertOk()->getContent();

        $this->assertStringContainsString('<html lang="en" dir="ltr">', $html);
        $this->assertStringContainsString('<title>Panadol Extra 500mg - GSK | H&amp;F Pharmacies</title>', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/product/panadol-extra').'?lang=en">', $html);
        $this->assertSame('en', session('locale'));
    }

    public function test_filters_and_private_pages_are_noindex(): void
    {
        $this->get('/shop?q=panadol')->assertOk()->assertSee('content="noindex, follow"', false);
        $this->get('/category/medicines?sort=price_asc')->assertOk()
            ->assertSee('content="noindex, follow"', false)
            ->assertSee('<link rel="canonical" href="'.url('/category/medicines').'">', false);
        $this->get('/shop?offers=1')->assertOk()
            ->assertSee('content="index, follow', false)
            ->assertSee('<link rel="canonical" href="'.url('/shop').'?offers=1">', false);
        $this->get('/cart')->assertOk()->assertSee('content="noindex, nofollow"', false);
        $this->get('/login')->assertOk()->assertSee('content="noindex, nofollow"', false);
        $this->get(route('admin.login'))->assertOk()->assertSee('content="noindex, nofollow"', false);
    }

    public function test_home_has_site_schema_with_search_and_branches(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $graph = collect($this->jsonLd($html))->pluck('@graph')->flatten(1);

        $site = $graph->firstWhere('@type', 'WebSite');
        $this->assertSame(route('store.shop').'?q={search_term_string}', $site['potentialAction']['target']['urlTemplate']);
        $org = $graph->firstWhere('@type', 'Organization');
        $this->assertSame('Pharmacy', $org['department'][0]['@type']);
        $this->assertSame('Mo-Su 00:00-23:59', $org['department'][0]['openingHours']);
    }

    public function test_branch_schema_has_hours_phone_and_map_for_local_search(): void
    {
        Branch::create([
            'name_ar' => 'فرع المعادي', 'name_en' => 'Maadi', 'slug' => 'maadi', 'working_hours' => '09:00 - 03:00', 'phone' => '0223428026',
            'city_ar' => 'القاهرة', 'city_en' => 'Cairo', 'address_ar' => 'شارع 9', 'address_en' => 'Road 9',
            'latitude' => 29.96, 'longitude' => 31.25,
        ]);

        $ld = collect($this->jsonLd($this->get('/branches')->assertOk()->getContent()))->pluck('@graph')->flatten(1);
        $maadi = $ld->firstWhere('@id', route('store.branches').'#branch-maadi');

        $this->assertSame('Pharmacy', $maadi['@type']);
        $this->assertSame('+20223428026', $maadi['telephone']);
        $this->assertSame('09:00', $maadi['openingHoursSpecification'][0]['opens']);
        $this->assertSame('03:00', $maadi['openingHoursSpecification'][0]['closes']);
        $this->assertCount(7, $maadi['openingHoursSpecification'][0]['dayOfWeek']);
        $this->assertStringContainsString('google.com/maps?q=29.96,31.25', $maadi['hasMap']);
        $this->assertSame(url('/').'#organization', $maadi['parentOrganization']['@id']);
    }

    public function test_product_cards_use_the_product_name_as_image_alt(): void
    {
        $this->product->update(['image' => 'products/panadol.webp']);

        $this->get('/shop')->assertOk()->assertSee('alt="بنادول إكسترا"', false);
    }

    public function test_category_page_has_written_seo_content_and_faq_schema_on_first_page_only(): void
    {
        $seo = __('category_seo.pain-relief');
        $html = $this->get('/category/pain-relief')->assertOk()
            ->assertSee('<title>'.e($seo['title']), false)
            ->assertSee('<meta name="description" content="'.e($seo['meta']).'">', false)
            ->assertSee($seo['intro'])
            ->assertSee($seo['heading'])
            ->assertSee($seo['faq'][0]['q'])
            ->getContent();
        $faq = collect($this->jsonLd($html))->firstWhere('@type', 'FAQPage');
        $this->assertCount(count($seo['faq']), $faq['mainEntity']);

        // صفحة 2 أو مع فلتر: من غير بلوك المحتوى والأسئلة (علشان ما يتكررش)
        $this->get('/category/pain-relief?page=2')->assertOk()->assertDontSee($seo['heading'])->assertDontSee('"FAQPage"', false);
        $this->get('/category/pain-relief?in_stock=1')->assertOk()->assertDontSee($seo['heading']);
    }

    public function test_offers_page_without_offers_has_no_zero_percent_copy(): void
    {
        Product::query()->update(['sale_price' => null]);

        $this->get('/offers')->assertOk()
            ->assertSee(__('offers.headline_empty'))
            ->assertSee('<meta name="description" content="'.e(__('offers.meta_empty')).'">', false);
    }

    public function test_faq_page_has_faq_schema(): void
    {
        $ld = $this->jsonLd($this->get('/faq')->assertOk()->getContent());
        $faq = collect($ld)->firstWhere('@type', 'FAQPage');
        $this->assertSame(__('pages.faq_page.items.0.q'), $faq['mainEntity'][0]['name']);
    }

    public function test_sitemap_lists_visible_pages_in_both_languages(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();

        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString('<loc>'.url('/product/panadol-extra').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.url('/product/panadol-extra').'?lang=en</loc>', $xml);
        $this->assertStringContainsString('<loc>'.url('/category/pain-relief').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.url('/brand/gsk').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.url('/faq').'</loc>', $xml);
        $this->assertStringNotContainsString('hidden-one', $xml);
        $this->assertStringNotContainsString('/cart', $xml);
    }

    public function test_robots_txt_blocks_private_areas_and_points_to_sitemap(): void
    {
        $txt = $this->get('/robots.txt')->assertOk()->getContent();

        foreach (['/admin', '/account', '/cart', '/checkout', '/payments/'] as $path) {
            $this->assertStringContainsString("Disallow: $path", $txt);
        }
        $this->assertStringContainsString('Sitemap: '.route('sitemap'), $txt);
    }

    public function test_admin_can_set_description_and_search_console_code(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'phone' => '01000000055']);
        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertOk()->assertSee(__('settings.group_seo'));

        Setting::set('seo_description_ar', 'أكبر صيدلية أونلاين في القاهرة');
        Setting::set('google_site_verification', 'abc123XYZ');

        $this->get('/')->assertOk()
            ->assertSee('<meta name="description" content="أكبر صيدلية أونلاين في القاهرة">', false)
            ->assertSee('<meta name="google-site-verification" content="abc123XYZ">', false);
    }

    public function test_language_link_keeps_the_same_page(): void
    {
        $this->get('/product/panadol-extra')->assertOk()
            ->assertSee('href="'.url('/product/panadol-extra').'?lang=en"', false);
    }

    public function test_drug_page_gets_its_own_description_and_drug_schema(): void
    {
        $this->product->update([
            'active_ingredient' => 'Paracetamol', 'dosage_form' => 'Tablet', 'barcode' => '6221000003295', 'requires_prescription' => false,
            'eg_data' => ['uses' => 'تسكين الصداع وآلام الأسنان. خافض للحرارة.'],
        ]);

        $html = $this->get('/product/panadol-extra')->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="description" content="بنادول إكسترا (Paracetamol) بسعر 54.00 ج.م في صيدليات H&amp;F. تسكين الصداع وآلام الأسنان.', $html);

        $product = collect($this->jsonLd($html))->pluck('@graph')->flatten(1)->first(fn ($n) => $n['@type'] === ['Product', 'Drug']);
        $this->assertSame('Paracetamol', $product['activeIngredient']);
        $this->assertSame('https://schema.org/OTC', $product['prescriptionStatus']);
        $this->assertSame('6221000003295', $product['gtin']);
        $this->assertSame(url('/brand/gsk'), $product['brand']['url']);
        $this->assertNotEmpty($product['offers']['priceValidUntil']);

        // الإنجليزي من غير الاستخدامات العربي
        $en = $this->get('/product/panadol-extra?lang=en')->getContent();
        $this->assertStringContainsString('content="Panadol Extra (Paracetamol) for EGP 54.00', $en);
        preg_match('/<meta name="description" content="([^"]*)">/', $en, $m);
        $this->assertStringNotContainsString('تسكين', $m[1]);
    }

    public function test_blog_categories_and_brand_letters_are_indexable_but_searches_are_not(): void
    {
        $post = \App\Models\Post::create([
            'title_ar' => 'نصايح للبشرة', 'title_en' => 'Skin tips', 'slug' => 'skin-tips', 'category' => 'skincare',
            'body_ar' => 'اشرب مية كتير.', 'body_en' => 'Drink water.', 'is_published' => true, 'published_at' => now()->subDay(),
        ]);

        $html = $this->get('/blog?category=skincare')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/blog').'?category=skincare">', $html);
        $this->assertStringContainsString('content="index, follow', $html);

        $this->get('/blog?q=x')->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get('/brands?letter=G')->assertSee('<link rel="canonical" href="'.url('/brands').'?letter=G">', false);
        $this->get('/brands?q=gsk')->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<link rel="canonical" href="'.url('/brands').'">', false);

        $article = $this->get('/blog/skin-tips')->assertOk()->assertSee('<meta name="author"', false)->getContent();
        $node = collect($this->jsonLd($article))->pluck('@graph')->flatten(1)->firstWhere('@type', 'BlogPosting');
        $this->assertSame('Blog', $node['isPartOf']['@type']);
        $this->assertGreaterThan(0, $node['wordCount']);

        $xml = $this->get('/sitemap.xml')->getContent();
        $this->assertStringContainsString('<loc>'.url('/brands').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.url('/blog').'?category=skincare</loc>', $xml);
        $this->assertStringContainsString('<loc>'.url('/blog/skin-tips').'</loc>', $xml);
    }

    public function test_sitemap_lists_product_images(): void
    {
        $this->product->update(['image' => 'products/panadol.jpg']);

        $this->get('/sitemap.xml')->assertOk()
            ->assertSee('xmlns:image=', false)
            ->assertSee('<image:loc>'.\Illuminate\Support\Facades\Storage::disk('public')->url('products/panadol.jpg').'</image:loc>', false);
    }
}
