<?php

use App\Models\Event;
use App\Models\TicketCategory;

it('trie par date de début par défaut', function () {
    $later = Event::factory()->published()->create(['starts_at' => now()->addMonth()]);
    $sooner = Event::factory()->published()->create(['starts_at' => now()->addDay()]);

    $this->getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonPath('data.0.id', $sooner->id)
        ->assertJsonPath('data.1.id', $later->id);
});

it('trie par titre décroissant', function () {
    $alpha = Event::factory()->published()->upcoming()->create(['title' => 'Alpha']);
    $zulu = Event::factory()->published()->upcoming()->create(['title' => 'Zulu']);

    $this->getJson('/api/v1/events?sort=-title')
        ->assertOk()
        ->assertJsonPath('data.0.id', $zulu->id)
        ->assertJsonPath('data.1.id', $alpha->id);
});

it('trie par prix minimum et expose price_from', function () {
    $cher = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($cher)->create(['price' => 20000]);
    TicketCategory::factory()->for($cher)->create(['price' => 15000]);

    $pasCher = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($pasCher)->create(['price' => 5000]);

    $response = $this->getJson('/api/v1/events?sort=price')->assertOk();

    expect($response->json('data.0.id'))->toBe($pasCher->id)
        ->and($response->json('data.1.id'))->toBe($cher->id)
        ->and((float) $response->json('data.1.price_from'))->toBe(15000.0);
});

it('refuse les tris non autorisés', function (string $sort) {
    $this->getJson('/api/v1/events?sort='.urlencode($sort))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('sort');
})->with([
    'colonne sensible' => 'password',
    'injection SQL' => 'id;DROP TABLE users',
    'colonne non prévue' => 'created_at',
]);

it('renvoie toujours le même ordre pour deux événements à la même date', function () {
    $date = now()->addWeek()->startOfHour();
    $premier = Event::factory()->published()->create(['starts_at' => $date]);
    $second = Event::factory()->published()->create(['starts_at' => $date]);

    $this->getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonPath('data.0.id', $premier->id)
        ->assertJsonPath('data.1.id', $second->id);
});
