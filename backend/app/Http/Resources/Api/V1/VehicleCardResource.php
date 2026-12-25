<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\MediaType;
use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use App\Models\VehicleMedia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * بطاقة السيارة المختصرة (للقوائم، الرئيسية، والسيارات المشابهة).
 *
 * @mixin Vehicle
 */
class VehicleCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Vehicle $v */
        $v = $this->resource;
        $v->loadMissing(['brand', 'vehicleModel', 'governorate', 'area', 'media']);

        $cover = $v->coverImage();
        $imagesCount = $v->media->filter(fn (VehicleMedia $m) => $m->type === MediaType::Image)->count();
        $hidden = $v->isPriceHidden();

        return [
            'id' => $v->id,
            'code' => $v->code,
            'slug' => $v->slug,
            'title' => $v->title,

            'brand' => $v->brand ? [
                'id' => $v->brand->id,
                'name_ar' => $v->brand->name_ar,
                'slug' => $v->brand->slug,
            ] : null,
            'vehicle_model' => $v->vehicleModel ? [
                'id' => $v->vehicleModel->id,
                'name_ar' => $v->vehicleModel->name_ar,
                'slug' => $v->vehicleModel->slug,
            ] : null,
            'year' => $v->year,
            'condition' => $v->condition?->value,
            'condition_label' => $v->condition?->label(),

            'listing_type' => $v->listing_type,
            'deposit_amount' => $v->deposit_amount,
            'min_rental_duration' => $v->min_rental_duration,
            'mileage_limit' => $v->mileage_limit,
            'rent_period' => $v->rent_period,
            'price_decimal' => $v->price,
            'status' => $v->status?->value,
            'status_label' => $v->status?->label(),
            'is_sold' => $v->status === VehicleStatus::Sold,

            // السعر كاش فقط: null + price_hidden=true تعني «السعر عند التواصل»
            'price' => $v->price !== null ? (float) $v->price : null,
            'price_formatted' => $v->priceFormatted(),
            'price_hidden' => $hidden,
            'price_note' => $hidden ? 'السعر عند التواصل' : null,
            'currency' => $v->currency?->value,
            'currency_label' => $v->currency?->label(),
            'currency_symbol' => $v->currency?->symbol(),
            'negotiable' => $v->negotiable,

            'mileage' => $v->mileage,
            'transmission' => $v->transmission?->value,
            'transmission_label' => $v->transmission?->label(),
            'fuel_type' => $v->fuel_type?->value,
            'fuel_type_label' => $v->fuel_type?->label(),
            'body_type' => $v->body_type?->value,
            'body_type_label' => $v->body_type?->label(),
            'engine_capacity' => $v->engine_capacity,
            'color' => $v->color,

            'governorate' => $v->governorate ? [
                'id' => $v->governorate->id,
                'name_ar' => $v->governorate->name_ar,
                'slug' => $v->governorate->slug,
                'latitude' => $v->governorate->latitude,
                'longitude' => $v->governorate->longitude,
            ] : null,
            'area' => $v->area ? [
                'id' => $v->area->id,
                'name_ar' => $v->area->name_ar,
                'slug' => $v->area->slug,
            ] : null,
            'address' => $v->address,
            'latitude' => \App\Support\Settings::get('publish_coordinates') ? $v->latitude : null,
            'longitude' => \App\Support\Settings::get('publish_coordinates') ? $v->longitude : null,

            'is_featured' => $v->is_featured,
            'is_archived' => $v->is_archived,

            'cover' => $cover ? [
                'thumb' => $cover->thumbUrl(),
                'large' => $cover->url(),
            ] : null,
            'images_count' => $imagesCount,
            'views_count' => $v->views_count,

            'created_at' => $v->created_at?->toIso8601String(),
            'published_at' => $v->published_at?->toIso8601String(),
        ];
    }
}
