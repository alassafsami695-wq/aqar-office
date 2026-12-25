<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectImage extends Model
{
    use Concerns\OfficeOwned;

    protected $fillable = ['project_id', 'path', 'thumb_path', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function url(): ?string
    {
        return PropertyMedia::toUrl($this->path);
    }

    public function thumbUrl(): ?string
    {
        return PropertyMedia::toUrl($this->thumb_path ?? $this->path);
    }
}
