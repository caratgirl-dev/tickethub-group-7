<?php

namespace App\Http\Middleware;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Annonce la fin de vie de la v1 sur toutes ses réponses, erreurs comprises.
 *
 * - Deprecation (RFC 9745) : date de dépréciation, en timestamp Unix précédé de @
 * - Sunset (RFC 8594) : date de suppression, au format HTTP
 * - Link : adresse de la version qui la remplace
 */
class DeprecateApiV1
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Placé en tête de tout le groupe api : on n'agit que sur la v1
        if (! $request->is('api/v1/*')) {
            return $response;
        }

        $deprecatedAt = CarbonImmutable::parse(config('api.v1_deprecated_at'), 'UTC');
        $sunsetAt = CarbonImmutable::parse(config('api.v1_sunset_at'), 'UTC');

        $response->headers->set('Deprecation', '@'.$deprecatedAt->getTimestamp());
        $response->headers->set('Sunset', $sunsetAt->toRfc7231String());
        $response->headers->set('Link', '<'.config('api.v1_successor').'>; rel="successor-version"');

        return $response;
    }
}
