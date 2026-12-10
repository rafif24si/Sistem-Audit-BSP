<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->trashed()) {
            \Illuminate\Support\Facades\Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda telah dinonaktifkan. Silakan hubungi Super Admin.',
            ]);
        }

        // Super Admin memiliki akses penuh tanpa terkecuali
        if ($user->role === 'super_admin') {
            return $next($request);
        }

        // PJS jabatan manajerial/pimpinan yang masih aktif mewarisi wewenang rute manager_spi atau rute peran PJS-nya
        if ($user->is_pjs_active && ! $user->isDepartmentScoped() && ! empty($user->pjs_role) && ! in_array($user->pjs_role, ['super_admin', 'auditee'], true)) {
            if (in_array('manager_spi', $roles, true) || in_array($user->pjs_role, $roles, true)) {
                return $next($request);
            }
        }

        if (! in_array($user->role, $roles)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
