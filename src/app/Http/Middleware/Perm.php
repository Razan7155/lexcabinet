<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Vérifie une permission fine (ex. clients.edit) pour l'utilisateur interne connecté. */
class Perm
{
    public function handle(Request $request, Closure $next, string $perm)
    {
        abort_unless($request->user()?->isStaff() && $request->user()->allows($perm), 403);
        return $next($request);
    }
}
