<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * تتبع الطلب من غير تسجيل دخول: رقم الطلب + رقم الموبايل اللي اتطلب بيه.
 * الطلب اللي اتلقى بيتحفظ في الجلسة (مش في اللينك) علشان الموبايل ما يظهرش في الـ URL.
 */
class TrackController extends Controller
{
    private const SESSION = 'track_order_id';

    public function show(Request $request): View
    {
        $order = ($id = session(self::SESSION))
            ? Order::with(['items', 'branch', 'statusHistory'])->find($id)
            : null;

        $user = $request->user();
        $recent = $user && ! $user->isStaff()
            ? $user->orders()->latest()->limit(3)->get()
            : collect();

        return view('store.track', compact('order', 'recent'));
    }

    public function lookup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'number' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:20'],
        ], [], ['number' => __('track.number'), 'phone' => __('track.phone')]);

        $number = strtoupper(trim($data['number']));
        if (ctype_digit($number)) {
            $number = 'HF-'.str_pad(ltrim($number, '0') ?: '0', 6, '0', STR_PAD_LEFT);
        } elseif (preg_match('/^HF-?(\d+)$/', $number, $m)) {
            $number = 'HF-'.str_pad($m[1], 6, '0', STR_PAD_LEFT);
        }

        $order = Order::where('number', $number)->first();

        if (! $order || ! $this->samePhone($order->customer_phone, $data['phone'])) {
            // رسالة واحدة في الحالتين علشان محدش يعرف أرقام طلبات موجودة
            return back()->withInput($request->only('number'))->withErrors(['number' => __('track.not_found')]);
        }

        session([self::SESSION => $order->id]);

        return redirect()->to(route('store.track').'#result');
    }

    public function forget(): RedirectResponse
    {
        session()->forget(self::SESSION);

        return redirect()->route('store.track');
    }

    /** 01012345678 = +201012345678 = 00201012345678 (بنقارن آخر 10 أرقام) */
    private function samePhone(?string $a, string $b): bool
    {
        $digits = fn ($v) => substr(preg_replace('/\D+/', '', (string) $v), -10);

        return strlen($digits($a)) >= 8 && $digits($a) === $digits($b);
    }
}
