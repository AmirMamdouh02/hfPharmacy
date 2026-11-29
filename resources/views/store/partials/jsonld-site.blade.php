{{-- بيانات منظّمة للموقع كله: بتظهر في الرئيسية بس (جوجل بيقراها مرة واحدة) --}}
@if (request()->routeIs('store.home'))
    @php
        $orgId = url('/').'#organization';
        $sameAs = array_values(array_filter([$s['facebook'], $s['instagram'], $s['tiktok']]));
        $phone = $s['hotline'] ?: null;
        $site = [
            '@graph' => [
                array_filter([
                    '@type' => 'Organization',
                    '@id' => $orgId,
                    'name' => $s['name'],
                    'url' => url('/'),
                    'logo' => $s['logo'] ?: asset('images/apple-touch-icon.png'),
                    'sameAs' => $sameAs ?: null,
                    'contactPoint' => $phone ? [[
                        '@type' => 'ContactPoint',
                        'telephone' => $phone,
                        'contactType' => 'customer service',
                        'areaServed' => 'EG',
                        'availableLanguage' => ['Arabic', 'English'],
                    ]] : null,
                    'department' => $footerBranches->map(fn ($b) => \App\Support\Seo::branchSchema($b, $s['name']))->values()->all() ?: null,
                ]),
                [
                    '@type' => 'WebSite',
                    '@id' => url('/').'#website',
                    'name' => $s['name'],
                    'url' => url('/'),
                    'inLanguage' => ['ar', 'en'],
                    'publisher' => ['@id' => $orgId],
                    // مربع البحث جوه نتيجة جوجل
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('store.shop').'?q={search_term_string}'],
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
        ];
    @endphp
    {{ \App\Support\Seo::jsonLd($site) }}
@endif
