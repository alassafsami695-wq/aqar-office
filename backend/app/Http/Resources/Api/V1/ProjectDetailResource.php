<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\ProjectInstallment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Project
 */
class ProjectDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Project $p */
        $p = $this->resource;
        $p->loadMissing(['governorate', 'area', 'images', 'installments']);

        $card = (new ProjectCardResource($p))->toArray($request);

        return array_merge($card, [
            'description' => $p->description,
            'installment_notes' => $p->installment_notes,
            'features' => $p->features ?? [],
            'images' => $p->images->map(fn (ProjectImage $img) => [
                'id' => $img->id,
                'url' => $img->url(),
                'thumb' => $img->thumbUrl(),
            ])->all(),
            'installments' => $p->installments->map(fn (ProjectInstallment $ins) => [
                'id' => $ins->id,
                'label' => $ins->label,
                'percentage' => $ins->percentage,
                'amount' => $ins->amount !== null ? (float) $ins->amount : null,
                'amount_formatted' => $ins->amountFormatted(),
                'due_note' => $ins->due_note,
            ])->all(),
            'views_count' => $p->views_count,
        ]);
    }
}
