<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ListPublishedEvents;
use App\Actions\ShowPublishedEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListEventsRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EventController extends Controller
{
    /**
     * Lister les événements
     *
     * Retourne les événements publiés à venir, paginés. Le résultat peut être filtré
     * (ville, catégorie, dates, budget maximum, disponibilité), trié (starts_at, title, price)
     * et recherché par mots-clés (q).
     */
    #[Response(
        422,
        'Paramètre invalide (clé de filtre inconnue, catégorie ou date incorrecte, tri non autorisé, q trop court). Corps au format problem+json : `{"type": "about:blank", "title": "Unprocessable Content", "status": 422, "detail": "Les données envoyées sont invalides.", "errors": {"champ": ["message"]}}`',
        mediaType: 'application/problem+json',
        type: 'array{type: string, title: string, status: int, detail: string, errors: array<string, array<int, string>>}',
    )]
    public function index(ListEventsRequest $request, ListPublishedEvents $action): AnonymousResourceCollection
    {
        return EventResource::collection(
            $action->handle($request->filters(), $request->perPage())
        );
    }

    /**
     * Afficher un événement
     *
     * Retourne un événement publié avec son lieu et ses catégories de billets,
     * dont le nombre de places restantes.
     */
    #[Response(
        404,
        'Événement introuvable ou non publié. Corps au format problem+json : `{"type": "about:blank", "title": "Not Found", "status": 404}`',
        mediaType: 'application/problem+json',
        type: 'array{type: string, title: string, status: int}',
    )]
    public function show(Event $event, ShowPublishedEvent $action): EventResource
    {
        return new EventResource($action->handle($event));
    }
}
