<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * رفع/استبدال/حذف صورة واحدة مرتبطة بعمود في الموديل (مثلاً image أو logo).
 */
class ImageField
{
    public static function sync(Request $request, Model $model, string $column, string $dir, ?string $input = null): void
    {
        $input ??= $column;
        $disk = Storage::disk('public');
        $current = $model->getAttribute($column);

        if ($request->hasFile($input)) {
            if ($current) {
                $disk->delete($current);
            }
            $model->update([$column => $request->file($input)->store($dir, 'public')]);

            return;
        }

        if ($request->boolean('remove_'.$input) && $current) {
            $disk->delete($current);
            $model->update([$column => null]);
        }
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }
}
