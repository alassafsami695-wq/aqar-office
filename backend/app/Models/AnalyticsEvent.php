<?php

namespace App\Models;

use App\Enums\EventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AnalyticsEvent extends Model
{
    use Concerns\OfficeOwned;

    public $timestamps = false;

    protected $fillable = ['eventable_type', 'eventable_id', 'event_type', 'ip_hash', 'created_at'];

    protected function casts(): array
    {
        return [
            'event_type' => EventType::class,
            'created_at' => 'datetime',
        ];
    }

    public function eventable(): MorphTo
    {
        return $this->morphTo();
    }
}
