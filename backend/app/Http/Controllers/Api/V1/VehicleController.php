<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BodyType;
use App\Enums\Currency;
use App\Enums\FuelType;
use App\Enums\TransmissionType;
use App\Enums\VehicleCondition;
use App\Enums\VehicleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TrackEventRequest;
use App\Http\Resources\Api\V1\VehicleCardResource;
use App\Http\Resources\Api\V1\VehicleDetailResource;
use App\Models\Vehicle;
use App\Services\EventTracker;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class VehicleController extends Controller
{
    /**
     * قائمة السيارات (جديد ومستعمل — كاش فقط) مع الفلاتر.
     * GET /api/v1/vehicles
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Vehicle::query()->with(['brand', 'vehicleModel', 'governorate', 'area', 'media']);

        if ($request->boolean('sold_archive')) {
            // أرشيف السيارات المباعة
            $query->archivedSold();
        } else {
            $query->where('is_published', true)->where('is_archived', false);

            // عند طلب مفضلة/محددة (ids) نسمح بأي حالة
            if (! $request->filled('ids')) {
                $query->whereIn('status', [VehicleStatus::Available, VehicleStatus::Reserved]);
            }
        }

        $this->applyFilters($query, $request);

        match ((string) $request->query('sort', 'newest')) {
            'price_asc' => $query->orderByRaw('price IS NULL')->orderBy('price'),
            'price_desc' => $query->orderByRaw('price IS NULL')->orderByDesc('price'),
            'year_desc' => $query->orderByRaw('year IS NULL')->orderByDesc('year'),
            'year_asc' => $query->orderByRaw('year IS NULL')->orderBy('year'),
            'mileage_asc' => $query->orderByRaw('mileage IS NULL')->orderBy('mileage'),
            'mileage_desc' => $query->orderByRaw('mileage IS NULL')->orderByDesc('mileage'),
            'oldest' => $query->orderBy('id'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        $perPage = (int) $request->query('per_page', 12);
        $perPage = max(1, min($perPage, 48));

        return VehicleCardResource::collection($query->paginate($perPage)->withQueryString());
    }

    /**
     * تفاصيل سيارة بالكود المرجعي + سيارات مشابهة.
     * GET /api/v1/vehicles/{code}
     */
    public function show(string $code): JsonResponse
    {
        $vehicle = Vehicle::query()
            ->with(['brand', 'vehicleModel', 'governorate', 'area', 'media'])
            ->where('code', $code)
            ->where('is_published', true)
            ->firstOrFail();

        $similar = Vehicle::query()
            ->with(['brand', 'vehicleModel', 'governorate', 'area', 'media'])
            ->listed()
            ->where('id', '!=', $vehicle->id)
            ->orderByRaw('vehicle_brand_id = ? DESC', [$vehicle->vehicle_brand_id])
            ->orderByRaw('`condition` = ? DESC', [$vehicle->condition?->value ?? 'used'])
            ->orderByRaw('body_type = ? DESC', [$vehicle->body_type?->value ?? ''])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        return response()->json([
            'data' => array_merge(
                (new VehicleDetailResource($vehicle))->resolve(),
                ['similar' => VehicleCardResource::collection($similar)->resolve()],
            ),
        ]);
    }

    /**
     * تتبع حدث على السيارة: view | whatsapp_click | call_click | share
     * POST /api/v1/vehicles/{code}/events
     */
    public function event(TrackEventRequest $request, string $code, EventTracker $tracker): JsonResponse
    {
        $vehicle = Vehicle::query()->where('code', $code)->where('is_published', true)->firstOrFail();

        return response()->json(['data' => $tracker->track($vehicle, $request)]);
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

        if ($request->filled('brand')) {
            $brand = (string) $request->query('brand');
            $query->whereHas('brand', fn (Builder $q) => is_numeric($brand) ? $q->where('id', (int) $brand) : $q->where('slug', $brand));
        } elseif ($request->filled('brand_id')) {
            $query->where('vehicle_brand_id', (int) $request->query('brand_id'));
        }

        if ($request->filled('model')) {
            $model = (string) $request->query('model');
            $query->whereHas('vehicleModel', fn (Builder $q) => is_numeric($model) ? $q->where('id', (int) $model) : $q->where('slug', $model));
        } elseif ($request->filled('model_id')) {
            $query->where('vehicle_model_id', (int) $request->query('model_id'));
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
            'condition' => VehicleCondition::class,
            'transmission' => TransmissionType::class,
            'fuel_type' => FuelType::class,
            'body_type' => BodyType::class,
            'currency' => Currency::class,
        ];

        foreach ($enumFilters as $param => $enum) {
            if ($request->filled($param) && in_array($request->query($param), $enum::values(), true)) {
                $query->where($param, $request->query($param));
            }
        }

        foreach (['is_featured', 'negotiable'] as $flag) {
            $value = $request->query($flag);

            if ($value !== null && $value !== '' && in_array((string) $value, ['0', '1', 'true', 'false'], true)) {
                $query->where($flag, filter_var($value, FILTER_VALIDATE_BOOLEAN));
            }
        }

        // السعر: عند تمرير حد سعري نستبعد السيارات المخفية السعر ونطابق العملة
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

        if ($request->filled('min_mileage')) {
            $query->whereNotNull('mileage')->where('mileage', '>=', (int) $request->query('min_mileage'));
        }

        if ($request->filled('max_mileage')) {
            $query->whereNotNull('mileage')->where('mileage', '<=', (int) $request->query('max_mileage'));
        }

        if ($request->filled('year_from')) {
            $query->whereNotNull('year')->where('year', '>=', (int) $request->query('year_from'));
        }

        if ($request->filled('year_to')) {
            $query->whereNotNull('year')->where('year', '<=', (int) $request->query('year_to'));
        }

        if ($request->filled('q')) {
            $term = '%'.str_replace(['%', '_'], ['\%', '\_'], trim((string) $request->query('q'))).'%';

            $query->where(function (Builder $q) use ($term) {
                $q->where('title', 'like', $term)
                    ->orWhere('code', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('color', 'like', $term)
                    ->orWhere('address', 'like', $term)
                    ->orWhereHas('brand', fn (Builder $b) => $b->where('name_ar', 'like', $term)->orWhere('name_en', 'like', $term))
                    ->orWhereHas('vehicleModel', fn (Builder $m) => $m->where('name_ar', 'like', $term)->orWhere('name_en', 'like', $term));
            });
        }
    }
}
