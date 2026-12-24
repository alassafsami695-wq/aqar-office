<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Platform;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PlatformController extends Controller
{
    private function operator(Request $request)
    {
        return Platform::table('operators')->find($request->session()->get('operator'));
    }

    public function index(Request $request)
    {
        $operator = $this->operator($request);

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
        ] : [])->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request)
    {
        $action = $request->input('action');
        if ($action === 'login') {
            $request->validate(['email' => 'required|email', 'password' => 'required|string']);
            $operator = Platform::table('operators')->where('email', strtolower($request->email))->first();
            if (! $operator || ! Hash::check($request->password, $operator->password)) {
                return redirect('/super')->withErrors(['email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.']);
            }
            $request->session()->regenerate();
            $request->session()->put('operator', $operator->id);

            return redirect('/super');
        }
        $operator = $this->operator($request);
        abort_unless($operator, 403);
        if ($action === 'logout') {
            $request->session()->invalidate();

            return redirect('/super');
        }
        $main = config('platform.main');
        $mount = null;
        if ($action === 'create' && $request->input('address', 'custom') !== 'custom') {
            $request->validate(['address' => 'required|in:path,subdomain', 'slug' => ['required', 'regex:/^[a-z0-9](?:[a-z0-9-]{0,52}[a-z0-9])?$/', 'not_in:preview,designs,api,storage,super,admin,office-api,livewire,bridge']]);
            abort_unless($main, 422);
            $mount = $request->address === 'path' ? $request->slug : null;
            $request->merge(['domain' => ($mount !== null ? 'office-' : '').$request->slug.'.'.$main]);
        }
        $domainRules = ['required', 'string', 'max:253'];
        // Existing offices are looked up by their registry key, which can be localhost.
        if (in_array($action, ['create', 'purchase'], true)) {
            $domainRules[] = 'regex:/^[a-zA-Z0-9.-]+\.[a-zA-Z]{2,63}$/';
        }
        $request->validate(['action' => 'required|in:create,purchase,plan,suspend,activate,payment,support,design',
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

            return redirect('/super#domains')->with('notice', 'أُرسل الطلب. راجع حالته في قائمة طلبات التسجيل.');
        }
        if (in_array($action, ['design', 'create'], true)) {
            $request->validate(['design' => 'required|in:classic,luxury,modern']);
        }
        if ($action === 'create') {
            abort_if($agency, 409);
            $request->validate(['name' => 'required|string|max:150', 'email' => 'required|email|max:200', 'password' => 'required|string|min:12|max:72']);
            abort_unless(config('platform.cpanel') && config('platform.user') && config('platform.token'), 503);
            $prefix = config('platform.prefix') ?? config('platform.user').'_';
            Platform::table('agencies')->insert($request->only('name', 'email', 'domain', 'design') + ['mount' => $mount] + $plan +
                ['database_name' => $prefix.'aq'.bin2hex(random_bytes(6))]);
            Platform::table('activity')->insert($event);
            try {
                Platform::provision($query->first(), $request->password);
                $query->update(['state' => 'active']);
            } catch (\Throwable $e) {
                $query->update(['state' => 'failed']);
                report($e);

                return redirect('/super')->withErrors(['database' => 'فشل تجهيز قاعدة البيانات. راجع سجل الخادم.']);
            }

            return redirect('/super#agencies')->with('notice', 'تم إنشاء المكتب وقاعدة البيانات.');
        }
        abort_unless($agency && in_array($agency->state, ['active', 'suspended']), 409);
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

            return response()->view('handoff', compact('domain', 'token'))->header('Cache-Control', 'no-store');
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

        return redirect('/super#'.$section)->with('notice', $agency->name.' · '.$notice);
    }

    public function support(Request $request)
    {
        $agency = $request->attributes->get('agency');
        $request->validate(['ticket' => 'required|string|size:64']);
        $used = Platform::table('agencies')->where('id', $agency->id)
            ->where('ticket', hash('sha256', $request->ticket))->where('deadline', '>=', time())->update(['ticket' => null]);
        abort_unless($used, 403);
        $owner = User::where('email', $agency->email)->where('role', 'admin')->where('is_active', true)->firstOrFail();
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
