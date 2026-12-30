<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Exige l'en-tête Idempotency-Key (400 sinon).
 */
class RequireIdempotencyKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if (! is_string($key) || trim($key) === '' || strlen($key) > 255) {
            throw new BadRequestHttpException(
                "L'en-tête Idempotency-Key est obligatoire (255 caractères au plus)."
            );
        }

        return $next($request);
    }
}
