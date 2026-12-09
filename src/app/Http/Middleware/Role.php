<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Restreint l'accès aux rôles indiqués et déconnecte les comptes désactivés (vérification côté serveur). */
class Role
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if ($user && !$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['email' => __('Ce compte est désactivé.')]);
        }
        abort_unless($user && in_array($user->role, $roles, true), 403);
        return $next($request);
    }
}
