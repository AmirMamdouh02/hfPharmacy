<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Store\PageController;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * sitemap.xml و robots.txt.
 * كل لينك ليه نسخة عربي (الأساسية) ونسخة إنجليزي (?lang=en) مربوطين ببعض بـ hreflang.
 * الـ sitemap بيتخزن ساعة في الكاش.
 */
class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), function () {
            $urls = [];
            $add = function (string $url, $lastmod = null, string $freq = 'weekly', string $priority = '0.6') use (&$urls) {
                $urls[] = compact('url', 'lastmod', 'freq', 'priority');
            };

            $add(route('store.home'), null, 'daily', '1.0');
            $add(route('store.shop'), null, 'daily', '0.8');
            $add(route('store.offers'), null, 'daily', '0.9');
            $add(route('store.branches'), null, 'monthly', '0.6');
            $add(route('store.track'), null, 'yearly', '0.3');

            Category::where('is_active', true)
                ->where(fn ($q) => $q->whereNull('parent_id')->orWhereHas('parent', fn ($p) => $p->where('is_active', true)))
                ->get(['slug', 'updated_at'])
                ->each(fn ($c) => $add(route('store.category', $c->slug), $c->updated_at, 'daily', '0.8'));

            Brand::where('is_active', true)->whereHas('products', fn ($q) => $q->visible())
                ->get(['slug', 'updated_at'])
                ->each(fn ($b) => $add(route('store.brand', $b->slug), $b->updated_at, 'weekly', '0.5'));

            Product::visible()->orderBy('id')->select(['id', 'slug', 'updated_at'])
                ->chunk(500, fn ($chunk) => $chunk->each(fn ($p) => $add(route('store.product', $p->slug), $p->updated_at, 'weekly', '0.7')));

            // المدونة والاستشارات
            $add(route('store.consultations'), null, 'monthly', '0.6');
            $add(route('store.blog'), \App\Models\Post::published()->max('published_at') ? \Illuminate\Support\Carbon::parse(\App\Models\Post::published()->max('published_at')) : null, 'weekly', '0.6');
            \App\Models\Post::published()->get(['slug', 'updated_at'])
                ->each(fn ($p) => $add(route('store.blog.show', $p->slug), $p->updated_at, 'monthly', '0.6'));

            // الدليل حسب المشكلة + الحاسبات
            $add(route('store.guide'), null, 'weekly', '0.7');
            \App\Models\HealthConcern::active()->get(['slug', 'updated_at'])
                ->each(fn ($c) => $add(route('store.guide.show', $c->slug), $c->updated_at, 'monthly', '0.7'));
            $add(route('store.tools'), null, 'monthly', '0.6');

            foreach (PageController::PAGES as $page) {
                $add(route('store.page', $page), null, 'monthly', '0.3');
            }

            return view('seo.sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            // صفحات خاصة أو ملهاش لازمة في نتايج البحث
            'Disallow: /admin',
            'Disallow: /account',
            'Disallow: /cart',
            'Disallow: /compare',
            'Disallow: /checkout',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /prescriptions',
            'Disallow: /orders/',
            'Disallow: /payments/',
            'Disallow: /wishlist/',
            'Disallow: /search/',
            'Disallow: /lang/',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
