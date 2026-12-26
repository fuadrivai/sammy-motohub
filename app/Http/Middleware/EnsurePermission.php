<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        abort_unless($user?->is_active && $permissions !== [], 403);

        foreach ($permissions as $permission) {
            abort_unless($user->hasPermission($permission), 403);
        }

        return $next($request);
    }
}
