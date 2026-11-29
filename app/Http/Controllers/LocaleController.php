<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;

class LocaleController extends Controller
{
    /**
     * Switch active application locale and persist to session & cookie.
     */
    public function switch(string $locale): RedirectResponse
    {
        if (!in_array($locale, ['id', 'en'])) {
            $locale = config('app.fallback_locale', 'id');
        }

        Session::put('locale', $locale);
        Cookie::queue('cargo_locale', $locale, 60 * 24 * 365); // 1 year cookie
        app()->setLocale($locale);

        return redirect()->back();
    }
}
