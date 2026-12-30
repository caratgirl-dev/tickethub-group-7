<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ListPublishedEvents;
use App\Actions\ShowPublishedEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListEventsRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Support\CacheKey;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class EventController extends Controller
{
    /**
     * Lister les événements publiés à venir.
     *
     * Filtres combinables, recherche plein texte, tri et pagination.
     * Réponse mise en cache 10 minutes, invalidée dès qu'un événement ou une catégorie change.
     */
    #[Response(
        422,
        'Paramètre invalide (clé de filtre inconnue, catégorie ou date incorrecte, tri non autorisé, q trop court). Corps au format problem+json : `{"type": "about:blank", "title": "Unprocessable Content", "status": 422, "detail": "Les données envoyées sont invalides.", "errors": {"champ": ["message"]}}`',
        mediaType: 'application/problem+json',
        type: 'array{type: string, title: string, status: int, detail: string, errors: array<string, array<int, string>>}',
    )]
    public function index(ListEventsRequest $request, ListPublishedEvents $action): JsonResponse
    {
        $key = CacheKey::for('events:v1:list', $request->validated());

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
     * Afficher le détail d'un événement publié.
     *
     * Mis en cache 30 secondes au plus : les places restantes changent à chaque achat.
     */
    #[Response(
        404,
        'Événement introuvable ou non publié. Corps au format problem+json : `{"type": "about:blank", "title": "Not Found", "status": 404, "detail": "Ressource introuvable."}`',
        mediaType: 'application/problem+json',
        type: 'array{type: string, title: string, status: int, detail: string}',
    )]
    public function show(Event $event, ShowPublishedEvent $action): JsonResponse
    {
        $data = Cache::tags(['events'])->remember(
            "events:v1:show:{$event->id}",
            now()->addSeconds(30),
            fn () => (new EventResource($action->handle($event)))->response()->getData(true),
        );

        return response()->json($data);
    }
}
