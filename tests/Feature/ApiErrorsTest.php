<?php

use Illuminate\Support\Facades\Route;

it('renvoie une 404 au format problem+json', function () {
    $this->getJson('/api/v1/route-inexistante')
        ->assertStatus(404)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson(['status' => 404, 'title' => 'Not Found']);
});

it('renvoie une 405 au format problem+json', function () {
    $this->deleteJson('/api/v1/events')
        ->assertStatus(405)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson(['status' => 405]);
});

it('renvoie une 422 avec le détail des erreurs', function () {
    $this->getJson('/api/v1/events?per_page=0')
        ->assertStatus(422)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson(['status' => 422])
        ->assertJsonStructure(['type', 'title', 'status', 'detail', 'errors' => ['per_page']]);
});

it('renvoie une 500 générique sans message interne', function () {
    config(['app.debug' => false]);

    Route::get('/api/test-erreur-500', function () {
        throw new RuntimeException('secret interne');
    });

    $this->getJson('/api/test-erreur-500')
        ->assertStatus(500)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson(['status' => 500, 'title' => 'Internal Server Error'])
        ->assertDontSee('secret interne');
});

it('ne touche pas aux erreurs des pages web', function () {
    $response = $this->get('/page-inexistante');

    $response->assertStatus(404);

    expect($response->headers->get('Content-Type'))
        ->not->toContain('application/problem+json');
});

it('met un champ detail sur les 404 et les 405', function () {
    $this->getJson('/api/v1/events/999999')
        ->assertStatus(404)
        ->assertJsonPath('detail', 'Ressource introuvable.');

    $this->deleteJson('/api/v1/events')
        ->assertStatus(405)
        ->assertJsonPath('detail', 'Méthode non autorisée pour cette adresse.');
});
