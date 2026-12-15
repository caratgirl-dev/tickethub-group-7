<?php

use App\Models\User;

it('limite le débit de l\'API et renvoie une 429 au format du contrat', function () {
    config(['api.rate_limit' => 2]); // limite abaissée pour le test

    $this->getJson('/api/v1/events')->assertOk();
    $this->getJson('/api/v1/events')->assertOk();

    $this->getJson('/api/v1/events')
        ->assertTooManyRequests()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertHeader('Retry-After')
        ->assertJson(['status' => 429, 'title' => 'Too Many Requests']);
});

it('lit la limite dans la configuration', function () {
    config(['api.rate_limit' => 5]);

    $this->getJson('/api/v1/events')
        ->assertOk()
        ->assertHeader('X-RateLimit-Limit', 5)
        ->assertHeader('X-RateLimit-Remaining', 4);
});

it('compte séparément chaque utilisateur connecté', function () {
    config(['api.rate_limit' => 1]);

    $alice = User::factory()->create();
    $bob = User::factory()->create();

    $this->actingAs($alice, 'sanctum')->getJson('/api/v1/events')->assertOk();
    $this->actingAs($alice, 'sanctum')->getJson('/api/v1/events')->assertTooManyRequests();

    // Bob a son propre compteur
    $this->actingAs($bob, 'sanctum')->getJson('/api/v1/events')->assertOk();
});

it('garde Retry-After sur la 429 de connexion', function () {
    $user = User::factory()->create(['password' => 'secret-123']);
    $payload = ['email' => $user->email, 'password' => 'faux', 'device_name' => 'tests'];

    foreach (range(1, 5) as $tentative) {
        $this->postJson('/api/v1/auth/tokens', $payload)->assertUnauthorized();
    }

    $this->postJson('/api/v1/auth/tokens', $payload)
        ->assertTooManyRequests()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertHeader('Retry-After');
});
