<?php

use App\Models\Event;
use App\Models\TicketCategory;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('vend la dernière place (201) puis refuse le second achat (409)', function () {
    $event = Event::factory()->published()->upcoming()->create();
    $category = TicketCategory::factory()->quota(1)->for($event)->create();
    Sanctum::actingAs(User::factory()->customer()->create());

    $payload = [
        'ticket_category_id' => $category->id,
        'quantity' => 1,
        'holders' => ['Awa Koné'],
    ];

    $this->postJson('/api/v1/orders', $payload)
        ->assertCreated()
        ->assertJsonPath('data.tickets.0.holder_name', 'Awa Koné');

    $this->postJson('/api/v1/orders', $payload)
        ->assertStatus(409)
        ->assertJsonPath('remaining', 0);

    $this->assertDatabaseCount('tickets', 1);
});

it('refuse un achat pour un événement non publié (422)', function () {
    $event = Event::factory()->draft()->create();
    $category = TicketCategory::factory()->for($event)->create();
    Sanctum::actingAs(User::factory()->customer()->create());

    $this->postJson('/api/v1/orders', [
        'ticket_category_id' => $category->id,
        'quantity' => 1,
        'holders' => ['Awa Koné'],
    ])->assertUnprocessable();
});

it('refuse l\'achat à un organisateur (403)', function () {
    Sanctum::actingAs(User::factory()->organizer()->create());

    $this->postJson('/api/v1/orders', [])->assertForbidden();
});
