<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ProductImagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Branch $branch;
    private Category $cat;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->branch = Branch::create([
            'name_ar' => 'فرع', 'name_en' => 'Branch', 'slug' => 'b', 'city_ar' => 'x', 'city_en' => 'x', 'address_ar' => 'x', 'address_en' => 'x',
        ]);
        $this->cat = Category::create(['name_ar' => 'مسكنات', 'name_en' => 'Pain', 'slug' => 'pain-relief']);
    }

    private function product(string $sku, array $attrs = [], int $qty = 0): Product
    {
        $p = Product::create(array_merge([
            'category_id' => $this->cat->id, 'name_ar' => 'بنادول 500 مجم', 'name_en' => 'Panadol '.$sku, 'slug' => strtolower($sku),
            'sku' => $sku, 'price' => 50, 'dosage_form' => 'Tablets', 'strength' => '500mg',
        ], $attrs));
        if ($qty) {
            Stock::create(['branch_id' => $this->branch->id, 'product_id' => $p->id, 'quantity' => $qty]);
        }

        return $p;
    }

    private function jpeg(int $w = 300, int $h = 300, string $name = 'x.jpg'): string
    {
        $file = UploadedFile::fake()->image($name, $w, $h); // لازم يفضل متشال لحد ما نقراه

        return (string) file_get_contents($file->getRealPath());
    }

    private function zip(array $files): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'imgzip').'.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        foreach ($files as $name => $bytes) {
            $zip->addFromString($name, $bytes);
        }
        $zip->close();

        return new UploadedFile($path, 'photos.zip', 'application/zip', null, true);
    }

    public function test_zip_upload_matches_by_barcode_and_sku(): void
    {
        $a = $this->product('EG-1', ['barcode' => '6221025048233']);
        $b = $this->product('A-1');
        $c = $this->product('EG-3', ['image' => 'products/old.jpg']);
        Storage::disk('public')->put('products/old.jpg', 'x');

        $this->actingAs($this->admin)->post(route('admin.products.images.store'), ['files' => [$this->zip([
            'folder/6221025048233.jpg' => $this->jpeg(),
            '6221025048233_2.jpg' => $this->jpeg(),
            'a-1.png' => $this->jpeg(200, 200, 'p.png'),
            'EG-3.jpg' => $this->jpeg(),
            'unknown.jpg' => $this->jpeg(),
            'EG-1_3.jpg' => 'not an image',
            '__MACOSX/._6221025048233.jpg' => 'junk',
            'notes.txt' => 'x',
        ])]])
            ->assertRedirect(route('admin.products.images'))
            ->assertSessionHas('success', __('images.done', ['main' => 2, 'gallery' => 1, 'skipped' => 1]))
            ->assertSessionHas('images_unmatched', ['unknown.jpg'])
            ->assertSessionHas('images_invalid', ['EG-1_3.jpg']);

        $a->refresh();
        $this->assertNotNull($a->image);
        Storage::disk('public')->assertExists($a->image);
        $this->assertCount(1, $a->images);
        $this->assertNotNull($b->refresh()->image);
        $this->assertSame('products/old.jpg', $c->refresh()->image); // ما اتغيّرش من غير "استبدل"

        // مع "استبدل"
        $this->actingAs($this->admin)->post(route('admin.products.images.store'), [
            'files' => [UploadedFile::fake()->image('EG-3.jpg', 100, 100)], 'replace' => '1',
        ])->assertSessionHas('success');
        $this->assertNotSame('products/old.jpg', $c->refresh()->image);
        Storage::disk('public')->assertMissing('products/old.jpg');
    }

    public function test_big_photos_are_resized_to_webp(): void
    {
        $p = $this->product('EG-9', ['barcode' => '123456789012']);
        $this->actingAs($this->admin)->post(route('admin.products.images.store'), [
            'files' => [UploadedFile::fake()->image('123456789012.jpg', 3000, 2000)],
        ]);

        $path = $p->refresh()->image;
        $this->assertStringEndsWith('.webp', $path);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([1200, 800], [$w, $h]);
    }

    public function test_page_is_admin_only_and_counts_missing_images(): void
    {
        $this->product('EG-1', [], 5);
        $this->product('EG-2');

        $pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->branch->id]);
        $this->actingAs($pharmacist)->get(route('admin.products.images'))->assertForbidden();

        $this->actingAs($this->admin)->get(route('admin.products.images'))->assertOk()
            ->assertSee(__('images.missing_stocked'))->assertSee('name="files[]"', false);

        // فلتر "متوفر من غير صورة" في صفحة المنتجات
        $this->actingAs($this->admin)->get(route('admin.products.index', ['image' => 'missing', 'stock' => 'in']))->assertOk()
            ->assertSee('EG-1')->assertDontSee('EG-2')->assertSee(__('images.filter_missing'));
    }

    public function test_products_without_photo_show_a_drawn_pack(): void
    {
        $p = $this->product('EG-5', ['dosage_form' => 'Syrup', 'name_en' => 'Tussin Syrup'], 3);

        $this->get(route('store.product', $p->slug))->assertOk()
            ->assertSee('class="product-art', false)->assertSee('بنادول', false)->assertSee('500mg');
        $this->get(route('store.category', $this->cat->slug))->assertOk()->assertSee('class="product-art', false);
        $this->assertSame('bottle', \App\Support\ProductArt::shape($p));
    }

    public function test_image_requests_list_companies_and_export_excel(): void
    {
        $eg = fn ($company) => ['eg_data' => ['company' => $company]];
        $this->product('EG-1', ['barcode' => '111222333444'] + $eg('alexandria > glaxo smithkline'));
        $this->product('EG-2', ['barcode' => '999888777666'] + $eg('glaxo smithkline'));
        $this->product('EG-3', ['barcode' => '999888777666'] + $eg('pharco'));   // نفس الباركود
        $this->product('EG-4', ['image' => 'products/x.jpg'] + $eg('pharco'));   // عنده صورة

        $pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->branch->id]);
        $this->actingAs($pharmacist)->get(route('admin.products.image-requests'))->assertForbidden();

        $this->actingAs($this->admin)->get(route('admin.products.image-requests'))->assertOk()
            ->assertSeeInOrder(['glaxo smithkline', '2', 'pharco', '1 <small class="text-muted">/ 2'], false)
            ->assertSee(':company', false);

        $res = $this->actingAs($this->admin)->get(route('admin.products.image-requests.export', ['company' => 'glaxo smithkline']))->assertOk();
        $reader = new \OpenSpout\Reader\XLSX\Reader;
        $reader->open($res->getFile()->getPathname());
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
        }
        $reader->close();

        $this->assertSame(__('imgreq.col_file'), $rows[0][0]);
        $files = array_column(array_slice($rows, 1), 0);
        sort($files);
        // الباركود المتكرر بياخد الـ SKU علشان الصورة تروح للمنتج الصح
        $this->assertSame(['111222333444.jpg', 'EG-2.jpg'], $files);

        $this->actingAs($this->admin)->get(route('admin.products.image-requests.export', ['company' => 'nobody']))->assertNotFound();
    }
}
