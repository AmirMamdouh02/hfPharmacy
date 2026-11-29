{{--
    الهيرو: خلفية هادية فخمة + عنوان بيتغير بخط تحته + بحث بإطار منوّر
    وعلى الجنب "دِك" من عروض حقيقية بيتقلب لوحده، والكارت اللي قدام بيميل مع الماوس.
    كل الأرقام والمنتجات من الداتا الفعلية. المتغيرات: $offers, $bestSellers, $needs, $branches, $heroStats, $maxOff
--}}
@php
    $isRtl = app()->getLocale() === 'ar';
    $deck = $offers->take(4)->values();
    if ($deck->count() < 4) {
        $deck = $deck->merge($bestSellers->reject(fn ($p) => $deck->contains('id', $p->id))->take(4 - $deck->count()))->values();
    }
    $iconOf = fn ($p) => $p->category->icon ?? $p->category->parent?->icon ?? 'bi-capsule';
    $popular = $needs->sortByDesc('products_count')->take(5);
@endphp
<section class="hx hx-lux" data-hx>
    {{-- الخلفية --}}
    <div class="hx-bg" aria-hidden="true">
        <span class="hx-aurora a1"></span>
        <span class="hx-aurora a2"></span>
        <span class="hx-aurora a3"></span>
        <span class="hx-grid"></span>
        <span class="hx-spot"></span>
        <span class="hx-beam"></span>
        <span class="hx-stars"></span>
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
                    <span class="hx-title-1">{{ __('store.hx_title_1') }}</span>
                    <span class="hx-rotator" data-rotator>
                        @foreach ([1, 2, 3, 4] as $n)
                            <span class="hx-word {{ $n === 1 ? 'is-on' : '' }}" @if ($n > 1) aria-hidden="true" @endif>{{ __('store.hx_rotate_'.$n) }}</span>
                        @endforeach
                        <svg class="hx-swoosh" viewBox="0 0 300 20" preserveAspectRatio="none" aria-hidden="true">
                            <path d="M4 14 C 70 4, 150 4, 296 11" pathLength="1"/>
                        </svg>
                    </span>
                </h1>

                <p class="hx-text hx-in" style="--i:2">{{ __('store.hx_text') }}</p>

                <form action="{{ route('store.shop') }}" method="GET" class="hx-search store-search hx-in" style="--i:3" role="search" autocomplete="off">
                    <div class="position-relative hx-search-box">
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
            @if ($deck->isNotEmpty())
                <div class="col-lg-6 hx-visual">
                    <div class="hx-scene" data-parallax>
                        <span class="hx-halo" aria-hidden="true"></span>

                        {{-- مدار فيه أيقونات الخدمة بتلف --}}
                        <div class="hx-orbit" aria-hidden="true">
                            <span class="hx-planet p1"><i class="bi bi-capsule"></i></span>
                            <span class="hx-planet p2"><i class="bi bi-heart-pulse"></i></span>
                            <span class="hx-planet p3"><i class="bi bi-shield-check"></i></span>
                        </div>

                        {{-- دِك العروض: منتجات حقيقية، بيتقلب لوحده --}}
                        <div class="hx-layer hx-deck-wrap" style="--d:12">
                            <div class="hx-deck hx-pop" style="--i:2" data-deck role="region" aria-roledescription="carousel" aria-label="{{ __('store.hx_deck_label') }}">
                                @foreach ($deck as $i => $p)
                                    <article class="hx-card" data-pos="{{ $i }}" @if ($i) inert aria-hidden="true" @endif>
                                        <div class="hx-card-in hx-product">
                                            <div class="hx-card-top">
                                                <span class="hx-card-brand">{{ $p->brand?->name ?? $p->category?->name }}</span>
                                                @if ($off = $p->discountPercent())
                                                    <span class="hx-card-off" dir="ltr">-{{ $off }}%</span>
                                                @else
                                                    <span class="hx-card-tag"><i class="bi bi-star-fill"></i> {{ __('store.hx_pick') }}</span>
                                                @endif
                                            </div>
                                            <a href="{{ route('store.product', $p->slug) }}" class="hx-card-media" tabindex="-1" aria-hidden="true">
                                                @if ($p->image_url)
                                                    <img src="{{ $p->image_url }}" alt="" loading="{{ $i ? 'lazy' : 'eager' }}">
                                                @else
                                                    <span class="hx-card-icon"><i class="bi {{ $iconOf($p) }}"></i></span>
                                                @endif
                                            </a>
                                            <a href="{{ route('store.product', $p->slug) }}" class="hx-card-name">{{ $p->name }}</a>
                                            <div class="hx-card-meta" dir="ltr">{{ collect([$p->strength, $p->pack_size])->filter()->implode(' · ') ?: ' ' }}</div>
                                            <div class="hx-card-foot">
                                                <div>
                                                    <strong>{{ number_format((float) $p->final_price, 2) }} <small>{{ __('admin.currency') }}</small></strong>
                                                    @if ($p->discountPercent())<del>{{ number_format((float) $p->price, 2) }}</del>@endif
                                                </div>
                                                @if ($p->inStock())
                                                    <button type="button" class="btn btn-add" data-add-to-cart="{{ $p->id }}" aria-label="{{ __('store.add_to_cart') }}: {{ $p->name }}"><i class="bi bi-bag-plus"></i></button>
                                                @endif
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                            @if ($deck->count() > 1)
                                <div class="hx-deck-nav hx-in" style="--i:7">
                                    @foreach ($deck as $i => $p)
                                        <button type="button" class="{{ $i ? '' : 'is-on' }}" data-deck-go="{{ $i }}" aria-label="{{ __('store.hx_deck_show', ['n' => $i + 1]) }}" @if (! $i) aria-current="true" @endif><i></i></button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- كارتين إزاز صغيرين بيوضّحوا الخدمة --}}
                        <div class="hx-layer hx-glass-wrap g1" style="--d:30" aria-hidden="true">
                            <div class="hx-glass hx-pop" style="--i:5">
                                <span class="hx-glass-icon ok"><i class="bi bi-file-earmark-check"></i></span>
                                <span><strong>{{ __('store.hx_card_rx_title') }}</strong><small>{{ __('store.hx_card_rx_text') }} <span class="hx-typing"><i></i><i></i><i></i></span></small></span>
                            </div>
                        </div>
                        <div class="hx-layer hx-glass-wrap g2" style="--d:22" aria-hidden="true">
                            <div class="hx-glass hx-glass-track hx-pop" style="--i:6">
                                <span class="hx-glass-icon red"><i class="bi bi-truck"></i></span>
                                <span class="flex-grow-1">
                                    <strong>{{ __('store.hx_card_track_title') }}</strong>
                                    <small>{{ __('store.hx_card_track_text') }}</small>
                                    <span class="hx-progress"><i></i></span>
                                </span>
                            </div>
                        </div>

                        {{-- ختم الخصم بنص بيلف --}}
                        @if ($maxOff)
                            <div class="hx-layer hx-seal-wrap" style="--d:40" aria-hidden="true">
                                <div class="hx-seal hx-pop" style="--i:4">
                                    <svg viewBox="0 0 120 120" class="hx-seal-ring">
                                        <defs><path id="hxSealPath" d="M60,60 m-47,0 a47,47 0 1,1 94,0 a47,47 0 1,1 -94,0"/></defs>
                                        <text><textPath href="#hxSealPath" textLength="292">{{ __('store.hx_seal') }}</textPath></text>
                                    </svg>
                                    <span class="hx-seal-core"><small>{{ __('store.hx_upto') }}</small><b dir="ltr">{{ $maxOff }}%</b></span>
                                </div>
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
