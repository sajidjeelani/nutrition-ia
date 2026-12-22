<?php

namespace App\Support;

use Illuminate\Http\Request;

class LocaleUrl
{
    public static function for(Request $request, string $locale): string
    {
        abort_unless(array_key_exists($locale, config('localization.supported')), 404);

        $route = $request->route();
        $name = $route?->getName();
        // Secret-bearing one-time POST responses cannot be replayed by a locale GET.
        if (in_array($name, ['identity.mfa.confirm','identity.mfa.change'], true)) {
            return route('identity.mfa.show', ['locale'=>$locale], false);
        }
        // View routes include internal defaults such as view/status. Only URL
        // placeholders belong in the translated route, never those defaults.
        $parameters = array_intersect_key(
            $route?->parameters() ?? [],
            array_flip($route?->parameterNames() ?? []),
        );
        $parameters['locale'] = $locale;
        $url = $name ? route($name, $parameters, false) : route('ui-kit', ['locale' => $locale], false);

        // Keep query filters on the same named page. Never accept an external return URL.
        $query = $request->getQueryString();

        return $url.($query ? '?'.$query : '');
    }
}
