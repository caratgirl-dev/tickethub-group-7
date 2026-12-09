<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ListPublishedEvents;
use App\Actions\ShowPublishedEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListEventsRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EventController extends Controller
{
    public function index(ListEventsRequest $request, ListPublishedEvents $action): AnonymousResourceCollection
    {
        return EventResource::collection($action->handle($request->perPage()));
    }

    public function show(Event $event, ShowPublishedEvent $action): EventResource
    {
        return new EventResource($action->handle($event));
    }
}
