<?php

namespace App\Http\Controllers;

use App\Enums\{LeadStatus, ProjectStatus, PropertyStatus, VehicleStatus};
use App\Models\{Lead, Project, Property, Vehicle};
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class OfficeController extends Controller
{
    private const SECTIONS = [
        'properties' => [Property::class, PropertyStatus::class],
        'vehicles' => [Vehicle::class, VehicleStatus::class],
        'projects' => [Project::class, ProjectStatus::class],
        'leads' => [Lead::class, LeadStatus::class],
    ];

    public function enter(Request $request)
    {
        if (! $request->user()?->is_active || ! $request->user()->isAdmin()) {
            return redirect('/admin');
        }

        return redirect()->away(\App\Support\Platform::frontendUrl(public: false).'/office');
    }

    public function session(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'token' => csrf_token(),
            'name' => $user?->is_active && $user->isAdmin() ? $user->name : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        abort_unless(Auth::attempt($credentials + ['is_active' => true, 'role' => 'admin']), 401);
        $request->session()->regenerate();

        return $this->session($request);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->session($request);
    }

    public function background(Request $request)
    {
        $this->requireAdmin($request);
        $color = ['required', 'string', 'regex:/^#[a-fA-F0-9]{6}$/D'];
        $values = $request->validate(['background_color' => $color, 'dark_background_color' => $color]);
        Settings::setMany($values);

        return response()->json($values);
    }

    private function requireAdmin(Request $request): void
    {
        abort_unless($request->user()?->is_active && $request->user()->isAdmin(), 401);
    }

    private function section(Request $request, string $section): array
    {
        $this->requireAdmin($request);
        abort_unless(isset(self::SECTIONS[$section]), 404);

        return self::SECTIONS[$section];
    }

    public function index(Request $request, string $section)
    {
        [$model, $status] = $this->section($request, $section);
        $request->validate(['q' => 'nullable|string|max:100', 'page' => 'integer|min:1']);
        $query = $model::query();
        if ($section === 'properties') {
            $query->with(['media' => fn ($media) => $media->where('type', 'image')]);
        }
        $columns = ['id', 'status'];
        $search = ['title'];
        if ($section === 'leads') {
            $columns = [...$columns, 'name', 'phone', 'message', 'notes', 'source', 'created_at',
                'property_id', 'vehicle_id', 'project_id'];
            $query->with(['property:id,title', 'vehicle:id,title', 'project:id,title']);
            $search = ['name', 'phone'];
        } else {
            $columns = [...$columns, 'title', 'is_published', 'is_featured', 'views_count'];
            if ($section !== 'projects') {
                $columns = [...$columns, 'code', 'is_archived'];
                $search[] = 'code';
            }
        }
        if ($request->filled('q')) {
            $query->whereAny($search, 'like', '%'.$request->input('q').'%');
        }
        $counts = [];
        foreach (self::SECTIONS as $key => [$class]) {
            $counts[$key] = $class::count();
        }
        $page = $query->latest('id')->paginate(12, $columns);
        if ($section === 'properties') {
            $page->through(function (Property $property) {
                $cover = $property->coverImage();
                $property->unsetRelation('media');

                return $property->toArray() + [
                    'thumbnail' => $cover?->thumbUrl(),
                    'image' => $cover?->url(),
                ];
            });
        }

        return response()->json([
            'counts' => $counts, 'statuses' => $status::options(),
            'rows' => $page->items(), 'pages' => $page->lastPage(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, string $section, int $id)
    {
        [$model, $status] = $this->section($request, $section);
        $rules = $section === 'leads'
            ? ['notes' => 'nullable|string|max:5000']
            : ['is_published' => 'sometimes|boolean', 'is_featured' => 'sometimes|boolean'];
        $archive = in_array($section, ['properties', 'vehicles'], true);
        if ($archive) {
            $rules['is_archived'] = 'sometimes|boolean';
        }
        $data = $request->validate(['status' => ['required', Rule::enum($status)]] + $rules);
        if ($archive && $data['status'] !== 'sold') {
            $data['is_archived'] = false;
        }
        $model::findOrFail($id)->update($data);

        return response()->json(['saved' => true]);
    }
}
