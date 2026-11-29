{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($urls as $u)
@php $en = $u['url'].(str_contains($u['url'], '?') ? '&' : '?').'lang=en'; @endphp
@foreach ([$u['url'], $en] as $loc)
    <url>
        <loc>{{ $loc }}</loc>
        <xhtml:link rel="alternate" hreflang="ar" href="{{ $u['url'] }}"/>
        <xhtml:link rel="alternate" hreflang="en" href="{{ $en }}"/>
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $u['url'] }}"/>
@if ($u['lastmod'])
        <lastmod>{{ $u['lastmod']->toAtomString() }}</lastmod>
@endif
        <changefreq>{{ $u['freq'] }}</changefreq>
        <priority>{{ $u['priority'] }}</priority>
    </url>
@endforeach
@endforeach
</urlset>
