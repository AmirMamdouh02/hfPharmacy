<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Contracts\View\View;

/**
 * الصفحات الثابتة (من إحنا، الأسئلة الشائعة، التوصيل والاسترجاع، الخصوصية، الشروط، تواصل معانا).
 * النصوص نفسها في lang/{ar,en}/pages.php.
 */
class PageController extends Controller
{
    public const PAGES = ['about', 'faq', 'contact', 'delivery-returns', 'privacy', 'terms'];

    public function __invoke(string $page): View
    {
        $view = in_array($page, ['faq', 'contact', 'about'], true) ? 'store.pages.'.$page : 'store.pages.text';

        return view($view, [
            'page' => $page,
            'key' => str_replace('-', '_', $page),
            'branches' => in_array($page, ['contact', 'about'], true) ? Branch::where('is_active', true)->orderBy('id')->get() : collect(),
            // أرقام حقيقية لصفحة "من إحنا"
            'stats' => $page === 'about' ? [
                'products' => \App\Models\Product::visible()->count(),
                'delivered' => \App\Models\Order::where('status', 'delivered')->count(),
                'consultations' => \App\Models\Consultation::whereNotNull('reply')->count(),
            ] : [],
        ]);
    }
}
