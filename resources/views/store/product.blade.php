@extends('store.layouts.app')

@php
    $storeName = (\App\Models\Setting::get('store_name_'.app()->getLocale()) ?: __('admin.brand'));
    $extra = collect([$product->strength, $product->pack_size])->filter()->implode(' ');
    $metaTitle = trim($product->name.' '.($product->strength ?? '')).($product->brand ? ' - '.$product->brand->name : '');
    // الوصف القصير جدًا (أقل من 70 حرف) مش كفاية لجوجل، فبنستخدم الوصف الجاهز
    $price = number_format((float) $product->final_price, 2);
    $firstUse = app()->getLocale() === 'ar' ? ($product->egUses()[0] ?? null) : null; // الاستخدامات في الدليل بالعربي بس
    $metaDesc = match (true) {
        // وصف كتبه الأدمن (الوصف الأوتوماتيك من الدليل بيتساب للجملة اللي تحت لأن فيها السعر)
        ! $product->description_auto && mb_strlen(trim(strip_tags((string) $product->description))) >= 70 => \App\Support\Seo::describe($product->description),
        // أدوية الدليل: المادة الفعالة + أول استخدام + السعر (وصف مختلف لكل دوا)
        $product->active_ingredient || $firstUse => \App\Support\Seo::describe(trim(__('store.drug_meta', [
            'name' => $product->name, 'active' => $product->active_ingredient ? '('.$product->active_ingredient.')' : '',
            'use' => $firstUse ? rtrim($firstUse, '.،, ').'.' : '', 'price' => $price, 'store' => $storeName,
        ]))),
        default => __('store.product_meta', ['name' => $product->name, 'extra' => $extra, 'price' => $price, 'store' => $storeName]),
    };
    $gtin = preg_match('/^(\d{8}|\d{12,14})$/', (string) $product->barcode) ? $product->barcode : null;
    $isDrug = (bool) ($product->active_ingredient || $product->eg_drug_id);
    $productImages = collect([$product->image_url])->filter()->merge($product->images->map->url)->values();
@endphp
@section('title', $metaTitle)
@section('description', $metaDesc)
@section('og_type', 'product')
@if ($productImages->isNotEmpty())
    @section('og_image', $productImages->first())
@endif

@push('meta')
    <meta property="product:price:amount" content="{{ number_format((float) $product->final_price, 2, '.', '') }}">
    <meta property="product:price:currency" content="EGP">
    <meta property="product:availability" content="{{ $product->availableQty() > 0 ? 'in stock' : 'out of stock' }}">
@endpush

