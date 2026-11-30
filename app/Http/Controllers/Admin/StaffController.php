<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StaffRequest;
use App\Models\Branch;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * الموظفين: الأدمن بيدير الكل، ومدير الفرع بيدير صيادلة ومناديب فرعه بس.
 * ما فيش حذف: الحساب مرتبط بسجل الطلبات والروشتات، فبنوقفه بدل ما نحذفه.
 */
class StaffController extends Controller
{
    private const ROLES = ['admin', 'manager', 'pharmacist', 'courier', 'doctor'];

    public function index(Request $request): View
    {
        $actor = $request->user();
        $filters = $request->only(['q', 'role', 'branch_id']);

        $staff = $this->scope($actor)
            ->with('branch')
            ->withCount(['reviewedPrescriptions', 'statusChanges'])
            ->when($filters['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")->orWhere('phone', 'like', "%{$t}%")))
            ->when($filters['role'] ?? null, fn ($q, $r) => $q->where('role', $r))
            ->when($actor->isAdmin() && ($filters['branch_id'] ?? null), fn ($q) => $q->where('branch_id', $filters['branch_id']))
            ->orderByRaw("FIELD(role, 'admin', 'manager', 'pharmacist', 'doctor', 'courier')")
            ->orderBy('name')
            ->get();

        return view('admin.staff.index', [
            'staff' => $staff,
            'filters' => $filters,
            'branches' => $actor->isAdmin() ? Branch::orderBy('id')->get() : collect(),
            'withoutBranch' => $actor->isAdmin() ? User::whereIn('role', ['manager', 'pharmacist'])->whereNull('branch_id')->count() : 0,
            'branchesWithoutManager' => $actor->isAdmin()
                ? Branch::where('is_active', true)->whereDoesntHave('pharmacists', fn ($q) => $q->where('role', 'manager')->where('is_active', true))->get()
                : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        $actor = $request->user();
        $role = in_array($request->query('role'), StaffRequest::assignableRoles($actor), true) ? $request->query('role') : 'pharmacist';

        return view('admin.staff.form', $this->formData($actor, new User([
            'role' => $role,
            'is_active' => true,
            'branch_id' => $actor->isAdmin() ? ($request->integer('branch_id') ?: null) : $actor->branch_id,
        ])));
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        $member = User::create($request->validated());

        return redirect()->route('admin.staff.index')
            ->with('success', __('staff.created', ['name' => $member->name]));
    }

    public function edit(Request $request, User $staff): View
    {
        $this->authorizeTarget($request->user(), $staff);

        return view('admin.staff.form', $this->formData($request->user(), $staff));
    }

    public function update(StaffRequest $request, User $staff): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeTarget($actor, $staff);

        $data = $request->validated();
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        // طلب من غير فورم الصلاحيات ما يغيّرش الصلاحيات الحالية
        if (! $request->has('permissions_sent') && empty($request->input('permissions')) && $staff->role === $data['role']) {
            unset($data['permissions']);
        }

        // مدير الفرع ما يقدرش يشيل صلاحية هو نفسه ما يقدرش يدّيها (ادّاها الأدمن)
        if (($data['permissions'] ?? null) !== null && ! $actor->isAdmin() && $staff->role === $data['role']) {
            $kept = array_diff($staff->permissionList(), StaffRequest::grantable($actor, $data['role']));
            $data['permissions'] = array_values(array_unique([...$data['permissions'], ...$kept]));
        }

        $this->guardAdminChanges($actor, $staff, $data['role'], $data['is_active']);

        $staff->update($data);

        return redirect()->route('admin.staff.index')
            ->with('success', __('staff.updated', ['name' => $staff->name]));
    }

    public function toggle(Request $request, User $staff): RedirectResponse
    {
        $this->authorizeTarget($request->user(), $staff);

        $this->guardAdminChanges($request->user(), $staff, $staff->role, ! $staff->is_active, 'staff');

        $staff->update(['is_active' => ! $staff->is_active]);

        return back()->with('success', __($staff->is_active ? 'catalog.activated' : 'catalog.deactivated', ['name' => $staff->name]));
    }

    /** الموظفين اللي المستخدم الحالي يقدر يشوفهم */
    private function scope(User $actor): Builder
    {
        return User::query()
            ->when($actor->isAdmin(),
                fn ($q) => $q->whereIn('role', self::ROLES),
                fn ($q) => $q->where('branch_id', $actor->branch_id ?? 0)
                    ->where(fn ($w) => $w->whereIn('role', ['pharmacist', 'courier'])->orWhereKey($actor->id)));
    }

    /** مدير الفرع: صيادلة ومناديب فرعه بس (ونفسه للعرض، مش للتعديل) */
    private function authorizeTarget(User $actor, User $target): void
    {
        abort_unless(in_array($target->role, self::ROLES, true), 404);

        if (! $actor->isAdmin()) {
            abort_unless(
                in_array($target->role, ['pharmacist', 'courier'], true) && $target->branch_id && $target->branch_id === $actor->branch_id,
                403
            );
        }
    }

    private function formData(User $actor, User $member): array
    {
        $roles = StaffRequest::assignableRoles($actor);

        return [
            'member' => $member,
            'roles' => $roles,
            'branches' => $actor->isAdmin()
                ? Branch::where('is_active', true)->orWhere('id', $member->branch_id)->orderBy('id')->get()
                : Branch::whereKey($actor->branch_id)->get(),
            // لكل دور: الصلاحيات المتاحة والافتراضية
            'permissionMap' => collect(['pharmacist', 'manager'])
                ->filter(fn ($r) => in_array($r, $roles, true))
                ->mapWithKeys(fn ($r) => [$r => [
                    'grantable' => StaffRequest::grantable($actor, $r),
                    'defaults' => array_values(array_intersect(Permissions::defaults($r), StaffRequest::grantable($actor, $r))),
                ]])->all(),
            'currentPermissions' => $member->exists && in_array($member->role, ['pharmacist', 'manager'], true)
                ? $member->permissionList()
                : null,
        ];
    }

    /**
     * حماية من قفل النظام:
     * - الأدمن ما يقدرش يوقف نفسه أو يشيل صلاحية الأدمن من نفسه.
     * - لازم يفضل أدمن واحد مفعّل على الأقل.
     */
    private function guardAdminChanges(User $actor, User $target, string $newRole, bool $newActive, string $errorKey = 'role'): void
    {
        $losesAdmin = $target->isAdmin() && $target->is_active && ($newRole !== 'admin' || ! $newActive);

        if (! $losesAdmin) {
            return;
        }

        if ($actor->is($target)) {
            throw ValidationException::withMessages([$errorKey => __('staff.err_self')]);
        }

        $otherAdmins = User::where('role', 'admin')->where('is_active', true)->whereKeyNot($target->id)->count();
        if ($otherAdmins === 0) {
            throw ValidationException::withMessages([$errorKey => __('staff.err_last_admin')]);
        }
    }
}
