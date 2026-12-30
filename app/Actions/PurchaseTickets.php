<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Exceptions\NotEnoughSeatsException;
use App\Jobs\GenerateTickets;
use App\Models\Event;
use App\Models\Order;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseTickets
{
    /**
     * @param  list<string>  $holders
     */
    public function handle(
        User $user,
        int $categoryId,
        array $holders,
        string $idempotencyKey,
        string $requestHash,
    ): Order {
        // 1. Clé déjà vue : on renvoie la commande existante, sans rien recréer
        if ($existing = $this->findExisting($user, $idempotencyKey, $requestHash)) {
            return $existing->load('tickets');
        }

        try {
            $order = DB::transaction(function () use ($user, $categoryId, $holders, $idempotencyKey, $requestHash) {
                // Verrou : les autres achats de cette catégorie attendent leur tour ici
                $category = TicketCategory::query()->whereKey($categoryId)->lockForUpdate()->firstOrFail();

                // 2. On revérifie APRÈS le verrou : une requête avec la même clé
                //    a pu passer pendant qu'on attendait
                if ($existing = $this->findExisting($user, $idempotencyKey, $requestHash)) {
                    return $existing;
                }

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
                    'idempotency_key' => $idempotencyKey,
                    'request_hash' => $requestHash,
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
        } catch (UniqueConstraintViolationException $e) {
            // 3. Dernier filet : la contrainte unique a refusé un doublon strictement simultané
            $order = $this->findExisting($user, $idempotencyKey, $requestHash) ?? throw $e;
        }

        // On ne vide le cache que si des billets ont réellement été vendus
        if ($order->wasRecentlyCreated) {
            Cache::tags(['events'])->flush();

            // PDF et e-mail en arrière-plan : le client n'attend pas
            GenerateTickets::dispatch($order)->afterCommit();
        }

        return $order->load('tickets');
    }

    /**
     * Commande déjà passée avec cette clé, ou null.
     * Même clé avec un corps différent : 422.
     */
    private function findExisting(User $user, string $idempotencyKey, string $requestHash): ?Order
    {
        $order = Order::query()
            ->where('user_id', $user->id)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($order === null) {
            return null;
        }

        if (! hash_equals((string) $order->request_hash, $requestHash)) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Cette clé a déjà été utilisée pour un achat différent.',
            ]);
        }

        return $order;
    }
}
