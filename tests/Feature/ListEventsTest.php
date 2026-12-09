<?php

use App\Models\Event;
use Illuminate\Support\Facades\DB;

it('liste uniquement les événements publiés à venir', function () {
    $visible = Event::factory()->published()->upcoming()->create();
    Event::factory()->draft()->upcoming()->create();
    Event::factory()->cancelled()->upcoming()->create();
    Event::factory()->published()->past()->create();

    $this->getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $visible->id);
});

it('trie les événements par date de début', function () {
    $later = Event::factory()->published()->create(['starts_at' => now()->addMonth()]);
    $sooner = Event::factory()->published()->create(['starts_at' => now()->addDay()]);

    $this->getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonPath('data.0.id', $sooner->id)
        ->assertJsonPath('data.1.id', $later->id);
});

it('respecte le paramètre per_page', function () {
    Event::factory()->published()->upcoming()->count(8)->create();

    $this->getJson('/api/v1/events?per_page=5')
        ->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('meta.per_page', 5)
        ->assertJsonPath('meta.total', 8);
});

it('utilise 15 éléments par page par défaut', function () {
    Event::factory()->published()->upcoming()->count(20)->create();

    $this->getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonCount(15, 'data');
});

it('rejette un per_page invalide', function ($value) {
    $this->getJson("/api/v1/events?per_page={$value}")->assertStatus(422);
})->with([0, 101, 'abc']);

it('inclut le lieu sans requêtes N+1', function () {
    Event::factory()->published()->upcoming()->count(5)->create();

    DB::enableQueryLog();

    $this->getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [['id', 'title', 'category', 'starts_at', 'venue' => ['id', 'name', 'city']]],
        ]);

    // 1 count (pagination) + 1 select des événements + 1 select des lieux
    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(3);
});
