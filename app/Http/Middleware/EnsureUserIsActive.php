<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('home')->withErrors([
                'login' => 'Akun tidak aktif. Hubungi administrator.',
            ]);
        }

        if ($user?->must_change_password && ! $request->routeIs('password.change', 'password.update', 'logout')) {
            return redirect()->route('password.change');
        }

        $sessionRoleCode = $request->session()->get('smart_village_role_code');
        if ($user && is_string($sessionRoleCode) && $sessionRoleCode !== '' && ! $user->hasRole($sessionRoleCode)) {
            $request->session()->forget([
                'smart_village_role', 'smart_village_role_code', 'smart_village_user_id',
                'smart_village_user_name', 'smart_village_user_email',
            ]);

            return redirect()->route('home')->withErrors(['login' => 'Hak akses akun berubah. Silakan masuk kembali.']);
        }

        return $next($request);
    }
}
