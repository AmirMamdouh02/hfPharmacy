<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class ProductImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Branch $nasr;
    private Branch $maadi;
    private Category $painkillers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $branch = fn ($slug, $ar) => Branch::create([
            'name_ar' => $ar, 'name_en' => ucfirst($slug), 'slug' => $slug, 'city_ar' => 'x', 'city_en' => 'x', 'address_ar' => 'x', 'address_en' => 'x',
        ]);
        $this->nasr = $branch('nasr', 'مدينة نصر');
        $this->maadi = $branch('maadi', 'المعادي');
        $meds = Category::create(['name_ar' => 'الأدوية', 'name_en' => 'Medicines', 'slug' => 'medicines']);
        $this->painkillers = Category::create(['name_ar' => 'مسكنات', 'name_en' => 'Painkillers', 'slug' => 'painkillers', 'parent_id' => $meds->id]);
    }

    /** بيعمل ملف xlsx من صفوف (أول صف = العناوين) */
    private function xlsx(array $rows, string $name = 'products.xlsx'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();

        return new UploadedFile($path, $name, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function existing(string $sku, array $attrs = []): Product
    {
        $p = Product::create(array_merge([
            'category_id' => $this->painkillers->id, 'name_ar' => 'قديم', 'name_en' => 'Old', 'slug' => strtolower($sku),
            'sku' => $sku, 'price' => 30, 'barcode' => '111',
        ], $attrs));
        Stock::create(['branch_id' => $this->nasr->id, 'product_id' => $p->id, 'quantity' => 5]);
        Stock::create(['branch_id' => $this->maadi->id, 'product_id' => $p->id, 'quantity' => 7]);

        return $p;
    }

    public function test_import_page_template_and_export_are_admin_only(): void
    {
        $pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->nasr->id]);
        $this->actingAs($pharmacist)->get(route('admin.products.import'))->assertForbidden();
        $this->actingAs($pharmacist)->get(route('admin.products.export'))->assertForbidden();

        $this->actingAs($this->admin)->get(route('admin.products.index'))->assertOk()->assertSee(route('admin.products.import'), false);
        $this->actingAs($this->admin)->get(route('admin.products.import'))->assertOk()
            ->assertSee(__('import.download_template'))->assertSee('name="file"', false);

        $res = $this->actingAs($this->admin)->get(route('admin.products.import.template'))->assertOk();
        $this->assertStringContainsString('spreadsheetml', $res->headers->get('Content-Type'));

        // القالب فيه العناوين ومخزون كل فرع وشيت الأقسام
        $reader = new Reader;
        $reader->open($res->getFile()->getPathname());
        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $sheets[] = collect(iterator_to_array($sheet->getRowIterator(), false))->map->toArray()->all();
        }
        $reader->close();
        $this->assertContains(__('import.cols.name_ar').' *', $sheets[0][0]);
        $this->assertContains(__('import.stock_col', ['branch' => 'المعادي']), $sheets[0][0]);
        $this->assertSame('مسكنات', $sheets[1][1][0] === 'الأدوية' ? $sheets[1][2][0] : $sheets[1][1][0]);
        $this->assertCount(3, $sheets);
    }

    public function test_upload_preview_and_import_creates_and_updates_products(): void
    {
        $old = $this->existing('HF-00007');
        Brand::create(['name_ar' => 'جي إس كي', 'name_en' => 'GSK', 'slug' => 'gsk']);

        $file = $this->xlsx([
            ['SKU', 'الاسم بالعربي *', 'English name', 'القسم', 'Brand', 'السعر', 'سعر الخصم', 'بروشتة', 'مخزون مدينة نصر', 'Stock Maadi', 'عمود غريب'],
            ['', 'بنادول', 'Panadol', 'مسكنات', 'GSK', '45', '', 'لا', 10, '', 'x'],
            ['hf-00007', '', '', '', '', '٣٥', '30', 'نعم', '', 2, ''],
            ['', 'بروفين', 'Brufen', 'Painkillers', 'Abbott', '1,250.50', '', 'yes', '', '', ''],
            ['', 'غلط', 'Wrong', 'قسم مش موجود', '', 'abc', '', 'ربما', -1, '', ''],
            ['', '', '', '', '', '', '', '', '', '', ''],
            ['NEW-1', 'جديد', 'New', 'الأدوية', '', '20', '25', '', '', '', ''],
        ]);

        $this->actingAs($this->admin)->post(route('admin.products.import.analyze'), ['file' => $file])
            ->assertRedirect(route('admin.products.import.preview'));

        $this->actingAs($this->admin)->get(route('admin.products.import.preview'))->assertOk()
            ->assertSee('بنادول')->assertSee('HF-00007')
            ->assertSee(__('import.err_category', ['name' => 'قسم مش موجود']))
            ->assertSee(__('import.err_sale_price'))
            ->assertSee(__('import.new_brands', ['list' => 'Abbott']))
            ->assertSee(__('import.unknown_cols', ['list' => 'عمود غريب']))
            ->assertSee(trans_choice('import.confirm', 3, ['count' => 3]));
        $this->assertSame(1, Product::count()); // لسه ما اتحفظش حاجة

        $this->actingAs($this->admin)->post(route('admin.products.import.store'))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success', __('import.done', ['created' => 2, 'updated' => 1]));

        $panadol = Product::where('name_en', 'Panadol')->with('branches')->firstOrFail();
        $this->assertSame($this->painkillers->id, $panadol->category_id);
        $this->assertSame('gsk', $panadol->brand->slug);
        $this->assertSame('45.00', (string) $panadol->price);
        $this->assertFalse($panadol->requires_prescription);
        $this->assertTrue($panadol->is_active);
        $this->assertMatchesRegularExpression('/^HF-\d{5}$/', $panadol->sku);
        $this->assertSame(10, $panadol->branches->firstWhere('id', $this->nasr->id)->pivot->quantity);
        $this->assertSame(0, $panadol->branches->firstWhere('id', $this->maadi->id)->pivot->quantity);

        $brufen = Product::where('name_en', 'Brufen')->firstOrFail();
        $this->assertSame('1250.50', (string) $brufen->price);
        $this->assertTrue($brufen->requires_prescription);
        $this->assertSame('Abbott', $brufen->brand->name_en);

        // التحديث: اللي اتكتب بس، والفاضي فضل زي ما هو
        $old->refresh()->load('branches');
        $this->assertSame('35.00', (string) $old->price);
        $this->assertSame('30.00', (string) $old->sale_price);
        $this->assertTrue($old->requires_prescription);
        $this->assertSame('قديم', $old->name_ar);
        $this->assertSame('111', $old->barcode);
        $this->assertSame(5, $old->branches->firstWhere('id', $this->nasr->id)->pivot->quantity);
        $this->assertSame(2, $old->branches->firstWhere('id', $this->maadi->id)->pivot->quantity);

        $this->assertNull(Product::where('name_en', 'Wrong')->first());
        $this->assertNull(Product::where('sku', 'NEW-1')->first());

        // المراجعة اتمسحت
        $this->actingAs($this->admin)->get(route('admin.products.import.preview'))->assertRedirect(route('admin.products.import'));
    }

    public function test_export_then_reimport_without_changes_changes_nothing(): void
    {
        $this->existing('HF-00001', ['name_ar' => 'منتج', 'name_en' => 'Item', 'requires_prescription' => true]);

        $export = $this->actingAs($this->admin)->get(route('admin.products.export'))->assertOk();
        $copy = tempnam(sys_get_temp_dir(), 'exp').'.xlsx';
        copy($export->getFile()->getPathname(), $copy);

        $this->actingAs($this->admin)->post(route('admin.products.import.analyze'), [
            'file' => new UploadedFile($copy, 'export.xlsx', null, null, true),
        ])->assertRedirect(route('admin.products.import.preview'));

        $this->actingAs($this->admin)->get(route('admin.products.import.preview'))->assertOk()
            ->assertSee(__('import.nothing'))->assertDontSee('action="'.route('admin.products.import.store').'"', false);
    }

    public function test_csv_is_supported_and_bad_files_are_rejected(): void
    {
        $csv = tempnam(sys_get_temp_dir(), 'csv').'.csv';
        file_put_contents($csv, "\u{FEFF}name_ar,name_en,category,price,stock_nasr\nكريم,Cream,مسكنات,12.5,4\n");
        $this->actingAs($this->admin)->post(route('admin.products.import.analyze'), [
            'file' => new UploadedFile($csv, 'p.csv', 'text/csv', null, true),
        ])->assertRedirect(route('admin.products.import.preview'));
        $this->actingAs($this->admin)->post(route('admin.products.import.store'))->assertSessionHas('success');
        $cream = Product::where('name_en', 'Cream')->with('branches')->firstOrFail();
        $this->assertSame(4, $cream->branches->firstWhere('id', $this->nasr->id)->pivot->quantity);

        // ناقص أعمدة مطلوبة
        $this->actingAs($this->admin)->from(route('admin.products.import'))->post(route('admin.products.import.analyze'), [
            'file' => $this->xlsx([['الاسم بالعربي', 'السعر'], ['x', 1]]),
        ])->assertRedirect(route('admin.products.import'))->assertSessionHasErrors('file');

        // عناوين بس
        $this->actingAs($this->admin)->from(route('admin.products.import'))->post(route('admin.products.import.analyze'), [
            'file' => $this->xlsx([['name_ar', 'name_en', 'category', 'price']]),
        ])->assertSessionHasErrors(['file' => __('import.err_empty')]);

        // مش Excel
        $this->actingAs($this->admin)->from(route('admin.products.import'))->post(route('admin.products.import.analyze'), [
            'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('file');
    }

    public function test_duplicate_sku_in_file_is_an_error(): void
    {
        $this->actingAs($this->admin)->post(route('admin.products.import.analyze'), [
            'file' => $this->xlsx([
                ['sku', 'name_ar', 'name_en', 'category', 'price'],
                ['A-1', 'أ', 'A', 'مسكنات', 5],
                ['a-1', 'ب', 'B', 'مسكنات', 6],
            ]),
        ]);

        $this->actingAs($this->admin)->get(route('admin.products.import.preview'))->assertOk()
            ->assertSee(__('import.err_dup_sku', ['sku' => 'A-1', 'line' => 2]));
        $this->actingAs($this->admin)->post(route('admin.products.import.store'));
        $this->assertSame(['A-1'], Product::pluck('sku')->all());
    }
}
