<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * Usage: ->middleware('perm:company_documents,create')
     */
    public function handle(Request $request, Closure $next, string $module, string $action): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'يجب تسجيل الدخول أولاً.');
        }

        if (! $user->allowed($module, $action)) {
            abort(403, 'لا تملك صلاحية لهذا الإجراء.');
        }

        return $next($request);
    }
}
