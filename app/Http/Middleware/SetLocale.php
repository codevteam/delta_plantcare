<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $supported = ['fa', 'en', 'ar', 'de', 'fr'];
        $requested = $request->query('lang');
        if (! $request->user() && in_array($requested, $supported, true)) {
            $request->session()->put('locale', $requested);
        }

        $locale = $request->user()?->settings?->locale ?: $request->session()->get('locale', 'fa');
        App::setLocale(in_array($locale, $supported, true) ? $locale : 'fa');

        return $next($request);
    }
}
