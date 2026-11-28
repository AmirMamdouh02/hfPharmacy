<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Prescription;
use App\Models\Product;
use App\Services\PrescriptionService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrescriptionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->only(['q', 'status', 'branch_id']);
        $base = Prescription::visibleTo($user);

        $prescriptions = (clone $base)
            ->with(['user', 'branch', 'reviewer', 'order'])
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $id = (int) preg_replace('/\D/', '', $term);
                $q->where(fn (Builder $w) => $w
                    ->when($id > 0, fn ($x) => $x->orWhere('prescriptions.id', $id))
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")));
            })
            ->when($filters['status'] ?? null, fn (Builder $q, $s) => $q->where('status', $s))
            ->when($user->isAdmin() && ($filters['branch_id'] ?? null), fn (Builder $q) => $q->where('branch_id', $filters['branch_id']))
            // الأقدم في الانتظار يظهر الأول علشان ما يتنسيش
            ->orderByRaw("FIELD(status, 'pending', 'reviewing', 'approved', 'rejected', 'converted')")
            ->orderBy('created_at', ($filters['status'] ?? null) && ! in_array($filters['status'], ['pending', 'reviewing'], true) ? 'desc' : 'asc')
            ->paginate(20)
            ->withQueryString();

        return view('admin.prescriptions.index', [
            'prescriptions' => $prescriptions,
            'filters' => $filters,
            'statusCounts' => (clone $base)->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status'),
            'branches' => $user->isAdmin() ? Branch::orderBy('id')->get() : collect(),
        ]);
    }

    public function show(Request $request, Prescription $prescription): View
    {
        abort_unless($prescription->isVisibleTo($request->user()), 403);

        $prescription->load(['user.addresses', 'branch', 'reviewer', 'order']);
        $user = $request->user();
        $address = $prescription->user->addresses->firstWhere('is_default', true) ?? $prescription->user->addresses->first();
        $defaultBranchId = $prescription->branch_id ?? $user->branch_id;

        // لو فورم التحويل رجع بأخطاء، نرجّع المنتجات اللي كانت مختارة
        $old = collect(old('items', []))->filter(fn ($r) => isset($r['product_id']));
        $branchForStock = (int) old('branch_id', $defaultBranchId);
        $restored = Product::active()->whereIn('id', $old->pluck('product_id'))
            ->with(['stock' => fn ($q) => $q->where('branch_id', $branchForStock)])
            ->get()->keyBy('id');
        $restoredItems = $old->map(fn ($r) => isset($restored[$r['product_id']])
            ? ['data' => $restored[$r['product_id']]->toPickerArray(), 'qty' => max(1, (int) ($r['quantity'] ?? 1))]
            : null)->filter()->values();

        return view('admin.prescriptions.show', [
            'restoredItems' => $restoredItems,
            'rx' => $prescription,
            'next' => Prescription::TRANSITIONS[$prescription->status] ?? [],
            // الصيدلي بيحوّل على فرعه بس، والأدمن يختار
            'branches' => $user->isAdmin() ? Branch::where('is_active', true)->orderBy('id')->get() : Branch::whereKey($user->branch_id)->get(),
            'defaultBranchId' => $defaultBranchId,
            'address' => $address,
            'previous' => Prescription::where('user_id', $prescription->user_id)->whereKeyNot($prescription->id)->latest()->limit(5)->get(),
        ]);
    }

    /** صورة الروشتة (من الـ disk الخاص، للموظفين المسموح لهم بس) */
    public function image(Request $request, Prescription $prescription): StreamedResponse
    {
        abort_unless($prescription->isVisibleTo($request->user()), 403);

        $disk = Storage::disk(Prescription::DISK);
        abort_unless($prescription->image && $disk->exists($prescription->image), 404);

        return $disk->response($prescription->image, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function review(Request $request, Prescription $prescription, PrescriptionService $service): RedirectResponse
    {
        abort_unless($prescription->isVisibleTo($request->user()), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(['reviewing', 'approved', 'rejected'])],
            'pharmacist_notes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'pharmacist_notes' => __('prescriptions.pharmacist_notes'),
        ]);

        $service->review($prescription, $data['status'], $request->user(), $data['pharmacist_notes'] ?? null);

        return redirect()->route('admin.prescriptions.show', $prescription)
            ->with('success', __('prescriptions.status_updated', ['status' => __('prescriptions.status_'.$data['status'])]));
    }

    public function convert(Request $request, Prescription $prescription, PrescriptionService $service): RedirectResponse
    {
        $user = $request->user();
        abort_unless($prescription->isVisibleTo($user), 403);

        $data = $request->validate([
            'branch_id' => [
                'required', 'integer',
                Rule::exists('branches', 'id')->where('is_active', true),
                // الصيدلي ما يحوّلش لفرع غير فرعه
                Rule::when(! $user->isAdmin(), [Rule::in([$user->branch_id])]),
            ],
            'delivery_type' => ['required', Rule::in(['delivery', 'pickup'])],
            'payment_method' => ['required', Rule::in(['cash', 'card', 'wallet'])],
            'customer_phone' => ['required', 'string', 'max:20'],
            'shipping_address' => ['nullable', 'required_if:delivery_type,delivery', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ], [
            'items.required' => __('prescriptions.err_no_items'),
        ], [
            'branch_id' => __('admin.branch'),
            'delivery_type' => __('orders.delivery'),
            'payment_method' => __('orders.payment'),
            'customer_phone' => __('prescriptions.phone'),
            'shipping_address' => __('orders.address'),
            'items.*.quantity' => __('orders.qty'),
        ]);

        $order = $service->convertToOrder($prescription, $data, $user);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', __('prescriptions.converted', ['code' => $prescription->code, 'number' => $order->number]));
    }
}
