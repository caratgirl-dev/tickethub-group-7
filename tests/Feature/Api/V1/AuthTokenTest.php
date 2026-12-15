<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

function loginPayload(User $user, string $password = 'secret-123'): array
{
    return ['email' => $user->email, 'password' => $password, 'device_name' => 'tests'];
}

it('donne un jeton avec events:write à un organisateur', function () {
    $user = User::factory()->organizer()->create(['password' => 'secret-123']);

    $this->postJson('/api/v1/auth/tokens', loginPayload($user))
        ->assertCreated()
        ->assertJsonStructure(['token']);

    expect($user->tokens()->first()->abilities)->toBe(['events:write']);
});

it('donne un jeton sans ability à un client', function () {
    $user = User::factory()->create(['password' => 'secret-123']); // ⚠️ rôle client par défaut ?

    $this->postJson('/api/v1/auth/tokens', loginPayload($user))->assertCreated();

    expect($user->tokens()->first()->abilities)->toBe([]);
});

it('renvoie la même 401 pour un mauvais mot de passe et un e-mail inconnu', function () {
    $user = User::factory()->create(['password' => 'secret-123']);

    $mauvaisMotDePasse = $this->postJson('/api/v1/auth/tokens', loginPayload($user, 'faux'))
        ->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/problem+json');

    $emailInconnu = $this->postJson('/api/v1/auth/tokens', [
        'email' => 'personne@example.com',
        'password' => 'secret-123',
        'device_name' => 'tests',
    ])->assertUnauthorized();

    // Corps identiques : rien ne trahit quel champ est faux
    expect($mauvaisMotDePasse->json())->toBe($emailInconnu->json());
});

it('valide les champs obligatoires', function () {
    $this->postJson('/api/v1/auth/tokens', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password', 'device_name']);
});

it('révoque le jeton courant', function () {
    $user = User::factory()->organizer()->create();
    $token = $user->createToken('tests', ['events:write'])->plainTextToken;

    $this->withToken($token)
        ->deleteJson('/api/v1/auth/tokens/current')
        ->assertNoContent();

    expect($user->tokens()->count())->toBe(0);

    // Oublie l'utilisateur gardé en mémoire depuis la requête précédente
    $this->app['auth']->forgetGuards();

    $this->withToken($token)
        ->deleteJson('/api/v1/auth/tokens/current')
        ->assertUnauthorized();
});

it('exige un jeton pour révoquer', function () {
    $this->deleteJson('/api/v1/auth/tokens/current')->assertUnauthorized();
});

it('limite la connexion à 5 tentatives par minute', function () {
    RateLimiter::clear('login');
    $user = User::factory()->create(['password' => 'secret-123']);

    foreach (range(1, 5) as $tentative) {
        $this->postJson('/api/v1/auth/tokens', loginPayload($user, 'faux'))->assertUnauthorized();
    }

    $this->postJson('/api/v1/auth/tokens', loginPayload($user, 'faux'))
        ->assertTooManyRequests();
});
