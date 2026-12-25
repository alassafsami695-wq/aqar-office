<?php

namespace App\Http\Controllers;

use App\Enums\{LeadStatus, ProjectStatus, PropertyStatus, VehicleStatus};
use App\Models\{Lead, Project, Property, Vehicle};
use App\Support\OfficeAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Models\User;
use App\Support\Platform;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
            'mfa' => (bool) $user?->mfa_secret,
            'name' => $user?->is_active && $user->isAdmin() ? $user->name : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $code = is_string($request->otp) ? $request->otp : '';
        abort_unless(Auth::attemptWhen($credentials + ['is_active' => true, 'role' => 'admin'],
            fn (User $user) => OfficeAccess::verify($user, $code)), 401);
        $request->session()->regenerate();

        return $this->session($request);
    }

    public function authenticator(Request $request)
    {
        $this->requireAdmin($request);
        $user = $request->user();
        $data = $request->validate(['password' => 'required|string|current_password', 'otp' => 'nullable|string|max:64']);
        $code = $data['otp'] ?? '';
        $authenticator = new \PragmaRX\Google2FA\Google2FA();
        $result = [];
        if ($user->mfa_secret) {
            abort_unless(OfficeAccess::verify($user, $code), 422);
            $user->mfa_secret = $user->mfa_recovery = null;
            $user->last_otp = 0;
        } elseif ($code === '') {
            $secret = $authenticator->generateSecretKey(32);
            $request->session()->put('enrollment', [
                'version' => $user->sessionVersion(), 'secret' => encrypt($secret), 'expires' => time() + 300,
            ]);

            return response()->json(['secret' => $secret])->header('Cache-Control', 'no-store');
        } else {
            $pending = $request->session()->get('enrollment');
            abort_unless($pending && $pending['expires'] >= time() && $pending['version'] === $user->sessionVersion(), 422);
            $step = $authenticator->verifyKeyNewer(decrypt($pending['secret']), $code, 0, 1);
            abort_unless(is_int($step), 422);
            $user->mfa_secret = $pending['secret'];
            $user->last_otp = $step;
            $result['recovery'] = bin2hex(random_bytes(16));
            $user->mfa_recovery = hash('sha256', $result['recovery']);
        }
        $user->save();
        $request->session()->forget('enrollment');
        $request->session()->put('account_version', $user->sessionVersion());

        return response()->json($result + ['enabled' => (bool) $user->mfa_secret])->header('Cache-Control', 'no-store');
    }

    public function forgot(Request $request)
    {
        $email = $request->validate(['email' => 'required|email|max:190'])['email'];
        try {
            OfficeAccess::send($email, Platform::frontendUrl(public: false));
        } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface) {
            // Keep the response independent of whether this address exists.
            logger()->warning('Office recovery email delivery failed.');
        }

        return response()->noContent();
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:190',
            'token' => 'required|string|max:128',
            'password' => ['required', 'string', 'confirmed', 'max:72', \Illuminate\Validation\Rules\Password::min(12)->letters()->numbers()],
        ]);
        $result = DB::transaction(function () use ($data) {
            User::where('email', $data['email'])->lockForUpdate()->first();

            return Password::reset($data + ['is_active' => true], function (User $user, string $password) {
                $user->email_verified_at = now();
                $user->password = $password;
                $user->setRememberToken(Str::random(60));
                $user->save();
                event(new \Illuminate\Auth\Events\PasswordReset($user));
            });
        });
        abort_unless($result === Password::PASSWORD_RESET, 422);

        return $this->logout($request);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->session($request);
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
        $request->validate([
            'q' => 'nullable|string|max:100',
            'page' => 'integer|min:1',
            'status' => ['nullable', Rule::enum($status)],
        ]);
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
                $columns = [...$columns, 'code', 'is_archived', 'listing_type', 'is_rented'];
                $search[] = 'code';
            }
        }
        if ($request->filled('q')) {
            $query->whereAny($search, 'like', '%'.$request->input('q').'%');
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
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
            'rows' => $page->items(), 'pages' => $page->lastPage(), 'total' => $page->total(),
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
            $rules['is_rented'] = 'sometimes|boolean';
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
