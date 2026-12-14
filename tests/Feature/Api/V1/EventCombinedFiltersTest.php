<?php

use App\Enums\EventCategory;
use App\Models\Event;
use App\Models\TicketCategory;
use App\Models\Venue;

it('combine ville, catégorie, budget et disponibilité', function () {
    $abidjan = Venue::factory()->create(['city' => 'Abidjan']);
    $yamoussoukro = Venue::factory()->create(['city' => 'Yamoussoukro']);
    $concert = EventCategory::from('concert');

    $visible = Event::factory()->published()->upcoming()->for($abidjan)->create(['category' => $concert]);
    TicketCategory::factory()->for($visible)->create(['price' => 5000, 'quota' => 50]);

    $sport = Event::factory()->published()->upcoming()->for($abidjan)
        ->create(['category' => EventCategory::from('sport')]);
    TicketCategory::factory()->for($sport)->create(['price' => 5000, 'quota' => 50]);

    $cher = Event::factory()->published()->upcoming()->for($abidjan)->create(['category' => $concert]);
    TicketCategory::factory()->for($cher)->create(['price' => 90000, 'quota' => 50]);

    $ailleurs = Event::factory()->published()->upcoming()->for($yamoussoukro)->create(['category' => $concert]);
    TicketCategory::factory()->for($ailleurs)->create(['price' => 5000, 'quota' => 50]);

    $this->getJson('/api/v1/events?filter[city]=Abidjan&filter[category]=concert&filter[price_max]=10000&filter[available]=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $visible->id);
});
