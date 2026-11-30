<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\Loyalty;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class LoyaltyController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('store.account.points', [
            'balance' => (int) $user->points,
            'value' => Loyalty::valueOf((int) $user->points),
            'transactions' => $user->loyaltyTransactions()->with('order')->paginate(15),
            // الأقسام اللي ليها نسبة نقاط مختلفة عن العامة (الأعلى الأول)
            'categoryRates' => \App\Models\Category::where('is_active', true)->whereNotNull('points_per_egp')
                ->where(fn ($q) => $q->whereNull('parent_id')->orWhereHas('parent', fn ($p) => $p->where('is_active', true)))
                ->get()
                ->filter(fn ($c) => (float) $c->points_per_egp != Loyalty::pointsPerEgp())
                ->sortByDesc(fn ($c) => (float) $c->points_per_egp)
                ->values(),
        ]);
    }
}
