<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    /**
     * Handle an incoming request:
     * 1. Disconnect inactive accounts (aktif = false).
     * 2. Force password change (harus_ganti_password = true) to /profile.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($user->aktif === false) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect()->route('login')
                ->with('error', 'Akun Anda dinonaktifkan. Hubungi admin.');
        }

        if ($user->harus_ganti_password) {
            $isAllowedRoute = $request->routeIs('profile', 'logout')
                || $request->is('profile', 'logout', 'livewire/*');

            if (! $isAllowedRoute) {
                return redirect()->route('profile')
                    ->with('force_password_change', 'Demi keamanan, silakan buat kata sandi baru Anda');
            }
        }

        return $next($request);
    }
}
