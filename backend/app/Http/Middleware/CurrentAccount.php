<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CurrentAccount
{
    public function handle(Request $request, \Closure $next)
    {
        $user = $request->user();
        if ($user && (! $user->is_active ||
            ! hash_equals($user->sessionVersion(), (string) $request->session()->get('account_version')))) {
            Auth::logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if (! $request->is('office-api/session', 'office-api/logout')) {
                return $request->expectsJson() ? response()->json([], 401) : redirect('/admin/login');
            }
        }

        return $next($request);
    }
}
