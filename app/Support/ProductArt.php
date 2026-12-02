<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Str;

/**
 * صورة مرسومة للمنتج اللي ملوش صورة حقيقية: شكل العبوة حسب شكل الدوا (علبة، زجاجة، أنبوبة، نقط، فيال، بخاخ، كيس)
 * ولونها حسب القسم، ومكتوب عليها الاسم والتركيز. SVG جوه الصفحة (من غير ملفات ولا طلبات زيادة).
 */
class ProductArt
{
    /** لون القسم (الرئيسي أو الفرعي) */
    private const COLORS = [
        'pain-relief' => '#e0533d', 'cold-flu' => '#2a8fe0', 'antibiotics' => '#7b5cf0', 'chronic' => '#d63a55',
        'digestive' => '#22a06b', 'nervous-system' => '#5b6ee8', 'eye-ear' => '#0a9ea6', 'other-medicines' => '#3e64a8',
        'medicines' => '#3e64a8', 'vitamins' => '#ef8f2a', 'skincare' => '#e0609c', 'cleansers' => '#2bb3c0',
        'sunscreen' => '#f0a020', 'moisturizers' => '#4aa3df', 'personal-care' => '#169fb3', 'mother-baby' => '#f27a9b',
        'diapers' => '#6aa9f0', 'baby-milk' => '#f2a541', 'devices' => '#53627c',
    ];

    public static function shape(Product $p): string
    {
        $f = Str::lower(($p->dosage_form ?? '').' '.$p->name_en);

        return match (true) {
            (bool) preg_match('/drop|نقط/u', $f) => 'dropper',
            (bool) preg_match('/syrup|suspension|susp|solution|liquid|lotion|mouth ?wash|shampoo|wash|cleanser|oil\b|serum/u', $f) => 'bottle',
            (bool) preg_match('/cream|gel|oint|paste|tooth/u', $f) => 'tube',
            (bool) preg_match('/inj|vial|amp|pen\b|pens\b/u', $f) => 'vial',
            (bool) preg_match('/spray|inhaler|aerosol/u', $f) => 'spray',
            (bool) preg_match('/powder|sachet|granule|effervescent/u', $f) => 'sachet',
            default => 'box',
        };
    }

    public static function color(Product $p): string
    {
        $cat = $p->relationLoaded('category') ? $p->category : null;

        return self::COLORS[$cat?->slug] ?? self::COLORS[$cat?->parent?->slug ?? ''] ?? '#3e4fa8';
    }

    /** الاسم على الملصق: الجزء قبل أول رقم، ومتقصّر */
    public static function label(Product $p): string
    {
        $name = trim((string) preg_split('/[\d٠-٩]/u', (string) $p->name, 2)[0]) ?: (string) $p->name;

        return Str::limit($name, 18, '…');
    }

