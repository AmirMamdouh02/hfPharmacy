{{--
    الهيرو: خلفية متحركة + عنوان بيتغير + بحث كبير + أرقام حقيقية + كارت منتج حقيقي من العروض
    حواليه كروت عايمة بتتحرك مع الماوس. كل الأرقام والمنتجات من الداتا الفعلية.
    المتغيرات: $offers, $bestSellers, $needs, $branches, $heroStats, $maxOff
--}}
@php
    $isRtl = app()->getLocale() === 'ar';
    $hero = $offers->first() ?? $bestSellers->first();
    $side = $offers->slice(1, 2)->values();
    if ($side->count() < 2) {
        $side = $side->merge($bestSellers->reject(fn ($p) => $p->id === $hero?->id)->take(2 - $side->count()))->values();
    }
    $iconOf = fn ($p) => $p->category->icon ?? $p->category->parent?->icon ?? 'bi-capsule';
    $popular = $needs->sortByDesc('products_count')->take(5);
@endphp
<section class="hx" data-hx>
    {{-- الخلفية --}}
    <div class="hx-bg" aria-hidden="true">
        <span class="hx-blob b1"></span>
        <span class="hx-blob b2"></span>
        <span class="hx-blob b3"></span>
        <span class="hx-dots"></span>
        <span class="hx-capsule c1"></span>
        <span class="hx-capsule c2"></span>
        <span class="hx-capsule c3"></span>
        <span class="hx-capsule c4"></span>
        <span class="hx-plus x1">+</span>
        <span class="hx-plus x2">+</span>
        <span class="hx-plus x3">+</span>
    </div>

    <div class="container hx-inner">
        <div class="row align-items-center gy-5 gx-lg-5">
            {{-- ===== الكلام ===== --}}
            <div class="col-lg-6 hx-copy">
                <span class="hx-badge hx-in" style="--i:0">
                    <span class="hx-live"></span>
                    {{ __('store.hx_badge', ['count' => $branches->count()]) }}
                </span>

                <h1 class="hx-title hx-in" style="--i:1">
                    {{ __('store.hx_title_1') }}
                    <span class="hx-rotator" data-rotator>
                        @foreach ([1, 2, 3, 4] as $n)
                            <span class="hx-word {{ $n === 1 ? 'is-on' : '' }}" @if ($n > 1) aria-hidden="true" @endif>{{ __('store.hx_rotate_'.$n) }}</span>
                        @endforeach
                    </span>
                </h1>

                <p class="hx-text hx-in" style="--i:2">{{ __('store.hx_text') }}</p>

                <form action="{{ route('store.shop') }}" method="GET" class="hx-search store-search hx-in" style="--i:3" role="search" autocomplete="off">
                    <div class="position-relative">
                        <i class="bi bi-search hx-search-icon" aria-hidden="true"></i>
                        <input type="search" name="q" class="form-control" placeholder="{{ __('store.hx_search') }}"
                               data-suggest="{{ route('store.search.suggest') }}" aria-label="{{ __('store.search') }}">
                        <button class="btn" type="submit">{{ __('store.hx_search_btn') }} <i class="bi bi-arrow-{{ $isRtl ? 'left' : 'right' }}"></i></button>
                        <div class="suggest-box d-none"></div>
                    </div>
                </form>

                @if ($popular->isNotEmpty())
                    <div class="hx-popular hx-in" style="--i:4">
                        <span>{{ __('store.hx_popular') }}</span>
                        @foreach ($popular as $need)
                            <a href="{{ route('store.category', $need->slug) }}">{{ $need->name }}</a>
                        @endforeach
                    </div>
                @endif

                <div class="hx-ctas hx-in" style="--i:5">
                    <a href="{{ route('store.prescriptions.upload') }}" class="btn btn-accent btn-lg hx-cta-main btn-shine"><i class="bi bi-camera"></i> {{ __('account.upload_rx') }}</a>
                    <a href="{{ route('store.shop', ['offers' => 1, 'sort' => 'discount']) }}" class="btn btn-lg hx-cta-ghost"><i class="bi bi-lightning-charge-fill"></i> {{ __('store.see_offers') }}</a>
                </div>

                <dl class="hx-stats hx-in" style="--i:6">
                    <div><dt><span data-count="{{ $heroStats['products'] }}">{{ $heroStats['products'] }}</span>+</dt><dd>{{ __('store.hx_stat_products') }}</dd></div>
                    <div><dt><span data-count="{{ $branches->count() }}">{{ $branches->count() }}</span></dt><dd>{{ __('store.hx_stat_branches') }}</dd></div>
                    <div><dt><span data-count="{{ $heroStats['categories'] }}">{{ $heroStats['categories'] }}</span></dt><dd>{{ __('store.hx_stat_categories') }}</dd></div>
                    <div><dt dir="ltr"><span data-count="100">100</span>%</dt><dd>{{ __('store.hx_stat_original') }}</dd></div>
                </dl>
            </div>

            {{-- ===== المشهد ===== --}}
            @if ($hero)
                <div class="col-lg-6 hx-visual">
                    <div class="hx-stage" data-parallax>
                        <span class="hx-glow" aria-hidden="true"></span>
                        <span class="hx-ring r1" aria-hidden="true"></span>
                        <span class="hx-ring r2" aria-hidden="true"><i></i></span>

                        {{-- كارت المنتج الأساسي (حقيقي وبيضيف للسلة) --}}
                        <div class="hx-layer" style="--d:14">
                            <article class="hx-product hx-pop" style="--i:2">
                                <span class="hx-deal"><i class="bi bi-lightning-charge-fill"></i> {{ __('store.hx_deal') }}</span>
                                <a href="{{ route('store.product', $hero->slug) }}" class="hx-product-media" tabindex="-1">
                                    @if ($hero->image_url)
                                        <img src="{{ $hero->image_url }}" alt="">
                                    @else
                                        <span class="hx-product-icon"><i class="bi {{ $iconOf($hero) }}"></i></span>
                                    @endif
                                </a>
                                @if ($hero->brand)<div class="hx-product-brand">{{ $hero->brand->name }}</div>@endif
                                <a href="{{ route('store.product', $hero->slug) }}" class="hx-product-name">{{ $hero->name }}</a>
                                <div class="hx-product-meta" dir="ltr">{{ collect([$hero->strength, $hero->pack_size])->filter()->implode(' · ') }}</div>
                                <div class="hx-product-foot">
                                    <div>
                                        <strong>{{ number_format((float) $hero->final_price, 2) }} <small>{{ __('admin.currency') }}</small></strong>
                                        @if ($hero->discountPercent())<del>{{ number_format((float) $hero->price, 2) }}</del>@endif
                                    </div>
                                    @if ($hero->inStock())
                                        <button type="button" class="btn btn-add" data-add-to-cart="{{ $hero->id }}" aria-label="{{ __('store.add_to_cart') }}: {{ $hero->name }}"><i class="bi bi-bag-plus"></i></button>
                                    @endif
                                </div>
                            </article>
                        </div>

                        {{-- منتجين صغيرين --}}
                        @foreach ($side as $i => $p)
                            <div class="hx-layer hx-mini-wrap m{{ $i + 1 }}" style="--d:{{ $i ? 30 : 24 }}">
                                <a href="{{ route('store.product', $p->slug) }}" class="hx-mini hx-pop" style="--i:{{ 4 + $i }}">
                                    <span class="hx-mini-icon">
                                        @if ($p->image_url)<img src="{{ $p->image_url }}" alt="">@else<i class="bi {{ $iconOf($p) }}"></i>@endif
                                    </span>
                                    <span class="min-w-0">
                                        <span class="hx-mini-name">{{ $p->name }}</span>
                                        <span class="hx-mini-price">{{ number_format((float) $p->final_price, 2) }} {{ __('admin.currency') }}</span>
                                    </span>
                                    @if ($off = $p->discountPercent())<span class="hx-mini-off" dir="ltr">-{{ $off }}%</span>@endif
                                </a>
                            </div>
                        @endforeach

                        {{-- كروت عايمة توضّح الخدمة --}}
                        <div class="hx-layer hx-chip-wrap k1" style="--d:40" aria-hidden="true">
                            <div class="hx-chip hx-pop" style="--i:6">
                                <span class="hx-chip-icon ok"><i class="bi bi-file-earmark-check"></i></span>
                                <span><strong>{{ __('store.hx_card_rx_title') }}</strong><small>{{ __('store.hx_card_rx_text') }} <span class="hx-typing"><i></i><i></i><i></i></span></small></span>
                            </div>
                        </div>
                        <div class="hx-layer hx-chip-wrap k2" style="--d:34" aria-hidden="true">
                            <div class="hx-chip hx-track hx-pop" style="--i:7">
                                <span class="hx-chip-icon red"><i class="bi bi-truck"></i></span>
                                <span class="flex-grow-1">
                                    <strong>{{ __('store.hx_card_track_title') }}</strong>
                                    <small>{{ __('store.hx_card_track_text') }}</small>
                                    <span class="hx-progress"><i></i></span>
                                </span>
                            </div>
                        </div>
                        <div class="hx-layer hx-chip-wrap k3" style="--d:26" aria-hidden="true">
                            <div class="hx-chip hx-chip-sm hx-pop" style="--i:8">
                                <span class="hx-chip-icon blue"><i class="bi bi-person-badge"></i></span>
                                <span><strong>{{ __('store.hx_card_pharmacist') }}</strong><small>{{ __('store.hx_card_pharmacist_text') }}</small></span>
                            </div>
                        </div>
                        @if ($maxOff)
                            <div class="hx-layer hx-burst-wrap" style="--d:50" aria-hidden="true">
                                <span class="hx-burst hx-pop" style="--i:5"><b dir="ltr">{{ $maxOff }}%</b><small>{{ __('store.hx_off') }}</small></span>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    <a href="#after-hero" class="hx-scroll d-none d-lg-flex" aria-label="{{ __('store.hx_scroll') }}"><span></span></a>

    <svg class="hx-wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0,40 C240,95 480,95 720,55 C960,15 1200,10 1440,50 L1440,90 L0,90 Z" fill="#fff"/>
    </svg>
</section>

<div class="container hx-trust" id="after-hero">
    <div class="trust-strip">
        @foreach ([['bi-patch-check', 'trust_original'], ['bi-truck', 'trust_delivery'], ['bi-person-badge', 'trust_pharmacist'], ['bi-cash-coin', 'trust_cod']] as [$icon, $key])
            <div class="trust-item"><i class="bi {{ $icon }}"></i><div><strong>{{ __('store.'.$key) }}</strong><span>{{ __('store.'.$key.'_text') }}</span></div></div>
        @endforeach
    </div>
</div>
