<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureParentHasSetPassword
{
    // Blocks every signed-in parent workflow until the temporary password is replaced.
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->role === 'parent' && $user->must_change_password
            && ! $request->routeIs('parent.password.*', 'logout', 'language.switch', 'session.keep-alive')) {
            return to_route('parent.password.edit');
        }

        return $next($request);
    }
}
