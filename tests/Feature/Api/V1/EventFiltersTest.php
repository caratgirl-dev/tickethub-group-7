<?php

use App\Enums\EventCategory;
use App\Models\Event;
use App\Models\Venue;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-20 12:00:00'));
});

it('filtre par ville', function () {
    $abidjan = Venue::factory()->create(['city' => 'Abidjan']);
    $bouake = Venue::factory()->create(['city' => 'Bouaké']);
    $visible = Event::factory()->published()->state(['starts_at' => '2027-01-15 20:00:00'])->for($abidjan)->create();
    Event::factory()->published()->state(['starts_at' => '2027-01-15 20:00:00'])->for($bouake)->create();

    $this->getJson('/api/v1/events?filter[city]=Abidjan')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $visible->id);
});

it('filtre par catégorie', function () {
    $visible = Event::factory()->published()->state(['starts_at' => '2027-01-15 20:00:00'])->create(['category' => EventCategory::Concert]);
    Event::factory()->published()->state(['starts_at' => '2027-01-15 20:00:00'])->create(['category' => EventCategory::Sport]);

    $this->getJson('/api/v1/events?filter[category]=concert')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $visible->id);
});

it('filtre par plage de dates, bornes incluses', function () {
    $inside = Event::factory()->published()->create(['starts_at' => '2027-01-31 20:00:00']);
    Event::factory()->published()->create(['starts_at' => '2027-02-01 20:00:00']);
    Event::factory()->published()->create(['starts_at' => '2026-12-31 20:00:00']);

    $this->getJson('/api/v1/events?filter[starts_after]=2027-01-01&filter[starts_before]=2027-01-31')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $inside->id);
});

it('combine les filtres', function () {
    $abidjan = Venue::factory()->create(['city' => 'Abidjan']);
    $visible = Event::factory()->published()->for($abidjan)->create([
        'category' => EventCategory::Concert,
        'starts_at' => '2027-01-15 20:00:00',
    ]);
    Event::factory()->published()->for($abidjan)->create([
        'category' => EventCategory::Sport,
        'starts_at' => '2027-01-15 20:00:00',
    ]);

    $this->getJson('/api/v1/events?filter[city]=Abidjan&filter[category]=concert&filter[starts_after]=2027-01-01')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $visible->id);
});

it('refuse un filtre inconnu', function () {
    $this->getJson('/api/v1/events?filter[organizer_id]=1')
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonValidationErrors('filter');
});

it('refuse une catégorie hors enum et une date invalide', function () {
    $this->getJson('/api/v1/events?filter[category]=cinema')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('filter.category');

    $this->getJson('/api/v1/events?filter[starts_after]=pas-une-date')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('filter.starts_after');
});
