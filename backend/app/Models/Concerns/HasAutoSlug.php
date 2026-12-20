<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * توليد slug فريد تلقائياً من الاسم (يدعم العربية) عند تركه فارغاً.
 */
trait HasAutoSlug
{
    protected static function bootHasAutoSlug(): void
    {
        static::saving(function ($model) {
            if (! empty($model->slug) && ! $model->isDirty('slug')) {
                return;
            }

            $base = ! empty($model->slug)
                ? Str::slug((string) $model->slug, '-', 'ar')
                : Str::slug((string) ($model->name_en ?: $model->name_ar), '-', 'ar');

            $model->slug = static::uniqueSlugForModel($model, $base !== '' ? $base : Str::lower(Str::random(8)));
        });
    }

    protected static function uniqueSlugForModel($model, string $base): string
    {
        $base = trim($base, '-');
        $slug = $base;
        $i = 2;

        while (static::slugExistsForModel($model, $slug)) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    protected static function slugExistsForModel($model, string $slug): bool
    {
        $query = static::query()->where('slug', $slug);

        if ($model->exists) {
            $query->where($model->getKeyName(), '!=', $model->getKey());
        }

        if (property_exists($model, 'slugScope')) {
            foreach ((array) $model->slugScope as $column) {
                $query->where($column, $model->{$column});
            }
        }

        return $query->exists();
    }
}
