<?php

declare(strict_types=1);

namespace BlueprintPhp\Laravel\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * API locale negotiation: authenticated user's `language` → Accept-Language
 * header, constrained to the supported locales (falls back to app default).
 * Alias: `localize` (attach to the API group; web uses `set.locale`).
 *
 * The header is parsed as browsers send it — `ar-EG,ar;q=0.9,en;q=0.8` picks
 * `ar` — trying each language in quality order, first as-is, then by its
 * primary subtag (`en-US` → `en`).
 */
class Localize
{
    public function handle(Request $request, Closure $next)
    {
        $supported = config('blueprint.supported_locales', ['en', 'ar']);

        $userLocale = auth('api')->user()?->language;

        $locale = is_string($userLocale) && in_array($userLocale, $supported, true)
            ? $userLocale
            : $this->negotiate($request, $supported);

        app()->setLocale($locale ?? config('app.locale'));

        return $next($request);
    }

    /**
     * The best supported locale the Accept-Language header asks for, or null.
     *
     * @param  array<int, string>  $supported
     */
    private function negotiate(Request $request, array $supported): ?string
    {
        if (blank($request->header('Accept-Language'))) {
            return null;
        }

        // Symfony returns the languages ordered by q-value, normalised to `en_US`.
        foreach ($request->getLanguages() as $language) {
            foreach ([$language, str_replace('_', '-', $language), strtolower(strtok($language, '_'))] as $candidate) {
                if (in_array($candidate, $supported, true)) {
                    return $candidate;
                }
            }
        }

        return null;
    }
}
