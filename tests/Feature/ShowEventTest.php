<?php

use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketCategory;

it('affiche un événement publié avec ses catégories', function () {
    $event = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->count(2)->for($event)->create();

    $this->getJson("/api/v1/events/{$event->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $event->id)
        ->assertJsonStructure([
            'data' => [
                'id', 'title', 'venue',
                'ticket_categories' => [['id', 'name', 'price', 'currency', 'quota', 'remaining']],
            ],
        ])
        ->assertJsonCount(2, 'data.ticket_categories');
});

it('renvoie une 404 pour un brouillon', function () {
    $event = Event::factory()->draft()->upcoming()->create();

    $this->getJson("/api/v1/events/{$event->id}")->assertNotFound();
});

it('renvoie une 404 pour un événement inexistant', function () {
    $this->getJson('/api/v1/events/999999')->assertNotFound();
});

it('calcule les places restantes', function () {
    $event = Event::factory()->published()->upcoming()->create();
    $category = TicketCategory::factory()->for($event)->create(['quota' => 10]);
    Ticket::factory()->count(3)->for($category)->create();

    $this->getJson("/api/v1/events/{$event->id}")
        ->assertOk()
        ->assertJsonPath('data.ticket_categories.0.remaining', 7);
});

it('expose le prix sous forme de chaîne', function () {
    $event = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($event)->create(['price' => 5000]);

    $this->getJson("/api/v1/events/{$event->id}")
        ->assertOk()
        ->assertJsonPath('data.ticket_categories.0.price', '5000.00');
});
