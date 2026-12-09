<?php

// BIL-106 : mesure paginate() et cursorPaginate() sur la table tickets,
// puis écrit les résultats dans docs/decisions/001-pagination.md.

use App\Models\Ticket;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Benchmark;

$perPage = 15;
$page = 20000;
$offset = ($page - 1) * $perPage;
$total = Ticket::count();

if ($total <= $offset) {
    echo "Seulement $total billets : relancez le seeder avec SEED_SCALE=full.\n";

    return;
}

// Curseur de la page 20 000 : dernier id de la page 19 999.
$lastId = Ticket::query()->orderBy('id')->skip($offset - 1)->value('id');
$cursor = new Cursor(['id' => $lastId]);

$cases = [
    'P1' => fn () => Ticket::query()->orderBy('id')->paginate($perPage, ['*'], 'page', 1),
    'P20000' => fn () => Ticket::query()->orderBy('id')->paginate($perPage, ['*'], 'page', $page),
    'C1' => fn () => Ticket::query()->orderBy('id')->cursorPaginate($perPage),
    'C20000' => fn () => Ticket::query()->orderBy('id')->cursorPaginate($perPage, ['*'], 'cursor', $cursor),
];

$file = base_path('docs/decisions/001-pagination.md');
$doc = file_get_contents($file);

foreach ($cases as $key => $query) {
    $query(); // exécution de chauffe, non comptée
    $times = [];
    for ($i = 0; $i < 7; $i++) {
        $times[] = Benchmark::measure($query);
    }
    sort($times);
    $median = number_format($times[3], 2, ',', ' ').' ms';
    echo "$key : $median\n";
    $doc = preg_replace('/<!--'.$key.'-->[^|]*/', "<!--$key--> $median ", $doc);
}

$doc = preg_replace('/<!--TOTAL-->[^\n]*/', '<!--TOTAL--> '.number_format($total, 0, ',', ' '), $doc);
file_put_contents($file, $doc);
