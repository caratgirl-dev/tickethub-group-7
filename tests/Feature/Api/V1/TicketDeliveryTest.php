<?php

use App\Jobs\GenerateTickets;
use App\Mail\OrderConfirmed;
use App\Models\Event;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $event = Event::factory()->published()->upcoming()->create();
    $category = TicketCategory::factory()->for($event)->create();
    Sanctum::actingAs(User::factory()->customer()->create());

    $this->payload = [
        'ticket_category_id' => $category->id,
        'quantity' => 2,
        'holders' => ['Awa Koné', 'Yao Kouassi'],
    ];
});

it('pousse le job avec la bonne commande', function () {
    Queue::fake();

    $response = $this->withHeader('Idempotency-Key', 'job-1')
        ->postJson('/api/v1/orders', $this->payload)
        ->assertCreated();

    Queue::assertPushed(
        GenerateTickets::class,
        fn (GenerateTickets $job) => $job->order->id === $response->json('data.id')
    );
});

it('ne pousse pas un second job quand la demande est renvoyée', function () {
    Queue::fake();

    $this->withHeader('Idempotency-Key', 'job-2')->postJson('/api/v1/orders', $this->payload);
    $this->withHeader('Idempotency-Key', 'job-2')->postJson('/api/v1/orders', $this->payload);

    Queue::assertPushed(GenerateTickets::class, 1);
});

it('génère un PDF par billet et les joint à l\'e-mail', function () {
    Mail::fake(); // le job s'exécute, mais aucun vrai e-mail ne part

    $this->withHeader('Idempotency-Key', 'job-3')
        ->postJson('/api/v1/orders', $this->payload)
        ->assertCreated();

    Mail::assertSent(OrderConfirmed::class, function (OrderConfirmed $mail) {
        return count($mail->pdfPaths) === 2
            && file_exists($mail->pdfPaths[0])
            && file_exists($mail->pdfPaths[1]);
    });
});
