<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BranchRequest;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Stock;
use App\Support\Slug;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class BranchController extends Controller
{
    private const REVENUE_STATUSES = ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];

    public function index(): View
    {
        $monthStart = now()->startOfMonth();

        $branches = Branch::query()
            ->withCount([
                'orders as orders_month' => fn ($q) => $q->where('created_at', '>=', $monthStart),
                'orders as pending_orders' => fn ($q) => $q->where('status', 'pending'),
                'pharmacists',
                'stock as low_stock' => fn ($q) => $q->whereColumn('quantity', '<=', 'low_stock_threshold'),
            ])
            ->withSum(['orders as revenue_month' => fn ($q) => $q->whereIn('status', self::REVENUE_STATUSES)->where('created_at', '>=', $monthStart)], 'total')
            ->orderBy('id')
            ->get();

        return view('admin.branches.index', ['branches' => $branches]);
    }

    public function create(): View
    {
        return view('admin.branches.form', ['branch' => new Branch(['is_active' => true, 'delivery_fee' => 25])]);
    }

    public function store(BranchRequest $request): RedirectResponse
    {
        $branch = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $data['slug'] = Slug::unique(Branch::class, $data['name_en'], fallback: 'branch');
            $branch = Branch::create($data);

            // صفوف مخزون (صفر) لكل المنتجات، علشان الفرع يظهر في صفحة المنتج ويتملى بعدين
            $now = now();
            $threshold = (int) \App\Models\Setting::get('low_stock_threshold', 10);
            Stock::insert(Product::pluck('id')->map(fn ($id) => [
                'branch_id' => $branch->id, 'product_id' => $id, 'quantity' => 0,
                'low_stock_threshold' => $threshold, 'created_at' => $now, 'updated_at' => $now,
            ])->all());

            return $branch;
        });

        return redirect()->route('admin.branches.index')
            ->with('success', __('branches.created', ['name' => $branch->name]));
    }

    public function edit(Branch $branch): View
    {
        return view('admin.branches.form', [
            'branch' => $branch->load(['pharmacists', 'zones']),
        ]);
    }

    public function update(BranchRequest $request, Branch $branch): RedirectResponse
    {
        $data = $request->validated();
        if ($data['name_en'] !== $branch->name_en) {
            $data['slug'] = Slug::unique(Branch::class, $data['name_en'], $branch->id, 'branch');
        }
        $branch->update($data);

        return redirect()->route('admin.branches.index')
            ->with('success', __('branches.updated', ['name' => $branch->name]));
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        // الفرع اللي عليه طلبات أو موظفين ما يتحذفش (الطلبات القديمة محتاجاه)
        if ($branch->orders()->exists()) {
            return back()->with('error', __('branches.err_delete_orders', ['name' => $branch->name]));
        }
        if ($branch->pharmacists()->exists()) {
            return back()->with('error', __('branches.err_delete_staff', ['name' => $branch->name]));
        }

        $branch->delete(); // المخزون بيتمسح معاه (cascade)

        return redirect()->route('admin.branches.index')
            ->with('success', __('branches.deleted', ['name' => $branch->name]));
    }

    public function toggle(Branch $branch): RedirectResponse
    {
        $branch->update(['is_active' => ! $branch->is_active]);

        return back()->with('success', __($branch->is_active ? 'catalog.activated' : 'catalog.deactivated', ['name' => $branch->name]));
    }
}
