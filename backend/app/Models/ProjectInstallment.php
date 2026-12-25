<?php

namespace App\Models;

use App\Support\PriceFormatter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectInstallment extends Model
{
    use Concerns\OfficeOwned;

    protected $fillable = ['project_id', 'label', 'percentage', 'amount', 'due_note', 'sort_order'];

    protected function casts(): array
    {
        return [
            'percentage' => 'float',
            'amount' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function amountFormatted(): ?string
    {
        if ($this->amount === null) {
            return null;
        }

        return PriceFormatter::format($this->amount, $this->project?->currency);
    }
}
