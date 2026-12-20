<?php

namespace App\Services;

use App\Enums\MediaType;
use App\Models\Project;
use App\Models\Property;
use Illuminate\Http\UploadedFile;

/**
 * يربط الملفات المرفوعة من لوحة التحكم (Filament) بجدول الوسائط بعد ضغط الصور وتحويلها إلى WebP.
 */
class PropertyMediaService
{
    public function __construct(protected ImageService $images) {}

    /**
     * فصل الحقول المؤقتة المرفوعة من بيانات النموذج قبل الحفظ في قاعدة البيانات.
     *
     * @param  array<string, mixed>  $data
     * @return array{images: array<int, mixed>, video: mixed, blueprint: mixed, tour_url: mixed}
     */
    public static function extractPending(array &$data): array
    {
        $pending = [
            'images' => $data['new_images'] ?? [],
            'video' => $data['new_video'] ?? null,
            'blueprint' => $data['new_blueprint'] ?? null,
            'tour_url' => $data['new_tour_url'] ?? null,
        ];

        unset($data['new_images'], $data['new_video'], $data['new_blueprint'], $data['new_tour_url']);

        return $pending;
    }

    /**
     * @param  array{images?: mixed, video?: mixed, blueprint?: mixed, tour_url?: mixed}  $pending
     */
    public function attachPending(Property $property, array $pending): int
    {
        $added = 0;

        $images = $pending['images'] ?? [];
        $images = is_array($images) ? array_values(array_filter($images)) : array_filter([$images]);

        $hasCover = $property->media()->where('type', MediaType::Image->value)->where('is_cover', true)->exists();
        $order = (int) $property->media()->max('sort_order');

        foreach ($images as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $stored = $this->images->storeImage($file, 'properties/'.$property->id);

            if (! $stored) {
                continue;
            }

            $property->media()->create([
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

        $video = is_array($pending['video'] ?? null) ? reset($pending['video']) : ($pending['video'] ?? null);
        if ($video instanceof UploadedFile) {
            $stored = $this->images->storeFile($video, 'properties/'.$property->id.'/videos');

            if ($stored) {
                $property->media()->create([
                    'type' => MediaType::Video,
                    'path' => $stored['path'],
                    'original_name' => $video->getClientOriginalName(),
                    'mime' => $stored['mime'],
                    'size' => $stored['size'],
                    'is_cover' => false,
                    'sort_order' => ++$order,
                ]);
                $added++;
            }
        }

        $blueprint = is_array($pending['blueprint'] ?? null) ? reset($pending['blueprint']) : ($pending['blueprint'] ?? null);
        if ($blueprint instanceof UploadedFile) {
            $stored = $this->images->storeImage($blueprint, 'properties/'.$property->id.'/blueprints');

            if ($stored) {
                $property->media()->create([
                    'type' => MediaType::Blueprint,
                    'path' => $stored['path'],
                    'thumb_path' => $stored['thumb_path'],
                    'original_name' => $blueprint->getClientOriginalName(),
                    'mime' => $stored['mime'],
                    'size' => $stored['size'],
                    'is_cover' => false,
                    'sort_order' => ++$order,
                ]);
                $added++;
            }
        }

        $tourUrl = is_string($pending['tour_url'] ?? null) ? trim($pending['tour_url']) : '';
        if ($tourUrl !== '' && filter_var($tourUrl, FILTER_VALIDATE_URL)) {
            $property->media()->create([
                'type' => MediaType::Tour,
                'external_url' => $tourUrl,
                'is_cover' => false,
                'sort_order' => ++$order,
            ]);
            $added++;
        }

        return $added;
    }

    /**
     * @param  array{images?: mixed}  $pending
     */
    public function attachPendingProject(Project $project, array $pending): int
    {
        $added = 0;
        $images = $pending['images'] ?? [];
        $images = is_array($images) ? array_values(array_filter($images)) : array_filter([$images]);

        $order = (int) $project->images()->max('sort_order');

        foreach ($images as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $stored = $this->images->storeImage($file, 'projects/'.$project->id);

            if (! $stored) {
                continue;
            }

            $project->images()->create([
                'path' => $stored['path'],
                'thumb_path' => $stored['thumb_path'],
                'sort_order' => ++$order,
            ]);

            if (! $project->cover_image) {
                $project->updateQuietly(['cover_image' => $stored['path']]);
            }

            $added++;
        }

        return $added;
    }
}
