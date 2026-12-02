<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Setting;
use App\Services\DrugInfo\EgDrugCatalog;
use App\Services\DrugInfo\EgDrugs;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * دليل الأدوية المصري في لوحة التحكم:
 * - البحث من فورم المنتج وملء البيانات تلقائي
 * - مقارنة أسعارنا بالأسعار الرسمية + تحديث الدليل
 */
class EgDrugController extends Controller
{
    /** سعرنا الفعلي (بعد الخصم الشغال) */
    private const OUR_PRICE = 'CASE WHEN sale_price IS NOT NULL AND sale_price < price AND (sale_ends_at IS NULL OR sale_ends_at > NOW()) THEN sale_price ELSE price END';

    public function search(Request $request, EgDrugs $eg): JsonResponse
    {
        $q = (string) $request->string('q')->trim()->limit(80, '');
        $results = $eg->search($q, 12);

        if ($results === null) {
            return response()->json(['error' => __('egdrugs.unavailable')], 503);
        }

        $linked = Product::whereIn('eg_drug_id', array_column($results, 'id'))
            ->when($request->integer('except'), fn ($q, $id) => $q->whereKeyNot($id))
            ->pluck('name_'.app()->getLocale(), 'eg_drug_id');

        return response()->json([
            'results' => array_map(fn ($d) => $d + [
                'fill' => EgDrugs::formFill($d),
                'linked_to' => $linked[$d['id']] ?? null,
            ], $results),
        ]);
    }

    public function prices(Request $request): View
    {
        $filter = in_array($request->query('show'), ['above', 'below', 'equal', 'unlinked'], true) ? $request->query('show') : 'all';
        $q = trim((string) $request->query('q'));
        $diff = '(('.self::OUR_PRICE.') - official_price)';

        $linked = fn () => Product::whereNotNull('eg_drug_id')->whereNotNull('official_price');
        $counts = [
            'all' => $linked()->count(),
            'above' => $linked()->whereRaw("$diff > 0.009")->count(),
            'below' => $linked()->whereRaw("$diff < -0.009")->count(),
            'equal' => $linked()->whereRaw("ABS($diff) <= 0.009")->count(),
        ];
        // أدوية عندنا لسه مش مربوطة (ليها مادة فعالة أو محتاجة روشتة)
        $unlinked = Product::whereNull('eg_drug_id')
            ->where(fn ($w) => $w->where(fn ($a) => $a->whereNotNull('active_ingredient')->where('active_ingredient', '!=', ''))->orWhere('requires_prescription', true));
        $counts['unlinked'] = (clone $unlinked)->count();

        $search = fn ($query) => $query->when($q !== '', fn ($w) => $w->where(fn ($s) => $s
            ->where('name_ar', 'like', "%{$q}%")->orWhere('name_en', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%")->orWhere('barcode', $q)));

        if ($filter === 'unlinked') {
            $rows = $search($unlinked)->with('category')->orderBy('name_en');
        } else {
            $rows = $search($linked())->select('products.*')->selectRaw("$diff as diff")
                ->when($filter === 'above', fn ($w) => $w->whereRaw("$diff > 0.009")->orderByDesc('diff'))
                ->when($filter === 'below', fn ($w) => $w->whereRaw("$diff < -0.009")->orderBy('diff'))
                ->when($filter === 'equal', fn ($w) => $w->whereRaw("ABS($diff) <= 0.009")->orderBy('name_en'))
                // الكل: الفروقات الأول (الأعلى من الرسمي فوق)
                ->when($filter === 'all', fn ($w) => $w->orderByRaw("ABS($diff) <= 0.009")->orderByDesc('diff'));
        }

        return view('admin.products.official-prices', [
            'filter' => $filter,
            'q' => $q,
            'counts' => $counts,
            'rows' => $rows->paginate(50)->withQueryString(),
            'lastSync' => Setting::get('eg_drugs_synced_at'),
        ]);
    }

    /** تحديث من الدليل دلوقتي (الأسعار الرسمية + الأصناف الجديدة) */
    public function sync(EgDrugCatalog $catalog): RedirectResponse
    {
        $file = $catalog->download();
        if (! $file) {
            return back()->with('error', __('egdrugs.unavailable'));
        }
        $s = $catalog->import($file);
        Setting::set('eg_drugs_synced_at', now()->toIso8601String());

        return back()->with('success', __('egdrugs.synced', [
            'created' => number_format($s['created']), 'updated' => number_format($s['updated']), 'repriced' => number_format($s['repriced']),
        ]));
    }
}
