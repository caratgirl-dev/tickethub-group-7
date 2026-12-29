<?php

namespace App\Http\Controllers\Api\V2;

use App\Actions\ListPublishedEvents;
use App\Actions\ShowPublishedEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListEventsRequest;
use App\Http\Resources\V2\EventResource;
use App\Models\Event;
use App\Support\CacheKey;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class EventController extends Controller
{
    /**
     * Lister les événements publiés à venir (v2).
     *
     * Mêmes paramètres que la v1. Les prix sont au format `{ amount, currency }`.
     */
    public function index(ListEventsRequest $request, ListPublishedEvents $action): JsonResponse
    {
        $key = CacheKey::for('events:v2:list', $request->validated());

        $data = Cache::tags(['events'])->remember(
            $key,
            now()->addMinutes(10),
            fn () => EventResource::collection(
                $action->handle($request->filters(), $request->perPage())
            )->response()->getData(true),
        );

        return response()->json($data);
    }

    /**
     * Afficher le détail d'un événement publié (v2).
     */
    public function show(Event $event, ShowPublishedEvent $action): JsonResponse
    {
        $data = Cache::tags(['events'])->remember(
            "events:v2:show:{$event->id}",
            now()->addSeconds(30),
            fn () => (new EventResource($action->handle($event)))->response()->getData(true),
        );

        return response()->json($data);
    }
}
