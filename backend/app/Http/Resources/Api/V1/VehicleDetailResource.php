<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\MediaType;
use App\Models\Vehicle;
use App\Models\VehicleMedia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * تفاصيل السيارة كاملة (الوصف + معرض الصور).
 *
 * @mixin Vehicle
 */
class VehicleDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Vehicle $v */
        $v = $this->resource;
        $v->loadMissing(['brand', 'vehicleModel', 'governorate', 'area', 'media']);

        $card = (new VehicleCardResource($v))->toArray($request);

        $images = $v->media
            ->filter(fn (VehicleMedia $m) => $m->type === MediaType::Image)
            ->map(fn (VehicleMedia $m) => [
                'id' => $m->id,
                'url' => $m->url(),
                'thumb' => $m->thumbUrl(),
                'is_cover' => (bool) $m->is_cover,
            ])
            ->values()
            ->all();

        // ترتيب الصور: الغلاف أولاً
        usort($images, fn ($a, $b) => ($b['is_cover'] <=> $a['is_cover']));

        return array_merge($card, [
            'description' => $v->description,
            'images' => $images,
        ]);
    }
}
