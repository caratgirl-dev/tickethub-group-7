<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OrderConfirmed extends Mailable
{
    /**
     * @param  list<string>  $pdfPaths
     */
    public function __construct(public Order $order, public array $pdfPaths) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Vos billets TicketHub');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.order-confirmed');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        // Un PDF joint par billet
        return array_map(
            fn (string $path) => Attachment::fromPath($path)->withMime('application/pdf'),
            $this->pdfPaths
        );
    }
}
