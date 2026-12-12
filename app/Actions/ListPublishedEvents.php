<?php

namespace App\Actions;

use App\Data\EventFilters;
use App\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListPublishedEvents
{
    /**
     * @return LengthAwarePaginator<int, Event>
     */
    public function handle(EventFilters $filters, int $perPage = 15): LengthAwarePaginator
    {
        return Event::query()
            ->published()
            ->upcoming()
            ->when($filters->city, fn ($q, $city) => $q->inCity($city))
            ->when($filters->category, fn ($q, $category) => $q->inCategory($category))
            ->when($filters->startsAfter, fn ($q, $date) => $q->startsAfter($date))
            ->when($filters->startsBefore, fn ($q, $date) => $q->startsBefore($date))
            ->with('venue')
            ->orderBy('starts_at')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
