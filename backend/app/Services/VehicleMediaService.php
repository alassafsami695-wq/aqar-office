<?php

namespace App\Services;

use App\Enums\MediaType;
use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;

/**
 * يربط ملفات الصور المرفوعة من لوحة التحكم (Filament) بجدول وسائط السيارات
 * بعد ضغطها وتحويلها إلى WebP بمقاسين عبر ImageService.
 */
class VehicleMediaService
{
    public function __construct(protected ImageService $images) {}

    /**
     * فصل حقل الرفع المؤقت من بيانات النموذج قبل الحفظ في قاعدة البيانات.
     *
     * @param  array<string, mixed>  $data
     * @return array{images: mixed}
     */
    public static function extractPending(array &$data): array
    {
        $pending = [
            'images' => $data['new_images'] ?? [],
        ];

        unset($data['new_images']);

        return $pending;
    }

    /**
     * @param  array{images?: mixed}  $pending
     */
    public function attachPending(Vehicle $vehicle, array $pending): int
    {
        $added = 0;

        $images = $pending['images'] ?? [];
        $images = is_array($images) ? array_values(array_filter($images)) : array_filter([$images]);

        $hasCover = $vehicle->media()->where('type', MediaType::Image->value)->where('is_cover', true)->exists();
        $order = (int) $vehicle->media()->max('sort_order');

        foreach ($images as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $stored = $this->images->storeImage($file, 'vehicles/'.$vehicle->id);

            if (! $stored) {
                continue;
            }

            $vehicle->media()->create([
                'type' => MediaType::Image,
                'path' => $stored['path'],
                'thumb_path' => $stored['thumb_path'],
                'original_name' => $file->getClientOriginalName(),
                'mime' => $stored['mime'],
                'size' => $stored['size'],
                'is_cover' => ! $hasCover,
                'sort_order' => ++$order,
            ]);

            $hasCover = true;
            $added++;
        }

        return $added;
    }
}
