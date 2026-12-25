<?php

namespace App\Models\Concerns;

use App\Support\Platform;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

trait OfficeOwned
{
    public static function bootOfficeOwned(): void
    {
        static::addGlobalScope('office', function (Builder $query) {
            if (config('platform.shared')) {
                $query->where($query->qualifyColumn('office_id'), Platform::officeId());
            }
        });
        static::saving(function (Model $model) {
            if (! config('platform.shared')) {
                return;
            }
            $id = Platform::officeId();
            if ($model->exists && (int) $model->getRawOriginal('office_id') !== $id) {
                abort(403);
            }
            $model->office_id = $id;
            $references = [
                'vehicle_brand_id' => 'vehicle_brands', 'vehicle_model_id' => 'vehicle_models',
                'area_id' => 'areas', 'governorate_id' => 'governorates', 'assigned_to' => 'users',
                'property_type_id' => 'property_types', 'project_id' => 'projects',
                'property_id' => 'properties', 'vehicle_id' => 'vehicles',
            ];
            foreach (array_intersect_key($model->getDirty(), $references) as $field => $key) {
                if ($key !== null && ! $model->getConnection()->table($references[$field])
                    ->where('office_id', $id)->where('id', $key)->exists()) {
                    throw ValidationException::withMessages([$field => __('validation.exists', ['attribute' => $field])]);
                }
            }
        });
        static::deleting(function (Model $model) {
            if (config('platform.shared')) {
                abort_unless((int) $model->getRawOriginal('office_id') === Platform::officeId(), 403);
            }
        });
    }

    // Instance writes and queued model restoration bypass Eloquent global scopes.
    protected function setKeysForSaveQuery($query)
    {
        if (config('platform.shared')) {
            $query->where('office_id', Platform::officeId());
        }

        return parent::setKeysForSaveQuery($query);
    }

    public function newQueryForRestoration($ids)
    {
        return $this->newQuery()->whereKey($ids);
    }
}
