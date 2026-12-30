<?php

use App\Models\Event;
use App\Models\Order;
use App\Models\TicketCategory;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

function purchasePayload(TicketCategory $category, array $holders = ['Awa Koné']): array
{
    return [
        'ticket_category_id' => $category->id,
        'quantity' => count($holders),
        'holders' => $holders,
    ];
}

beforeEach(function () {
    $event = Event::factory()->published()->upcoming()->create();
    $this->category = TicketCategory::factory()->quota(10)->for($event)->create();
    $this->customer = User::factory()->customer()->create();
    Sanctum::actingAs($this->customer);
});

it('exige l\'en-tête Idempotency-Key (400)', function () {
    $this->postJson('/api/v1/orders', purchasePayload($this->category))
        ->assertStatus(400)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('status', 400);

    $this->assertDatabaseCount('orders', 0);
});

it('renvoie la même commande pour la même clé, sans nouveau billet', function () {
    $key = 'achat-123';

    $first = $this->withHeader('Idempotency-Key', $key)
        ->postJson('/api/v1/orders', purchasePayload($this->category))
        ->assertCreated();

    $second = $this->withHeader('Idempotency-Key', $key)
        ->postJson('/api/v1/orders', purchasePayload($this->category))
        ->assertCreated()
        ->assertHeader('Idempotent-Replayed', 'true');

    expect($second->json('data.id'))->toBe($first->json('data.id'));
    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('tickets', 1);
});

it('refuse la même clé avec un corps différent (422)', function () {
    $key = 'achat-456';

    $this->withHeader('Idempotency-Key', $key)
        ->postJson('/api/v1/orders', purchasePayload($this->category, ['Awa Koné']))
        ->assertCreated();

    $this->withHeader('Idempotency-Key', $key)
        ->postJson('/api/v1/orders', purchasePayload($this->category, ['Awa Koné', 'Yao Kouassi']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('idempotency_key');

    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('tickets', 1);
});

it('crée une nouvelle commande avec une nouvelle clé', function () {
    $this->withHeader('Idempotency-Key', 'achat-A')
        ->postJson('/api/v1/orders', purchasePayload($this->category))
        ->assertCreated();

    $this->withHeader('Idempotency-Key', 'achat-B')
        ->postJson('/api/v1/orders', purchasePayload($this->category))
        ->assertCreated()
        ->assertHeaderMissing('Idempotent-Replayed');

    $this->assertDatabaseCount('orders', 2);
});

it('ne consomme pas de place lors d\'un renvoi', function () {
    $this->category->update(['quota' => 1]);

    $this->withHeader('Idempotency-Key', 'derniere-place')
        ->postJson('/api/v1/orders', purchasePayload($this->category))
        ->assertCreated();

    // Le renvoi ne déclenche pas de 409 : c'est la même commande, pas un nouvel achat
    $this->withHeader('Idempotency-Key', 'derniere-place')
        ->postJson('/api/v1/orders', purchasePayload($this->category))
        ->assertCreated();

    $this->assertDatabaseCount('tickets', 1);
});

it('isole les clés par utilisateur', function () {
    $this->withHeader('Idempotency-Key', 'meme-cle')
        ->postJson('/api/v1/orders', purchasePayload($this->category))
        ->assertCreated();

    Sanctum::actingAs(User::factory()->customer()->create());

    $this->withHeader('Idempotency-Key', 'meme-cle')
        ->postJson('/api/v1/orders', purchasePayload($this->category))
        ->assertCreated()
        ->assertHeaderMissing('Idempotent-Replayed');

    $this->assertDatabaseCount('orders', 2);
});

it('enregistre la clé avec la commande', function () {
    $this->withHeader('Idempotency-Key', 'achat-789')
        ->postJson('/api/v1/orders', purchasePayload($this->category))
        ->assertCreated();

    expect(Order::first()->idempotency_key)->toBe('achat-789');
});
