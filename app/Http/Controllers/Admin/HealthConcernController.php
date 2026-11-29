<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HealthConcern;
use App\Models\Post;
use App\Support\Slug;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** إدارة "الدليل حسب المشكلة" (للأدمن) */
class HealthConcernController extends Controller
{
    public function index(): View
    {
        $concerns = HealthConcern::withCount('products')->orderBy('sort_order')->orderBy('id')->get();

        return view('admin.concerns.index', compact('concerns'));
    }

    public function create(): View
    {
        return view('admin.concerns.form', ['concern' => new HealthConcern([
            'icon' => 'bi-heart-pulse', 'is_active' => true,
            'sort_order' => (int) HealthConcern::max('sort_order') + 1,
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $source = $request->filled('slug') ? (string) $request->input('slug')
            : ($request->filled('name_en') ? (string) $request->input('name_en') : Str::slug((string) $request->input('name_ar'), '-', 'ar'));
        $data['slug'] = Slug::unique(HealthConcern::class, $source, fallback: 'concern');

        $concern = HealthConcern::create($data);
        $this->syncProducts($request, $concern);
        Cache::forget('sitemap.xml');

        return redirect()->route('admin.concerns.edit', $concern)->with('success', __('guide.saved'));
    }

    public function edit(HealthConcern $concern): View
    {
        $concern->load('products');

        return view('admin.concerns.form', compact('concern'));
    }

    public function update(Request $request, HealthConcern $concern): RedirectResponse
    {
        $data = $this->validated($request);
        if ($request->filled('slug') && $request->input('slug') !== $concern->slug) {
            $data['slug'] = Slug::unique(HealthConcern::class, (string) $request->input('slug'), $concern->id, 'concern');
        }

        $concern->update($data);
        $this->syncProducts($request, $concern);
        Cache::forget('sitemap.xml');

        return back()->with('success', __('guide.saved'));
    }

    public function toggle(HealthConcern $concern): RedirectResponse
    {
        $concern->update(['is_active' => ! $concern->is_active]);
        Cache::forget('sitemap.xml');

        return back()->with('success', __('guide.saved'));
    }

    public function destroy(HealthConcern $concern): RedirectResponse
    {
        $concern->delete();
        Cache::forget('sitemap.xml');

        return redirect()->route('admin.concerns.index')->with('success', __('guide.deleted'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['nullable', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
            'icon' => ['required', Rule::in(HealthConcern::ICONS)],
            'summary_ar' => ['nullable', 'string', 'max:300'],
            'summary_en' => ['nullable', 'string', 'max:300'],
            'body_ar' => ['nullable', 'string', 'max:30000'],
            'body_en' => ['nullable', 'string', 'max:30000'],
            'post_category' => ['nullable', Rule::in(array_keys(Post::CATEGORIES))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
            'products' => ['nullable', 'array', 'max:24'],
            'products.*' => ['integer', 'distinct', 'exists:products,id'],
        ], [], collect(__('guide.fields'))->all());

        unset($data['slug'], $data['products']);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    private function syncProducts(Request $request, HealthConcern $concern): void
    {
        $ids = array_values(array_map('intval', (array) $request->input('products', [])));
        $concern->products()->sync(collect($ids)->mapWithKeys(fn ($id, $i) => [$id => ['sort' => $i]])->all());
    }
}
