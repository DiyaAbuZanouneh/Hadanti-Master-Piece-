<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Saves the language the signed-in user browses in, which their emails are then written in
class RememberLocale
{
    private const LANGS = ['ar', 'en'];

    // The site sends exactly "ar" or "en"; a browser's own longer list is ignored
    public static function fromRequest(Request $request): ?string
    {
        $lang = $request->header('Accept-Language');

        return in_array($lang, self::LANGS, true) ? $lang : null;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // asked after the request, when the route's own auth has found the user
        $user = $request->user();
        $lang = self::fromRequest($request);

        if ($user && $lang && $user->locale !== $lang) {
            $user->forceFill(['locale' => $lang])->saveQuietly();
        }

        return $response;
    }
}
