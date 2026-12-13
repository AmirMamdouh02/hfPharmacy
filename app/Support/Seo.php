<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * لينكات الـ SEO:
 * - العربي هو اللينك الأساسي (من غير ?lang)، والإنجليزي نفس اللينك + ?lang=en.
 * - الـ canonical بيشيل الفلاتر والترتيب (علشان ما يبقاش فيه آلاف الصفحات المتكررة) ويسيب رقم الصفحة بس.
 * - الصفحات الخاصة (الحساب، السلة، الدفع، الدخول) والبحث والفلاتر: noindex.
 */
class Seo
{
    public const DEFAULT_LOCALE = 'ar';

    /** query params اللي ليها معنى في اللينك الأساسي */
    private const KEEP = ['page'];

    /** params بتعمل صفحة مستقلة مفيدة في روت معيّن (قسم المدونة، حرف الماركات) */
    private const KEEP_ON = ['store.blog' => ['category'], 'store.brands' => ['letter']];

    /** الروتس اللي ما ينفعش تظهر في جوجل */
    private const PRIVATE_ROUTES = [
        'store.account*', 'store.cart*', 'store.checkout*', 'store.login*', 'store.register*',
        'store.password.*', 'store.prescriptions.*', 'store.payments.*', 'store.wishlist.*', 'store.logout',
    ];

    /** الفلاتر اللي بتخلي صفحة المتجر noindex (offers=1 لوحدها صفحة مفيدة فبتتأرشف) */
    private const FILTERS = ['q', 'brand', 'min', 'max', 'in_stock', 'rx', 'sort'];

    public static function canonical(?Request $request = null, ?string $locale = null): string
    {
        $request ??= request();
        $locale ??= app()->getLocale();

        $keep = self::KEEP;
        foreach (self::KEEP_ON as $route => $extra) {
            if ($request->routeIs($route)) {
                $keep = [...$extra, ...$keep];
            }
        }
        $params = array_filter(array_intersect_key($request->query(), array_flip($keep)), fn ($v) => is_string($v) && $v !== '');
        if (isset($params['page']) && (int) $params['page'] <= 1) {
            unset($params['page']);
        }
        // صفحة العروض لوحدها ليها لينك مستقل
        if ($request->routeIs('store.shop') && $request->boolean('offers') && count(array_intersect(array_keys($request->query()), self::FILTERS)) === 0) {
            $params = ['offers' => 1] + $params;
        }
        if ($locale !== self::DEFAULT_LOCALE) {
            $params['lang'] = $locale;
        }

        return $request->url().($params ? '?'.http_build_query($params) : '');
    }

    /** لينكات hreflang لكل لغة + x-default */
    public static function alternates(?Request $request = null): array
    {
        $out = [];
        foreach (['ar', 'en'] as $l) {
            $out[$l] = self::canonical($request, $l);
        }
        $out['x-default'] = $out[self::DEFAULT_LOCALE];

        return $out;
    }

    /** لينك تبديل اللغة لنفس الصفحة (بيحافظ على الفلاتر والبحث) */
    public static function switchUrl(string $locale, ?Request $request = null): string
    {
        $request ??= request();
        $params = $request->query();
        unset($params['lang'], $params['page']);
        // ?lang بيتبعت صريح حتى للعربي، علشان يغيّر اللغة المحفوظة في الـ session
        $params['lang'] = $locale;

        return $request->url().'?'.http_build_query($params);
    }

    public static function robots(?Request $request = null): string
    {
        $request ??= request();

        if ($request->routeIs(...self::PRIVATE_ROUTES)) {
            return 'noindex, nofollow';
        }
        if ($request->routeIs('store.shop', 'store.category', 'store.brand')
            && count(array_intersect(array_keys($request->query()), self::FILTERS)) > 0) {
            return 'noindex, follow';
        }
        // نتايج البحث في الماركات والمدونة
        if ($request->routeIs('store.brands', 'store.blog') && $request->filled('q')) {
            return 'noindex, follow';
        }

        return 'index, follow, max-image-preview:large';
    }

    /** <script type="application/ld+json"> آمن (JSON_HEX_TAG بيمنع أي "</script>" جوه البيانات) */
    public static function jsonLd(array $data): \Illuminate\Support\HtmlString
    {
        $json = json_encode(['@context' => 'https://schema.org'] + $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);

        return new \Illuminate\Support\HtmlString('<script type="application/ld+json">'.$json.'</script>');
    }

    /** بيانات صيدلية لكل فرع (LocalBusiness > Pharmacy) */
    public static function branchSchema(\App\Models\Branch $b, string $storeName): array
    {
        $url = route('store.branches').'#branch-'.$b->slug;
        [$opens, $closes] = self::branchHours($b->working_hours);

        return array_filter([
            '@type' => 'Pharmacy',
            '@id' => $url,
            'name' => $storeName.' - '.$b->name,
            'url' => $url,
            'image' => ImageField::url(\App\Models\Setting::get('store_logo')) ?: asset('images/apple-touch-icon.png'),
            'telephone' => self::phone($b->phone),
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $b->address,
                'addressLocality' => $b->city,
                'addressCountry' => 'EG',
            ]),
            'geo' => $b->latitude && $b->longitude
                ? ['@type' => 'GeoCoordinates', 'latitude' => (float) $b->latitude, 'longitude' => (float) $b->longitude]
                : null,
            'hasMap' => $b->latitude && $b->longitude
                ? 'https://www.google.com/maps?q='.(float) $b->latitude.','.(float) $b->longitude
                : null,
            'openingHours' => $opens ? 'Mo-Su '.$opens.'-'.$closes : null,
            // لو بيقفل بعد نص الليل (09:00 - 03:00) جوجل بيفهم إن closes في اليوم اللي بعده
            'openingHoursSpecification' => $opens ? [[
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                'opens' => $opens,
                'closes' => $closes,
            ]] : null,
            'areaServed' => $b->city,
            'currenciesAccepted' => 'EGP',
            'parentOrganization' => ['@id' => url('/').'#organization'],
        ]);
    }

    /** "24/7" أو "09:00 - 03:00" → [opens, closes] */
    private static function branchHours(?string $hours): array
    {
        $hours = trim((string) $hours);
        if ($hours === '24/7') {
            return ['00:00', '23:59'];
        }
        if (preg_match('/^(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})$/', $hours, $m)) {
            return [sprintf('%02d:%s', $m[1], $m[2]), sprintf('%02d:%s', $m[3], $m[4])];
        }

        return [null, null];
    }

    /** رقم مصري بالصيغة الدولية: 0244292230 → +20244292230 */
    public static function phone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return null;
        }

        return match (true) {
            str_starts_with($digits, '20') && strlen($digits) >= 11 => '+'.$digits,
            str_starts_with($digits, '0') => '+20'.substr($digits, 1),
            default => $phone,
        };
    }

    /** لينك بنفس لغة الصفحة الحالية (الإنجليزي بياخد ?lang=en) */
    public static function localized(string $url): string
    {
        if (app()->getLocale() === self::DEFAULT_LOCALE) {
            return $url;
        }

        return $url.(str_contains($url, '?') ? '&' : '?').'lang='.app()->getLocale();
    }

    /** وصف مختصر من نص طويل (من غير HTML ومسافات زيادة) */
    public static function describe(?string $text, int $limit = 158): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)));

        return \Illuminate\Support\Str::limit($text, $limit);
    }
}