    public static function svg(Product $p, string $class = ''): string
    {
        $c = self::color($p);
        $label = e(self::label($p));
        $sub = e(Str::limit((string) ($p->strength ?: $p->pack_size), 16, ''));
        $len = mb_strlen(self::label($p));
        $size = match (true) { $len <= 7 => 13.5, $len <= 10 => 12, $len <= 14 => 10.5, default => 9 };

        $text = fn (int $y) => '<text x="100" y="'.$y.'" text-anchor="middle" font-family="Cairo, Tajawal, sans-serif" font-weight="800" font-size="'.$size.'" fill="#16224a" direction="rtl">'.$label.'</text>'
            .($sub !== '' ? '<text x="100" y="'.($y + 16).'" text-anchor="middle" font-family="Cairo, sans-serif" font-weight="700" font-size="10.5" fill="'.$c.'" direction="ltr">'.$sub.'</text>' : '');

        $body = match (self::shape($p)) {
            'bottle' => '<rect x="82" y="22" width="36" height="20" rx="4" fill="#16224a"/><rect x="86" y="40" width="28" height="12" fill="'.$c.'" opacity=".75"/>'
                .'<rect x="56" y="50" width="88" height="128" rx="22" fill="'.$c.'"/><rect x="62" y="56" width="10" height="110" rx="5" fill="#fff" opacity=".18"/>'
                .'<rect x="64" y="92" width="72" height="54" rx="6" fill="#fff"/>'.$text(116),
            'tube' => '<path d="M66 26h68l-4 10H70z" fill="#16224a" opacity=".85"/><path d="M68 36h64l10 118H58z" fill="'.$c.'"/>'
                .'<rect x="84" y="154" width="32" height="26" rx="5" fill="#16224a"/><path d="M74 44h8l-6 100h-8z" fill="#fff" opacity=".2"/>'
                .'<rect x="66" y="82" width="68" height="50" rx="6" fill="#fff"/>'.$text(104),
            'dropper' => '<path d="M92 14h16l6 34H86z" fill="#16224a"/><rect x="82" y="46" width="36" height="14" rx="3" fill="#16224a" opacity=".85"/>'
                .'<rect x="64" y="60" width="72" height="118" rx="16" fill="'.$c.'"/><rect x="70" y="94" width="60" height="52" rx="6" fill="#fff"/>'
                .'<text x="100" y="117" text-anchor="middle" font-family="Cairo, sans-serif" font-weight="800" font-size="'.min($size, 11).'" fill="#16224a" direction="rtl">'.$label.'</text>'
                .($sub !== '' ? '<text x="100" y="133" text-anchor="middle" font-family="Cairo, sans-serif" font-weight="700" font-size="10" fill="'.$c.'" direction="ltr">'.$sub.'</text>' : ''),
            'vial' => '<rect x="78" y="30" width="44" height="22" rx="5" fill="#8a96b4"/><rect x="84" y="50" width="32" height="14" fill="#c9d1e6"/>'
                .'<rect x="66" y="62" width="68" height="116" rx="12" fill="#e8eefc" stroke="'.$c.'" stroke-width="3"/><rect x="66" y="128" width="68" height="50" rx="10" fill="'.$c.'" opacity=".35"/>'
                .'<rect x="70" y="84" width="60" height="44" rx="5" fill="#fff"/>'
                .'<text x="100" y="104" text-anchor="middle" font-family="Cairo, sans-serif" font-weight="800" font-size="'.min($size, 10.5).'" fill="#16224a" direction="rtl">'.$label.'</text>'
                .($sub !== '' ? '<text x="100" y="119" text-anchor="middle" font-family="Cairo, sans-serif" font-weight="700" font-size="9.5" fill="'.$c.'" direction="ltr">'.$sub.'</text>' : ''),
            'spray' => '<rect x="88" y="14" width="24" height="18" rx="4" fill="#16224a"/><rect x="112" y="18" width="16" height="6" rx="3" fill="#16224a"/>'
                .'<rect x="82" y="32" width="36" height="16" rx="4" fill="#16224a" opacity=".8"/><rect x="62" y="48" width="76" height="130" rx="20" fill="'.$c.'"/>'
                .'<rect x="68" y="88" width="64" height="54" rx="6" fill="#fff"/>'.$text(112),
            'sachet' => '<path d="M46 40l8-6 8 6 8-6 8 6 8-6 8 6 8-6 8 6 8-6 8 6 8-6 8 6 8-6v126l-8 6-8-6-8 6-8-6-8 6-8-6-8 6-8-6-8 6-8-6-8 6-8-6-8 6z" fill="'.$c.'"/>'
                .'<rect x="58" y="78" width="84" height="56" rx="8" fill="#fff"/>'.$text(103),
            default => '<path d="M50 52l14-20h72l14 20z" fill="'.$c.'" opacity=".55"/><rect x="50" y="52" width="100" height="126" rx="6" fill="'.$c.'"/>'
                .'<rect x="50" y="52" width="100" height="10" fill="#000" opacity=".08"/>'
                .'<rect x="58" y="86" width="84" height="56" rx="7" fill="#fff"/>'.$text(110)
                .'<g transform="translate(86 150) rotate(-30)"><rect width="28" height="12" rx="6" fill="#fff" opacity=".9"/><rect width="14" height="12" rx="6" fill="#fff" opacity=".45"/></g>',
        };

        return '<svg class="product-art '.e($class).'" viewBox="0 0 200 200" role="img" aria-label="'.e($p->name).'" xmlns="http://www.w3.org/2000/svg">'
            .'<ellipse cx="100" cy="184" rx="58" ry="7" fill="#16224a" opacity=".08"/>'.$body.'</svg>';
    }
}
