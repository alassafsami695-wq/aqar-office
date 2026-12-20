<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\MediaType;
use App\Models\Property;
use App\Models\PropertyMedia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * تفاصيل العقار كاملة (وصف، وسائط، فيديو، مخطط، جولة افتراضية).
 *
 * @mixin Property
 */
class PropertyDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Property $p */
        $p = $this->resource;
        $p->loadMissing(['propertyType', 'governorate', 'area', 'media']);

        $card = (new PropertyCardResource($p))->toArray($request);
        $media = $p->media;

        $pick = fn (MediaType $type) => $media
            ->filter(fn (PropertyMedia $m) => $m->type === $type)
            ->values();

        $images = $pick(MediaType::Image)->map(fn (PropertyMedia $m) => [
            'id' => $m->id,
            'url' => $m->url(),
            'thumb' => $m->thumbUrl(),
            'is_cover' => (bool) $m->is_cover,
        ])->all();

        $videos = $pick(MediaType::Video)->map(fn (PropertyMedia $m) => [
            'id' => $m->id,
            'url' => $m->url(),
            'mime' => $m->mime,
            'thumb' => $m->thumbUrl(),
        ])->all();

        $blueprints = $pick(MediaType::Blueprint)->map(fn (PropertyMedia $m) => [
            'id' => $m->id,
            'url' => $m->url(),
            'thumb' => $m->thumbUrl(),
        ])->all();

        $tours = $pick(MediaType::Tour)->map(fn (PropertyMedia $m) => [
            'id' => $m->id,
            'url' => $m->external_url,
        ])->all();

        // ترتيب الصور: الغلاف أولاً
        usort($images, fn ($a, $b) => ($b['is_cover'] <=> $a['is_cover']));

        return array_merge($card, [
            'description' => $p->description,
            'images' => $images,
            'videos' => $videos,
            'blueprints' => $blueprints,
            'tours' => $tours,
        ]);
    }
}
