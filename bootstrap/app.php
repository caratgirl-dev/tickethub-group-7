<?php

use App\Exceptions\NotEnoughSeatsException;
use App\Http\Middleware\DeprecateApiV1;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);

        $middleware->api(prepend: [
            DeprecateApiV1::class,
        ]);

        $middleware->throttleApi(); // BIL-303
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($e instanceof HttpResponseException) {
                return null;
            }

            $headers = [];

            if ($e instanceof ValidationException) {
                $status = 422;
                $body = [
                    'type' => 'about:blank',
                    'title' => 'Unprocessable Content',
                    'status' => $status,
                    'detail' => 'Les données envoyées sont invalides.',
                    'errors' => $e->errors(),
                ];
            } elseif ($e instanceof AuthenticationException) {
                $status = 401;
                $body = [
                    'type' => 'about:blank',
                    'title' => 'Unauthorized',
                    'status' => $status,
                    'detail' => 'Authentification requise.',
                ];
            } elseif ($e instanceof HttpExceptionInterface) {
                $status = $e->getStatusCode();
                $headers = $e->getHeaders(); // garde Retry-After, X-RateLimit-*, Allow…
                $body = [
                    'type' => 'about:blank',
                    'title' => Response::$statusTexts[$status] ?? 'Error',
                    'status' => $status,
                ];

                // BIL-105 : le champ detail est présent sur toutes les erreurs
                $body['detail'] = match ($status) {
                    403 => 'Accès refusé.',
                    404 => 'Ressource introuvable.',
                    405 => 'Méthode non autorisée pour cette adresse.',
                    default => 'La requête a échoué.',
                };

                // BIL-404 : en-tête Idempotency-Key manquant
                if ($status === 400) {
                    $body['detail'] = $e->getMessage();
                }

                // BIL-303 : limitation de débit
                if ($status === 429) {
                    $body['detail'] = 'Trop de requêtes. Réessayez plus tard.';
                }

                // BIL-403 : plus assez de places
                if ($e instanceof NotEnoughSeatsException) {
                    $body['detail'] = $e->getMessage();
                    $body['remaining'] = $e->remaining;
                }
            } else {
                $status = 500;
                $body = [
                    'type' => 'about:blank',
                    'title' => 'Internal Server Error',
                    'status' => $status,
                    'detail' => 'Une erreur interne est survenue.',
                ];
            }

            return response()->json($body, $status, [
                ...$headers,
                'Content-Type' => 'application/problem+json',
            ]);
        });
    })->create();
