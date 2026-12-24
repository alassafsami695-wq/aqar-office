<?php

namespace App\Filament\Columns;

use Filament\Tables\Columns\ImageColumn;

class MediaImageColumn extends ImageColumn
{
    public function getImageUrl(?string $state = null): ?string
    {
        // Media models already return a public URL, not a path on the disk.
        if ($state === null || $state === '') {
            return null;
        }

        return str_starts_with($state, '/storage/') ? url($state) : parent::getImageUrl($state);
    }
}
