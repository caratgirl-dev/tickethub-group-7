<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;

class IssueApiToken
{
    public function handle(string $email, string $password, string $deviceName): string
    {
        $user = User::query()->where('email', $email)->first();

        // Même erreur que l'e-mail soit inconnu ou le mot de passe faux :
        // on ne révèle pas quels comptes existent.
        if (! $user || ! Hash::check($password, $user->password)) {
            throw new AuthenticationException('Identifiants invalides.');
        }

        $canWrite = $user->hasRole(UserRole::Organizer) || $user->hasRole(UserRole::Admin);

        return $user->createToken($deviceName, $canWrite ? ['events:write'] : [])->plainTextToken;
    }
}
