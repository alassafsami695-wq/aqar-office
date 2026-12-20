<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Currency;
use App\Enums\ElevatorType;
use App\Enums\Finishing;
use App\Enums\ListingType;
use App\Enums\Orientation;
use App\Enums\OwnershipType;
use App\Enums\PaymentMethod;
use App\Enums\PropertyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TrackEventRequest;
use App\Http\Resources\Api\V1\PropertyCardResource;
use App\Http\Resources\Api\V1\PropertyDetailResource;
use App\Models\Property;
use App\Services\EventTracker;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PropertyController extends Controller
{
    /**
     * قائمة العقارات مع الفلاتر الدقيقة.
     * GET /api/v1/properties
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Property::query()->with(['propertyType', 'governorate', 'area', 'media']);

        if ($request->boolean('sold_archive')) {
            // أرشيف المبيعات (إنجازات المكتب)
            $query->archivedSold();
        } else {
            $query->where('is_published', true)->where('is_archived', false);

            // عند طلب مفضلة المستخدم (ids) نسمح بأي حالة (متاح/محجوز/مباع)
            if (! $request->filled('ids')) {
                $query->whereIn('status', [PropertyStatus::Available, PropertyStatus::Reserved]);
            }
        }

        $this->applyFilters($query, $request);

        match ((string) $request->query('sort', 'newest')) {
            'price_asc' => $query->orderByRaw('price IS NULL')->orderBy('price'),
            'price_desc' => $query->orderByRaw('price IS NULL')->orderByDesc('price'),
            'area_desc' => $query->orderByRaw('area_sqm IS NULL')->orderByDesc('area_sqm'),
            'area_asc' => $query->orderByRaw('area_sqm IS NULL')->orderBy('area_sqm'),
            'oldest' => $query->orderBy('id'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        $perPage = (int) $request->query('per_page', 12);
        $perPage = max(1, min($perPage, 48));

        return PropertyCardResource::collection($query->paginate($perPage)->withQueryString());
    }

    /**
     * تفاصيل عقار بالكود المرجعي + عقارات مشابهة.
     * GET /api/v1/properties/{code}
     */
    public function show(string $code): JsonResponse
    {
        $property = Property::query()
            ->with(['propertyType', 'governorate', 'area', 'media'])
            ->where('code', $code)
            ->where('is_published', true)
            ->firstOrFail();

        $similar = Property::query()
            ->with(['propertyType', 'governorate', 'area', 'media'])
            ->listed()
            ->where('id', '!=', $property->id)
            ->where('governorate_id', $property->governorate_id)
            ->where('listing_type', $property->listing_type?->value)
            ->orderByRaw('property_type_id = ? DESC', [$property->property_type_id])
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();

        return response()->json([
            'data' => array_merge(
                (new PropertyDetailResource($property))->resolve(),
                ['similar' => PropertyCardResource::collection($similar)->resolve()],
            ),
        ]);
    }

    /**
     * تتبع حدث على العقار: view | whatsapp_click | call_click | share
     * POST /api/v1/properties/{code}/events
     */
    public function event(TrackEventRequest $request, string $code, EventTracker $tracker): JsonResponse
    {
        $property = Property::query()->where('code', $code)->where('is_published', true)->firstOrFail();

        return response()->json(['data' => $tracker->track($property, $request)]);
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        if ($request->filled('ids')) {
            $ids = collect(is_array($request->query('ids')) ? $request->query('ids') : explode(',', (string) $request->query('ids')))
                ->map(fn ($v) => (int) $v)
                ->filter()
                ->unique()
                ->take(30)
                ->values()
                ->all();

            $query->whereIn('id', $ids ?: [0]);
        }

        if ($request->filled('listing_type') && in_array($request->query('listing_type'), ListingType::values(), true)) {
            $query->where('listing_type', $request->query('listing_type'));
        }

        if ($request->filled('property_type')) {
            $slug = (string) $request->query('property_type');
            $query->whereHas('propertyType', fn (Builder $q) => $q->where('slug', $slug));
        } elseif ($request->filled('property_type_id')) {
            $query->where('property_type_id', (int) $request->query('property_type_id'));
        }

        if ($request->filled('governorate')) {
            $gov = (string) $request->query('governorate');
            $query->whereHas('governorate', fn (Builder $q) => is_numeric($gov) ? $q->where('id', (int) $gov) : $q->where('slug', $gov));
        }

        if ($request->filled('area')) {
            $area = (string) $request->query('area');
            $query->whereHas('area', fn (Builder $q) => is_numeric($area) ? $q->where('id', (int) $area) : $q->where('slug', $area));
        }

        $enumFilters = [
            'ownership_type' => OwnershipType::class,
            'finishing' => Finishing::class,
            'orientation' => Orientation::class,
            'elevator' => ElevatorType::class,
            'payment_method' => PaymentMethod::class,
            'currency' => Currency::class,
        ];

        foreach ($enumFilters as $param => $enum) {
            if ($request->filled($param) && in_array($request->query($param), $enum::values(), true)) {
                $query->where($param, $request->query($param));
            }
        }

        $flagFilters = ['furnished', 'has_solar', 'has_water_well', 'has_mains_water', 'suitable_for_diaspora', 'is_featured'];

        foreach ($flagFilters as $flag) {
            $value = $request->query($flag);

            if ($value !== null && $value !== '' && in_array((string) $value, ['0', '1', 'true', 'false'], true)) {
                $query->where($flag, filter_var($value, FILTER_VALIDATE_BOOLEAN));
            }
        }

        // اختصار: diaspora=1
        if ($request->query('diaspora') === '1') {
            $query->where('suitable_for_diaspora', true);
        }

        // السعر (اختياري): عند تمرير حد سعري نستبعد العقارات المخفية السعر ونطابق العملة
        if ($request->filled('min_price') || $request->filled('max_price')) {
            $defaultCurrency = Settings::defaultCurrency()->value;
            $currency = strtoupper((string) $request->query('currency', $defaultCurrency));

            if (! in_array($currency, Currency::values(), true)) {
                $currency = $defaultCurrency;
            }

            $query->whereNotNull('price')->where('currency', $currency);

            if ($request->filled('min_price')) {
                $query->where('price', '>=', (float) $request->query('min_price'));
            }

            if ($request->filled('max_price')) {
                $query->where('price', '<=', (float) $request->query('max_price'));
            }
        }

        if ($request->filled('min_area')) {
            $query->whereNotNull('area_sqm')->where('area_sqm', '>=', (float) $request->query('min_area'));
        }

        if ($request->filled('max_area')) {
            $query->whereNotNull('area_sqm')->where('area_sqm', '<=', (float) $request->query('max_area'));
        }

        if ($request->filled('min_bedrooms')) {
            $query->where('bedrooms', '>=', (int) $request->query('min_bedrooms'));
        }

        if ($request->filled('min_bathrooms')) {
            $query->where('bathrooms', '>=', (int) $request->query('min_bathrooms'));
        }

        if ($request->filled('floor')) {
            $query->where('floor', (int) $request->query('floor'));
        }

        if ($request->filled('q')) {
            $term = '%'.str_replace(['%', '_'], ['\%', '\_'], trim((string) $request->query('q'))).'%';

            $query->where(function (Builder $q) use ($term) {
                $q->where('title', 'like', $term)
                    ->orWhere('code', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('address', 'like', $term);
            });
        }
    }
}
