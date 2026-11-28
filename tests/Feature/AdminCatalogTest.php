<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCatalogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    private function category(array $attrs = []): Category
    {
        static $n = 0;
        $n++;

        return Category::create(array_merge(['name_ar' => "قسم $n", 'name_en' => "Cat $n", 'slug' => "cat-$n"], $attrs));
    }

    private function brand(array $attrs = []): Brand
    {
        static $n = 0;
        $n++;

        return Brand::create(array_merge(['name_ar' => "ماركة $n", 'name_en' => "Brand $n", 'slug' => "brand-$n"], $attrs));
    }

    private function productIn(Category $category, array $attrs = []): Product
    {
        static $n = 0;
        $n++;

        return Product::create(array_merge([
            'category_id' => $category->id, 'name_ar' => "منتج $n", 'name_en' => "P $n",
            'slug' => "p-$n", 'sku' => "SKU-$n", 'price' => 10,
        ], $attrs));
    }

    // ===================== Access =====================

    public function test_pharmacist_cannot_access_categories_or_brands(): void
    {
        $pharmacist = User::factory()->create(['role' => 'pharmacist']);

        $this->actingAs($pharmacist)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($pharmacist)->get(route('admin.brands.index'))->assertForbidden();
        $this->actingAs($pharmacist)->post(route('admin.brands.store'), ['name_ar' => 'x', 'name_en' => 'x'])->assertForbidden();

        // ومش بيشوف الروابط في القائمة الجانبية
        $this->actingAs($pharmacist)->get(route('admin.products.index'))
            ->assertDontSee(route('admin.categories.index'))
            ->assertDontSee(route('admin.brands.index'));
    }

    // ===================== Categories =====================

    public function test_index_shows_tree(): void
    {
        $parent = $this->category(['name_ar' => 'الأدوية']);
        $this->category(['name_ar' => 'المسكنات', 'parent_id' => $parent->id]);

        $this->actingAs($this->admin)->get(route('admin.categories.index'))
            ->assertOk()->assertSeeInOrder(['الأدوية', 'المسكنات']);
    }

    public function test_create_category_with_icon_image_and_parent(): void
    {
        $parent = $this->category();

        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name_ar' => 'البرد والإنفلونزا', 'name_en' => 'Cold & Flu',
            'parent_id' => $parent->id, 'icon' => 'bi-thermometer-half', 'sort_order' => 3, 'is_active' => '1',
            'image' => UploadedFile::fake()->image('cold.png'),
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.categories.index'));

        $cat = Category::where('name_en', 'Cold & Flu')->firstOrFail();
        $this->assertSame('cold-flu', $cat->slug);
        $this->assertSame($parent->id, $cat->parent_id);
        $this->assertSame(3, $cat->sort_order);
        Storage::disk('public')->assertExists($cat->image);
    }

    public function test_category_cannot_be_nested_three_levels_or_self(): void
    {
        $top = $this->category();
        $child = $this->category(['parent_id' => $top->id]);

        // أب لازم يكون رئيسي
        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name_ar' => 'x', 'name_en' => 'x', 'parent_id' => $child->id,
        ])->assertSessionHasErrors('parent_id');

        // ما ينفعش يبقى أب لنفسه
        $other = $this->category();
        $this->put(route('admin.categories.update', $other), [
            'name_ar' => 'x', 'name_en' => 'x', 'parent_id' => $other->id,
        ])->assertSessionHasErrors('parent_id');

        // قسم عنده أبناء ما ينفعش يبقى فرعي
        $this->put(route('admin.categories.update', $top), [
            'name_ar' => 'x', 'name_en' => 'x', 'parent_id' => $other->id,
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_invalid_icon_is_rejected(): void
    {
        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name_ar' => 'x', 'name_en' => 'x', 'icon' => '<script>',
        ])->assertSessionHasErrors('icon');
    }

    public function test_update_category(): void
    {
        $cat = $this->category(['name_en' => 'Old']);

        $this->actingAs($this->admin)->put(route('admin.categories.update', $cat), [
            'name_ar' => 'جديد', 'name_en' => 'New Name', 'is_active' => '0',
        ])->assertSessionHasNoErrors();

        $cat->refresh();
        $this->assertSame('new-name', $cat->slug);
        $this->assertFalse($cat->is_active);
    }

    public function test_cannot_delete_category_with_products_even_soft_deleted(): void
    {
        $cat = $this->category();
        $this->productIn($cat)->delete(); // محذوف حذف ناعم

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $cat))
            ->assertSessionHas('error');

        $this->assertModelExists($cat);
    }

    public function test_cannot_delete_category_with_children(): void
    {
        $parent = $this->category();
        $this->category(['parent_id' => $parent->id]);

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $parent))
            ->assertSessionHas('error');

        $this->assertModelExists($parent);
    }

    public function test_delete_empty_category(): void
    {
        $cat = $this->category();

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $cat))
            ->assertSessionHas('success');

        $this->assertModelMissing($cat);
    }

    public function test_toggle_category(): void
    {
        $cat = $this->category(['is_active' => true]);

        $this->actingAs($this->admin)->patch(route('admin.categories.toggle', $cat));
        $this->assertFalse($cat->fresh()->is_active);
    }

    // ===================== Brands =====================

    public function test_create_brand_with_logo_and_search(): void
    {
        $this->actingAs($this->admin)->post(route('admin.brands.store'), [
            'name_ar' => 'لاروش بوزيه', 'name_en' => 'La Roche-Posay', 'is_active' => '1',
            'logo' => UploadedFile::fake()->image('lrp.png'),
        ])->assertSessionHasNoErrors();

        $brand = Brand::firstOrFail();
        $this->assertSame('la-roche-posay', $brand->slug);
        Storage::disk('public')->assertExists($brand->logo);

        $this->brand(['name_en' => 'Pampers', 'name_ar' => 'بامبرز']);
        $this->get(route('admin.brands.index', ['q' => 'roche']))
            ->assertSee('لاروش بوزيه')->assertDontSee('بامبرز');
    }

    public function test_replace_and_remove_brand_logo(): void
    {
        $this->actingAs($this->admin)->post(route('admin.brands.store'), [
            'name_ar' => 'x', 'name_en' => 'X', 'logo' => UploadedFile::fake()->image('a.png'),
        ]);
        $brand = Brand::firstOrFail();
        $old = $brand->logo;

        $this->put(route('admin.brands.update', $brand), [
            'name_ar' => 'x', 'name_en' => 'X', 'logo' => UploadedFile::fake()->image('b.png'),
        ]);
        $brand->refresh();
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($brand->logo);

        $this->put(route('admin.brands.update', $brand), ['name_ar' => 'x', 'name_en' => 'X', 'remove_logo' => '1']);
        $this->assertNull($brand->fresh()->logo);
    }

    public function test_cannot_delete_brand_with_products(): void
    {
        $brand = $this->brand();
        $this->productIn($this->category(), ['brand_id' => $brand->id]);

        $this->actingAs($this->admin)->delete(route('admin.brands.destroy', $brand))
            ->assertSessionHas('error');

        $this->assertModelExists($brand);
    }

    public function test_delete_unused_brand(): void
    {
        $brand = $this->brand();

        $this->actingAs($this->admin)->delete(route('admin.brands.destroy', $brand))
            ->assertSessionHas('success');

        $this->assertModelMissing($brand);
    }

    public function test_product_edit_keeps_inactive_brand_selected(): void
    {
        $brand = $this->brand(['is_active' => false, 'name_en' => 'Old Brand']);
        $product = $this->productIn($this->category(), ['brand_id' => $brand->id]);

        $this->actingAs($this->admin)->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('<option value="'.$brand->id.'" selected', false);
    }
}
