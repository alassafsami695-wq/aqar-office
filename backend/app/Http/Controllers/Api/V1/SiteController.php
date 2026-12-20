<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Currency;
use App\Enums\ElevatorType;
use App\Enums\Finishing;
use App\Enums\ListingType;
use App\Enums\Orientation;
use App\Enums\OwnershipType;
use App\Enums\PaymentMethod;
use App\Enums\PricePeriod;
use App\Enums\PropertyStatus;
use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Governorate;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyType;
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
        $payload = Cache::remember('api.site.payload', 300, function () {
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

            $stats = [
                'available_properties' => (clone $listed)->count(),
                'sold_properties' => Property::query()->where('status', PropertyStatus::Sold)->count(),
                'archived_sold' => Property::query()->archivedSold()->count(),
                'offplan_projects' => Project::query()->published()->count(),
                'governorates_count' => (clone $listed)->distinct()->count('governorate_id'),
                'years_experience' => max(1, (int) now()->year - $since),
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
                ],
                'stats' => $stats,
            ];
        });

        return response()->json(['data' => $payload]);
    }
}
