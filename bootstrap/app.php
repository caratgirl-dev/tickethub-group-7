<?php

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
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null; // le web garde le comportement par défaut de Laravel
            }

            if ($e instanceof HttpResponseException) {
                return null; // la réponse est déjà construite, on la laisse passer
            }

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
                $body = [
                    'type' => 'about:blank',
                    'title' => Response::$statusTexts[$status] ?? 'Error',
                    'status' => $status,
                ];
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
                'Content-Type' => 'application/problem+json',
            ]);
        });

    })->create();
