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
            'balance' => $user->points,
            'value' => Loyalty::valueOf($user->points),
            'transactions' => $user->loyaltyTransactions()->with('order')->paginate(15),
        ]);
    }
}
