<?php

namespace Tests\Feature;

use App\Console\Commands\LinkEgDrugs;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use App\Services\DrugInfo\EgDrugs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EgDrugsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Branch $branch;
    private Category $cat;

    private const ADVANCE = [
        'id' => 9560, 'name' => 'panadol advance 500 mg 24 f.c.tabs', 'arabic' => 'بانادول ادفانس 500مجم 24 قرص',
        'active' => 'paracetamol(acetaminophen)', 'company' => 'alexandria > glaxo smithkline', 'price' => '46', 'oldprice' => '31',
        'barcode' => '6221025048233', 'slug' => 'x', 'units' => '2', 'description' => 'antipyretic.analgesic',
        'uses' => '1- يُستخدم كخافض للحرارة. 2- مسكن للصداع.', 'barcode_valid' => '1',
    ];

    private const EXTRA = [
        'id' => 1737, 'name' => 'panadol extra optizorb 48 f.c. tabs', 'arabic' => 'بنادول اكسترا 48 قرص',
        'active' => 'caffeine+paracetamol(acetaminophen)', 'company' => 'glaxo smithkline', 'price' => '116', 'oldprice' => '',
        'barcode' => '', 'slug' => 'y', 'units' => '4', 'description' => 'mild analgesic', 'uses' => '', 'barcode_valid' => '0',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        // ملف الدليل في فولدر مؤقت (مش فوق الملف الحقيقي)
        config(['services.eg_drugs.dir' => sys_get_temp_dir().'/hf-eg-drugs-test']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->branch = Branch::create([
            'name_ar' => 'فرع', 'name_en' => 'Branch', 'slug' => 'b', 'city_ar' => 'x', 'city_en' => 'x', 'address_ar' => 'x', 'address_en' => 'x',
        ]);
        $this->cat = Category::create(['name_ar' => 'أدوية', 'name_en' => 'Meds', 'slug' => 'meds']);
    }

    private function fakeApi(): void
    {
        Http::fake([
            '*/v1/search*' => Http::response(['results' => [self::ADVANCE, self::EXTRA]]),
            '*/v1/drugs/9560' => Http::response(self::ADVANCE),
            '*/v1/drugs/1737' => Http::response(self::EXTRA),
            '*/v1/drugs/*' => Http::response(['error' => ['code' => 'NOT_FOUND']], 404),
            '*/v1/barcode/*' => Http::response(['error' => ['code' => 'BARCODE_NOT_FOUND']], 404),
        ]);
    }

    private function product(array $attrs = []): Product
    {
        $p = Product::create(array_merge([
            'category_id' => $this->cat->id, 'name_ar' => 'بنادول', 'name_en' => 'Panadol Advance', 'slug' => 'panadol-advance',
            'sku' => 'HF-1', 'price' => 50, 'active_ingredient' => 'Paracetamol', 'strength' => '500mg', 'pack_size' => '24 Tab',
        ], $attrs));
        Stock::create(['branch_id' => $this->branch->id, 'product_id' => $p->id, 'quantity' => 10]);

        return $p;
    }

    public function test_form_fill_parses_the_database_record(): void
    {
        Brand::create(['name_ar' => 'جلاكسو', 'name_en' => 'Glaxo Smithkline', 'slug' => 'gsk']);
        $fill = EgDrugs::formFill(EgDrugs::normalize(self::ADVANCE));

        $this->assertSame(9560, $fill['eg_drug_id']);
        $this->assertSame('Panadol Advance 500 mg 24 f.c.tabs', $fill['name_en']);
        $this->assertSame('بانادول ادفانس 500مجم 24 قرص', $fill['name_ar']);
        $this->assertSame('Paracetamol', $fill['active_ingredient']);
        $this->assertSame('Tablets', $fill['dosage_form']);
        $this->assertSame('500mg', $fill['strength']);
        $this->assertSame('24 Tablets', $fill['pack_size']);
        $this->assertSame(46.0, $fill['price']);
        $this->assertSame('6221025048233', $fill['barcode']);
        $this->assertSame(Brand::first()->id, $fill['brand_id']);

        // باركود مش صحيح ما بيتملاش
        $this->assertArrayNotHasKey('barcode', EgDrugs::formFill(EgDrugs::normalize(self::EXTRA)));
        $this->assertSame('Caffeine + Paracetamol', EgDrugs::activeIngredient(self::EXTRA['active']));
        $this->assertSame(['يُستخدم كخافض للحرارة', 'مسكن للصداع'], EgDrugs::usesList(self::ADVANCE['uses']));
    }

    public function test_admin_search_returns_results_and_is_admin_only(): void
    {
        $this->fakeApi();
        $this->product(['eg_drug_id' => 1737, 'name_ar' => 'منتج مربوط']);

        $pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->branch->id]);
        $this->actingAs($pharmacist)->getJson(route('admin.products.eg-search', ['q' => 'panadol']))->assertForbidden();

        $res = $this->actingAs($this->admin)->getJson(route('admin.products.eg-search', ['q' => 'panadol']))->assertOk();
        $this->assertSame([9560, 1737], array_column($res->json('results'), 'id'));
        $this->assertSame(46, $res->json('results.0.fill.price'));
        $this->assertNull($res->json('results.0.linked_to'));
        $this->assertSame('منتج مربوط', $res->json('results.1.linked_to'));
    }

    public function test_admin_search_reports_when_the_service_is_down(): void
    {
        Http::fake(['*' => Http::response('down', 500)]);
        $this->actingAs($this->admin)->getJson(route('admin.products.eg-search', ['q' => 'concor']))
            ->assertStatus(503)->assertJson(['error' => __('egdrugs.unavailable')]);
    }

    public function test_saving_the_product_links_and_unlinks_it(): void
    {
        $this->fakeApi();
        $p = $this->product();

        $payload = [
            'name_ar' => 'بنادول', 'name_en' => 'Panadol Advance', 'category_id' => $this->cat->id, 'price' => 50,
            'is_active' => '1', 'eg_drug_id' => 9560,
        ];
        $this->actingAs($this->admin)->put(route('admin.products.update', $p), $payload)
            ->assertRedirect()->assertSessionHas('success')->assertSessionMissing('warning');

        $p->refresh();
        $this->assertSame(9560, $p->eg_drug_id);
        $this->assertSame(46.0, $p->officialPrice());
        $this->assertNotNull($p->eg_synced_at);

        // صفحة التعديل بتوضح الربط والسعر الرسمي
        $this->actingAs($this->admin)->get(route('admin.products.edit', $p))->assertOk()
            ->assertSee('بانادول ادفانس 500مجم 24 قرص')->assertSee('data-official="46"', false);

        // دوا مش موجود: المنتج بيتحفظ مع تنبيه
        $this->actingAs($this->admin)->put(route('admin.products.update', $p), ['eg_drug_id' => 999] + $payload)
            ->assertSessionHas('warning', __('egdrugs.link_failed'));
        $this->assertSame(9560, $p->refresh()->eg_drug_id);

        // فك الربط
        $this->actingAs($this->admin)->put(route('admin.products.update', $p), ['eg_drug_id' => ''] + $payload);
        $p->refresh();
        $this->assertNull($p->eg_drug_id);
        $this->assertNull($p->eg_data);
    }

    public function test_store_product_page_shows_arabic_uses(): void
    {
        // منتج من غير مادة فعالة (مفيش نشرة FDA) بس مربوط بالدليل
        $p = $this->product(['active_ingredient' => null, 'eg_drug_id' => 9560, 'eg_data' => EgDrugs::normalize(self::ADVANCE)]);

        $this->get(route('store.product', $p->slug))->assertOk()
            ->assertSee(__('egdrugs.uses_title'))->assertSee('مسكن للصداع')
            ->assertSee('id="leaflet-tab"', false)
            ->assertDontSee(route('store.product.leaflet', $p), false);

        // مع نشرة FDA: الرابط بيقول إن الاستخدامات ظاهرة
        $p->update(['active_ingredient' => 'Paracetamol']);
        $this->get(route('store.product', $p->slug))->assertOk()
            ->assertSee(route('store.product.leaflet', ['product' => $p, 'eg' => 1]), false);

        // منتج مش مربوط ومن غير مادة فعالة: مفيش تاب
        $p->update(['active_ingredient' => null, 'eg_drug_id' => null, 'eg_data' => null]);
        $this->get(route('store.product', $p->slug))->assertOk()->assertDontSee('id="leaflet-tab"', false);
    }

    public function test_official_prices_page(): void
    {
        $this->product(['eg_drug_id' => 9560, 'eg_data' => EgDrugs::normalize(self::ADVANCE), 'official_price' => 40]);
        $this->product(['name_en' => 'Cheap', 'slug' => 'cheap', 'sku' => 'HF-2', 'price' => 30, 'eg_drug_id' => 1737, 'eg_data' => EgDrugs::normalize(self::EXTRA), 'official_price' => 116]);
        $this->product(['name_en' => 'Unlinked', 'name_ar' => 'دوا مش مربوط', 'slug' => 'u', 'sku' => 'HF-3']);

        $this->actingAs($this->admin)->get(route('admin.products.official-prices'))->assertOk()
            ->assertSee(__('egdrugs.tab_above'))->assertSeeInOrder(['+10.00', '-86.00']);
        $this->actingAs($this->admin)->get(route('admin.products.official-prices', ['show' => 'above']))->assertOk()
            ->assertSee('+10.00')->assertDontSee('-86.00');
        $this->actingAs($this->admin)->get(route('admin.products.official-prices', ['show' => 'unlinked']))->assertOk()
            ->assertSee('دوا مش مربوط');
        $this->actingAs($this->admin)->get(route('admin.products.official-prices', ['q' => 'Cheap']))->assertOk()
            ->assertSee('-86.00')->assertDontSee('+10.00');
    }

    /** ملف CSV بنفس شكل ملف الدليل */
    private function csv(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'egcsv').'.csv';
        $h = fopen($path, 'w');
        fwrite($h, "\u{FEFF}");
        $cols = ['id', 'name', 'arabic', 'active', 'company', 'price', 'oldprice', 'barcode', 'barcode_valid', 'slug', 'units', 'description', 'uses'];
        fputcsv($h, $cols, escape: '\\');
        foreach ($rows as $r) {
            fputcsv($h, array_map(fn ($c) => $r[$c] ?? '', $cols), escape: '\\');
        }
        // سطر من غير سعر علشان الملف يعدّي حد الحجم الأدنى
        fputcsv($h, ['999999', 'padding row', '', '', '', '', '', '', '0', 'pad', '1', 'x', str_repeat('ا', 600)], escape: '\\');
        fclose($h);

        return $path;
    }

    private function catalogRows(): array
    {
        return [
            self::ADVANCE,
            self::EXTRA,
            ['id' => 50, 'name' => 'ciprofar 500mg 10 f.c.tabs', 'arabic' => 'سيبروفار 500 مجم', 'active' => 'ciprofloxacin', 'company' => 'pharco', 'price' => '60', 'description' => 'antibiotic.quinolone', 'uses' => 'مضاد حيوي'],
            ['id' => 51, 'name' => 'hairo shampoo 200 ml', 'arabic' => 'هيرو شامبو', 'company' => 'x', 'price' => '120', 'description' => ''],
            ['id' => 52, 'name' => 'calmo 20mg 30 tabs', 'arabic' => 'كالمو', 'active' => 'fluoxetine', 'company' => 'x', 'price' => '80', 'description' => 'psychiatric.antidepressants'],
            ['id' => 53, 'name' => 'no price drug', 'arabic' => 'بدون سعر', 'price' => '', 'description' => 'analgesic'],
            ['id' => 50, 'name' => 'duplicate row', 'arabic' => 'مكرر', 'price' => '10', 'description' => 'analgesic'],
        ];
    }

    public function test_import_adds_every_medicine_and_refreshes_daily(): void
    {
        foreach (['pain-relief' => 'مسكنات', 'antibiotics' => 'مضادات', 'personal-care' => 'عناية'] as $slug => $ar) {
            Category::create(['name_ar' => $ar, 'name_en' => $slug, 'slug' => $slug]);
        }
        // منتج موجود ومربوط، وسعره = الرسمي القديم (40)
        $advance = $this->product(['eg_drug_id' => 9560, 'price' => 40, 'official_price' => 40, 'eg_data' => ['price' => 40]]);

        $this->artisan('drugs:import-eg', ['--file' => $this->csv($this->catalogRows())])->assertSuccessful();

        // اتضاف 4 أصناف (من غير اللي ملوش سعر والمكرر)
        $this->assertSame(5, Product::whereNotNull('eg_drug_id')->count());
        $extra = Product::where('eg_drug_id', 1737)->firstOrFail();
        $this->assertSame('pain-relief', $extra->category->slug);
        $this->assertSame('بنادول اكسترا 48 قرص', $extra->name_ar);
        $this->assertSame('116.00', (string) $extra->price);
        $this->assertSame('EG-1737', $extra->sku);
        $this->assertFalse($extra->requires_prescription);
        $this->assertTrue($extra->is_active);
        $this->assertSame(0, $extra->stock()->count()); // من غير صفوف مخزون

        $cipro = Product::where('eg_drug_id', 50)->firstOrFail();
        $this->assertSame('antibiotics', $cipro->category->slug);
        $this->assertTrue($cipro->requires_prescription);
        $this->assertSame('personal-care', Product::where('eg_drug_id', 51)->first()->category->slug);
        $this->assertSame('nervous-system', Product::where('eg_drug_id', 52)->first()->category->slug);
        $this->assertNull(Product::where('eg_drug_id', 53)->first());

        // الموجود: الرسمي اتغيّر 40 → 46 وسعرنا ماشي معاه
        $advance->refresh();
        $this->assertSame('46.00', (string) $advance->price);
        $this->assertSame(46.0, $advance->officialPrice());
        $this->assertSame(['يُستخدم كخافض للحرارة', 'مسكن للصداع'], $advance->egUses());

        // الأدمن غيّر سعر صنف بإيده، والرسمي اتغيّر في الدليل
        $extra->update(['price' => 110]);
        $rows = $this->catalogRows();
        $rows[1]['price'] = '125';
        $rows[2]['price'] = '65';
        $this->assertSame(0, \Illuminate\Support\Facades\Artisan::call('drugs:import-eg', ['--file' => $this->csv($rows)]));
        $this->assertStringContainsString('Added 0, updated 2 (1 price changes)', \Illuminate\Support\Facades\Artisan::output());
        $this->assertSame('110.00', (string) $extra->refresh()->price);  // سعر الأدمن فضل
        $this->assertSame(125.0, $extra->officialPrice());
        $this->assertSame('65.00', (string) $cipro->refresh()->price);   // كان زي الرسمي فاتغيّر
        $this->assertSame(5, Product::whereNotNull('eg_drug_id')->count());
    }

    public function test_admin_refresh_downloads_the_database(): void
    {
        Http::fake(['*eg_drugs.csv' => Http::response(file_get_contents($this->csv($this->catalogRows())))]);

        $this->actingAs($this->admin)->from(route('admin.products.official-prices'))
            ->post(route('admin.products.official-prices.sync'))
            ->assertRedirect(route('admin.products.official-prices'))
            ->assertSessionHas('success', __('egdrugs.synced', ['created' => 5, 'updated' => 0, 'repriced' => 0]));
        $this->assertSame(5, Product::whereNotNull('eg_drug_id')->count());
    }

    public function test_sitemap_split_files_work(): void
    {
        \Illuminate\Support\Facades\Cache::flush();
        $p = $this->product();

        $this->get(route('sitemap.products', 1))->assertOk()->assertSee(route('store.product', $p->slug), false);
        $this->get(route('sitemap.products', 2))->assertNotFound();
        $this->get(route('sitemap.pages'))->assertOk()->assertSee(route('store.shop'), false)->assertDontSee(route('store.product', $p->slug), false);
        // متجر صغير: الملف الرئيسي فيه كل حاجة زي الأول
        $this->get(route('sitemap'))->assertOk()->assertSee('<urlset', false)->assertSee(route('store.product', $p->slug), false);
    }

    public function test_admin_refresh_reports_download_failure(): void
    {
        Http::fake(['*' => Http::response('<html>error</html>', 200)]);

        $this->actingAs($this->admin)->post(route('admin.products.official-prices.sync'))
            ->assertSessionHas('error', __('egdrugs.unavailable'));
        $this->assertSame(0, Product::count());
    }

    public function test_auto_link_only_takes_clear_matches(): void
    {
        $results = array_map([EgDrugs::class, 'normalize'], [self::ADVANCE, self::EXTRA]);

        $advance = $this->product();
        $this->assertSame(9560, LinkEgDrugs::bestMatch($advance, $results)['id']);

        // تركيز مختلف = مفيش تطابق
        $other = new Product(['name_en' => 'Panadol Advance', 'strength' => '1000mg', 'pack_size' => '24 Tab']);
        $this->assertNull(LinkEgDrugs::bestMatch($other, $results));

        // بالكوماند
        $this->fakeApi();
        $this->artisan('drugs:link-eg')->assertSuccessful();
        $this->assertSame(9560, $advance->refresh()->eg_drug_id);
        $this->assertSame('بانادول ادفانس 500مجم 24 قرص', $advance->eg_data['arabic']);
    }

    public function test_every_company_becomes_a_brand_of_its_owner(): void
    {
        $pain = Category::create(['name_ar' => 'مسكنات', 'name_en' => 'Pain', 'slug' => 'pain-relief']);
        $gsk = Brand::create(['name_ar' => 'جي إس كي', 'name_en' => 'GSK', 'slug' => 'gsk']);
        $mine = Brand::create(['name_ar' => 'ماركتي', 'name_en' => 'Mine', 'slug' => 'mine']);
        $row = fn ($id, $company, $extra = []) => $extra + ['id' => $id, 'name' => "drug $id 500mg 20 tabs", 'arabic' => "دواء $id", 'company' => $company, 'price' => '20', 'description' => 'analgesic'];
        // منتج الأدمن اختار ماركته: ما تتغيّرش
        $this->product(['eg_drug_id' => 7, 'brand_id' => $mine->id, 'eg_data' => ['price' => 20]]);

        $this->artisan('drugs:import-eg', ['--file' => $this->csv([
            $row(1, 'alexandria > glaxo smithkline'),          // تصنيع لحساب GSK → GSK
            $row(2, 'bioderma laboratories - france > biotech egypt'), // مستورد → الماركة الأصلية
            $row(3, 'acme labs > biotech egypt'),
            $row(4, 'glaxo smithkline'),                       // GSK بيظهر لوحده كمان، يعني مش وكيل
            $row(5, 'eipico.'),
            $row(6, 'company'),                                // مفيش شركة
            $row(7, 'pharco'),
        ])])->assertSuccessful()->expectsOutputToContain('new brands');

        $brandOf = fn ($id) => Product::where('eg_drug_id', $id)->first()->brand?->name_en;
        $this->assertSame('GSK', $brandOf(1));
        $this->assertSame('Bioderma Laboratories', $brandOf(2));
        $this->assertSame('Acme Labs', $brandOf(3));
        $this->assertSame('EIPICO', $brandOf(5));
        $this->assertNull($brandOf(6));
        $this->assertSame('Mine', $brandOf(7));
        $this->assertSame(0, Brand::where('name_en', 'like', '%biotech%')->count()); // الوكيل مش ماركة

        // صفحة كل الماركات + الحروف + البحث
        Product::query()->update(['category_id' => $pain->id]);
        $this->get(route('store.brands'))->assertOk()->assertSee('جي إس كي')->assertSee('Bioderma Laboratories')->assertSee('EIPICO');
        $this->get(route('store.brands', ['letter' => 'B']))->assertOk()->assertSee('Bioderma Laboratories')->assertDontSee('EIPICO');
        $this->get(route('store.brands', ['q' => 'acme']))->assertOk()->assertSee('Acme Labs')->assertDontSee('Bioderma Laboratories');
        $this->get(route('store.home'))->assertOk()->assertSee(route('store.brands'));
        $this->get(route('store.category', 'pain-relief'))->assertOk()->assertSee('Acme Labs');
        $this->get(route('store.brand', Brand::where('name_en', 'Acme Labs')->value('slug')))->assertOk()->assertSee('دواء 3', false);
    }

    public function test_import_writes_arabic_and_english_descriptions_from_the_data(): void
    {
        foreach (['pain-relief' => 'مسكنات', 'antibiotics' => 'مضادات', 'personal-care' => 'عناية'] as $slug => $ar) {
            Category::create(['name_ar' => $ar, 'name_en' => $slug, 'slug' => $slug]);
        }
        $rows = $this->catalogRows();
        // الاستخدامات فقرة واحدة، وفيها اسم دوا تاني بيتشرح بيه
        $rows[2]['uses'] = 'أوجمنتين (Augmentin) هو مضاد حيوي قوي. يستخدم أوجمنتين لعلاج التهابات الحلق. التهابات المسالك البولية.';
        $rows[2]['units'] = '10';
        $this->artisan('drugs:import-eg', ['--file' => $this->csv($rows)])->assertSuccessful();

        $cipro = Product::where('eg_drug_id', 50)->firstOrFail();
        $this->assertTrue($cipro->description_auto);
        $this->assertStringContainsString('سيبروفار 500 مجم من إنتاج', $cipro->description_ar);
        $this->assertStringContainsString('والمادة الفعالة فيه Ciprofloxacin', $cipro->description_ar);
        $this->assertStringContainsString('مضاد حيوي بيُستخدم لعلاج العدوى البكتيرية', $cipro->description_ar);
        $this->assertStringContainsString("• يستخدم الدوا ده لعلاج التهابات الحلق.
• التهابات المسالك البولية.", $cipro->description_ar);
        $this->assertStringNotContainsString('أوجمنتين', $cipro->description_ar);
        $this->assertStringContainsString('دوا بروشتة', $cipro->description_ar);
        $this->assertStringContainsString('An antibiotic used to treat bacterial infections', $cipro->description_en);
        $this->assertStringContainsString('Prescription medicine', $cipro->description_en);

        // منتج عناية من غير تصنيف: وصف عام بالقسم وملاحظة عناية مش دوا
        $shampoo = Product::where('eg_drug_id', 51)->firstOrFail();
        $this->assertStringContainsString('من منتجات قسم عناية', $shampoo->description_ar);
        $this->assertStringContainsString('جرّبه الأول على جزء صغير', $shampoo->description_ar);

        // الأدمن عدّل الوصف → التحديث اليومي ما يكتبش فوقه
        $cipro->update(['description_ar' => 'وصف الأدمن']);
        $this->assertFalse($cipro->refresh()->description_auto);
        $this->artisan('drugs:describe-eg')->assertSuccessful();
        $this->assertSame('وصف الأدمن', $cipro->refresh()->description_ar);

        // صفحة المنتج بتعرض الوصف، والـ meta description بتفضل جملة السعر للوصف الأوتوماتيك
        $html = $this->get(route('store.product', $shampoo->slug))->assertOk()->assertSee('من منتجات قسم عناية')->getContent();
        preg_match('/<meta name="description" content="([^"]*)">/', $html, $m);
        $this->assertStringContainsString('بسعر 120.00 ج.م', $m[1]);
        $this->assertStringNotContainsString('من منتجات قسم', $m[1]);
    }

    public function test_uses_are_split_safely_for_arabic_text(): void
    {
        // trim بالبايت كان بيقص أول حرف عربي بعد الترقيم
        $this->assertSame(['تفتيح وتبييض لون البشرة', 'إزالة الكلف'], EgDrugs::usesList('1- تفتيح وتبييض لون البشرة . 2- إزالة الكلف.'));
        $this->assertSame(['تخفيف الصداع', 'يقلل الحرارة'], \App\Services\DrugInfo\EgDescriptions::uses('تخفيف الصداع. يقلل الحرارة.'));
    }
}
