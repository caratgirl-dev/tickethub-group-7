<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Exceptions\NotEnoughSeatsException;
use App\Models\Event;
use App\Models\Order;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseTickets
{
    /**
     * @param  list<string>  $holders
     */
    public function handle(User $user, int $categoryId, array $holders): Order
    {
        $order = DB::transaction(function () use ($user, $categoryId, $holders) {
            // Verrou : les autres achats de cette catégorie attendent leur tour ici
            $category = TicketCategory::query()->whereKey($categoryId)->lockForUpdate()->firstOrFail();

            $event = Event::query()->findOrFail($category->event_id);

            if ($event->status !== EventStatus::Published || ! $event->starts_at->isFuture()) {
                throw ValidationException::withMessages([
                    'ticket_category_id' => "L'événement doit être publié et à venir.",
                ]);
            }

            $quantity = count($holders);
            $remaining = $category->quota - $category->tickets()->count();

            if ($remaining < $quantity) {
                throw new NotEnoughSeatsException(max(0, $remaining));
            }

            $order = Order::create([
                'user_id' => $user->id,
                'event_id' => $event->id,
                'status' => OrderStatus::Pending,
                'total' => $category->price * $quantity,
                'currency' => $category->currency,
            ]);

            // Un billet par porteur
            foreach ($holders as $holder) {
                $order->tickets()->create([
                    'ticket_category_id' => $category->id,
                    'code' => (string) Str::uuid(),
                    'holder_name' => $holder,
                ]);
            }

            return $order;
        }); // fin de la transaction : le verrou est libéré

        // Les places restantes ont changé : on vide le cache du catalogue
        Cache::tags(['events'])->flush();

        return $order->load('tickets');
    }
}
