<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * ضغط الصور تلقائياً وتحويلها إلى WebP بمقاسين (كبير للعرض + مصغّر للبطاقات)
 * لضمان سرعة فتح الموقع على شبكات الموبايل.
 */
class ImageService
{
    public const LARGE_WIDTH = 1600;

    public const THUMB_WIDTH = 640;

    protected ImageManager $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(new Driver());
    }

    /**
     * @return array{path:string,thumb_path:string,size:int,mime:string}|null
     */
    public function storeImage(UploadedFile $file, string $directory = 'properties'): ?array
    {
        $disk = Storage::disk('public');
        $name = Str::random(20);
        $directory = trim($directory, '/');
        $largePath = "{$directory}/{$name}.webp";
        $thumbPath = "{$directory}/{$name}_thumb.webp";

        try {
            $source = $file->getRealPath();

            $large = $this->manager->read($source);
            $large->scaleDown(width: self::LARGE_WIDTH);
            $largeEncoded = $large->toWebp(quality: 82);
            $disk->put($largePath, (string) $largeEncoded);

            $thumb = $this->manager->read($source);
            $thumb->scaleDown(width: self::THUMB_WIDTH);
            $thumbEncoded = $thumb->toWebp(quality: 78);
            $disk->put($thumbPath, (string) $thumbEncoded);

            return [
                'path' => $largePath,
                'thumb_path' => $thumbPath,
                'size' => strlen((string) $largeEncoded),
                'mime' => 'image/webp',
            ];
        } catch (\Throwable $e) {
            Log::warning('ImageService: webp conversion failed, storing original. '.$e->getMessage());

            return $this->storeRaw($file, "{$directory}/raw");
        }
    }

    /**
     * @return array{path:string,thumb_path:string,size:int,mime:string}|null
     */
    protected function storeRaw(UploadedFile $file, string $directory): ?array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $path = $file->storeAs($directory, Str::random(20).'.'.$ext, 'public');

        if (! $path) {
            return null;
        }

        return [
            'path' => $path,
            'thumb_path' => $path,
            'size' => (int) $file->getSize(),
            'mime' => $file->getClientMimeType(),
        ];
    }

    /**
     * تخزين ملف كما هو (فيديو، مخطط معماري...).
     *
     * @return array{path:string,size:int,mime:string,ext:string}|null
     */
    public function storeFile(UploadedFile $file, string $directory = 'properties/files'): ?array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $path = $file->storeAs(trim($directory, '/'), Str::random(20).'.'.$ext, 'public');

        if (! $path) {
            return null;
        }

        return [
            'path' => $path,
            'size' => (int) $file->getSize(),
            'mime' => (string) $file->getClientMimeType(),
            'ext' => $ext,
        ];
    }

    public function delete(?string $path): void
    {
        if (! $path || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    /**
     * @param  array<int, string|null>  $paths
     */
    public function deleteMany(array $paths): void
    {
        $paths = array_values(array_filter($paths));

        if ($paths !== []) {
            Storage::disk('public')->delete($paths);
        }
    }
}
