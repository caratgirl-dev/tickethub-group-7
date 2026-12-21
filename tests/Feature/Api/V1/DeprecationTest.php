<?php

use App\Models\Event;
use Illuminate\Testing\TestResponse;

const DEPRECATION = '@1801440000';
const SUNSET = 'Fri, 30 Apr 2027 23:59:59 GMT';

function assertDeprecated(TestResponse $response): void
{
    $response->assertHeader('Deprecation', DEPRECATION)
        ->assertHeader('Sunset', SUNSET);

    expect($response->headers->get('Link'))
        ->toContain('/api/v2/events')
        ->toContain('rel="successor-version"');
}

it('ajoute les en-têtes de dépréciation à une réponse v1 réussie', function () {
    Event::factory()->published()->upcoming()->create();

    assertDeprecated($this->getJson('/api/v1/events')->assertOk());
});

it('les ajoute aussi aux erreurs 422', function () {
    assertDeprecated($this->getJson('/api/v1/events?per_page=0')->assertUnprocessable());
});

it('les ajoute aussi aux erreurs 404', function () {
    assertDeprecated($this->getJson('/api/v1/events/99999999')->assertNotFound());
});

it('les ajoute aussi aux erreurs 401', function () {
    assertDeprecated($this->deleteJson('/api/v1/auth/tokens/current')->assertUnauthorized());
});

it('les ajoute aussi aux erreurs 429', function () {
    config(['api.rate_limit' => 1]);

    $this->getJson('/api/v1/events')->assertOk();

    assertDeprecated($this->getJson('/api/v1/events')->assertTooManyRequests());
});

// À remettre après la fusion de BIL-304 :
// it('n\'ajoute pas ces en-têtes aux réponses v2', function () {
//     Event::factory()->published()->upcoming()->create();
//
//     $this->getJson('/api/v2/events')
//         ->assertOk()
//         ->assertHeaderMissing('Deprecation')
//         ->assertHeaderMissing('Sunset');
// });
