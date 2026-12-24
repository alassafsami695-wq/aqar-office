<?php

namespace App\Http\Middleware;

use App\Support\Platform;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgencyHost
{
    private function dispatch(Request $request, \Closure $next)
    {
        $section = $request->segment(3);
        if ($request->is('api/v1/*') && in_array($section, ['properties', 'vehicles', 'projects'], true)) {
            abort_unless(Settings::get('enable_'.$section), 404);
        }

        return $next($request);
    }

    public function handle(Request $request, \Closure $next)
    {
        $central = config('platform.host');
        $panel = $request->is('super', 'super/*');
        if (! $central) {
            abort_if($panel || $request->is('support-login'), 404);

            return $this->dispatch($request, $next);
        }
        $host = strtolower(explode(':', $request->headers->get('host', ''))[0]);
        $mount = null;
        if ($request->hasHeader('X-Agency')) {
            $key = config('platform.proxy_key');
            abort_unless($key && hash_equals($key, (string) $request->header('X-Platform-Key')), 403);
            $target = strtolower($request->header('X-Agency'));
            if (str_contains($target, '/')) {
                [$base,$mount] = explode('/', $target, 2);
                abort_unless($base === config('platform.main') && preg_match('/^[a-z0-9-]+$/D', $mount)
                    && ($request->is('api/v1/*') || ($request->isMethod('GET') && $request->is('storage/*'))), 403);
            } else {
                abort_unless($request->isMethod('GET') && $request->is('api/v1/*', 'office-api/session'), 403);
            }
            $host = strtolower($request->header('X-Agency'));
        }
        $local = app()->environment('local') && $central === 'panel.localhost'
            && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
            && in_array($host, ['localhost', '127.0.0.1', 'panel.localhost'], true);
        if ($local && $host === '127.0.0.1') {
            $host = 'localhost';
        }
        abort_unless(($host === $central) === $panel, 404);
        config(['session.domain' => null, 'session.cookie' => ($local ? 'local_aqar_' : '__Host-aqar_').substr(hash('sha256', $host), 0, 16),
            'session.secure' => ! $local, 'session.path' => '/', 'session.same_site' => 'lax']);
        if ($panel) {
            config(['session.driver' => 'file', 'cache.default' => 'file']);
        } else {
            $agency = Platform::table('agencies')->where($mount !== null ? 'mount' : 'domain', $mount ?? $host)->first();
            abort_unless($agency, 404);
            abort_unless($agency->state === 'active' && (! $agency->expires || $agency->expires >= today()->toDateString()), 403);
            Platform::connect($agency);
            $request->attributes->set('agency', $agency);
        }

        $response = $this->dispatch($request, $next);
        if ($mount && $response instanceof JsonResponse) {
            $data = $response->getData(true);
            if (is_array($data)) {
                array_walk_recursive($data, function (&$value) use ($mount) {
                    if (is_string($value) && str_starts_with($value, '/storage/')) {
                        $value = '/'.$mount.$value;
                    }
                });
                $response->setData($data);
            }
        }

        return $response;
    }
}
