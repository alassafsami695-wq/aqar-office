<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\ElevatorType;
use App\Enums\Finishing;
use App\Enums\ListingType;
use App\Enums\Orientation;
use App\Enums\OwnershipType;
use App\Enums\PaymentMethod;
use App\Enums\PricePeriod;
use App\Enums\PropertyStatus;
use App\Support\PriceFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class Property extends Model
{
    use Concerns\OfficeOwned;

    protected $fillable = [
        'code', 'slug', 'title', 'description',
        'listing_type', 'status', 'is_rented',
        'property_type_id', 'governorate_id', 'area_id',
        'address', 'latitude', 'longitude',
        'price', 'currency', 'price_period', 'payment_method',
        'area_sqm', 'floor', 'floors_count', 'bedrooms', 'bathrooms',
        'ownership_type', 'finishing', 'furnished', 'orientation', 'elevator',
        'has_solar', 'solar_amps', 'has_water_well', 'has_mains_water',
        'suitable_for_diaspora', 'is_featured', 'is_published', 'is_archived',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_rented' => 'boolean',
            'listing_type' => ListingType::class,
            'status' => PropertyStatus::class,
            'ownership_type' => OwnershipType::class,
            'finishing' => Finishing::class,
            'orientation' => Orientation::class,
            'elevator' => ElevatorType::class,
            'currency' => Currency::class,
            'price_period' => PricePeriod::class,
            'payment_method' => PaymentMethod::class,
            'price' => 'decimal:2',
            'area_sqm' => 'decimal:2',
            'latitude' => 'float',
            'longitude' => 'float',
            'floor' => 'integer',
            'floors_count' => 'integer',
            'bedrooms' => 'integer',
            'bathrooms' => 'integer',
            'solar_amps' => 'integer',
            'furnished' => 'boolean',
            'has_solar' => 'boolean',
            'has_water_well' => 'boolean',
            'has_mains_water' => 'boolean',
            'suitable_for_diaspora' => 'boolean',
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
        static::saving(function (Property $property) {
            if ($property->is_rented || $property->getOriginal('is_rented')) {
                $property->is_published = false;
            }
            if ($property->listing_type !== ListingType::Rent) {
                $property->is_rented = false;
            } elseif ($property->status === PropertyStatus::Sold && $property->isDirty(['status', 'listing_type'])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['status' => 'Rentals cannot be sold.']);
            }
            if (! $property->isDirty(['listing_type', 'price', 'price_period', 'is_published'])) {
                return;
            }
            $rent = $property->listing_type === ListingType::Rent;
            if (! $rent) {
                $property->price_period = null;
            }
            $presence = $rent && ($property->is_published ?? true) ? 'required' : 'nullable';
            validator($property->getAttributes(), [
                'price' => [$presence, 'numeric', 'gt:0', 'regex:/^[0-9]{1,16}(\.[0-9]{1,2})?$/D'],
                'price_period' => [$presence, 'in:monthly,yearly'],
            ])->validate();
        });

        static::creating(function (Property $property) {
            if (empty($property->slug)) {
                $property->slug = 'tmp-'.Str::random(16);
            }
            // كود مؤقت فريد يُستبدل بالكود النهائي (AQ-1001...) بعد الحصول على المعرّف
            if (empty($property->code)) {
                $property->code = 'TMP-'.Str::upper(Str::random(8));
            }
            if (empty($property->published_at) && $property->is_published) {
                $property->published_at = now();
            }
        });

        static::created(function (Property $property) {
            // كود مرجعي فريد لكل عقار تلقائياً: AQ-1001, AQ-1002 ...
            $property->code = 'AQ-'.(1000 + $property->id);
            $property->slug = self::buildSlug($property->title, $property->code, $property->id);
            $property->saveQuietly();
        });

        static::updating(function (Property $property) {
            if ($property->isDirty('title') || empty($property->slug)) {
                $property->slug = self::buildSlug($property->title, $property->code, $property->id);
            }
            if ($property->isDirty('is_published') && $property->is_published && empty($property->published_at)) {
                $property->published_at = now();
            }
        });

        static::deleting(function (Property $property) {
            // حذف ملفات الوسائط المرتبطة من التخزين عند حذف العقار
            $paths = $property->media()->get()
                ->flatMap(fn (PropertyMedia $m) => [$m->path, $m->thumb_path])
                ->filter()
                ->unique()
                ->all();

            if ($paths !== []) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($paths);
            }
        });
    }

    protected static function buildSlug(?string $title, ?string $code, int $id): string
    {
        $base = Str::slug((string) $title, '-', 'ar');
        $base = trim(preg_replace('/-+/', '-', (string) $base), '-');
        $base = mb_substr($base, 0, 140);
        $suffix = $code ? strtolower($code) : (string) $id;

        return $base !== '' ? "{$base}-{$suffix}" : "property-{$suffix}";
    }

    // ---------------------------------------------------------------
    // Relations
    // ---------------------------------------------------------------

    public function propertyType(): BelongsTo
    {
        return $this->belongsTo(PropertyType::class);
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
        return $this->hasMany(PropertyMedia::class)->orderBy('sort_order')->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->media()->where('type', 'image');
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

    /** منشور ومتاح للعرض في القوائم (غير مؤرشف). */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_published', true)->where('is_archived', false);
    }

    /** العقارات المعروضة في القوائم العامة: متاح أو محجوز. */
    public function scopeListed(Builder $query): Builder
    {
        return $query->visible()->whereIn('status', [PropertyStatus::Available, PropertyStatus::Reserved]);
    }

    /** أرشيف المبيعات: مباع + مؤرشف + منشور. */
    public function scopeArchivedSold(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where('status', PropertyStatus::Sold)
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
        return PriceFormatter::format($this->price, $this->currency, $this->listing_type === ListingType::Rent ? $this->price_period : null);
    }

    /** الصورة الرئيسية (is_cover) أو أول صورة. */
    public function coverImage(): ?PropertyMedia
    {
        /** @var Collection<int, PropertyMedia> $images */
        $images = $this->relationLoaded('media')
            ? $this->media->where('type', \App\Enums\MediaType::Image)->values()
            : $this->images()->get();

        if ($images->isEmpty()) {
            return null;
        }

        return $images->firstWhere('is_cover', true) ?? $images->first();
    }
}
