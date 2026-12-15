<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\IssueApiToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateTokenRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TokenController extends Controller
{
    /**
     * Obtenir un jeton d'accès.
     *
     * Les organisateurs reçoivent l'ability `events:write`. Limité à 5 tentatives par minute.
     *
     * @unauthenticated
     */
    public function store(CreateTokenRequest $request, IssueApiToken $action): JsonResponse
    {
        $token = $action->handle(
            $request->validated('email'),
            $request->validated('password'),
            $request->validated('device_name'),
        );

        return response()->json(['token' => $token], 201);
    }

    /**
     * Révoquer le jeton utilisé pour cette requête.
     */
    public function destroy(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
