<?php

namespace App\Http\Requests\Admin;

use App\Models\Branch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'requires_prescription' => $this->boolean('requires_prescription'),
            'is_active' => $this->boolean('is_active'),
            'is_featured' => $this->boolean('is_featured'),
            'sale_price' => $this->filled('sale_price') ? $this->input('sale_price') : null,
            // ميعاد انتهاء الخصم ملوش لازمة من غير سعر خصم
            'sale_ends_at' => $this->filled('sale_price') && $this->filled('sale_ends_at') ? $this->input('sale_ends_at') : null,
            'sku' => $this->filled('sku') ? strtoupper(trim($this->input('sku'))) : null,
        ]);
    }

    public function rules(): array
    {
        $productId = $this->route('product')?->id;

        return [
            'name_ar' => ['required', 'string', 'max:255'],
            // "اتشرى معاه": لحد 8 منتجات
            'suggestions' => ['nullable', 'array', 'max:8'],
            'suggestions.*' => ['integer', 'distinct', Rule::exists('products', 'id')],
            'name_en' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')],
            'sku' => ['nullable', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($productId)],
            'barcode' => ['nullable', 'string', 'max:50'],
            'description_ar' => ['nullable', 'string', 'max:5000'],
            'description_en' => ['nullable', 'string', 'max:5000'],

            'active_ingredient' => ['nullable', 'string', 'max:255'],
            'fda_query' => ['nullable', 'string', 'max:160'],
            'eg_drug_id' => ['nullable', 'integer', 'min:1'],
            'dosage_form' => ['nullable', 'string', 'max:100'],
            'strength' => ['nullable', 'string', 'max:100'],
            'pack_size' => ['nullable', 'string', 'max:100'],

            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'sale_ends_at' => ['nullable', 'date', 'after:now'],

            'requires_prescription' => ['boolean'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],

            // صور الموبايل كبيرة، وبتتصغّر لوحدها عند الحفظ
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'gallery' => ['nullable', 'array', 'max:8'],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'remove_gallery' => ['nullable', 'array'],
            'remove_gallery.*' => ['integer'],
            'remove_image' => ['nullable', 'boolean'],

            'stock' => ['nullable', 'array'],
            'stock.*.quantity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'stock.*.low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'stock.*.expiry_date' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        $attrs = [];
        foreach (array_keys($this->rules()) as $key) {
            $base = preg_replace('/^stock\.\*\./', 'stock_', str_replace('.*', '', $key));
            $label = __('products.fields.'.$base);
            if ($label !== 'products.fields.'.$base) {
                $attrs[$key] = $label;
            }
        }

        // أسماء الفروع في أخطاء المخزون
        foreach (Branch::all() as $branch) {
            foreach (['quantity', 'low_stock_threshold', 'expiry_date'] as $f) {
                $attrs["stock.{$branch->id}.{$f}"] = __('products.fields.stock_'.$f).' ('.$branch->name.')';
            }
        }

        return $attrs;
    }
}
