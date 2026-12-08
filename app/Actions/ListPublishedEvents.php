<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListPublishedEvents
{
    /**
     * @return LengthAwarePaginator<int, Event>
     */
    public function handle(int $perPage = 15): LengthAwarePaginator
    {
        return Event::query()
            ->where('status', EventStatus::Published)
            ->where('starts_at', '>', now())
            ->with('venue')
            ->orderBy('starts_at')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
