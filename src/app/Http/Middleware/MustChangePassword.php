<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Force le changement du mot de passe provisoire avant toute autre action. */
class MustChangePassword
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && $u->must_change_password && !$request->routeIs('profile.edit', 'profile.update', 'logout', 'lang')) {
            return redirect()->route('profile.edit');
        }
        return $next($request);
    }
}