@push('jsonld')
    {{ \App\Support\Seo::jsonLd(['@graph' => [
        array_filter([
            // الأدوية: Product + Drug علشان المادة الفعالة وحالة الروشتة
            '@type' => $isDrug ? ['Product', 'Drug'] : 'Product',
            '@id' => route('store.product', $product->slug).'#product',
            'name' => trim($product->name.' '.($product->strength ?? '')),
            'alternateName' => app()->getLocale() === 'ar' ? ($product->name_en ?: null) : ($product->name_ar ?: null),
            'description' => $metaDesc,
            'sku' => $product->sku,
            'gtin' => $gtin,
            'image' => $productImages->all() ?: null,
            'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand->name, 'url' => \App\Support\Seo::localized(route('store.brand', $product->brand->slug))] : null,
            'category' => $product->category->name,
            'activeIngredient' => $isDrug ? $product->active_ingredient : null,
            'nonProprietaryName' => $isDrug ? $product->active_ingredient : null,
            'dosageForm' => $isDrug ? $product->dosage_form : null,
            'prescriptionStatus' => $isDrug ? ($product->requires_prescription ? 'https://schema.org/PrescriptionOnly' : 'https://schema.org/OTC') : null,
            'offers' => [
                '@type' => 'Offer',
                'url' => \App\Support\Seo::localized(route('store.product', $product->slug)),
                'priceCurrency' => 'EGP',
                'price' => number_format((float) $product->final_price, 2, '.', ''),
                'priceValidUntil' => ($product->isOnSale() && $product->sale_ends_at ? $product->sale_ends_at : now()->endOfYear())->toDateString(),
                'availability' => $product->availableQty() > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
                'seller' => ['@type' => 'Organization', 'name' => $storeName],
            ],
        ]),
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect([
                ['name' => __('admin.home'), 'item' => route('store.home')],
                $product->category->parent ? ['name' => $product->category->parent->name, 'item' => route('store.category', $product->category->parent->slug)] : null,
                ['name' => $product->category->name, 'item' => route('store.category', $product->category->slug)],
                ['name' => $product->name, 'item' => route('store.product', $product->slug)],
            ])->filter()->values()->map(fn ($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'], 'item' => \App\Support\Seo::localized($c['item'])])->all(),
        ],
    ]]) }}
@endpush

@php
    $icon = $product->category->icon ?? $product->category->parent?->icon ?? 'bi-capsule';
    $images = collect([$product->image_url])->filter()->merge($product->images->map->url);
    $off = $product->discountPercent();
    $available = $product->availableQty();
@endphp

@section('content')
<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('store.home') }}">{{ __('admin.home') }}</a></li>
            @if ($product->category->parent)
                <li class="breadcrumb-item"><a href="{{ route('store.category', $product->category->parent->slug) }}">{{ $product->category->parent->name }}</a></li>
            @endif
            <li class="breadcrumb-item"><a href="{{ route('store.category', $product->category->slug) }}">{{ $product->category->name }}</a></li>
            <li class="breadcrumb-item active">{{ $product->name }}</li>
        </ol>
    </nav>

    <div class="row g-4">
        {{-- Gallery --}}
        <div class="col-lg-5">
            <div class="pd-gallery">
                <div class="pd-main">
                    @if ($images->isNotEmpty())
                        <img src="{{ $images->first() }}" alt="{{ $product->name }}" id="pd-main-img" fetchpriority="high" width="600" height="600">
                    @else
                        <span class="product-placeholder big is-art">{!! \App\Support\ProductArt::svg($product) !!}</span>
                    @endif
                    @if ($off)<span class="badge bg-danger pd-off" dir="ltr">-{{ $off }}%</span>@endif
                    @php $saved = \App\Support\Wishlist::has($product->id); @endphp
                    <button type="button" class="wish-btn {{ $saved ? 'on' : '' }}" data-wishlist="{{ route('store.wishlist.toggle', $product) }}"
                            aria-pressed="{{ $saved ? 'true' : 'false' }}" aria-label="{{ $saved ? __('store.remove_wishlist') : __('store.add_wishlist') }}" title="{{ $saved ? __('store.remove_wishlist') : __('store.add_wishlist') }}">
                        <i class="bi {{ $saved ? 'bi-heart-fill' : 'bi-heart' }}"></i>
                    </button>
                </div>
                @if ($images->count() > 1)
                    <div class="pd-thumbs">
                        @foreach ($images as $img)
                            <button type="button" class="pd-thumb {{ $loop->first ? 'active' : '' }}" data-img="{{ $img }}"><img src="{{ $img }}" alt="{{ $product->name }}" loading="lazy" decoding="async"></button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Info --}}
        <div class="col-lg-7">
            @if ($product->brand)
                <a href="{{ route('store.brand', $product->brand->slug) }}" class="pd-brand">{{ $product->brand->name }}</a>
            @endif
            <h1 class="pd-title">{{ $product->name }}</h1>
            <div class="text-muted small mb-2"><bdi>{{ app()->getLocale() === 'ar' ? $product->name_en : $product->name_ar }}</bdi></div>

            <div class="pd-chips">
                @if ($available > 5)
                    <span class="pd-chip ok"><i class="bi bi-check-circle-fill"></i> {{ __('store.available') }}</span>
                @elseif ($available > 0)
                    <span class="pd-chip warn"><i class="bi bi-exclamation-circle-fill"></i> {{ __('store.only_left', ['qty' => $available]) }}</span>
                @else
                    <span class="pd-chip no"><i class="bi bi-x-circle"></i> {{ __('store.out_of_stock_short') }}</span>
                @endif
                @if ($product->requires_prescription)<span class="pd-chip" style="background: var(--primary-soft); color: var(--primary)"><i class="bi bi-file-earmark-medical"></i> {{ __('store.rx_required') }}</span>@endif
                @if ($product->active_ingredient)<span class="pd-chip"><i class="bi bi-capsule"></i> <bdi>{{ $product->active_ingredient }}</bdi></span>@endif
                @if ($product->strength)<span class="pd-chip"><bdi>{{ $product->strength }}</bdi></span>@endif
                @if (($earn = \App\Services\Loyalty::pointsForProduct($product)) > 0)
                    <span class="pd-chip" style="background: #fff8e6; color: #b35c00"><i class="bi bi-gift"></i> {{ __('loyalty.earn_chip', ['points' => $earn]) }}</span>
                @endif
            </div>

            <div class="pd-price-box">
            <div class="pd-price">
                <span class="price">{{ number_format((float) $product->final_price, 2) }} <small>{{ __('admin.currency') }}</small></span>
                @if ($off)
                    <del>{{ number_format((float) $product->price, 2) }}</del>
                    <span class="save">{{ __('store.you_save', ['amount' => number_format((float) $product->price - (float) $product->final_price, 2)]) }}</span>
                @endif
            </div>
            @if ($off && $product->sale_ends_at)
                <div class="pd-ends">
                    <i class="bi bi-alarm"></i> {{ __('offers.ends_in') }}
                    <span class="cd-inline" data-countdown="{{ $product->sale_ends_at->toIso8601String() }}" data-format="long"></span>
                </div>
            @endif
            </div>

            @if ($product->requires_prescription)
                <div class="rx-notice">
                    <i class="bi bi-file-earmark-medical"></i>
                    <div>
                        <strong>{{ __('store.rx_required') }}</strong>
                        <div class="small">{{ __('store.rx_required_text') }}</div>
                    </div>
                </div>
            @endif

            {{-- Add to cart --}}
            <div class="pd-buy">
                @if ($available > 0)
                    <div class="qty-stepper" data-max="{{ min($available, \App\Services\Cart::MAX_PER_LINE) }}">
                        <button type="button" data-step="-1" aria-label="-"><i class="bi bi-dash"></i></button>
                        <input type="number" id="pd-qty" value="1" min="1" max="{{ min($available, \App\Services\Cart::MAX_PER_LINE) }}" dir="ltr" aria-label="{{ __('orders.qty') }}">
                        <button type="button" data-step="1" aria-label="+"><i class="bi bi-plus"></i></button>
                    </div>
                    <button type="button" class="btn btn-primary btn-lg flex-grow-1" data-add-to-cart="{{ $product->id }}" data-qty-from="#pd-qty">
                        <i class="bi bi-bag-plus"></i> {{ __('store.add_to_cart') }}
                    </button>
                @else
                    <div class="notify-box w-100">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="nb-icon"><i class="bi bi-bell"></i></span>
                            <div><strong class="text-navy">{{ __('store.out_of_stock') }}</strong><div class="small text-muted">{{ __('store.notify_hint') }}</div></div>
                        </div>
                        <form method="POST" action="{{ route('store.stock-alert', $product) }}" class="d-flex gap-2" data-notify-form>
                            @csrf
                            <input type="tel" name="phone" dir="ltr" class="form-control @error('phone') is-invalid @enderror" placeholder="01xxxxxxxxx"
                                   value="{{ old('phone', auth()->user()?->isStaff() ? '' : auth()->user()?->phone) }}" aria-label="{{ __('consultations.phone') }}" required>
                            <button class="btn btn-primary text-nowrap"><i class="bi bi-bell"></i> {{ __('store.notify_me') }}</button>
                        </form>
                        @error('phone')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                @endif
            </div>

            {{-- تذكير بإعادة الطلب (للأدوية المزمنة) --}}
            @php $myRefill = auth()->user() && ! auth()->user()->isStaff() ? auth()->user()->refillReminders()->where('product_id', $product->id)->first() : null; @endphp
            <details class="refill-box" @if ($errors->hasAny(['quantity', 'interval_days', 'next_date'])) open @endif>
                <summary>
                    <i class="bi bi-calendar2-heart"></i>
                    @if ($myRefill)
                        {{ __('refill.on_product', ['date' => $myRefill->next_date->translatedFormat('d M')]) }}
                    @else
                        {{ __('refill.remind_me') }}
                    @endif
                    <i class="bi bi-chevron-down ms-auto small"></i>
                </summary>
                @auth
                    @unless (auth()->user()->isStaff())
                        <form method="POST" action="{{ route('store.account.refills.store', $product) }}" class="row g-2 mt-1">
                            @csrf
                            <div class="col-4">
                                <label class="form-label small" for="rf-qty">{{ __('orders.qty') }}</label>
                                <input type="number" id="rf-qty" name="quantity" min="1" max="99" dir="ltr" class="form-control form-control-sm" value="{{ old('quantity', $myRefill->quantity ?? 1) }}">
                            </div>
                            <div class="col-8">
                                <label class="form-label small" for="rf-int">{{ __('refill.every') }}</label>
                                <select id="rf-int" name="interval_days" class="form-select form-select-sm">
                                    @foreach (\App\Models\RefillReminder::INTERVALS as $d)
                                        <option value="{{ $d }}" @selected((int) old('interval_days', $myRefill->interval_days ?? 30) === $d)>{{ __('refill.interval_'.$d) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 small text-muted">{{ __('refill.explain') }}</div>
                            <div class="col-12"><button class="btn btn-sm btn-primary w-100"><i class="bi bi-bell"></i> {{ $myRefill ? __('refill.update') : __('refill.save') }}</button></div>
                        </form>
                    @endunless
                @else
                    <p class="small mb-2 mt-2">{{ __('refill.login') }}</p>
                    <a href="{{ route('store.login') }}" class="btn btn-sm btn-soft">{{ __('account.login_btn') }}</a>
                @endauth
            </details>

            <div class="pd-perks">
                <div class="pd-perk"><i class="bi bi-truck"></i><div><strong>{{ __('store.trust_delivery') }}</strong><span>{{ __('store.trust_delivery_text') }}</span></div></div>
                <div class="pd-perk"><i class="bi bi-patch-check"></i><div><strong>{{ __('store.trust_original') }}</strong><span>{{ __('store.trust_original_text') }}</span></div></div>
                <div class="pd-perk"><i class="bi bi-cash-coin"></i><div><strong>{{ __('store.trust_cod') }}</strong><span>{{ __('store.trust_cod_text') }}</span></div></div>
            </div>

            @php $cmp = \App\Support\Compare::has($product->id); @endphp
            <button type="button" class="cmp-toggle {{ $cmp ? 'on' : '' }}" data-compare="{{ route('store.compare.toggle', $product) }}" aria-pressed="{{ $cmp ? 'true' : 'false' }}">
                <i class="bi bi-layout-three-columns"></i>
                <span class="when-off">{{ __('compare.add') }}</span><span class="when-on">{{ __('compare.in_list') }}</span>
            </button>

            <div class="pd-share">
                {{ __('store.share') }}:
                <a href="https://wa.me/?text={{ urlencode($product->name.' - '.url()->current()) }}" target="_blank" rel="noopener" aria-label="{{ __('store.share_whatsapp') }}" title="{{ __('store.share_whatsapp') }}"><i class="bi bi-whatsapp"></i></a>
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                <button type="button" data-copy-link="{{ url()->current() }}" aria-label="{{ __('store.copy_link') }}" title="{{ __('store.copy_link') }}"><i class="bi bi-link-45deg"></i></button>
            </div>

            {{-- Branch availability --}}
            <div class="pd-branches mt-3">
                <h6 class="fw-bold text-navy"><i class="bi bi-shop"></i> {{ __('store.availability_branches') }}</h6>
                @foreach ($branches as $row)
                    <div class="d-flex justify-content-between small py-1">
                        <span>{{ $row->branch->name }}</span>
                        @if ($row->qty > 5)
                            <span class="text-success"><i class="bi bi-check-circle-fill"></i> {{ __('store.available') }}</span>
                        @elseif ($row->qty > 0)
                            <span class="text-warning"><i class="bi bi-exclamation-circle-fill"></i> {{ __('store.limited') }}</span>
                        @else
                            <span class="text-muted"><i class="bi bi-x-circle"></i> {{ __('store.not_available') }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    @if ($together->isNotEmpty() && $available > 0)
        @php $bundle = collect([$product])->merge($together); @endphp
        <section class="together" data-together>
            <h2 class="h5 fw-bold text-navy mb-3"><i class="bi bi-bag-plus text-accent"></i> {{ __('store.bought_together') }}</h2>
            <div class="together-row">
                @foreach ($bundle as $i => $tp)
                    @if ($i)<span class="together-plus" aria-hidden="true">+</span>@endif
                    <label class="together-item">
                        <input type="checkbox" value="{{ $tp->id }}" data-price="{{ (float) $tp->final_price }}" checked @if (! $i) disabled @endif>
                        <span class="ti-media">
                            @if ($tp->image_url)<img src="{{ $tp->image_url }}" alt="{{ $tp->name }}" loading="lazy" decoding="async">@else<i class="bi {{ $tp->category->icon ?? $tp->category->parent?->icon ?? 'bi-capsule' }}"></i>@endif
                        </span>
                        <span class="ti-name">{{ $i ? '' : __('store.this_item').': ' }}{{ $tp->name }}</span>
                        <span class="ti-price">{{ number_format((float) $tp->final_price, 2) }} {{ __('admin.currency') }}</span>
                    </label>
                @endforeach
                <div class="together-total">
                    <small>{{ __('store.together_total') }}</small>
                    <strong><span data-together-sum>{{ number_format((float) $bundle->sum(fn ($p) => (float) $p->final_price), 2) }}</span> {{ __('admin.currency') }}</strong>
                    <button type="button" class="btn btn-primary" data-together-add><i class="bi bi-bag-plus"></i> {{ __('store.add_selected') }}</button>
                </div>
            </div>
        </section>
    @endif

    <div class="pd-tabs">
        <ul class="nav" role="tablist">
            @if ($product->description)
                <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#pd-desc" type="button" role="tab">{{ __('store.description') }}</button></li>
            @endif
            <li class="nav-item" role="presentation"><button class="nav-link {{ $product->description ? '' : 'active' }}" data-bs-toggle="tab" data-bs-target="#pd-spec" type="button" role="tab">{{ __('store.details') }}</button></li>
            @php
                $egUses = $product->egUses();
                $hasFda = (bool) \App\Services\DrugInfo\OpenFda::ingredients($product);
                $hasLeaflet = $egUses || $hasFda;
            @endphp
            @if ($hasLeaflet)
                <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#pd-leaflet" type="button" role="tab" id="leaflet-tab"><i class="bi bi-file-earmark-medical"></i> {{ __('drug.leaflet') }}</button></li>
            @endif
            <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#pd-delivery" type="button" role="tab">{{ __('pages.delivery_returns') }}</button></li>
        </ul>
        <div class="tab-content">
            @if ($product->description)
                <div class="tab-pane fade show active" id="pd-desc" role="tabpanel">
                    <div class="pd-desc">{!! nl2br(e($product->description)) !!}</div>
                </div>
            @endif
            <div class="tab-pane fade {{ $product->description ? '' : 'show active' }}" id="pd-spec" role="tabpanel">
            {{-- Specs --}}
            <table class="table pd-specs">
                <tbody>
                    @foreach (['active_ingredient', 'strength', 'dosage_form', 'pack_size'] as $field)
                        @if ($product->{$field})
                            <tr><th>{{ __('products.fields.'.$field) }}</th><td><bdi>{{ $product->{$field} }}</bdi></td></tr>
                        @endif
                    @endforeach
                    <tr><th>{{ __('products.fields.category_id') }}</th><td><a href="{{ route('store.category', $product->category->slug) }}">{{ $product->category->name }}</a></td></tr>
                    <tr><th>{{ __('products.fields.sku') }}</th><td><bdi>{{ $product->sku }}</bdi></td></tr>
                </tbody>
            </table>

            </div>
            @if ($hasLeaflet)
                <div class="tab-pane fade" id="pd-leaflet" role="tabpanel">
                    @if ($egUses)
                        @include('store.partials.eg-uses')
                    @endif
                    @if ($hasFda)
                        <div data-leaflet-url="{{ route('store.product.leaflet', array_filter(['product' => $product, 'eg' => $egUses ? 1 : null])) }}">
                            <div class="leaflet-loading" aria-live="polite">
                                <span class="spinner-border spinner-border-sm text-primary"></span> {{ __('drug.loading') }}
                                <div class="lf-skel"><span></span><span></span><span></span></div>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
            <div class="tab-pane fade" id="pd-delivery" role="tabpanel">
                @foreach (array_slice(__('pages.sections.delivery_returns.blocks'), 0, 5) as $block)
                    <p class="mb-2"><strong class="text-navy">{{ $block['title'] }}:</strong> <span class="text-muted">{{ $block['text'] }}</span></p>
                @endforeach
                <a href="{{ route('store.page', 'delivery-returns') }}" class="fw-bold">{{ __('pages.delivery_returns') }} <i class="bi bi-box-arrow-up-right small"></i></a>
            </div>
            <div class="pd-disclaimer small text-muted">
                <i class="bi bi-info-circle"></i> {{ __('store.medical_disclaimer') }}
            </div>
        </div>
    </div>

    @if ($alternatives->isNotEmpty())
        <div class="pd-section">
            <h5>{{ __('store.alternatives', ['ingredient' => $product->active_ingredient]) }}</h5>
            <div class="product-grid">
                @foreach ($alternatives as $alt)
                    @include('store.partials.product-card', ['product' => $alt])
                @endforeach
            </div>
        </div>
    @endif

    @if ($related->isNotEmpty())
        <div class="pd-section">
            <h5>{{ __('store.related') }}</h5>
            <div class="product-grid">
                @foreach ($related as $rel)
                    @include('store.partials.product-card', ['product' => $rel])
                @endforeach
            </div>
        </div>
    @endif

    @if ($recent->isNotEmpty())
        <div class="pd-section">
            <h5><i class="bi bi-clock-history text-primary"></i> {{ __('store.recently_viewed') }}</h5>
            <div class="product-grid">
                @foreach ($recent as $rec)
                    @include('store.partials.product-card', ['product' => $rec])
                @endforeach
            </div>
        </div>
    @endif
</div>

{{-- شريط الشراء الثابت على الموبايل (بيظهر لما زرار الإضافة يطلع برا الشاشة) --}}
@if ($available > 0)
    <div class="sticky-buy d-lg-none" data-sticky-buy>
        <div class="flex-grow-1 min-w-0">
            <div class="small text-truncate fw-semibold text-navy">{{ $product->name }}</div>
            <div class="fw-bold text-primary">{{ number_format((float) $product->final_price, 2) }} {{ __('admin.currency') }}</div>
        </div>
        <button type="button" class="btn btn-primary" data-add-to-cart="{{ $product->id }}" data-qty-from="#pd-qty"><i class="bi bi-bag-plus"></i> {{ __('store.add_to_cart') }}</button>
    </div>
@endif
@endsection
