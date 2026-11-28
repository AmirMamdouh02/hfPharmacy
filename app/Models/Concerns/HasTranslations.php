<?php

namespace App\Models\Concerns;

/**
 * بيرجّع الحقل باللغة الحالية: $model->tr('name') => name_ar أو name_en.
 * وكمان $model->name بيشتغل أوتوماتيك لو الموديل معرّف $translatable.
 */
trait HasTranslations
{
    public function tr(string $field, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        return $this->getAttribute("{$field}_{$locale}") ?? $this->getAttribute("{$field}_ar");
    }

    public function getAttribute($key)
    {
        if (in_array($key, $this->translatable ?? [], true) && ! array_key_exists($key, $this->attributes)) {
            return $this->tr($key);
        }

        return parent::getAttribute($key);
    }
}
