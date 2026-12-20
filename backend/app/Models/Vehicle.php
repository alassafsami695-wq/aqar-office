<?php

namespace App\Models;

use App\Enums\BodyType;
use App\Enums\Currency;
use App\Enums\FuelType;
use App\Enums\MediaType;
use App\Enums\TransmissionType;
use App\Enums\VehicleCondition;
use App\Enums\VehicleStatus;
use App\Support\PriceFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Vehicle extends Model
{
    protected $fillable = [
        'code', 'slug', 'title', 'description',
        'vehicle_brand_id', 'vehicle_model_id', 'year',
        'condition', 'status',
        'price', 'currency', 'negotiable',
        'mileage', 'transmission', 'fuel_type', 'body_type', 'engine_capacity', 'color',
        'governorate_id', 'area_id', 'address', 'latitude', 'longitude',
        'is_featured', 'is_published', 'is_archived', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'condition' => VehicleCondition::class,
            'status' => VehicleStatus::class,
            'currency' => Currency::class,
            'transmission' => TransmissionType::class,
            'fuel_type' => FuelType::class,
            'body_type' => BodyType::class,
            'price' => 'decimal:2',
            'year' => 'integer',
            'mileage' => 'integer',
            'engine_capacity' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'negotiable' => 'boolean',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'is_archived' => 'boolean',
            'views_count' => 'integer',
            'whatsapp_clicks' => 'integer',
            'call_clicks' => 'integer',
            'shares_count' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Vehicle $vehicle) {
            if (empty($vehicle->slug)) {
                $vehicle->slug = 'tmp-'.Str::random(16);
            }
            if (empty($vehicle->code)) {
                $vehicle->code = 'TMP-'.Str::upper(Str::random(8));
            }
            if (empty($vehicle->published_at) && $vehicle->is_published) {
                $vehicle->published_at = now();
            }
        });

        static::created(function (Vehicle $vehicle) {
            // كود مرجعي فريد لكل سيارة تلقائياً: CAR-1001, CAR-1002 ...
            $vehicle->code = 'CAR-'.(1000 + $vehicle->id);
            $vehicle->slug = self::buildSlug($vehicle->title, $vehicle->code, $vehicle->id);
            $vehicle->saveQuietly();
        });

        static::updating(function (Vehicle $vehicle) {
            if ($vehicle->isDirty('title') || empty($vehicle->slug)) {
                $vehicle->slug = self::buildSlug($vehicle->title, $vehicle->code, $vehicle->id);
            }
            if ($vehicle->isDirty('is_published') && $vehicle->is_published && empty($vehicle->published_at)) {
                $vehicle->published_at = now();
            }
        });

        static::deleting(function (Vehicle $vehicle) {
            // حذف ملفات الصور المرتبطة من التخزين عند حذف السيارة
            $paths = $vehicle->media()->get()
                ->flatMap(fn (VehicleMedia $m) => [$m->path, $m->thumb_path])
                ->filter()
                ->unique()
                ->all();

            if ($paths !== []) {
                Storage::disk('public')->delete($paths);
            }
        });
    }

    protected static function buildSlug(?string $title, ?string $code, int $id): string
    {
        $base = Str::slug((string) $title, '-', 'ar');
        $base = trim(preg_replace('/-+/', '-', (string) $base), '-');
        $base = mb_substr($base, 0, 140);
        $suffix = $code ? strtolower($code) : (string) $id;

        return $base !== '' ? "{$base}-{$suffix}" : "car-{$suffix}";
    }

    // ---------------------------------------------------------------
    // Relations
    // ---------------------------------------------------------------

    public function brand(): BelongsTo
    {
        return $this->belongsTo(VehicleBrand::class, 'vehicle_brand_id');
    }

    public function vehicleModel(): BelongsTo
    {
        return $this->belongsTo(VehicleModel::class, 'vehicle_model_id');
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(VehicleMedia::class)->orderBy('sort_order')->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->media()->where('type', MediaType::Image);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function events(): MorphMany
    {
        return $this->morphMany(AnalyticsEvent::class, 'eventable');
    }

    // ---------------------------------------------------------------
    // Scopes
    // ---------------------------------------------------------------

    /** منشورة ومتاحة للعرض في القوائم (غير مؤرشفة). */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_published', true)->where('is_archived', false);
    }

    /** السيارات المعروضة في القوائم العامة: متاحة أو محجوزة. */
    public function scopeListed(Builder $query): Builder
    {
        return $query->visible()->whereIn('status', [VehicleStatus::Available, VehicleStatus::Reserved]);
    }

    /** أرشيف السيارات المباعة: مباعة + مؤرشفة + منشورة. */
    public function scopeArchivedSold(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where('status', VehicleStatus::Sold)
            ->where('is_archived', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    public function isPriceHidden(): bool
    {
        return $this->price === null;
    }

    public function priceFormatted(): ?string
    {
        return PriceFormatter::format($this->price, $this->currency);
    }

    /** الصورة الرئيسية (is_cover) أو أول صورة. */
    public function coverImage(): ?VehicleMedia
    {
        /** @var Collection<int, VehicleMedia> $images */
        $images = $this->relationLoaded('media')
            ? $this->media->where('type', MediaType::Image)->values()
            : $this->images()->get();

        if ($images->isEmpty()) {
            return null;
        }

        return $images->firstWhere('is_cover', true) ?? $images->first();
    }
}
