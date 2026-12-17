<?php

use App\Models\Event;
use App\Models\TicketCategory;

it('expose price_from au format { amount, currency }', function () {
    $event = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($event)->create(['price' => 15000]);
    TicketCategory::factory()->for($event)->create(['price' => 25000]);

    $this->getJson('/api/v2/events')
        ->assertOk()
        ->assertJsonPath('data.0.price_from', ['amount' => 15000, 'currency' => 'XOF']);
});

it('expose amount comme un entier', function () {
    $event = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($event)->create(['price' => 7500]);

    $amount = $this->getJson('/api/v2/events')->json('data.0.price_from.amount');

    expect($amount)->toBeInt()->toBe(7500);
});

it('expose le prix des catégories au format { amount, currency } dans le détail', function () {
    $event = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($event)->create(['price' => 10000]);

    $this->getJson("/api/v2/events/{$event->id}")
        ->assertOk()
        ->assertJsonPath('data.ticket_categories.0.price', ['amount' => 10000, 'currency' => 'XOF']);
});

it('renvoie price_from null pour un événement sans catégorie', function () {
    Event::factory()->published()->upcoming()->create();

    $this->getJson('/api/v2/events')
        ->assertOk()
        ->assertJsonPath('data.0.price_from', null);
});

it('réutilise la validation de la v1', function (string $query, string $champ) {
    $this->getJson("/api/v2/events?$query")
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonValidationErrors($champ);
})->with([
    'tri interdit' => ['sort=password', 'sort'],
    'filtre inconnu' => ['filter[organizer_id]=1', 'filter'],
    'per_page trop grand' => ['per_page=101', 'per_page'],
]);

it('réutilise les filtres et le tri de la v1', function () {
    $cher = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($cher)->create(['price' => 30000]);
    $pasCher = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($pasCher)->create(['price' => 5000]);

    $this->getJson('/api/v2/events?sort=price')
        ->assertOk()
        ->assertJsonPath('data.0.id', $pasCher->id)
        ->assertJsonPath('data.1.id', $cher->id);
});

it('renvoie une 404 pour un brouillon', function () {
    $event = Event::factory()->draft()->upcoming()->create();

    $this->getJson("/api/v2/events/{$event->id}")->assertNotFound();
});

it('garde la v1 inchangée : prix en chaîne', function () {
    $event = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($event)->create(['price' => 15000]);

    expect($this->getJson('/api/v1/events')->json('data.0.price_from'))->toBeString();
});
