<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Validation\ValidationException;

class PublishEvent
{
    public function handle(Event $event): Event
    {
        $errors = [];

        if (! $event->ticketCategories()->exists()) {
            $errors['ticket_categories'] = 'Ajoutez au moins une catégorie de billets avant de publier.';
        }

        if (! $event->starts_at->isFuture()) {
            $errors['starts_at'] = 'La date de début doit être dans le futur pour publier.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $event->update(['status' => EventStatus::Published]);

        return $event->refresh();
    }
}
