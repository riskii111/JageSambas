<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Memastikan pengguna yang login memiliki salah satu peran yang diizinkan.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $normalizedRoles = $roles;
        if (in_array('admin_bpbd', $roles, true) || in_array('admin', $roles, true)) {
            $normalizedRoles[] = 'admin_bpbd';
            $normalizedRoles[] = 'admin';
        }

        if (! $user->is_active || ! in_array($user->role, $normalizedRoles, true)) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}
