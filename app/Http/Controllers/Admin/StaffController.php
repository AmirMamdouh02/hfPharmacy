<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StaffRequest;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * الموظفين (أدمن وصيادلة).
 * ما فيش حذف: الحساب مرتبط بسجل الطلبات والروشتات، فبنوقفه بدل ما نحذفه.
 */
class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'role', 'branch_id']);

        $staff = User::whereIn('role', ['admin', 'pharmacist', 'courier'])
            ->with('branch')
            ->withCount(['reviewedPrescriptions', 'statusChanges'])
            ->when($filters['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")->orWhere('phone', 'like', "%{$t}%")))
            ->when($filters['role'] ?? null, fn ($q, $r) => $q->where('role', $r))
            ->when($filters['branch_id'] ?? null, fn ($q, $b) => $q->where('branch_id', $b))
            ->orderByRaw("FIELD(role, 'admin', 'pharmacist', 'courier')")
            ->orderBy('name')
            ->get();

        return view('admin.staff.index', [
            'staff' => $staff,
            'filters' => $filters,
            'branches' => Branch::orderBy('id')->get(),
            'withoutBranch' => User::where('role', 'pharmacist')->whereNull('branch_id')->count(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.staff.form', [
            'member' => new User(['role' => 'pharmacist', 'is_active' => true, 'branch_id' => $request->integer('branch_id') ?: null]),
            'branches' => Branch::where('is_active', true)->orderBy('id')->get(),
        ]);
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        $member = User::create($request->validated());

        return redirect()->route('admin.staff.index')
            ->with('success', __('staff.created', ['name' => $member->name]));
    }

    public function edit(User $staff): View
    {
        abort_unless($staff->isStaff() || $staff->isCourier(), 404);

        return view('admin.staff.form', [
            'member' => $staff,
            'branches' => Branch::where('is_active', true)->orWhere('id', $staff->branch_id)->orderBy('id')->get(),
        ]);
    }

    public function update(StaffRequest $request, User $staff): RedirectResponse
    {
        abort_unless($staff->isStaff() || $staff->isCourier(), 404);

        $data = $request->validated();
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $this->guardAdminChanges($request->user(), $staff, $data['role'], $data['is_active']);

        $staff->update($data);

        return redirect()->route('admin.staff.index')
            ->with('success', __('staff.updated', ['name' => $staff->name]));
    }

    public function toggle(Request $request, User $staff): RedirectResponse
    {
        abort_unless($staff->isStaff() || $staff->isCourier(), 404);

        $this->guardAdminChanges($request->user(), $staff, $staff->role, ! $staff->is_active, 'staff');

        $staff->update(['is_active' => ! $staff->is_active]);

        return back()->with('success', __($staff->is_active ? 'catalog.activated' : 'catalog.deactivated', ['name' => $staff->name]));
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
