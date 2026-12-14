<?php

use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketCategory;
use Illuminate\Support\Facades\DB;

it('filtre par budget maximum', function () {
    $abordable = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($abordable)->create(['price' => 5000]);

    $cher = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($cher)->create(['price' => 50000]);

    $this->getJson('/api/v1/events?filter[price_max]=10000')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $abordable->id);
});

it('accepte un budget de 0', function () {
    $gratuit = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($gratuit)->create(['price' => 0]);

    $payant = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($payant)->create(['price' => 1000]);

    $this->getJson('/api/v1/events?filter[price_max]=0')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $gratuit->id);
});

it('garde seulement les événements avec des places restantes', function () {
    $dispo = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($dispo)->create(['quota' => 10]);

    $complet = Event::factory()->published()->upcoming()->create();
    $categorie = TicketCategory::factory()->for($complet)->create(['quota' => 2]);
    Ticket::factory()->count(2)->for($categorie)->create();

    $this->getJson('/api/v1/events?filter[available]=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $dispo->id);
});

it('applique budget et disponibilité à la même catégorie', function () {
    // Le piège : VIP disponible mais trop chère + Standard pas chère mais complète
    $piege = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($piege)->create(['price' => 50000, 'quota' => 100]);
    $standard = TicketCategory::factory()->for($piege)->create(['price' => 5000, 'quota' => 1]);
    Ticket::factory()->for($standard)->create();

    // Le bon : une catégorie pas chère ET disponible
    $bon = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($bon)->create(['price' => 5000, 'quota' => 10]);

    $this->getJson('/api/v1/events?filter[price_max]=10000&filter[available]=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $bon->id);
});

it('garde un nombre de requêtes SQL constant', function () {
    $creer = fn (int $nombre) => Event::factory()->published()->upcoming()->count($nombre)
        ->has(TicketCategory::factory()->state(['price' => 5000, 'quota' => 10]))
        ->create();

    $compter = function () {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/v1/events?filter[price_max]=10000&filter[available]=1')->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $creer(2);
    $avecDeux = $compter();

    $creer(8);
    $avecDix = $compter();

    expect($avecDix)->toBe($avecDeux);
});

it('refuse des valeurs invalides', function (string $query, string $champ) {
    $this->getJson("/api/v1/events?$query")
        ->assertUnprocessable()
        ->assertJsonValidationErrors($champ);
})->with([
    'budget négatif' => ['filter[price_max]=-5', 'filter.price_max'],
    'budget non numérique' => ['filter[price_max]=cher', 'filter.price_max'],
    'disponibilité non booléenne' => ['filter[available]=peut-etre', 'filter.available'],
]);
