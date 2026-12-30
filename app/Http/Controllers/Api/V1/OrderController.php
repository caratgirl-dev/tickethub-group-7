<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\PurchaseTickets;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    /**
     * Acheter des billets.
     *
     * Réservé aux clients. L'en-tête `Idempotency-Key` est obligatoire (400 sinon) :
     * renvoyer la même clé renvoie la même commande, sans nouvel achat.
     * Répond 409 s'il ne reste pas assez de places.
     */
    public function store(StoreOrderRequest $request, PurchaseTickets $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $order = $action->handle(
            $user,
            (int) $request->validated('ticket_category_id'),
            $request->validated('holders'),
            $request->idempotencyKey(),
            $request->fingerprint(),
        );

        $response = (new OrderResource($order))->response()->setStatusCode(201);

        // Indique au client qu'il s'agit d'un renvoi d'une commande déjà créée
        if (! $order->wasRecentlyCreated) {
            $response->header('Idempotent-Replayed', 'true');
        }

        return $response;
    }
}
