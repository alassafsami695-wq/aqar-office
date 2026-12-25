<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\MediaType;
use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Models\PropertyMedia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * بطاقة العقار المختصرة (للقوائم، الخريطة، المفضلة، المقارنة).
 *
 * @mixin Property
 */
class PropertyCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Property $p */
        $p = $this->resource;
        $p->loadMissing(['propertyType', 'governorate', 'area', 'media']);

        $cover = $p->coverImage();
        $imagesCount = $p->media->filter(fn (PropertyMedia $m) => $m->type === MediaType::Image)->count();
        $hidden = $p->isPriceHidden();

        return [
            'id' => $p->id,
            'code' => $p->code,
            'slug' => $p->slug,
            'title' => $p->title,
            'listing_type' => $p->listing_type?->value,
            'listing_type_label' => $p->listing_type?->label(),
            'status' => $p->status?->value,
            'status_label' => $p->status?->label(),
            'is_sold' => $p->status === PropertyStatus::Sold,

            'property_type' => $p->propertyType ? [
                'id' => $p->propertyType->id,
                'name_ar' => $p->propertyType->name_ar,
                'slug' => $p->propertyType->slug,
                'icon' => $p->propertyType->icon,
            ] : null,
            'governorate' => $p->governorate ? [
                'id' => $p->governorate->id,
                'name_ar' => $p->governorate->name_ar,
                'slug' => $p->governorate->slug,
                'latitude' => $p->governorate->latitude,
                'longitude' => $p->governorate->longitude,
            ] : null,
            'area' => $p->area ? [
                'id' => $p->area->id,
                'name_ar' => $p->area->name_ar,
                'slug' => $p->area->slug,
            ] : null,
            'address' => $p->address,
            'latitude' => \App\Support\Settings::get('publish_coordinates') ? $p->latitude : null,
            'longitude' => \App\Support\Settings::get('publish_coordinates') ? $p->longitude : null,

            // السعر: null + price_hidden=true تعني "السعر عند التواصل"
            'price' => $p->price !== null ? (float) $p->price : null,
            'price_formatted' => $p->priceFormatted(),
            'price_hidden' => $hidden,
            'price_note' => $hidden ? 'السعر عند التواصل' : null,
            'currency' => $p->currency?->value,
            'currency_label' => $p->currency?->label(),
            'currency_symbol' => $p->currency?->symbol(),
            'price_period' => $p->listing_type?->value === 'rent' ? $p->price_period?->value : null,
            'price_period_label' => $p->listing_type?->value === 'rent' ? $p->price_period?->label() : null,
            'payment_method' => $p->payment_method?->value,
            'payment_method_label' => $p->payment_method?->label(),

            'area_sqm' => $p->area_sqm !== null ? (float) $p->area_sqm : null,
            'floor' => $p->floor,
            'floors_count' => $p->floors_count,
            'bedrooms' => $p->bedrooms,
            'bathrooms' => $p->bathrooms,

            // نوع الملكية (الفراغ) — إلزامي
            'ownership_type' => $p->ownership_type?->value,
            'ownership_type_label' => $p->ownership_type?->label(),

            // الإكساء والطاقة والخدمات
            'finishing' => $p->finishing?->value,
            'finishing_label' => $p->finishing?->label(),
            'furnished' => $p->furnished,
            'orientation' => $p->orientation?->value,
            'orientation_label' => $p->orientation?->label(),
            'elevator' => $p->elevator?->value,
            'elevator_label' => $p->elevator?->label(),
            'has_solar' => $p->has_solar,
            'solar_amps' => $p->solar_amps,
            'has_water_well' => $p->has_water_well,
            'has_mains_water' => $p->has_mains_water,

            'suitable_for_diaspora' => $p->suitable_for_diaspora,
            'is_featured' => $p->is_featured,
            'is_archived' => $p->is_archived,

            'cover' => $cover ? [
                'thumb' => $cover->thumbUrl(),
                'large' => $cover->url(),
            ] : null,
            'images_count' => $imagesCount,
            'views_count' => $p->views_count,

            'created_at' => $p->created_at?->toIso8601String(),
            'published_at' => $p->published_at?->toIso8601String(),
        ];
    }
}
