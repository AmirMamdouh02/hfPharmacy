<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class BranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'delivery_fee' => $this->filled('delivery_fee') ? $this->input('delivery_fee') : 0,
            'latitude' => $this->filled('latitude') ? $this->input('latitude') : null,
            'longitude' => $this->filled('longitude') ? $this->input('longitude') : null,
        ]);
    }

    public function rules(): array
    {
        $phone = ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{6,20}$/'];

        return [
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['required', 'string', 'max:255'],
            'city_ar' => ['required', 'string', 'max:100'],
            'city_en' => ['required', 'string', 'max:100'],
            'address_ar' => ['required', 'string', 'max:255'],
            'address_en' => ['required', 'string', 'max:255'],
            'phone' => $phone,
            'whatsapp' => $phone,
            'working_hours' => ['nullable', 'string', 'max:100'],
            'delivery_fee' => ['numeric', 'min:0', 'max:10000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'is_active' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return collect(array_keys($this->rules()))
            ->mapWithKeys(fn ($k) => [$k => __('branches.fields.'.$k)])
            ->all();
    }
}
