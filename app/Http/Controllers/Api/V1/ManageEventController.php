<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CreateEvent;
use App\Actions\PublishEvent;
use App\Actions\UpdateEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreEventRequest;
use App\Http\Requests\Api\V1\UpdateEventRequest;
use App\Http\Resources\ManagedEventResource;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ManageEventController extends Controller
{
    /**
     * Créer un événement (en brouillon).
     *
     * Exige un jeton avec l'ability events:write.
     */
    public function store(StoreEventRequest $request, CreateEvent $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return (new ManagedEventResource($action->handle($user, $request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Modifier un événement.
     *
     * Réservé à son organisateur ou à un admin.
     */
    public function update(UpdateEventRequest $request, Event $event, UpdateEvent $action): ManagedEventResource
    {
        return new ManagedEventResource($action->handle($event, $request->validated()));
    }

    /**
     * Publier un événement.
     *
     * Exige au moins une catégorie de billets et une date de début future.
     */
    public function publish(Request $request, Event $event, PublishEvent $action): ManagedEventResource
    {
        Gate::authorize('publish', $event); // 403 si la Policy refuse

        return new ManagedEventResource($action->handle($event));
    }
}
