<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\DeliveryZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** مناطق التوصيل لكل فرع (من صفحة تعديل الفرع) */
class DeliveryZoneController extends Controller
{
    public function store(Request $request, Branch $branch): RedirectResponse
    {
        $branch->zones()->create($this->validated($request) + ['sort_order' => (int) $branch->zones()->max('sort_order') + 1]);

        return redirect()->to(route('admin.branches.edit', $branch).'#zones')->with('success', __('branches.zone_saved'));
    }

    public function update(Request $request, DeliveryZone $zone): RedirectResponse
    {
        $zone->update($this->validated($request) + ['is_active' => $request->boolean('is_active')]);

        return redirect()->to(route('admin.branches.edit', $zone->branch_id).'#zones')->with('success', __('branches.zone_saved'));
    }

    public function destroy(DeliveryZone $zone): RedirectResponse
    {
        $branchId = $zone->branch_id;
        $zone->delete(); // الطلبات القديمة محتفظة باسم المنطقة

        return redirect()->to(route('admin.branches.edit', $branchId).'#zones')->with('success', __('branches.zone_deleted'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name_ar' => ['required', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'fee' => ['required', 'numeric', 'min:0', 'max:10000'],
        ], [], ['name_ar' => __('branches.zone_name_ar'), 'name_en' => __('branches.zone_name_en'), 'fee' => __('orders.delivery_fee')]);
    }
}
