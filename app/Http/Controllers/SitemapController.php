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
    /** منتجات أكتر من كده → sitemap index (Google: 50 ألف لينك بالكتير في الملف، وكل منتج = لينكين عربي وإنجليزي) */
    public const PRODUCTS_PER_FILE = 5000;

    public function sitemap(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), function () {
            $count = Product::visible()->count();

            // متجر صغير: ملف واحد زي الأول
            if ($count <= self::PRODUCTS_PER_FILE) {
                return view('seo.sitemap', ['urls' => array_merge($this->pageUrls(), $this->productUrls(1))])->render();
            }

            $files = [route('sitemap.pages')];
            for ($n = 1; $n <= (int) ceil($count / self::PRODUCTS_PER_FILE); $n++) {
                $files[] = route('sitemap.products', $n);
            }

            return view('seo.sitemap-index', ['files' => $files])->render();
        });

        return $this->xml($xml);
    }

    public function pages(): Response
    {
        return $this->xml(Cache::remember('sitemap-pages.xml', now()->addHour(),
            fn () => view('seo.sitemap', ['urls' => $this->pageUrls()])->render()));
    }

    public function products(int $page): Response
    {
        $xml = Cache::remember('sitemap-products-'.$page.'.xml', now()->addHour(), function () use ($page) {
            $urls = $this->productUrls($page);

            return $urls ? view('seo.sitemap', ['urls' => $urls])->render() : null;
        });
        abort_if($xml === null, 404);

        return $this->xml($xml);
    }

    private function xml(string $xml): Response
    {
        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function productUrls(int $page): array
    {
        return Product::visible()->orderBy('id')->select(['id', 'slug', 'image', 'updated_at'])
            ->skip(($page - 1) * self::PRODUCTS_PER_FILE)->take(self::PRODUCTS_PER_FILE)
            ->toBase()->get()
            ->map(fn ($p) => [
                'url' => route('store.product', $p->slug),
                'lastmod' => $p->updated_at ? \Illuminate\Support\Carbon::parse($p->updated_at) : null,
                'freq' => 'weekly', 'priority' => '0.7',
                // Google Images
                'image' => $p->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($p->image) : null,
            ])->all();
    }

    private function pageUrls(): array
    {
        $urls = [];
        $add = function (string $url, $lastmod = null, string $freq = 'weekly', string $priority = '0.6', ?string $image = null) use (&$urls) {
            $urls[] = compact('url', 'lastmod', 'freq', 'priority', 'image');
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

        $add(route('store.brands'), null, 'weekly', '0.6');
        Brand::where('is_active', true)->whereHas('products', fn ($q) => $q->visible())
            ->get(['slug', 'updated_at'])
            ->each(fn ($b) => $add(route('store.brand', $b->slug), $b->updated_at, 'weekly', '0.5'));

        // المدونة والاستشارات
        $add(route('store.consultations'), null, 'monthly', '0.6');
        $add(route('store.blog'), \App\Models\Post::published()->max('published_at') ? \Illuminate\Support\Carbon::parse(\App\Models\Post::published()->max('published_at')) : null, 'weekly', '0.6');
        foreach (array_keys(\App\Models\Post::CATEGORIES) as $cat) {
            if (\App\Models\Post::published()->where('category', $cat)->exists()) {
                $add(route('store.blog', ['category' => $cat]), null, 'weekly', '0.5');
            }
        }
        \App\Models\Post::published()->get(['slug', 'cover', 'updated_at'])
            ->each(fn ($p) => $add(route('store.blog.show', $p->slug), $p->updated_at, 'monthly', '0.7', $p->coverUrl()));

        // الدليل حسب المشكلة + الحاسبات
        $add(route('store.guide'), null, 'weekly', '0.7');
        \App\Models\HealthConcern::active()->get(['slug', 'updated_at'])
            ->each(fn ($c) => $add(route('store.guide.show', $c->slug), $c->updated_at, 'monthly', '0.7'));
        $add(route('store.tools'), null, 'monthly', '0.6');

        foreach (PageController::PAGES as $page) {
            $add(route('store.page', $page), null, 'monthly', '0.3');
        }

        return $urls;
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
