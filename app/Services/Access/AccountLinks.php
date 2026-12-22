<?php
namespace App\Services\Access;
use Illuminate\Http\Request;
use Illuminate\Routing\UrlGenerator;
final class AccountLinks
{
    public function url(string $route, array $parameters, bool $signed = false): string
    {
        $base = rtrim(config('app.url'), '/');
        $urls = new UrlGenerator(app('router')->getRoutes(), Request::create($base));
        $urls->forceRootUrl($base);
        $urls->forceScheme(parse_url($base, PHP_URL_SCHEME));
        $urls->setKeyResolver(fn () => config('app.key'));
        return $signed ? $urls->temporarySignedRoute($route, now()->addMinutes(config('account-mail.verification_minutes')), $parameters) : $urls->route($route, $parameters);
    }
}
