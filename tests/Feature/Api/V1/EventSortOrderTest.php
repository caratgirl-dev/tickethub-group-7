<?php

use App\Models\Event;
use App\Models\TicketCategory;

it('applique chaque tri autorisé dans le bon ordre', function (string $sort, array $attendu) {
    $creer = function (string $titre, int $jours, int $prix): int {
        $event = Event::factory()->published()->create([
            'title' => $titre,
            'starts_at' => now()->addDays($jours),
        ]);
        TicketCategory::factory()->for($event)->create(['price' => $prix]);

        return $event->id;
    };

    // Données choisies pour que chaque tri donne un ordre DIFFÉRENT
    $ids = [
        'A' => $creer('Charlie', 1, 3000),
        'B' => $creer('Alpha', 2, 1000),
        'C' => $creer('Bravo', 3, 2000),
    ];

    $obtenu = collect($this->getJson("/api/v1/events?sort={$sort}")->assertOk()->json('data'))
        ->pluck('id')
        ->all();

    expect($obtenu)->toBe(array_map(fn (string $lettre) => $ids[$lettre], $attendu));
})->with([
    'date croissante' => ['starts_at', ['A', 'B', 'C']],
    'date décroissante' => ['-starts_at', ['C', 'B', 'A']],
    'titre croissant' => ['title', ['B', 'C', 'A']],
    'titre décroissant' => ['-title', ['A', 'C', 'B']],
    'prix croissant' => ['price', ['B', 'C', 'A']],
    'prix décroissant' => ['-price', ['A', 'C', 'B']],
]);
