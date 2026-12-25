<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Project
 */
class ProjectCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Project $p */
        $p = $this->resource;
        $p->loadMissing(['governorate', 'area', 'images']);

        return [
            'id' => $p->id,
            'slug' => $p->slug,
            'title' => $p->title,
            'developer' => $p->developer,
            'status' => $p->status?->value,
            'status_label' => $p->status?->label(),
            'completion_percentage' => $p->completion_percentage,
            'delivery_date' => $p->delivery_date?->toDateString(),
            'delivery_date_label' => $p->delivery_date?->translatedFormat('F Y'),
            'price_from' => $p->price_from !== null ? (float) $p->price_from : null,
            'price_from_formatted' => $p->priceFromFormatted(),
            'currency' => $p->currency?->value,
            'currency_label' => $p->currency?->label(),
            'currency_symbol' => $p->currency?->symbol(),
            'down_payment_percent' => $p->down_payment_percent,
            'installment_months' => $p->installment_months,
            'governorate' => $p->governorate ? [
                'id' => $p->governorate->id,
                'name_ar' => $p->governorate->name_ar,
                'slug' => $p->governorate->slug,
            ] : null,
            'area' => $p->area ? [
                'id' => $p->area->id,
                'name_ar' => $p->area->name_ar,
                'slug' => $p->area->slug,
            ] : null,
            'address' => $p->address,
            'latitude' => \App\Support\Settings::get('publish_coordinates') ? $p->latitude : null,
            'longitude' => \App\Support\Settings::get('publish_coordinates') ? $p->longitude : null,
            'cover' => $p->coverUrl() ? [
                'thumb' => \App\Models\PropertyMedia::toUrl($p->images->first()?->thumb_path ?? $p->cover_image),
                'large' => $p->coverUrl(),
            ] : null,
            'is_featured' => $p->is_featured,
            'created_at' => $p->created_at?->toIso8601String(),
        ];
    }
}
