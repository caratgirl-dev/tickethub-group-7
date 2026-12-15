<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    /**
     * L'admin peut tout faire. Retourner null laisse les autres méthodes décider.
     */
    public function before(User $user): ?bool
    {
        return $user->hasRole(UserRole::Admin) ? true : null;
    }

    public function update(User $user, Event $event): bool
    {
        return $event->organizer_id === $user->id;
    }

    public function publish(User $user, Event $event): bool
    {
        return $event->organizer_id === $user->id;
    }
}
