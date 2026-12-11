<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Allow the request only when the signed-in user has one of the given roles.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'يجب تسجيل الدخول أولاً.');
        }

        if (! in_array($user->role ?? 'viewer', $roles, true)) {
            abort(403, 'لا تملك صلاحية لهذا الإجراء.');
        }

        return $next($request);
    }
}
