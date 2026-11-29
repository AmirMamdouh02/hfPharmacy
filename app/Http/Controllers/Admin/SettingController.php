<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\ImageField;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    /**
     * كل الإعدادات: [المجموعة => [المفتاح => [نوع الحقل, قواعد التحقق, القيمة الافتراضية]]]
     */
    public const FIELDS = [
        'general' => [
            'store_name_ar' => ['text', ['required', 'string', 'max:100'], 'صيدليات H&F'],
            'store_name_en' => ['text', ['required', 'string', 'max:100'], 'H&F Pharmacies'],
        ],
        'contact' => [
            'hotline' => ['text', ['nullable', 'string', 'max:20'], ''],
            'whatsapp' => ['text', ['nullable', 'string', 'max:20', 'regex:/^[0-9+]{8,20}$/'], ''],
            'email' => ['email', ['nullable', 'email', 'max:255'], ''],
        ],
        'orders' => [
            'min_order_total' => ['money', ['required', 'numeric', 'min:0', 'max:100000'], '0'],
            'free_delivery_over' => ['money', ['required', 'numeric', 'min:0', 'max:100000'], '0'],
            'low_stock_threshold' => ['number', ['required', 'integer', 'min:0', 'max:10000'], '10'],
            'expiry_alert_days' => ['number', ['required', 'integer', 'min:1', 'max:365'], '60'],
            'allow_pickup' => ['bool', ['boolean'], '1'],
            'payment_cash' => ['bool', ['boolean'], '1'],
            'payment_card' => ['bool', ['boolean'], '0'],
            'payment_wallet' => ['bool', ['boolean'], '0'],
            'payment_online' => ['bool', ['boolean'], '0'],
        ],
        'loyalty' => [
            'loyalty_enabled' => ['bool', ['boolean'], '1'],
            'loyalty_points_per_egp' => ['number', ['nullable', 'numeric', 'min:0', 'max:100'], '1'],
            'loyalty_point_value' => ['money', ['nullable', 'numeric', 'min:0', 'max:100'], '0.05'],
            'loyalty_min_redeem' => ['number', ['nullable', 'integer', 'min:1', 'max:1000000'], '100'],
            'loyalty_max_percent' => ['number', ['nullable', 'integer', 'min:1', 'max:100'], '50'],
        ],
        'seo' => [
            'seo_description_ar' => ['text', ['nullable', 'string', 'max:300'], ''],
            'seo_description_en' => ['text', ['nullable', 'string', 'max:300'], ''],
            'google_site_verification' => ['text', ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/'], ''],
        ],
        'social' => [
            'facebook' => ['url', ['nullable', 'url', 'max:255'], ''],
            'instagram' => ['url', ['nullable', 'url', 'max:255'], ''],
            'tiktok' => ['url', ['nullable', 'url', 'max:255'], ''],
        ],
    ];

    public function edit(): View
    {
        $values = [];
        foreach (self::FIELDS as $fields) {
            foreach ($fields as $key => [, , $default]) {
                $values[$key] = Setting::get($key, $default);
            }
        }

        return view('admin.settings.edit', [
            'groups' => self::FIELDS,
            'values' => $values,
            'logoUrl' => ImageField::url(Setting::get('store_logo')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        // checkboxes اللي مش متعلّمة ما بتتبعتش
        $bools = collect(self::FIELDS)->flatMap(fn ($f) => $f)->filter(fn ($def) => $def[0] === 'bool')->keys();
        $request->merge($bools->mapWithKeys(fn ($k) => [$k => $request->boolean($k)])->all());

        $rules = collect(self::FIELDS)->flatMap(fn ($f) => $f)->map(fn ($def) => $def[1])->all();
        $rules['store_logo'] = ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:1024'];
        $rules['remove_store_logo'] = ['nullable', 'boolean'];

        $data = $request->validate($rules, [
            'whatsapp.regex' => __('settings.err_phone'),
        ], collect(array_keys($rules))->mapWithKeys(fn ($k) => [$k => __('settings.fields.'.$k)])->all());

        // لازم طريقة دفع واحدة على الأقل
        if (! $data['payment_cash'] && ! $data['payment_card'] && ! $data['payment_wallet'] && ! $data['payment_online']) {
            return back()->withInput()->withErrors(['payment_cash' => __('settings.err_payment')]);
        }

        foreach (collect(self::FIELDS)->flatMap(fn ($f) => $f) as $key => [$type, , $default]) {
            $value = $data[$key] ?? null;
            // رقم فاضي = القيمة الافتراضية (مش صفر)
            if (in_array($type, ['number', 'money'], true) && ($value === null || $value === '')) {
                $value = $default;
            }
            Setting::set($key, is_bool($value) ? ($value ? '1' : '0') : (string) ($value ?? ''));
        }

        $this->saveLogo($request);

        return redirect()->route('admin.settings.edit')->with('success', __('settings.saved'));
    }

    private function saveLogo(Request $request): void
    {
        $current = Setting::get('store_logo');

        if ($request->hasFile('store_logo')) {
            ImageField::delete($current);
            Setting::set('store_logo', $request->file('store_logo')->store('settings', 'public'));
        } elseif ($request->boolean('remove_store_logo') && $current) {
            ImageField::delete($current);
            Setting::set('store_logo', null);
        }
    }
}
