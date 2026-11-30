<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'parent_id' => $this->filled('parent_id') ? $this->input('parent_id') : null,
            'sort_order' => $this->filled('sort_order') ? $this->input('sort_order') : 0,
            'icon' => $this->filled('icon') ? trim($this->input('icon')) : null,
            // فاضي = ياخد من القسم الرئيسي أو الإعداد العام
            'points_per_egp' => $this->filled('points_per_egp') ? $this->input('points_per_egp') : null,
        ]);
    }

    public function rules(): array
    {
        /** @var Category|null $category */
        $category = $this->route('category');

        return [
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['required', 'string', 'max:255'],
            'parent_id' => [
                'nullable', 'integer',
                // القسم الأب لازم يكون قسم رئيسي (مستويين بس)
                Rule::exists('categories', 'id')->whereNull('parent_id'),
                function (string $attr, $value, Closure $fail) use ($category) {
                    if (! $category || ! $value) {
                        return;
                    }
                    if ((int) $value === $category->id) {
                        $fail(__('catalog.categories.err_self_parent'));
                    } elseif ($category->children()->exists()) {
                        $fail(__('catalog.categories.err_has_children'));
                    }
                },
            ],
            'icon' => ['nullable', 'string', 'max:50', 'regex:/^bi-[a-z0-9-]+$/'],
            'sort_order' => ['integer', 'min:0', 'max:9999'],
            'points_per_egp' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return collect(array_keys($this->rules()))
            ->mapWithKeys(fn ($k) => [$k => __('catalog.fields.'.$k)])
            ->all();
    }
}
