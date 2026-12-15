<?php

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\TicketCategory;
use App\Models\User;
use App\Models\Venue;
use Laravel\Sanctum\Sanctum;

function eventPayload(array $overrides = []): array
{
    return [
        'venue_id' => Venue::factory()->create()->id,
        'title' => 'Concert test',
        'description' => 'Une soirée de test.',
        'category' => 'concert',
        'starts_at' => now()->addMonth()->toIso8601String(),
        ...$overrides,
    ];
}

// ─── Création ────────────────────────────────────────────

it('crée un événement en brouillon pour l\'organisateur (201)', function () {
    $organizer = User::factory()->organizer()->create();
    Sanctum::actingAs($organizer, ['events:write']);

    $this->postJson('/api/v1/events', eventPayload())
        ->assertCreated()
        ->assertJsonPath('data.status', EventStatus::Draft->value)
        ->assertJsonPath('data.organizer_id', $organizer->id);

    $this->assertDatabaseHas('events', [
        'title' => 'Concert test',
        'organizer_id' => $organizer->id,
        'status' => EventStatus::Draft->value,
    ]);
});

it('refuse la création sans jeton (401)', function () {
    $this->postJson('/api/v1/events', eventPayload())
        ->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('refuse un jeton sans events:write, même pour un organisateur (403)', function () {
    Sanctum::actingAs(User::factory()->organizer()->create(), []);

    $this->postJson('/api/v1/events', eventPayload())
        ->assertForbidden()
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('valide les données de création (422)', function () {
    Sanctum::actingAs(User::factory()->organizer()->create(), ['events:write']);

    $this->postJson('/api/v1/events', eventPayload([
        'title' => '',
        'category' => 'cinema',
        'starts_at' => now()->subDay()->toIso8601String(),
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'category', 'starts_at']);
});

it('ignore un statut envoyé par le client', function () {
    Sanctum::actingAs(User::factory()->organizer()->create(), ['events:write']);

    $this->postJson('/api/v1/events', eventPayload(['status' => 'published']))
        ->assertCreated()
        ->assertJsonPath('data.status', EventStatus::Draft->value);
});

// ─── Modification ────────────────────────────────────────

it('laisse l\'organisateur modifier son événement (200)', function () {
    $organizer = User::factory()->organizer()->create();
    $event = Event::factory()->draft()->upcoming()->create(['organizer_id' => $organizer->id]);
    Sanctum::actingAs($organizer, ['events:write']);

    $this->patchJson("/api/v1/events/{$event->id}", ['title' => 'Nouveau titre'])
        ->assertOk()
        ->assertJsonPath('data.title', 'Nouveau titre');
});

it('interdit de modifier l\'événement d\'un autre organisateur (403)', function () {
    $event = Event::factory()->draft()->upcoming()->create();
    Sanctum::actingAs(User::factory()->organizer()->create(), ['events:write']);

    $this->patchJson("/api/v1/events/{$event->id}", ['title' => 'Piraté'])
        ->assertForbidden();

    expect($event->refresh()->title)->not->toBe('Piraté');
});

it('laisse un admin modifier n\'importe quel événement (200)', function () {
    $event = Event::factory()->draft()->upcoming()->create();
    Sanctum::actingAs(User::factory()->admin()->create(), ['events:write']);

    $this->patchJson("/api/v1/events/{$event->id}", ['title' => 'Corrigé par l\'admin'])
        ->assertOk();
});

// ─── Publication ─────────────────────────────────────────

it('publie un événement complet et futur (200)', function () {
    $organizer = User::factory()->organizer()->create();
    $event = Event::factory()->draft()->upcoming()->create(['organizer_id' => $organizer->id]);
    TicketCategory::factory()->for($event)->create();
    Sanctum::actingAs($organizer, ['events:write']);

    $this->postJson("/api/v1/events/{$event->id}/publish")
        ->assertOk()
        ->assertJsonPath('data.status', EventStatus::Published->value);
});

it('refuse de publier sans catégorie de billets (422)', function () {
    $organizer = User::factory()->organizer()->create();
    $event = Event::factory()->draft()->upcoming()->create(['organizer_id' => $organizer->id]);
    Sanctum::actingAs($organizer, ['events:write']);

    $this->postJson("/api/v1/events/{$event->id}/publish")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ticket_categories');

    expect($event->refresh()->status)->toBe(EventStatus::Draft);
});

it('refuse de publier un événement passé (422)', function () {
    $organizer = User::factory()->organizer()->create();
    $event = Event::factory()->draft()->past()->create(['organizer_id' => $organizer->id]);
    TicketCategory::factory()->for($event)->create();
    Sanctum::actingAs($organizer, ['events:write']);

    $this->postJson("/api/v1/events/{$event->id}/publish")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('starts_at');
});

it('interdit de publier l\'événement d\'un autre organisateur (403)', function () {
    $event = Event::factory()->draft()->upcoming()->create();
    TicketCategory::factory()->for($event)->create();
    Sanctum::actingAs(User::factory()->organizer()->create(), ['events:write']);

    $this->postJson("/api/v1/events/{$event->id}/publish")->assertForbidden();
});
