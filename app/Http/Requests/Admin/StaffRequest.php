<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'email' => $this->filled('email') ? strtolower(trim($this->input('email'))) : null,
            'phone' => $this->filled('phone') ? preg_replace('/\s+/', '', $this->input('phone')) : null,
            // الأدمن مش مربوط بفرع
            'branch_id' => in_array($this->input('role'), ['pharmacist', 'courier'], true) && $this->filled('branch_id') ? $this->input('branch_id') : null,
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('staff')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required_unless:role,courier', 'nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+]{8,20}$/', Rule::unique('users', 'phone')->ignore($id)],
            'role' => ['required', Rule::in(['admin', 'pharmacist', 'courier'])],
            'branch_id' => ['nullable', 'required_if:role,pharmacist,courier', 'integer', Rule::exists('branches', 'id')],
            'password' => [$id ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
            'is_active' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return collect(array_keys($this->rules()))
            ->mapWithKeys(fn ($k) => [$k => __('staff.fields.'.$k)])
            ->all();
    }

    public function messages(): array
    {
        return ['branch_id.required_if' => __('staff.err_branch_required')];
    }
}
