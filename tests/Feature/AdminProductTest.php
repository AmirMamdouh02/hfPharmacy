<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Category $category;
    private Brand $brand;
    private Branch $branchA;
    private Branch $branchB;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->category = Category::create(['name_ar' => 'أدوية', 'name_en' => 'Medicines', 'slug' => 'medicines']);
        $this->brand = Brand::create(['name_ar' => 'جي إس كي', 'name_en' => 'GSK', 'slug' => 'gsk']);

        $branch = fn ($slug) => Branch::create([
            'name_ar' => "فرع $slug", 'name_en' => "$slug Branch", 'slug' => $slug,
            'city_ar' => 'القاهرة', 'city_en' => 'Cairo', 'address_ar' => 'x', 'address_en' => 'x',
        ]);
        $this->branchA = $branch('a');
        $this->branchB = $branch('b');
    }

    private function product(array $attrs = []): Product
    {
        static $n = 0;
        $n++;

        return Product::create(array_merge([
            'category_id' => $this->category->id,
            'name_ar' => "منتج $n", 'name_en' => "Product $n", 'slug' => "product-$n", 'sku' => 'HF-'.str_pad($n, 5, '0', STR_PAD_LEFT),
            'price' => 100,
        ], $attrs));
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name_ar' => 'بنادول إكسترا',
            'name_en' => 'Panadol Extra',
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'price' => 54,
            'sale_price' => 49.5,
            'active_ingredient' => 'Paracetamol',
            'requires_prescription' => '0',
            'is_active' => '1',
            'stock' => [
                $this->branchA->id => ['quantity' => 40, 'low_stock_threshold' => 10, 'expiry_date' => '2027-06-01'],
                $this->branchB->id => ['quantity' => 3, 'low_stock_threshold' => 5],
            ],
        ], $overrides);
    }

    // ---------- Access ----------

    public function test_guest_cannot_see_products(): void
    {
        $this->get(route('admin.products.index'))->assertRedirect(route('admin.login'));
    }

    public function test_pharmacist_can_view_but_not_manage(): void
    {
        $pharmacist = User::factory()->create(['role' => 'pharmacist']);
        $product = $this->product();

        $this->actingAs($pharmacist)->get(route('admin.products.index'))
            ->assertOk()->assertSee($product->name_ar)->assertDontSee(route('admin.products.create'));

        $this->actingAs($pharmacist)->get(route('admin.products.create'))->assertForbidden();
        $this->actingAs($pharmacist)->post(route('admin.products.store'), $this->validPayload())->assertForbidden();
        $this->actingAs($pharmacist)->delete(route('admin.products.destroy', $product))->assertForbidden();
        $this->assertDatabaseCount('products', 1);
    }

    // ---------- Index / filters ----------

    public function test_index_search_and_filters(): void
    {
        $panadol = $this->product(['name_en' => 'Panadol', 'active_ingredient' => 'Paracetamol']);
        $augmentin = $this->product(['name_en' => 'Augmentin', 'requires_prescription' => true]);
        $panadol->branches()->attach($this->branchA->id, ['quantity' => 50, 'low_stock_threshold' => 10]);
        $augmentin->branches()->attach($this->branchA->id, ['quantity' => 2, 'low_stock_threshold' => 10]);

        $this->actingAs($this->admin);

        $this->get(route('admin.products.index', ['q' => 'paracet']))
            ->assertOk()->assertSee($panadol->name_ar)->assertDontSee($augmentin->name_ar);

        $this->get(route('admin.products.index', ['rx' => '1']))
            ->assertSee($augmentin->name_ar)->assertDontSee($panadol->name_ar);

        $this->get(route('admin.products.index', ['stock' => 'low']))
            ->assertSee($augmentin->name_ar)->assertDontSee($panadol->name_ar);
    }

    // ---------- Create ----------

    public function test_admin_can_create_product_with_image_gallery_and_stock(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->validPayload([
                'image' => UploadedFile::fake()->image('panadol.jpg', 600, 600),
                'gallery' => [UploadedFile::fake()->image('g1.png'), UploadedFile::fake()->image('g2.webp')],
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $product = Product::firstOrFail();

        $this->assertSame('Panadol Extra', $product->name_en);
        $this->assertSame('panadol-extra', $product->slug);
        $this->assertSame('HF-00001', $product->sku); // كود تلقائي
        $this->assertSame('49.50', $product->sale_price);
        $this->assertTrue($product->is_active);
        $this->assertFalse($product->requires_prescription);

        Storage::disk('public')->assertExists($product->image);
        $this->assertCount(2, $product->images);
        foreach ($product->images as $img) {
            Storage::disk('public')->assertExists($img->path);
        }

        $this->assertDatabaseHas('branch_product', ['product_id' => $product->id, 'branch_id' => $this->branchA->id, 'quantity' => 40]);
        $this->assertDatabaseHas('branch_product', ['product_id' => $product->id, 'branch_id' => $this->branchB->id, 'quantity' => 3, 'low_stock_threshold' => 5]);
    }

    public function test_duplicate_english_name_gets_unique_slug(): void
    {
        $this->product(['name_en' => 'Panadol Extra', 'slug' => 'panadol-extra']);

        $this->actingAs($this->admin)->post(route('admin.products.store'), $this->validPayload());

        $this->assertDatabaseHas('products', ['slug' => 'panadol-extra-2']);
    }

    public function test_validation_errors(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), $this->validPayload([
                'name_ar' => '',
                'price' => 50,
                'sale_price' => 60,          // أعلى من السعر
                'category_id' => 9999,       // مش موجود
                'image' => UploadedFile::fake()->create('virus.exe', 10),
            ]))
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors(['name_ar', 'sale_price', 'category_id', 'image']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_duplicate_sku_is_rejected(): void
    {
        $this->product(['sku' => 'HF-ABC']);

        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->validPayload(['sku' => 'hf-abc']))
            ->assertSessionHasErrors('sku');
    }

    // ---------- Update ----------

    public function test_admin_can_update_product_stock_and_remove_gallery_image(): void
    {
        $this->actingAs($this->admin)->post(route('admin.products.store'), $this->validPayload([
            'gallery' => [UploadedFile::fake()->image('g1.png'), UploadedFile::fake()->image('g2.png')],
        ]));
        $product = Product::firstOrFail();
        $toRemove = $product->images->first();

        $this->put(route('admin.products.update', $product), $this->validPayload([
            'name_en' => 'Panadol Extra Plus',
            'sku' => $product->sku,
            'sale_price' => '',
            'is_active' => '0',
            'remove_gallery' => [$toRemove->id],
            'stock' => [
                $this->branchA->id => ['quantity' => 0, 'low_stock_threshold' => 10],
                $this->branchB->id => ['quantity' => 99, 'low_stock_threshold' => 5],
            ],
        ]))->assertSessionHasNoErrors()->assertRedirect(route('admin.products.edit', $product));

        $product->refresh();
        $this->assertSame('panadol-extra-plus', $product->slug);
        $this->assertNull($product->sale_price);
        $this->assertFalse($product->is_active);
        $this->assertCount(1, $product->images);
        Storage::disk('public')->assertMissing($toRemove->path);
        $this->assertDatabaseHas('branch_product', ['product_id' => $product->id, 'branch_id' => $this->branchB->id, 'quantity' => 99]);
    }

    public function test_edit_page_renders(): void
    {
        $product = $this->product();
        $product->branches()->attach($this->branchA->id, ['quantity' => 5, 'low_stock_threshold' => 10, 'expiry_date' => '2027-01-01']);

        $this->actingAs($this->admin)->get(route('admin.products.edit', $product))
            ->assertOk()->assertSee($product->name_ar)->assertSee('2027-01-01');
    }

    // ---------- Toggle / delete ----------

    public function test_toggle_active(): void
    {
        $product = $this->product(['is_active' => true]);

        $this->actingAs($this->admin)->patch(route('admin.products.toggle', $product))->assertRedirect();
        $this->assertFalse($product->fresh()->is_active);
    }

    public function test_delete_is_soft(): void
    {
        $product = $this->product();

        $this->actingAs($this->admin)->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertSoftDeleted($product);
        $this->actingAs($this->admin)->get(route('admin.products.index'))
            ->assertViewHas('products', fn ($products) => $products->total() === 0);
    }

    public function test_arabic_validation_messages(): void
    {
        $this->actingAs($this->admin)->withSession(['locale' => 'ar'])
            ->post(route('admin.products.store'), $this->validPayload(['name_ar' => '']))
            ->assertSessionHasErrors(['name_ar' => 'حقل الاسم بالعربي مطلوب.']);
    }
}
