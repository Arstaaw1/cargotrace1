<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request and set the active application locale.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supportedLocales = ['id', 'en'];

        // Priority: Session -> Cookie -> Authenticated User preference -> Config default ('id')
        $locale = Session::get('locale');

        if (!$locale && $request->hasCookie('cargo_locale')) {
            $locale = $request->cookie('cargo_locale');
        }

        if (!$locale && auth()->check() && !empty(auth()->user()->locale)) {
            $locale = auth()->user()->locale;
        }

        if (!$locale || !in_array($locale, $supportedLocales)) {
            $locale = config('app.locale', 'id');
        }

        App::setLocale($locale);

        return $next($request);
    }
}
