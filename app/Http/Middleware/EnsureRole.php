<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** `role:staff` (admin o empleado) o `role:admin`. */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role)
    {
        $user = $request->user();
        $ok = $user && $user->is_active && ($role === 'staff' ? $user->isStaff() : $user->role === $role);
        abort_unless($ok, 403, 'No tienes permiso para esta sección.');
        return $next($request);
    }
}
