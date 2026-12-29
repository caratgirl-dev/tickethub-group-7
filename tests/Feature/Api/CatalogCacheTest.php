<?php

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\TicketCategory;
use Illuminate\Support\Facades\DB;

/**
 * Compte les requêtes SQL exécutées pendant une requête HTTP.
 */
function sqlQueriesDuring(callable $callback): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $callback();
    DB::disableQueryLog();

    return count(DB::getQueryLog());
}

it('sert la liste depuis le cache après le premier appel', function () {
    Event::factory()->published()->upcoming()->count(3)->create();

    $this->getJson('/api/v1/events')->assertOk(); // MISS : calculé et rangé

    $queries = sqlQueriesDuring(fn () => $this->getJson('/api/v1/events')->assertOk()); // HIT

    expect($queries)->toBe(0);
});

it('partage la même clé quand les paramètres sont dans un ordre différent', function () {
    Event::factory()->published()->upcoming()->count(3)->create();

    $this->getJson('/api/v1/events?sort=price&per_page=5&filter[city]=Abidjan&filter[category]=concert')->assertOk();

    $queries = sqlQueriesDuring(fn () => $this
        ->getJson('/api/v1/events?filter[category]=concert&per_page=5&filter[city]=Abidjan&sort=price')
        ->assertOk());

    expect($queries)->toBe(0);
});

it('ne confond pas deux pages différentes', function () {
    Event::factory()->published()->upcoming()->count(3)->create();

    $page1 = $this->getJson('/api/v1/events?per_page=1&page=1')->json('data.0.id');
    $page2 = $this->getJson('/api/v1/events?per_page=1&page=2')->json('data.0.id');

    expect($page2)->not->toBe($page1);
});

it('ne mélange pas les réponses v1 et v2', function () {
    $event = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($event)->create(['price' => 15000]);

    $this->getJson('/api/v1/events')->assertOk(); // remplit le cache v1

    expect($this->getJson('/api/v2/events')->json('data.0.price_from'))
        ->toBe(['amount' => 15000, 'currency' => 'XOF']);
});

it('invalide le cache quand un événement est modifié', function () {
    $event = Event::factory()->published()->upcoming()->create(['title' => 'Ancien titre']);

    $this->getJson('/api/v1/events')->assertJsonPath('data.0.title', 'Ancien titre');

    $event->update(['title' => 'Nouveau titre']);

    $this->getJson('/api/v1/events')->assertJsonPath('data.0.title', 'Nouveau titre');
});

it('invalide le cache quand une catégorie de billets change', function () {
    $event = Event::factory()->published()->upcoming()->create();
    $category = TicketCategory::factory()->for($event)->create(['price' => 15000]);

    $this->getJson('/api/v2/events')->assertJsonPath('data.0.price_from.amount', 15000);

    $category->update(['price' => 9000]);

    $this->getJson('/api/v2/events')->assertJsonPath('data.0.price_from.amount', 9000);
});

it('invalide le cache quand un événement est publié', function () {
    $event = Event::factory()->draft()->upcoming()->create();

    $this->getJson('/api/v1/events')->assertJsonCount(0, 'data');

    $event->update(['status' => EventStatus::Published]);

    $this->getJson('/api/v1/events')->assertJsonCount(1, 'data');
});

it('ne fige pas les places restantes plus de 30 secondes', function () {
    $event = Event::factory()->published()->upcoming()->create();
    $category = TicketCategory::factory()->for($event)->create(['quota' => 10]);

    $this->getJson("/api/v1/events/{$event->id}")
        ->assertJsonPath('data.ticket_categories.0.remaining', 10);

    // Commande liée au même événement, pour ne pas en créer un autre (ce qui viderait le cache)
    $order = Order::factory()->paid()->for($event)->create();
    Ticket::factory()->for($category)->for($order)->create(); // un achat : pas d'invalidation

    // Encore dans le cache : valeur ancienne
    $this->getJson("/api/v1/events/{$event->id}")
        ->assertJsonPath('data.ticket_categories.0.remaining', 10);

    $this->travel(31)->seconds();

    // TTL dépassé : valeur à jour
    $this->getJson("/api/v1/events/{$event->id}")
        ->assertJsonPath('data.ticket_categories.0.remaining', 9);
});

it('ne met pas en cache un brouillon', function () {
    $event = Event::factory()->draft()->upcoming()->create();

    $this->getJson("/api/v1/events/{$event->id}")->assertNotFound();

    $event->update(['status' => EventStatus::Published]);

    $this->getJson("/api/v1/events/{$event->id}")->assertOk();
});
