<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Contracts\View\View;

/** صفحة "فروعنا": العناوين والمواعيد (فاتح دلوقتي ولا لأ) ومناطق التوصيل والخريطة */
class BranchesController extends Controller
{
    public function index(): View
    {
        $branches = Branch::where('is_active', true)
            ->with(['zones' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('id')->get();

        $cities = $branches->groupBy(fn ($b) => $b->city)->map->count();

        return view('store.branches', compact('branches', 'cities'));
    }
}
