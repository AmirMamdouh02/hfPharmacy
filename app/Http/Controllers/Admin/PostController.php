<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Support\ImageField;
use App\Support\Slug;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** إدارة مقالات المدونة (للأدمن) */
class PostController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q'));
        $state = $request->input('state');

        $posts = Post::with('author')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('title_ar', 'like', "%{$q}%")->orWhere('title_en', 'like', "%{$q}%")))
            ->when($state === 'published', fn ($w) => $w->published())
            ->when($state === 'scheduled', fn ($w) => $w->where('is_published', true)->where('published_at', '>', now()))
            ->when($state === 'draft', fn ($w) => $w->where('is_published', false))
            ->latest('updated_at')
            ->paginate(15)->withQueryString();

        $counts = [
            'published' => Post::published()->count(),
            'scheduled' => Post::where('is_published', true)->where('published_at', '>', now())->count(),
            'draft' => Post::where('is_published', false)->count(),
        ];

        return view('admin.posts.index', compact('posts', 'q', 'state', 'counts'));
    }

    public function create(): View
    {
        return view('admin.posts.form', ['post' => new Post(['category' => 'tips', 'published_at' => now()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['author_id'] = $request->user()->id;
        $data['slug'] = Slug::unique(Post::class, $this->slugSource($request), fallback: 'post');

        $post = Post::create($data);
        ImageField::sync($request, $post, 'cover', 'posts');
        Cache::forget('sitemap.xml');

        return redirect()->route('admin.posts.edit', $post)->with('success', __('blog.saved'));
    }

    public function edit(Post $post): View
    {
        return view('admin.posts.form', compact('post'));
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $data = $this->validated($request, $post);
        if ($request->filled('slug') && $request->input('slug') !== $post->slug) {
            $data['slug'] = Slug::unique(Post::class, (string) $request->input('slug'), $post->id, 'post');
        }

        $post->update($data);
        ImageField::sync($request, $post, 'cover', 'posts');
        Cache::forget('sitemap.xml');

        return back()->with('success', __('blog.saved'));
    }

    public function destroy(Post $post): RedirectResponse
    {
        ImageField::delete($post->cover);
        $post->delete();
        Cache::forget('sitemap.xml');

        return redirect()->route('admin.posts.index')->with('success', __('blog.deleted'));
    }

    private function validated(Request $request, ?Post $post = null): array
    {
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
            'category' => ['required', Rule::in(array_keys(Post::CATEGORIES))],
            'excerpt_ar' => ['nullable', 'string', 'max:300'],
            'excerpt_en' => ['nullable', 'string', 'max:300'],
            'body_ar' => ['required', 'string', 'max:60000'],
            'body_en' => ['nullable', 'string', 'max:60000'],
            'is_published' => ['boolean'],
            'published_at' => ['nullable', 'date'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_cover' => ['nullable', 'boolean'],
        ], [], collect(__('blog.fields'))->all());

        unset($data['cover'], $data['remove_cover'], $data['slug']);
        $data['is_published'] = $request->boolean('is_published');
        // منشور من غير ميعاد = دلوقتي
        if ($data['is_published'] && empty($data['published_at'])) {
            $data['published_at'] = $post?->published_at ?? now();
        }

        return $data;
    }

    private function slugSource(Request $request): string
    {
        if ($request->filled('slug')) {
            return (string) $request->input('slug');
        }

        return $request->filled('title_en') ? (string) $request->input('title_en') : Str::slug((string) $request->input('title_ar'), '-', 'ar');
    }
}
