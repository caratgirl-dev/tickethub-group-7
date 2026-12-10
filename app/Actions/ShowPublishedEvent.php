<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Models\Event;

class ShowPublishedEvent
{
    public function handle(Event $event): Event
    {
        abort_unless($event->status === EventStatus::Published, 404);

        return $event->load([
            'venue',
            'ticketCategories' => fn ($query) => $query->withCount('tickets')->orderBy('price'),
        ]);
    }
}
