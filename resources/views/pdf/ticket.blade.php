<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Billet TicketHub</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; text-align: center; }
        .billet { border: 2px solid #000; padding: 30px; }
    </style>
</head>
<body>
    <div class="billet">
        <h1>{{ $event->title }}</h1>
        <p>{{ $event->starts_at->format('d/m/Y H:i') }}</p>
        <p>{{ $event->venue->name }}, {{ $event->venue->city }}</p>

        <h2>{{ $ticket->holder_name }}</h2>
        <p>Catégorie : {{ $ticket->ticketCategory->name }}</p>

        <img src="{{ $qr }}" width="200" alt="QR code">
        <p>{{ $ticket->code }}</p>
    </div>
</body>
</html>
