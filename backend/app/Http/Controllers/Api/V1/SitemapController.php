<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Property;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;

/**
 * بيانات خريطة الموقع (sitemap) للواجهة الأمامية.
 */
class SitemapController extends Controller
{
    public function index(): JsonResponse
    {
        $properties = Property::query()
            ->where('is_published', true)
            ->where(function ($q) {
                $q->where('is_archived', false)
                    ->orWhere(fn ($q2) => $q2->where('status', 'sold')->where('is_archived', true));
            })
            ->orderByDesc('updated_at')
            ->get(['code', 'slug', 'status', 'updated_at'])
            ->map(fn (Property $p) => [
                'code' => $p->code,
                'slug' => $p->slug,
                'is_archived' => $p->status?->value === 'sold',
                'updated_at' => $p->updated_at?->toIso8601String(),
            ]);

        $projects = Project::query()
            ->published()
            ->orderByDesc('updated_at')
            ->get(['slug', 'updated_at'])
            ->map(fn (Project $p) => [
                'slug' => $p->slug,
                'updated_at' => $p->updated_at?->toIso8601String(),
            ]);

        $vehicles = Vehicle::query()
            ->where('is_published', true)
            ->where(function ($q) {
                $q->where('is_archived', false)
                    ->orWhere(fn ($q2) => $q2->where('status', 'sold')->where('is_archived', true));
            })
            ->orderByDesc('updated_at')
            ->get(['code', 'slug', 'status', 'is_archived', 'updated_at'])
            ->map(fn (Vehicle $v) => [
                'code' => $v->code,
                'slug' => $v->slug,
                'is_archived' => (bool) $v->is_archived,
                'updated_at' => $v->updated_at?->toIso8601String(),
            ]);

        return response()->json([
            'data' => [
                'properties' => \App\Support\Settings::get('enable_properties') ? $properties : [],
                'projects' => \App\Support\Settings::get('enable_projects') ? $projects : [],
                'vehicles' => \App\Support\Settings::get('enable_vehicles') ? $vehicles : [],
            ],
        ]);
    }
}
