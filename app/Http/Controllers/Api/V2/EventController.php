<?php

namespace App\Http\Controllers\Api\V2;

use App\Actions\ListPublishedEvents;
use App\Actions\ShowPublishedEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListEventsRequest;
use App\Http\Resources\V2\EventResource;
use App\Models\Event;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EventController extends Controller
{
    /**
     * Lister les événements publiés à venir (v2).
     *
     * Mêmes filtres, tri, recherche et pagination que la v1.
     * Les prix sont au format `{ amount, currency }`.
     */
    public function index(ListEventsRequest $request, ListPublishedEvents $action): AnonymousResourceCollection
    {
        return EventResource::collection(
            $action->handle($request->filters(), $request->perPage())
        );
    }

    /**
     * Afficher le détail d'un événement publié (v2).
     */
    public function show(Event $event, ShowPublishedEvent $action): EventResource
    {
        return new EventResource($action->handle($event));
    }
}
