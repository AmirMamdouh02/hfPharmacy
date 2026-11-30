<?php

namespace App\Http\Requests\Admin;

use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * الأدمن: أي دور وأي فرع.
 * مدير الفرع: صيادلة ومناديب فرعه بس، ويدّيهم من الصلاحيات اللي عنده هو بس.
 */
class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('staff') ?? false;
    }

    /** الأدوار اللي المستخدم الحالي يقدر يدّيها */
    public static function assignableRoles($actor): array
    {
        return $actor->isAdmin() ? ['pharmacist', 'manager', 'courier', 'doctor', 'admin'] : ['pharmacist', 'courier'];
    }

    /** الصلاحيات اللي المستخدم الحالي يقدر يدّيها للدور ده */
    public static function grantable($actor, string $role): array
    {
        $allowed = Permissions::forRole($role);

        return $actor->isAdmin()
            ? $allowed
            : array_values(array_diff(array_intersect($allowed, $actor->permissionList()), Permissions::MANAGER_ONLY));
    }

    protected function prepareForValidation(): void
    {
        $actor = $this->user();
        $role = $this->input('role');
        $branchRoles = ['pharmacist', 'manager', 'courier'];

        // الدكتور فرعه اختياري
        $branch = in_array($role, [...$branchRoles, 'doctor'], true) && $this->filled('branch_id') ? $this->input('branch_id') : null;
        if (! $actor->isAdmin()) {
            $branch = $actor->branch_id; // مدير الفرع ما يقدرش يضيف لفرع تاني
        }

        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'email' => $this->filled('email') ? strtolower(trim($this->input('email'))) : null,
            'phone' => $this->filled('phone') ? preg_replace('/\s+/', '', $this->input('phone')) : null,
            'branch_id' => $branch,
            'permissions' => array_values(array_filter((array) $this->input('permissions', []), 'is_string')),
            'specialty' => $role === 'doctor' && $this->filled('specialty') ? trim((string) $this->input('specialty')) : null,
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('staff')?->id;
        $actor = $this->user();
        $role = (string) $this->input('role');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required_unless:role,courier', 'nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+]{8,20}$/', Rule::unique('users', 'phone')->ignore($id)],
            'role' => ['required', Rule::in(self::assignableRoles($actor))],
            'branch_id' => ['nullable', 'required_if:role,pharmacist,manager,courier', 'integer', Rule::exists('branches', 'id')],
            'permissions' => ['array'],
            'permissions.*' => [Rule::in(self::grantable($actor, $role))],
            'password' => [$id ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
            'is_active' => ['boolean'],
            'specialty' => ['nullable', 'string', 'max:120'],
        ];
    }

    /** الأدمن والمندوب ملهمش صلاحيات بتتحدد */
    public function validated($key = null, $default = null)
    {
        $data = parent::validated();
        // من غير فورم الصلاحيات (أو مفيش اختيار خالص من غير الفورم) = الافتراضي للدور
        $sent = $this->has('permissions_sent') || ! empty($this->input('permissions'));
        $data['permissions'] = $sent && in_array($data['role'], ['pharmacist', 'manager'], true)
            ? array_values(array_unique($data['permissions'] ?? []))
            : null;

        return data_get($data, $key, $default);
    }

    public function attributes(): array
    {
        return collect(array_keys($this->rules()))
            ->mapWithKeys(fn ($k) => [$k => __('staff.fields.'.$k)])
            ->put('permissions.*', __('staff.fields.permissions'))
            ->all();
    }

    public function messages(): array
    {
        return ['branch_id.required_if' => __('staff.err_branch_required')];
    }
}
