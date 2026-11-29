<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BlogController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'category' => ['nullable', Rule::in(array_keys(Post::CATEGORIES))],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $category = $data['category'] ?? null;
        $q = trim($data['q'] ?? '');

        $posts = Post::published()->with('author')
            ->when($category, fn ($w) => $w->where('category', $category))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                ->where('title_ar', 'like', "%{$q}%")->orWhere('title_en', 'like', "%{$q}%")
                ->orWhere('excerpt_ar', 'like', "%{$q}%")->orWhere('excerpt_en', 'like', "%{$q}%")))
            ->latest('published_at')
            ->paginate(9)->withQueryString();

        // عدد المقالات في كل قسم (للفلاتر)
        $counts = Post::published()->selectRaw('category, count(*) as c')->groupBy('category')->pluck('c', 'category');

        return view('store.blog.index', compact('posts', 'category', 'q', 'counts'));
    }

    public function show(Request $request, string $slug): View
    {
        $post = Post::published()->with('author')->where('slug', $slug)->firstOrFail();

        // المشاهدة بتتحسب مرة واحدة لكل زائر في الجلسة
        $seen = session('seen_posts', []);
        if (! in_array($post->id, $seen, true)) {
            $post->increment('views');
            session(['seen_posts' => array_slice([...$seen, $post->id], -50)]);
        }

        $related = Post::published()->whereKeyNot($post->id)
            ->orderByRaw('category = ? desc', [$post->category])
            ->latest('published_at')->limit(3)->get();

        return view('store.blog.show', compact('post', 'related'));
    }
}
