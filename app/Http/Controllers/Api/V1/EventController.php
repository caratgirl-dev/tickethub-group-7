<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ListPublishedEvents;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListEventsRequest;
use App\Http\Resources\EventResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EventController extends Controller
{
    public function index(ListEventsRequest $request, ListPublishedEvents $action): AnonymousResourceCollection
    {
        return EventResource::collection($action->handle($request->perPage()));
    }
}
