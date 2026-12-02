<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * رفع صور المنتجات بالجملة: ملف ZIP أو صور كتير، واسم كل صورة = باركود المنتج أو الـ SKU.
 *   6221025048233.jpg     → الصورة الرئيسية
 *   6221025048233_2.jpg   → صورة إضافية في المعرض
 * الصور الكبيرة بتتصغّر لـ 1200px وبتتحفظ webp علشان الموقع يفضل سريع.
 */
class ProductImages
{
    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public const MAX_FILES = 3000;

    private const MAX_IMAGE_BYTES = 15 * 1024 * 1024;

    private const MAX_SIDE = 1200;

    /** @var array{main:int, gallery:int, skipped:int, unmatched:array<int,string>, invalid:array<int,string>} */
    private array $result = ['main' => 0, 'gallery' => 0, 'skipped' => 0, 'unmatched' => [], 'invalid' => []];

    /** @param UploadedFile[] $files */
    public function import(array $files, bool $replace): array
    {
        @set_time_limit(900);
        $count = 0;
        foreach ($files as $file) {
            if (Str::lower($file->getClientOriginalExtension()) === 'zip') {
                $count += $this->fromZip($file->getRealPath(), $replace, self::MAX_FILES - $count);
            } elseif ($count < self::MAX_FILES) {
                $this->handle($file->getClientOriginalName(), (string) file_get_contents($file->getRealPath()), $replace);
                $count++;
            }
        }

        return $this->result;
    }

    private function fromZip(string $path, bool $replace, int $budget): int
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            $this->result['invalid'][] = basename($path);

            return 0;
        }
        $done = 0;
        for ($i = 0; $i < $zip->numFiles && $done < $budget; $i++) {
            $stat = $zip->statIndex($i);
            $name = $stat['name'];
            // فولدرات وملفات النظام (__MACOSX, .DS_Store)
            if (str_ends_with($name, '/') || str_contains($name, '__MACOSX') || str_starts_with(basename($name), '.')) {
                continue;
            }
            if (! in_array(Str::lower(pathinfo($name, PATHINFO_EXTENSION)), self::EXTENSIONS, true)) {
                continue;
            }
            if ($stat['size'] > self::MAX_IMAGE_BYTES) {
                $this->result['invalid'][] = basename($name);

                continue;
            }
            $this->handle(basename($name), (string) $zip->getFromIndex($i), $replace);
            $done++;
        }
        $zip->close();

        return $done;
    }

    /**
     * اسم الملف → [المنتج، رقم الصورة]. الاسم كله الأول (SKU زي "A-1")، وبعدين "باركود_2".
     */
    public static function resolve(string $file): array
    {
        $stem = trim(pathinfo($file, PATHINFO_FILENAME));
        if ($product = self::findProduct($stem)) {
            return [$product, 1];
        }
        if (preg_match('/^(.+?)[_\-\s](\d{1,2})$/u', $stem, $m) && ($product = self::findProduct($m[1]))) {
            return [$product, max(1, (int) $m[2])];
        }

        return [null, 1];
    }

    public static function findProduct(string $key): ?Product
    {
        $key = trim($key);
        if ($key === '') {
            return null;
        }

        return Product::where('barcode', $key)->orderBy('id')->first()
            ?? Product::where('sku', Str::upper($key))->first();
    }

    private function handle(string $name, string $bytes, bool $replace): void
    {
        [$product, $n] = self::resolve($name);
        if (! $product) {
            $this->result['unmatched'][] = $name;

            return;
        }

        $stored = $this->store($bytes);
        if (! $stored) {
            $this->result['invalid'][] = $name;

            return;
        }

        if ($n === 1) {
            if ($product->image && ! $replace) {
                Storage::disk('public')->delete($stored);
                $this->result['skipped']++;

                return;
            }
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $product->forceFill(['image' => $stored])->saveQuietly();
            $this->result['main']++;

            return;
        }

        $product->images()->create(['path' => $stored, 'sort_order' => $n]);
        $this->result['gallery']++;
    }

    /** بيتأكد إنها صورة فعلاً، ويصغّرها لو كبيرة. بيرجّع المسار على disk public. */
    public function store(string $bytes): ?string
    {
        $info = @getimagesizefromstring($bytes);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return null;
        }
        [$w, $h] = $info;
        $ext = image_type_to_extension($info[2], false);

        if (max($w, $h) > self::MAX_SIDE && function_exists('imagewebp')) {
            $src = @imagecreatefromstring($bytes);
            if ($src) {
                $scale = self::MAX_SIDE / max($w, $h);
                $dst = imagecreatetruecolor((int) round($w * $scale), (int) round($h * $scale));
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);
                ob_start();
                imagewebp($dst, null, 85);
                $bytes = (string) ob_get_clean();
                imagedestroy($src);
                imagedestroy($dst);
                $ext = 'webp';
            }
        }

        $path = 'products/'.Str::random(40).'.'.($ext === 'jpeg' ? 'jpg' : $ext);
        Storage::disk('public')->put($path, $bytes);

        return $path;
    }
}
