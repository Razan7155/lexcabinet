<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = session('locale') ?? $request->user()?->locale ?? Setting::get('langue_defaut', 'fr');
        if (!in_array($locale, ['fr', 'ar', 'en'], true)) $locale = 'fr';
        app()->setLocale($locale);
        Carbon::setLocale($locale);
        return $next($request);
    }
}
