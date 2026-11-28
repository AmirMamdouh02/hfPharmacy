<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $nullIfEmpty = fn (string $k) => $this->filled($k) ? $this->input($k) : null;

        $this->merge([
            'code' => $this->filled('code') ? strtoupper(trim($this->input('code'))) : null,
            'is_active' => $this->boolean('is_active'),
            'min_order_total' => $this->filled('min_order_total') ? $this->input('min_order_total') : 0,
            // سقف الخصم للنسبة المئوية بس
            'max_discount' => $this->input('type') === 'percent' ? $nullIfEmpty('max_discount') : null,
            'usage_limit' => $nullIfEmpty('usage_limit'),
            'per_user_limit' => $nullIfEmpty('per_user_limit'),
            'starts_at' => $nullIfEmpty('starts_at'),
            'expires_at' => $nullIfEmpty('expires_at'),
        ]);
    }

    public function rules(): array
    {
        return [
            'code' => [
                'required', 'string', 'min:3', 'max:30', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('coupons', 'code')->ignore($this->route('coupon')?->id),
            ],
            'type' => ['required', Rule::in(['percent', 'fixed'])],
            'value' => [
                'required', 'numeric', 'gt:0',
                Rule::when($this->input('type') === 'percent', ['max:100'], ['max:100000']),
            ],
            'max_discount' => ['nullable', 'numeric', 'gt:0', 'max:100000'],
            'min_order_total' => ['numeric', 'min:0', 'max:1000000'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'per_user_limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at', Rule::when(! $this->route('coupon'), ['after:now'])],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => __('coupons.err_code_format'),
            'expires_at.after' => __('coupons.err_expires'),
        ];
    }

    public function attributes(): array
    {
        return collect(array_keys($this->rules()))
            ->mapWithKeys(fn ($k) => [$k => __('coupons.fields.'.$k)])
            ->all();
    }
}
