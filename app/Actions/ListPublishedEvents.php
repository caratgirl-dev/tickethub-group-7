<?php

namespace App\Actions;

use App\Data\EventFilters;
use App\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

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
            ->when($filters->search, fn ($q, $terms) => $q->search($terms)) // BIL-203
            ->when(
                $filters->priceMax !== null || $filters->available,
                fn ($q) => $q->hasTicketsMatching($filters->priceMax, $filters->available)
            )
            ->with('venue')
            ->withMin('ticketCategories', 'price')
            ->tap(fn (Builder $q) => $this->applySort($q, $filters->sort))
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  Builder<Event>  $query
     */
    private function applySort(Builder $query, string $sort): void
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';

        $column = match (ltrim($sort, '-')) {
            'title' => 'title',
            'price' => 'ticket_categories_min_price',
            default => 'starts_at',
        };

        $query->orderBy($column, $direction)->orderBy('id');
    }
}
