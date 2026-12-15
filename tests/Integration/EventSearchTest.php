<?php

use App\Models\Event;
use App\Models\Venue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-20 12:00:00'));
});

afterEach(function () {
    Schema::disableForeignKeyConstraints();
    foreach (['events', 'venues', 'users'] as $table) {
        DB::table($table)->truncate();
    }
    Schema::enableForeignKeyConstraints();
});

it('recherche par mots-clés dans le titre et la description', function () {
    $parTitre = Event::factory()->published()->state(['starts_at' => '2027-01-15 20:00:00'])->create([
        'title' => 'Soirée jazz au parc',
        'description' => 'Une scène ouverte.',
    ]);
    $parDescription = Event::factory()->published()->state(['starts_at' => '2027-01-15 20:00:00'])->create([
        'title' => 'Nuit musicale',
        'description' => 'Un quartet de jazz et de blues.',
    ]);
    Event::factory()->published()->state(['starts_at' => '2027-01-15 20:00:00'])->create([
        'title' => 'Match de football',
        'description' => 'Le derby de la ville.',
    ]);

    $ids = collect($this->getJson('/api/v1/events?q=jazz')->assertOk()->json('data'))
        ->pluck('id')
        ->all();

    expect($ids)->toHaveCount(2)->toContain($parTitre->id, $parDescription->id);
});

it('combine la recherche avec un autre filtre', function () {
    $abidjan = Venue::factory()->create(['city' => 'Abidjan']);
    $bouake = Venue::factory()->create(['city' => 'Bouaké']);
    $visible = Event::factory()->published()->state(['starts_at' => '2027-01-15 20:00:00'])->for($abidjan)->create(['title' => 'Festival jazz']);
    Event::factory()->published()->state(['starts_at' => '2027-01-15 20:00:00'])->for($bouake)->create(['title' => 'Festival jazz']);
    Event::factory()->published()->state(['starts_at' => '2027-01-15 20:00:00'])->for($abidjan)->create(['title' => 'Concert rock']);

    $this->getJson('/api/v1/events?q=jazz&filter[city]=Abidjan')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $visible->id);
});
