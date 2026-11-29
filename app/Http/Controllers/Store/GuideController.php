<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\HealthConcern;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Contracts\View\View;

/** الدليل حسب المشكلة: العميل يختار مشكلته ويلاقي نصايح ومنتجات مناسبة */
class GuideController extends Controller
{
    public function index(): View
    {
        $concerns = HealthConcern::active()
            ->withCount(['products' => fn ($q) => $q->visible()])
            ->orderBy('sort_order')->orderBy('id')->get();

        return view('store.guide.index', compact('concerns'));
    }

    public function show(string $slug): View
    {
        $concern = HealthConcern::active()->where('slug', $slug)->firstOrFail();

        $products = $concern->products()->visible()->withAvailability()
            ->with(['category.parent', 'brand'])->get();

        $posts = $concern->post_category
            ? Post::published()->where('category', $concern->post_category)->latest('published_at')->limit(3)->get()
            : collect();

        $others = HealthConcern::active()->whereKeyNot($concern->id)->orderBy('sort_order')->get();

        return view('store.guide.show', compact('concern', 'products', 'posts', 'others'));
    }
}
