<?php

it('refuse les paramètres invalides', function (string $query, string $champ) {
    $this->getJson("/api/v1/events?$query")
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonValidationErrors($champ);
})->with([
    'tri interdit' => ['sort=password', 'sort'],
    'tri injecté' => ['sort='.urlencode('id;DROP TABLE users'), 'sort'],
    'catégorie inconnue' => ['filter[category]=cinema', 'filter.category'],
    'filtre inconnu' => ['filter[organizer_id]=1', 'filter'],
    'date invalide' => ['filter[starts_after]=hier', 'filter.starts_after'],
    'dates inversées' => ['filter[starts_after]=2027-02-01&filter[starts_before]=2027-01-01', 'filter.starts_before'],
    'budget négatif' => ['filter[price_max]=-5', 'filter.price_max'],
    'budget non numérique' => ['filter[price_max]=cher', 'filter.price_max'],
    'disponibilité non booléenne' => ['filter[available]=peut-etre', 'filter.available'],
    'recherche trop courte' => ['q=ja', 'q'], // BIL-203
    'per_page à zéro' => ['per_page=0', 'per_page'],
    'per_page trop grand' => ['per_page=101', 'per_page'],
]);
