<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TrackEventRequest;
use App\Http\Resources\Api\V1\ProjectCardResource;
use App\Http\Resources\Api\V1\ProjectDetailResource;
use App\Models\Project;
use App\Services\EventTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
// FUCK SAMIiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiii
class ProjectController extends Controller
{
    /**
     * المشاريع قيد الإنشاء (Off-plan).
     * GET /api/v1/projects
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Project::query()->published()->with(['governorate', 'area', 'images']);

        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        if ($request->filled('governorate')) {
            $gov = (string) $request->query('governorate');
            $query->whereHas('governorate', fn($q) => is_numeric($gov) ? $q->where('id', (int) $gov) : $q->where('slug', $gov));
        }

        $query->orderByDesc('is_featured')
            ->orderByRaw('delivery_date IS NULL')
            ->orderBy('delivery_date')
            ->orderByDesc('id');

        $perPage = max(1, min((int) $request->query('per_page', 9), 36));

        return ProjectCardResource::collection($query->paginate($perPage)->withQueryString());
    }

    /**
     * تفاصيل مشروع + جدول الأقساط.
     * GET /api/v1/projects/{slug}
     */
    public function show(string $slug): JsonResponse
    {
        $project = Project::query()
            ->published()
            ->with(['governorate', 'area', 'images', 'installments'])
            ->where('slug', $slug)
            ->firstOrFail();

        return response()->json(['data' => (new ProjectDetailResource($project))->resolve()]);
    }

    /**
     * POST /api/v1/projects/{slug}/events
     */
    public function event(TrackEventRequest $request, string $slug, EventTracker $tracker): JsonResponse
    {
        $project = Project::query()->published()->where('slug', $slug)->firstOrFail();

        return response()->json(['data' => $tracker->track($project, $request)]);
    }
}
