<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BodyType;
use App\Enums\Currency;
use App\Enums\ElevatorType;
use App\Enums\Finishing;
use App\Enums\FuelType;
use App\Enums\ListingType;
use App\Enums\Orientation;
use App\Enums\OwnershipType;
use App\Enums\PaymentMethod;
use App\Enums\PricePeriod;
use App\Enums\PropertyStatus;
use App\Enums\TransmissionType;
use App\Enums\VehicleCondition;
use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Governorate;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\Vehicle;
use App\Models\VehicleBrand;
use App\Models\VehicleModel;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/**
 * بيانات الموقع الأساسية: إعدادات المكتب + خيارات الفلاتر + الإحصائيات.
 * GET /api/v1/site
 */
class SiteController extends Controller
{
    public function index(): JsonResponse
    {
        $payload = Cache::remember('api.site.payload.v2', 300, function () {
            $options = fn (string $enum) => collect($enum::options())
                ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
                ->values()
                ->all();

            $governorates = Governorate::query()
                ->active()
                ->with(['areas' => fn ($q) => $q->active()->orderBy('sort_order')->orderBy('name_ar')])
                ->orderBy('sort_order')
                ->orderBy('name_ar')
                ->get()
                ->map(fn (Governorate $g) => [
                    'id' => $g->id,
                    'name_ar' => $g->name_ar,
                    'slug' => $g->slug,
                    'latitude' => $g->latitude,
                    'longitude' => $g->longitude,
                    'areas' => $g->areas->map(fn (Area $a) => [
                        'id' => $a->id,
                        'name_ar' => $a->name_ar,
                        'slug' => $a->slug,
                    ])->values()->all(),
                ])->values()->all();

            $propertyTypes = PropertyType::query()
                ->active()
                ->orderBy('sort_order')
                ->orderBy('name_ar')
                ->get(['id', 'name_ar', 'slug', 'icon'])
                ->map(fn (PropertyType $t) => [
                    'id' => $t->id,
                    'name_ar' => $t->name_ar,
                    'slug' => $t->slug,
                    'icon' => $t->icon,
                ])->values()->all();

            $listed = Property::query()->listed();
            $since = (int) Settings::get('experience_since', (string) now()->year);

            $vehicleBrands = VehicleBrand::query()
                ->active()
                ->with(['models' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('name_ar')])
                ->orderBy('name_ar')
                ->get()
                ->map(fn (VehicleBrand $b) => [
                    'id' => $b->id,
                    'name_ar' => $b->name_ar,
                    'name_en' => $b->name_en,
                    'slug' => $b->slug,
                    'models' => $b->models->map(fn (VehicleModel $m) => [
                        'id' => $m->id,
                        'name_ar' => $m->name_ar,
                        'slug' => $m->slug,
                    ])->values()->all(),
                ])->values()->all();

            $vehicleYears = Vehicle::query()->listed()
                ->whereNotNull('year')
                ->distinct()
                ->orderByDesc('year')
                ->pluck('year')
                ->map(fn ($y) => (int) $y)
                ->values()
                ->all();

            $stats = [
                'available_properties' => (clone $listed)->count(),
                'sold_properties' => Property::query()->where('status', PropertyStatus::Sold)->count(),
                'archived_sold' => Property::query()->archivedSold()->count(),
                'offplan_projects' => Project::query()->published()->count(),
                'governorates_count' => (clone $listed)->distinct()->count('governorate_id'),
                'years_experience' => max(1, (int) now()->year - $since),
                'available_cars' => Vehicle::query()->listed()->whereIn('status', ['available', 'reserved'])->count(),
                'sold_cars' => Vehicle::query()->where('status', 'sold')->count(),
                'archived_sold_cars' => Vehicle::query()->archivedSold()->count(),
            ];

            return [
                'settings' => Settings::forFrontend(),
                'filters' => [
                    'listing_types' => $options(ListingType::class),
                    'ownership_types' => $options(OwnershipType::class),
                    'finishings' => $options(Finishing::class),
                    'orientations' => $options(Orientation::class),
                    'elevators' => $options(ElevatorType::class),
                    'payment_methods' => $options(PaymentMethod::class),
                    'price_periods' => $options(PricePeriod::class),
                    'currencies' => collect(Currency::cases())->map(fn (Currency $c) => [
                        'value' => $c->value,
                        'label' => $c->label(),
                        'symbol' => $c->symbol(),
                    ])->values()->all(),
                    'property_types' => $propertyTypes,
                    'governorates' => $governorates,

                    // خيارات فلاتر «سيارات للبيع»
                    'vehicle_brands' => $vehicleBrands,
                    'vehicle_conditions' => $options(VehicleCondition::class),
                    'vehicle_transmissions' => $options(TransmissionType::class),
                    'vehicle_fuels' => $options(FuelType::class),
                    'vehicle_body_types' => $options(BodyType::class),
                    'vehicle_years' => $vehicleYears,
                ],
                'stats' => $stats,
            ];
        });

        $payload['settings']['design'] = request()->attributes->get('agency')?->design ?? 'classic';
        return response()->json(['data' => $payload]);
    }
}
