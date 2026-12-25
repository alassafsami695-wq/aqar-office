<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Platform;
use App\Support\Settings;
use App\Support\OfficeAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PlatformController extends Controller
{
    private function slugRules(): array
    {
        return ['required', 'regex:/^[a-z0-9](?:[a-z0-9-]{0,52}[a-z0-9])?$/', 'not_in:preview,designs,api,storage,super,admin,office-api,livewire,bridge,dashboard,platform,login,office,css,js,fonts,gateway'];
    }

    private function localPasswordOnly(Request $request): bool
    {
        return config('platform.local_password_only') === true
            && app()->environment('local')
            && $request->getHost() === 'panel.localhost'
            && ! $request->hasHeader('X-Agency')
            && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true);
    }

    private function operator(Request $request)
    {
        $operator = Platform::table('operators')->find($request->session()->get('operator'));
        if (! $operator || (! $this->localPasswordOnly($request) && empty($operator->mfa_secret))) {
            return null;
        }

        return hash_equals($this->version($operator, $request), (string) $request->session()->get('operator_version'))
            ? $operator : null;
    }

    private function version(object $operator, Request $request): string
    {
        $mode = $this->localPasswordOnly($request) ? 'local' : 'mfa';

        return hash('sha256', $mode.'|'.$operator->password.'|'.($operator->mfa_secret ?? ''));
    }

    private function consumeCode(object $operator, string $code): bool
    {
        if (empty($operator->mfa_secret) || ! preg_match('/^[0-9]{6}$/D', $code)) {
            return false;
        }
        $step = (new \PragmaRX\Google2FA\Google2FA())->verifyKeyNewer(
            decrypt($operator->mfa_secret), $code, (int) $operator->last_otp, 1
        );

        return is_int($step) && Platform::table('operators')->where('id', $operator->id)
            ->where('mfa_secret', $operator->mfa_secret)->where('password', $operator->password)
            ->where('last_otp', '<', $step)->update(['last_otp' => $step]) === 1;
    }

    public function index(Request $request)
    {
        $operator = $this->operator($request);

        if (config('platform.shared')) {
            $route = $request->header('X-Panel-Route');
            if ($operator && $route !== 'dashboard') {
                return redirect('/dashboard');
            }
            if (! $operator && $route !== 'root') {
                return redirect('/');
            }
        }

        if ($operator && $request->filled('office')) {
            $request->validate(['office' => 'integer|min:1']);
            $agency = Platform::table('agencies')->whereIn('state', ['active', 'suspended'])->find($request->query('office'));
            abort_unless($agency, 404);
            Platform::connect($agency);
            $settings = Settings::all();
            if (! $settings['font_family']) {
                $settings = match ($agency->design) {
                    'modern' => ['primary_color' => '#354bc6', 'accent_color' => '#10ab8a', 'background_color' => '#f5f8ff'],
                    'luxury' => ['primary_color' => '#785827', 'accent_color' => '#cfac68'],
                    default => [],
                } + $settings;
            }

            return response()->view('platform.appearance', [
                'agency' => $agency, 'settings' => $settings,
                'panel' => config('platform.shared') ? '/dashboard' : '/super',
                'publicUrl' => Platform::publicUrl($agency),
            ])->header('Cache-Control', 'private, no-store');
        }

        return response()->view('platform', $operator ? [
            'operator' => $operator,
            'agencies' => Platform::table('agencies')->latest('id')->get(),
            'events' => Platform::table('activity')->latest('id')->paginate(30)->fragment('activity'),
            'recent' => Platform::table('activity')->latest('id')->limit(4)->get(),
            'payments' => Platform::table('activity')->where('action', 'payment')->latest('id')
                ->paginate(30, ['*'], 'payments')->fragment('payments'),
            'totals' => Platform::table('activity')->where('action', 'payment')
                ->selectRaw('currency, SUM(amount) as total, COUNT(*) as entries')->groupBy('currency')->get(),
            'orders' => Platform::table('orders')->get(),
        ] : ['passwordOnly' => $this->localPasswordOnly($request)])->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request)
    {
        $action = $request->input('action');
        if ($action === 'login') {
            $request->validate(['email' => 'required|email', 'password' => 'required|string']);
            $operator = Platform::table('operators')->where('email', strtolower($request->email))->first();
            $code = is_string($request->otp) ? $request->otp : '';
            if (! $operator || ! Hash::check($request->password, $operator->password)
                || (! $this->localPasswordOnly($request) && ! $this->consumeCode($operator, $code))) {
                return redirect(config('platform.shared') ? '/' : '/super')->withErrors(['email' => 'تحقق من بيانات تسجيل الدخول.']);
            }
            $request->session()->regenerate();
            $request->session()->put('operator', $operator->id);
            $request->session()->put('operator_version', $this->version($operator, $request));

            return redirect(config('platform.shared') ? '/dashboard' : '/super');
        }
        $operator = $this->operator($request);
        abort_unless($operator, 403);
        if ($action === 'logout') {
            $request->session()->invalidate();

            return redirect(config('platform.shared') ? '/' : '/super');
        }
        $main = config('platform.main');
        $mount = null;
        if ($action === 'create' && $request->input('address', 'custom') !== 'custom') {
            $request->validate(['address' => 'required|in:path,subdomain', 'slug' => $this->slugRules()]);
            abort_unless($main, 422);
            abort_if(config('platform.shared') && $request->address !== 'path', 422);
            $mount = $request->address === 'path' ? $request->slug : null;
            $request->merge(['domain' => ($mount !== null ? 'office-' : '').$request->slug.'.'.$main]);
        }
        $domainRules = ['required', 'string', 'max:253'];
        // Existing offices are looked up by their registry key, which can be localhost.
        if (in_array($action, ['create', 'purchase'], true)) {
            $domainRules[] = 'regex:/^[a-zA-Z0-9.-]+\.[a-zA-Z]{2,63}$/';
        }
        $request->validate(['action' => 'required|in:create,purchase,plan,suspend,activate,payment,support,design,appearance,invite,revoke,address',
            'domain' => $domainRules]);
        $domain = strtolower($request->input('domain'));
        $request->merge(['domain' => $domain]);
        abort_unless(filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) && $domain !== config('platform.host') && $domain !== $main, 422);
        $query = Platform::table('agencies')->where('domain', $domain);
        $agency = $query->first();
        $event = ['operator' => $operator->email, 'action' => $action, 'domain' => $domain, 'created_at' => now()];
        if (in_array($action, ['create', 'plan'])) {
            $request->validate(['plan' => 'required|in:trial,monthly,yearly', 'expires' => 'nullable|date_format:Y-m-d|after_or_equal:today']);
            $start = today();
            if ($agency && $agency->expires && $agency->expires > $start->toDateString()) {
                $start = Carbon::parse($agency->expires);
            }
            $plan = ['plan' => $request->plan, 'expires' => $request->expires ?: (match ($request->plan) {
                'trial' => $start->addDays(14), 'monthly' => $start->addMonthNoOverflow(), 'yearly' => $start->addYearNoOverflow(),
            })->toDateString()];
        }
        if ($action === 'purchase') {
            abort_if($agency, 409);
            $this->purchase($request, $event);

            return redirect((config('platform.shared') ? '/dashboard' : '/super').'#domains')->with('notice', 'أُرسل الطلب. راجع حالته في قائمة طلبات التسجيل.');
        }
        if (in_array($action, ['design', 'create'], true)) {
            $request->validate(['design' => 'required|in:classic,luxury,modern']);
        }
        if ($action === 'create') {
            if (config('platform.shared') && $mount === null) {
                $request->validate(['domain' => [\Illuminate\Validation\Rule::in(config('platform.verified_domains'))]]);
            }
            abort_if($agency || ($mount !== null && Platform::table('agencies')->where('mount', $mount)->exists()), 409);
            $request->validate(['name' => 'required|string|max:150', 'email' => 'required|email|max:200']);
            abort_unless(OfficeAccess::mailConfigured(), 503);
            abort_unless(config('platform.shared') || config('platform.cpanel') && config('platform.user') && config('platform.token'), 503);
            $prefix = config('platform.prefix') ?? config('platform.user').'_';
            Platform::table('agencies')->insert($request->only('name', 'email', 'domain', 'design') + ['mount' => $mount] + $plan +
                ['database_name' => (config('platform.shared') ? 'shared-' : $prefix.'aq').bin2hex(random_bytes(6))]);
            Platform::table('activity')->insert($event);
            try {
                Platform::provision($query->first(), Str::random(48));
                $query->update(['state' => 'active']);
            } catch (\Throwable $e) {
                $query->update(['state' => 'failed']);
                logger()->error('Office provisioning failed.', ['exception_type' => $e::class]);

                return redirect(config('platform.shared') ? '/' : '/super')->withErrors(['database' => 'فشل تجهيز قاعدة البيانات. راجع سجل الخادم.']);
            }

            $agency = $query->first();
        }
        abort_unless($agency && in_array($agency->state, ['active', 'suspended']), 409);
        if ($action === 'appearance') {
            $color = ['required', 'string', 'regex:/^#[a-fA-F0-9]{6}$/D'];
            $values = $request->validate([
                'primary_color' => $color, 'accent_color' => $color,
                'background_color' => $color, 'dark_background_color' => $color,
                'font_family' => 'required|in:Cairo,Tajawal,Almarai',
                'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
                'design' => 'required|in:classic,luxury,modern',
            ]);
            Platform::connect($agency);
            unset($values['logo'], $values['design']);
            if ($request->hasFile('logo')) {
                $values['office_logo'] = $request->file('logo')->store('settings', 'public');
                abort_unless($values['office_logo'], 500);
            } elseif ($request->boolean('remove_logo')) {
                $values['office_logo'] = null;
            }
            Settings::setMany($values);
            $query->update(['design' => $request->design]);
            Platform::table('activity')->insert($event);

            return redirect((config('platform.shared') ? '/dashboard' : '/super').'?office='.$agency->id)
                ->with('notice', 'تم حفظ مظهر المكتب.');
        }
        if ($action === 'address') {
            abort_unless(config('platform.shared'), 404);
            $request->validate(['address' => 'required|in:path,custom', 'password' => 'required|string']);
            abort_unless(Hash::check($request->password, $operator->password), 403);
            if ($request->address === 'path') {
                $request->validate(['slug' => $this->slugRules()]);
                $mount = $request->slug;
                $newDomain = 'office-'.$mount.'.'.$main;
            } else {
                $request->validate(['custom' => ['required', 'string', 'max:253', 'regex:/^[a-z0-9.-]+\.[a-z]{2,63}$/D',
                    \Illuminate\Validation\Rule::in(config('platform.verified_domains'))]]);
                $newDomain = $request->custom;
            }
            abort_unless(filter_var($newDomain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) && $newDomain !== $main, 422);
            abort_if(Platform::table('agencies')->where('id', '!=', $agency->id)
                ->where(function ($other) use ($newDomain, $mount) {
                    $other->where('domain', $newDomain);
                    if ($mount !== null) {
                        $other->orWhere('mount', $mount);
                    }
                })->exists(), 409);
            \Illuminate\Support\Facades\DB::transaction(function () use ($agency, $domain, $newDomain, $mount, $event) {
                $record = Platform::table('agencies')->where('id', $agency->id)->where('domain', $domain);
                abort_unless($record->lockForUpdate()->first(), 409);
                $record->update(['domain' => $newDomain, 'mount' => $mount, 'ticket' => null]);
                Platform::table('activity')->insert($event);
            });

            return redirect('/dashboard#agencies')->with('notice', Platform::officeUrl((object) ['domain' => $newDomain, 'mount' => $mount]));
        }
        if (in_array($action, ['create', 'invite', 'revoke'], true)) {
            abort_unless($agency->state === 'active', 403);
            if ($action !== 'create') {
                Platform::connect($agency);
                Platform::table('activity')->insert($event);
            }
            $owner = User::where('email', $agency->email)->where('role', 'admin')
                ->whereNull('email_verified_at')->where('is_active', true)->first();
            if (! $owner) {
                return redirect(config('platform.shared') ? '/' : '/super')->withErrors(['invite' => 'لا توجد دعوة معلقة لهذا المكتب.']);
            }
            if ($action === 'revoke') {
                \Illuminate\Support\Facades\Password::deleteToken($owner);
                return redirect((config('platform.shared') ? '/dashboard' : '/super').'#agencies')->with('notice', 'أُلغي رابط الدعوة الحالي.');
            }
            try {
                $status = OfficeAccess::send($owner->email, Platform::officeUrl($agency), true);
            } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface) {
                return redirect(config('platform.shared') ? '/' : '/super')->withErrors(['mail' => 'المكتب موجود. تعذر إرسال الدعوة، أعد المحاولة لاحقاً.']);
            }

            return redirect((config('platform.shared') ? '/dashboard' : '/super').'#agencies')->with('notice', $status === \Illuminate\Support\Facades\Password::RESET_LINK_SENT
                ? 'أرسلت دعوة مالك المكتب.' : 'انتظر دقيقة قبل إعادة الإرسال.');
        }
        if ($action === 'design') {
            $event['action'] = 'design '.$agency->design.' -> '.$request->design;
            $query->update(['design' => $request->design]);
        }
        if ($action === 'payment') {
            $event += $request->validate(['amount' => 'required|numeric|decimal:0,2|min:0.01|max:999999999999', 'currency' => 'required|regex:/^[A-Z]{3}$/']);
        }
        Platform::table('activity')->insert($event);
        if ($action === 'support') {
            abort_unless($agency->state === 'active', 403);
            $token = Str::random(64);
            $query->update(['ticket' => hash('sha256', $token), 'requested_by' => $operator->email, 'deadline' => time() + 60]);

            $target = config('platform.shared') ? Platform::officeUrl($agency) : null;

            return response()->view('handoff', compact('domain', 'token', 'target'))->header('Cache-Control', 'no-store');
        }
        if ($action === 'plan') {
            $query->update($plan);
        }
        if (in_array($action, ['activate', 'suspend'])) {
            $query->update(['state' => $action === 'activate' ? 'active' : 'suspended', 'ticket' => null]);
        }

        [$section, $notice] = match ($action) {
            'payment' => ['payments', 'تم تسجيل الدفعة.'],
            'plan' => ['subscriptions', 'تم تحديث الاشتراك.'],
            'design' => ['agencies', 'تم حفظ تصميم الموقع.'],
            'suspend' => ['agencies', 'تم إيقاف المكتب.'],
            'activate' => ['agencies', 'تمت إعادة تفعيل المكتب.'],
        };

        return redirect((config('platform.shared') ? '/dashboard' : '/super').'#'.$section)->with('notice', $agency->name.' · '.$notice);
    }

    public function support(Request $request)
    {
        $agency = $request->attributes->get('agency');
        $request->validate(['ticket' => 'required|string|size:64']);
        $used = Platform::table('agencies')->where('id', $agency->id)
            ->where('ticket', hash('sha256', $request->ticket))->where('deadline', '>=', time())->update(['ticket' => null]);
        abort_unless($used, 403);
        $owner = User::where('email', $agency->email)->where('role', 'admin')->where('is_active', true)->firstOrFail();
        abort_if($owner->mfa_secret, 403);
        Platform::table('activity')->insert(['operator' => $agency->requested_by, 'action' => 'support-login '.$owner->email, 'domain' => $agency->domain, 'created_at' => now()]);
        Auth::login($owner);
        $request->session()->regenerate();

        return redirect('/admin');
    }

    private function purchase(Request $request, array $event): void
    {
        $request->validate(['confirm' => 'required|same:domain', 'approve' => 'accepted']);
        $user = config('platform.registrar');
        $contact = config('platform.contact');
        abort_unless($user && config('platform.api_key') && config('platform.ip') && is_file($contact), 503);
        $params = ['ApiUser' => $user, 'UserName' => $user, 'ApiKey' => config('platform.api_key'), 'ClientIp' => config('platform.ip'),
            'Command' => 'namecheap.domains.create', 'DomainName' => $request->domain, 'Years' => 1, 'IsPremiumDomain' => 'false'];
        foreach (json_decode(file_get_contents($contact), true, 512, JSON_THROW_ON_ERROR) as $key => $value) {
            foreach (['Registrant', 'Tech', 'Admin', 'AuxBilling'] as $role) {
                $params[$role.$key] = $value;
            }
        }
        $live = config('platform.live');
        $url = $live ? 'https://api.namecheap.com/xml.response' : 'https://api.sandbox.namecheap.com/xml.response';
        $order = ($live ? 'live/' : 'sandbox/').$request->domain;
        abort_unless(Platform::table('orders')->insertOrIgnore(['domain' => $order, 'status' => 'pending']), 409);
        Platform::table('activity')->insert($event);
        $result = Http::asForm()->withoutRedirecting()->timeout(45)->post($url, $params)->throw();
        $xml = simplexml_load_string($result->body(), 'SimpleXMLElement', LIBXML_NONET);
        $registration = $xml ? ($xml->xpath('//*[local-name()="DomainCreateResult"]')[0] ?? null) : null;
        $status = $registration !== null && strtolower((string) $registration['Registered']) === 'true'
            ? 'registered #'.(string) $registration['OrderID'] : 'review';
        Platform::table('orders')->where('domain', $order)->update(['status' => $status]);
    }
}
