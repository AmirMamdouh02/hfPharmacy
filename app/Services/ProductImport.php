<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Support\Slug;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * رفع المنتجات بالجملة من Excel/CSV:
 * 1) parse(): بيقرا الملف (أول صف = العناوين بالعربي أو الإنجليزي)
 * 2) analyze(): بيراجع كل صف ويقول هيتضاف ولا هيتحدّث (بالـ SKU) ولا فيه أخطاء — من غير ما يحفظ حاجة
 * 3) import(): بيحفظ الصفوف السليمة بس
 * الخلية الفاضية في التحديث معناها "سيب القيمة القديمة".
 */
class ProductImport
{
    public const MAX_ROWS = 3000;

    /** المفتاح => [مطلوب للمنتج الجديد؟, مثال] */
    public const COLUMNS = [
        'sku' => [false, 'HF-00101'],
        'name_ar' => [true, 'بنادول إكسترا'],
        'name_en' => [true, 'Panadol Extra'],
        'category' => [true, 'مسكنات'],
        'brand' => [false, 'GSK'],
        'price' => [true, 45],
        'sale_price' => [false, 40],
        'barcode' => [false, '6221000000017'],
        'active_ingredient' => [false, 'Paracetamol + Caffeine'],
        'dosage_form' => [false, 'Tablets'],
        'strength' => [false, '500/65mg'],
        'pack_size' => [false, '24 Tab'],
        'requires_prescription' => [false, 'لا'],
        'is_active' => [false, 'نعم'],
        'is_featured' => [false, 'لا'],
        'description_ar' => [false, 'مسكن للصداع وآلام الجسم.'],
        'description_en' => [false, 'Pain relief for headache and body aches.'],
    ];

    private const BOOLEANS = ['requires_prescription', 'is_active', 'is_featured'];

    private const TEXT_LIMITS = [
        'sku' => 50, 'name_ar' => 255, 'name_en' => 255, 'barcode' => 50, 'active_ingredient' => 255,
        'dosage_form' => 100, 'strength' => 100, 'pack_size' => 100, 'description_ar' => 5000, 'description_en' => 5000,
    ];

    /** @var Collection<int, Branch> */
    private Collection $branches;

    public function __construct()
    {
        $this->branches = Branch::orderBy('id')->get();
    }

    // ===================== العناوين =====================

    /** عنوان العمود في الملف (بلغة الأدمن) */
    public function label(string $key): string
    {
        if (Str::startsWith($key, 'stock:')) {
            $branch = $this->branches->firstWhere('slug', Str::after($key, 'stock:'));

            return __('import.stock_col', ['branch' => $branch?->name ?? Str::after($key, 'stock:')]);
        }
        $label = __('import.cols.'.$key);

        return self::COLUMNS[$key][0] ?? false ? $label.' *' : $label;
    }

    /** كل الأعمدة بالترتيب (الأساسية + مخزون كل فرع) */
    public function keys(): array
    {
        return [...array_keys(self::COLUMNS), ...$this->branches->map(fn ($b) => 'stock:'.$b->slug)->all()];
    }

    /** أي عنوان (عربي/إنجليزي/المفتاح نفسه) → المفتاح */
    private function headerMap(): array
    {
        $map = [];
        foreach ($this->keys() as $key) {
            $names = [$key];
            if (Str::startsWith($key, 'stock:')) {
                $branch = $this->branches->firstWhere('slug', Str::after($key, 'stock:'));
                foreach (['ar', 'en'] as $loc) {
                    $names[] = __('import.stock_col', ['branch' => $branch->{'name_'.$loc}], $loc);
                }
                $names[] = 'stock_'.Str::after($key, 'stock:');
            } else {
                foreach (['ar', 'en'] as $loc) {
                    $names[] = __('import.cols.'.$key, [], $loc);
                }
            }
            foreach ($names as $n) {
                $map[self::norm($n)] = $key;
            }
        }

        return $map;
    }

    private static function norm(mixed $v): string
    {
        $v = Str::lower(trim(str_replace(['*', "\u{200f}", "\u{200e}", "\u{feff}"], '', (string) $v)));

        return preg_replace('/[\s_\-:]+/u', ' ', $v);
    }

    // ===================== القراءة =====================

