<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\ProjectStatus;
use App\Support\PriceFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class Project extends Model
{
    use Concerns\OfficeOwned;

    protected $fillable = [
        'slug', 'title', 'developer', 'description',
        'governorate_id', 'area_id', 'address', 'latitude', 'longitude',
        'status', 'completion_percentage', 'delivery_date',
        'price_from', 'currency', 'down_payment_percent', 'installment_months', 'installment_notes', 'features',
        'cover_image', 'is_featured', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'currency' => Currency::class,
            'completion_percentage' => 'integer',
            'down_payment_percent' => 'integer',
            'installment_months' => 'integer',
            'delivery_date' => 'date',
            'price_from' => 'decimal:2',
            'latitude' => 'float',
            'longitude' => 'float',
            'features' => 'array',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'views_count' => 'integer',
            'whatsapp_clicks' => 'integer',
            'call_clicks' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Project $project) {
            if (empty($project->slug)) {
                $project->slug = 'tmp-'.Str::random(16);
            }
        });

        static::created(function (Project $project) {
            if (str_starts_with($project->slug, 'tmp-')) {
                $project->slug = self::buildSlug($project->title, $project->id);
                $project->saveQuietly();
            }
        });

        static::updating(function (Project $project) {
            if ($project->isDirty('title') || str_starts_with((string) $project->slug, 'tmp-')) {
                $project->slug = self::buildSlug($project->title, $project->id);
            }
        });
    }

    protected static function buildSlug(?string $title, int $id): string
    {
        $base = Str::slug((string) $title, '-', 'ar');
        $base = trim(preg_replace('/-+/', '-', (string) $base), '-');
        $base = $base !== '' ? mb_substr($base, 0, 150) : 'project';

        $slug = $base;
        $i = 1;
        while (static::where('slug', $slug)->where('id', '!=', $id)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProjectImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function installments(): HasMany
    {
        return $this->hasMany(ProjectInstallment::class)->orderBy('sort_order')->orderBy('id');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function events(): MorphMany
    {
        return $this->morphMany(AnalyticsEvent::class, 'eventable');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function coverUrl(): ?string
    {
        $path = $this->cover_image ?: $this->images->first()?->path;

        return PropertyMedia::toUrl($path);
    }

    public function priceFromFormatted(): ?string
    {
        return PriceFormatter::format($this->price_from, $this->currency);
    }
}
