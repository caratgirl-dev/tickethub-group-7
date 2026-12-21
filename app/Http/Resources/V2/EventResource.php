<?php

namespace App\Http\Resources\V2;

use App\Http\Resources\VenueResource;
use App\Models\Event;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Event */
class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category->value,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'price_from' => $this->whenHas(
                'ticket_categories_min_price',
                fn ($price) => Money::from($price)
            ),
            'venue' => new VenueResource($this->whenLoaded('venue')),
            'ticket_categories' => TicketCategoryResource::collection($this->whenLoaded('ticketCategories')),
        ];
    }
}