    /**
     * @return array{rows: array<int, array<string, mixed>>, unknown: array<int, string>, missing: array<int, string>, too_many: bool}
     */
    public function parse(string $path, string $extension): array
    {
        $reader = in_array(Str::lower($extension), ['csv', 'txt'], true) ? new CsvReader : new XlsxReader;
        $reader->open($path);

        $map = $this->headerMap();
        $columns = null;
        $unknown = [];
        $rows = [];
        $tooMany = false;

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $line = 0;
                foreach ($sheet->getRowIterator() as $row) {
                    $line++;
                    $values = $row->toArray();
                    if (collect($values)->every(fn ($v) => $v === null || trim((string) ($v instanceof DateTimeInterface ? 'x' : $v)) === '')) {
                        continue;
                    }

                    if ($columns === null) { // أول صف فيه بيانات = العناوين
                        $columns = [];
                        foreach ($values as $i => $title) {
                            $key = $map[self::norm($title)] ?? null;
                            if ($key) {
                                $columns[$i] = $key;
                            } elseif (trim((string) $title) !== '') {
                                $unknown[] = trim((string) $title);
                            }
                        }

                        continue;
                    }

                    if (count($rows) >= self::MAX_ROWS) {
                        $tooMany = true;
                        break 2;
                    }

                    $data = [];
                    foreach ($columns as $i => $key) {
                        $data[$key] = $values[$i] ?? null;
                    }
                    $rows[$line] = $data;
                }
                break; // أول شيت بس
            }
        } finally {
            $reader->close();
        }

        $found = array_values($columns ?? []);
        $missing = collect(['name_ar', 'name_en', 'category', 'price'])
            ->reject(fn ($k) => in_array($k, $found, true))
            ->values()->all();
        // ملف تحديث بس (SKU + أعمدة قليلة) مسموح
        if (in_array('sku', $found, true)) {
            $missing = [];
        }

        return ['rows' => $rows, 'unknown' => $unknown, 'missing' => $missing, 'too_many' => $tooMany];
    }

    // ===================== المراجعة =====================

    /**
     * @return array{rows: array<int, array>, summary: array{create: int, update: int, error: int, new_brands: array<int, string>}}
     */
    public function analyze(array $rows): array
    {
        $categories = Category::with('parent')->get();
        $catMap = [];
        foreach ($categories as $c) {
            foreach ([$c->name_ar, $c->name_en, $c->slug] as $n) {
                $catMap[self::norm($n)] ??= $c->id;
            }
            // "الأدوية > مسكنات"
            if ($c->parent) {
                $catMap[self::norm($c->parent->name_ar.' > '.$c->name_ar)] = $c->id;
                $catMap[self::norm($c->parent->name_en.' > '.$c->name_en)] = $c->id;
            }
        }
        $brandMap = [];
        foreach (Brand::all() as $b) {
            foreach ([$b->name_ar, $b->name_en, $b->slug] as $n) {
                $brandMap[self::norm($n)] ??= $b->id;
            }
        }

        $skus = collect($rows)->pluck('sku')->map(fn ($s) => self::skuOf($s))->filter()->all();
        $existing = Product::withTrashed()->with('branches')->whereIn('sku', $skus)->get()->keyBy('sku');

        $seen = [];
        $out = [];
        $newBrands = [];

        foreach ($rows as $line => $raw) {
            $errors = [];
            $sku = self::skuOf($raw['sku'] ?? null);
            $product = $sku ? ($existing[$sku] ?? null) : null;

            if ($sku && isset($seen[$sku])) {
                $errors[] = __('import.err_dup_sku', ['sku' => $sku, 'line' => $seen[$sku]]);
            }
            if ($sku) {
                $seen[$sku] ??= $line;
            }
            if ($product?->trashed()) {
                $errors[] = __('import.err_deleted_sku', ['sku' => $sku]);
            }

            $action = $product ? 'update' : 'create';
            $attrs = [];

            // نصوص
            foreach (self::TEXT_LIMITS as $key => $max) {
                if ($key === 'sku' || ! array_key_exists($key, $raw)) {
                    continue;
                }
                $value = self::text($raw[$key]);
                if ($value === null) {
                    continue;
                }
                if (mb_strlen($value) > $max) {
                    $errors[] = __('import.err_too_long', ['col' => $this->label($key), 'max' => $max]);
                }
                $attrs[$key] = $value;
            }

            // القسم
            if (filled(self::text($raw['category'] ?? null))) {
                $catId = $catMap[self::norm($raw['category'])] ?? null;
                $catId
                    ? $attrs['category_id'] = $catId
                    : $errors[] = __('import.err_category', ['name' => self::text($raw['category'])]);
            }

            // الماركة (لو مش موجودة بتتعمل)
            $brandNew = null;
            if (filled($brand = self::text($raw['brand'] ?? null))) {
                if ($id = $brandMap[self::norm($brand)] ?? null) {
                    $attrs['brand_id'] = $id;
                } else {
                    $brandNew = $brand;
                    $newBrands[self::norm($brand)] = $brand;
                }
            }

            // الأسعار
            foreach (['price', 'sale_price'] as $key) {
                if (! array_key_exists($key, $raw) || self::text($raw[$key]) === null) {
                    continue;
                }
                $n = self::number($raw[$key]);
                if ($n === null || $n < 0 || $n > 9999999) {
                    $errors[] = __('import.err_number', ['col' => $this->label($key), 'value' => self::text($raw[$key])]);
                } else {
                    $attrs[$key] = round($n, 2);
                }
            }
            $price = $attrs['price'] ?? $product?->price;
            if (isset($attrs['sale_price'], $price) && $attrs['sale_price'] >= (float) $price) {
                $errors[] = __('import.err_sale_price');
            }

            // نعم/لا
            foreach (self::BOOLEANS as $key) {
                if (! array_key_exists($key, $raw) || self::text($raw[$key]) === null) {
                    continue;
                }
                $b = self::bool($raw[$key]);
                $b === null
                    ? $errors[] = __('import.err_bool', ['col' => $this->label($key), 'value' => self::text($raw[$key])])
                    : $attrs[$key] = $b;
            }

            // المخزون
            $stock = [];
            foreach ($this->branches as $branch) {
                $key = 'stock:'.$branch->slug;
                if (! array_key_exists($key, $raw) || self::text($raw[$key]) === null) {
                    continue;
                }
                $q = self::number($raw[$key]);
                if ($q === null || $q < 0 || $q > 1000000 || floor($q) != $q) {
                    $errors[] = __('import.err_stock', ['branch' => $branch->name, 'value' => self::text($raw[$key])]);
                } else {
                    $stock[$branch->id] = (int) $q;
                }
            }

            // المطلوب للمنتج الجديد
            if ($action === 'create') {
                foreach (['name_ar', 'name_en', 'price'] as $key) {
                    if (! isset($attrs[$key]) && ! collect($errors)->contains(fn ($e) => str_contains($e, $this->label($key)))) {
                        $errors[] = __('import.err_required', ['col' => $this->label($key)]);
                    }
                }
                if (! isset($attrs['category_id']) && blank(self::text($raw['category'] ?? null))) {
                    $errors[] = __('import.err_required', ['col' => $this->label('category')]);
                }
            } elseif (! $errors) {
                // نسيب بس اللي اتغيّر فعلًا
                $attrs = array_filter($attrs, fn ($v, $k) => ! self::same($product->{$k}, $v), ARRAY_FILTER_USE_BOTH);
                $stock = array_filter($stock, fn ($q, $branchId) => (int) ($product->branches->firstWhere('id', $branchId)?->pivot->quantity ?? -1) !== $q, ARRAY_FILTER_USE_BOTH);
                if (! $attrs && ! $stock && ! $brandNew) {
                    $action = 'skip';
                }
            }

            $out[$line] = [
                'line' => $line,
                'action' => $errors ? 'error' : $action,
                'sku' => $sku,
                'product_id' => $product?->id,
                'name' => $attrs['name_ar'] ?? $attrs['name_en'] ?? $product?->name ?? '—',
                'errors' => $errors,
                'attrs' => $attrs,
                'brand_new' => $brandNew,
                'stock' => $stock,
            ];
        }

        $count = fn ($a) => collect($out)->where('action', $a)->count();
        // ماركات جديدة من صفوف سليمة بس
        $validNew = collect($out)->where('action', '!=', 'error')->pluck('brand_new')->filter()->map(fn ($b) => self::norm($b))->unique();

        return [
            'rows' => $out,
            'summary' => [
                'create' => $count('create'),
                'update' => $count('update'),
                'skip' => $count('skip'),
                'error' => $count('error'),
                'new_brands' => array_values(array_intersect_key($newBrands, array_flip($validNew->all()))),
            ],
        ];
    }

    // ===================== الحفظ =====================

    /** بيحفظ الصفوف السليمة. @return array{created: int, updated: int} */
    public function import(array $analysis): array
    {
        $created = $updated = 0;
        $threshold = (int) Setting::get('low_stock_threshold', 10);
        $brandIds = [];

        DB::transaction(function () use ($analysis, $threshold, &$created, &$updated, &$brandIds) {
            foreach ($analysis['rows'] as $row) {
                if (! in_array($row['action'], ['create', 'update'], true)) {
                    continue;
                }
                $attrs = $row['attrs'];

                if ($row['brand_new']) {
                    $key = self::norm($row['brand_new']);
                    $brandIds[$key] ??= Brand::firstOrCreate(
                        ['slug' => Str::slug($row['brand_new']) ?: Slug::unique(Brand::class, $row['brand_new'], fallback: 'brand')],
                        ['name_ar' => $row['brand_new'], 'name_en' => $row['brand_new'], 'is_active' => true],
                    )->id;
                    $attrs['brand_id'] = $brandIds[$key];
                }

                if ($row['action'] === 'create') {
                    $attrs += ['requires_prescription' => false, 'is_active' => true, 'is_featured' => false];
                    $attrs['sku'] = $row['sku'] ?: $this->nextSku();
                    $attrs['slug'] = Slug::unique(Product::class, $attrs['name_en'], fallback: 'product');
                    $product = Product::create($attrs);

                    $sync = [];
                    foreach ($this->branches as $b) {
                        $sync[$b->id] = ['quantity' => $row['stock'][$b->id] ?? 0, 'low_stock_threshold' => $threshold];
                    }
                    $product->branches()->sync($sync);
                    $created++;
                } else {
                    $product = Product::find($row['product_id']);
                    if (! $product) {
                        continue;
                    }
                    if (isset($attrs['name_en']) && $attrs['name_en'] !== $product->name_en) {
                        $attrs['slug'] = Slug::unique(Product::class, $attrs['name_en'], $product->id, 'product');
                    }
                    $product->update($attrs);
                    foreach ($row['stock'] as $branchId => $qty) {
                        $product->branches()->syncWithoutDetaching([$branchId => ['quantity' => $qty]]);
                        DB::table('branch_product')->where(['branch_id' => $branchId, 'product_id' => $product->id])
                            ->whereNull('low_stock_threshold')->update(['low_stock_threshold' => $threshold]);
                    }
                    $updated++;
                }
            }
        });

        return ['created' => $created, 'updated' => $updated];
    }

    private function nextSku(): string
    {
        $last = Product::withTrashed()->where('sku', 'like', 'HF-%')->orderByDesc('sku')->value('sku');
        $n = $last ? (int) Str::after($last, 'HF-') + 1 : 1;

        return 'HF-'.str_pad((string) $n, 5, '0', STR_PAD_LEFT);
    }

    // ===================== التصدير والقالب =====================

    /** ملف Excel: القالب (بأمثلة) أو كل المنتجات الحالية (للتعديل وإعادة الرفع) */
    public function writeXlsx(string $path, bool $withProducts): void
    {
        $writer = new XlsxWriter;
        $writer->openToFile($path);
        $rtl = app()->getLocale() === 'ar';
        $keys = $this->keys();

        $sheet = $writer->getCurrentSheet();
        $sheet->setName(__('import.sheet_products'));
        $sheet->setSheetView(new SheetView(rightToLeft: $rtl, freezeRow: 2));
        foreach ($keys as $i => $key) {
            $sheet->setColumnWidth(match (true) {
                in_array($key, ['name_ar', 'name_en', 'description_ar', 'description_en', 'active_ingredient'], true) => 30,
                Str::startsWith($key, 'stock:') => 16,
                default => 15,
            }, $i + 1);
        }

        $head = (new Style)->withFontBold(true)->withFontColor('FFFFFF')->withBackgroundColor('2B3990')->withShouldWrapText(true);
        $writer->addRow(Row::fromValuesWithStyle(array_map(fn ($k) => $this->label($k), $keys), $head, 30));

        if ($withProducts) {
            Product::with(['category', 'brand', 'branches'])->orderBy('id')->chunk(300, function ($products) use ($writer, $keys) {
                foreach ($products as $p) {
                    $writer->addRow(Row::fromValues(array_map(fn ($k) => $this->valueFor($p, $k), $keys)));
                }
            });
        } else {
            $example = (new Style)->withFontColor('6B7A99')->withFontItalic(true);
            $exampleCat = Category::whereNotNull('parent_id')->orderBy('sort_order')->first() ?? Category::first();
            $writer->addRow(Row::fromValuesWithStyle(array_map(fn ($k) => match (true) {
                Str::startsWith($k, 'stock:') => 20,
                $k === 'sku' => '',
                $k === 'category' => $exampleCat?->name_ar ?? '',
                default => self::COLUMNS[$k][1] ?? '',
            }, $keys), $example));
        }

        // شيت الأقسام: الأسماء اللي ينفع تتكتب في عمود القسم
        $cats = $writer->addNewSheetAndMakeItCurrent();
        $cats->setName(__('import.sheet_categories'));
        $cats->setSheetView(new SheetView(rightToLeft: $rtl));
        $cats->setColumnWidth(32, 1, 2, 3);
        $writer->addRow(Row::fromValuesWithStyle([__('import.cat_ar'), __('import.cat_en'), __('import.cat_parent')], $head, 24));
        foreach (Category::with('parent')->orderBy('parent_id')->orderBy('sort_order')->get() as $c) {
            $writer->addRow(Row::fromValues([$c->name_ar, $c->name_en, $c->parent?->name_ar ?? '']));
        }

        // شيت التعليمات
        $help = $writer->addNewSheetAndMakeItCurrent();
        $help->setName(__('import.sheet_help'));
        $help->setSheetView(new SheetView(rightToLeft: $rtl));
        $help->setColumnWidth(110, 1);
        foreach (__('import.help_lines') as $i => $line) {
            $writer->addRow($i === 0 ? Row::fromValuesWithStyle([$line], (new Style)->withFontBold(true)->withFontSize(14)) : Row::fromValues([$line]));
        }

        $writer->setCurrentSheet($writer->getSheets()[0]);
        $writer->close();
    }

    private function valueFor(Product $p, string $key): mixed
    {
        if (Str::startsWith($key, 'stock:')) {
            $branch = $this->branches->firstWhere('slug', Str::after($key, 'stock:'));

            return (int) ($p->branches->firstWhere('id', $branch?->id)?->pivot->quantity ?? 0);
        }

        return match ($key) {
            'category' => $p->category?->name_ar,
            'brand' => $p->brand?->name_en ?: $p->brand?->name_ar,
            'price', 'sale_price' => $p->{$key} !== null ? (float) $p->{$key} : null,
            'requires_prescription', 'is_active', 'is_featured' => __($p->{$key} ? 'import.yes' : 'import.no'),
            default => $p->{$key},
        };
    }

    // ===================== أدوات =====================

    private static function same(mixed $current, mixed $new): bool
    {
        if (is_bool($new)) {
            return (bool) $current === $new;
        }
        if (is_float($new) || is_int($new)) {
            return $current !== null && abs((float) $current - (float) $new) < 0.005;
        }

        return (string) $current === (string) $new;
    }

    private static function text(mixed $v): ?string
    {
        if ($v === null) {
            return null;
        }
        if ($v instanceof DateTimeInterface) {
            return $v->format('Y-m-d');
        }
        if (is_float($v) && floor($v) == $v && abs($v) < 1e15) {
            $v = (string) (int) $v; // 6221000000017.0 → "6221000000017"
        }
        $v = trim((string) $v);

        return $v === '' ? null : $v;
    }

    private static function skuOf(mixed $v): ?string
    {
        $t = self::text($v);

        return $t === null ? null : Str::upper($t);
    }

    private static function number(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        // أرقام عربي ٠-٩ و "1,250.50" و "45 ج"
        $t = strtr((string) self::text($v), ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.', '٬' => '']);
        $t = preg_replace('/[^\d.\-]/', '', str_replace(',', '', $t));

        return is_numeric($t) ? (float) $t : null;
    }

    private static function bool(mixed $v): ?bool
    {
        if (is_bool($v)) {
            return $v;
        }
        $t = self::norm(self::text($v));

        return match (true) {
            in_array($t, ['1', 'yes', 'y', 'true', 'نعم', 'اه', 'أه', 'آه', 'ايوه', 'أيوه', 'صح', '✓', 'x'], true) => true,
            in_array($t, ['0', 'no', 'n', 'false', 'لا', 'لأ', 'خطأ', '✗'], true) => false,
            default => null,
        };
    }
}
