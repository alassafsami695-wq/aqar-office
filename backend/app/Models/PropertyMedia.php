<?php

namespace App\Models;

use App\Enums\MediaType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyMedia extends Model
{
    use Concerns\OfficeOwned;

    protected $fillable = [
        'property_id', 'type', 'path', 'thumb_path', 'external_url',
        'original_name', 'mime', 'size', 'is_cover', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => MediaType::class,
            'is_cover' => 'boolean',
            'sort_order' => 'integer',
            'size' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(function (PropertyMedia $media) {
            // إذا حُذفت صورة الغلاف نُرقّي أول صورة متبقية لتكون الغلاف
            if ($media->is_cover && $media->type === MediaType::Image && $media->property_id) {
                $next = static::query()
                    ->where('property_id', $media->property_id)
                    ->where('type', MediaType::Image->value)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->first();

                if ($next) {
                    $next->update(['is_cover' => true]);
                }
            }
        });
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function url(): ?string
    {
        return self::toUrl($this->path ?? $this->external_url);
    }

    public function thumbUrl(): ?string
    {
        return self::toUrl($this->thumb_path ?? $this->path ?? $this->external_url);
    }

    public static function toUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return '/storage/'.ltrim($path, '/');
    }
}
