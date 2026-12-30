<?php

namespace App\Jobs;

use App\Mail\OrderConfirmed;
use App\Models\Event;
use App\Models\Order;
use App\Models\Ticket;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\QRCode;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class GenerateTickets implements ShouldQueue
{
    use Queueable;

    public int $tries = 3; // 3 essais au maximum

    public function __construct(public Order $order) {}

    /**
     * Secondes d'attente avant chaque nouvel essai.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(): void
    {
        $event = Event::query()->with('venue')->findOrFail($this->order->event_id);
        $tickets = Ticket::query()->with('ticketCategory')->where('order_id', $this->order->id)->get();

        $directory = storage_path('app/tickets');
        File::ensureDirectoryExists($directory);

        $paths = [];

        foreach ($tickets as $ticket) {
            $path = $directory.'/'.$ticket->code.'.pdf';

            Pdf::loadView('pdf.ticket', [
                'ticket' => $ticket,
                'event' => $event,
                'qr' => (new QRCode)->render($ticket->code), // image SVG
            ])->save($path);

            $paths[] = $path;
        }

        Mail::to($this->order->user)->send(new OrderConfirmed($this->order, $paths));
    }

    // Appelée quand les 3 essais ont échoué
    public function failed(?Throwable $e): void
    {
        Log::error('Envoi des billets impossible', [
            'order_id' => $this->order->id,
            'erreur' => $e?->getMessage(),
        ]);
    }
}
