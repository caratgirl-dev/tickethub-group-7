<?php

return [
    // Requêtes par minute, par utilisateur connecté ou par adresse IP (BIL-303).
    'rate_limit' => (int) env('API_RATE_LIMIT', 60),

    // Fin de vie de la v1 (BIL-305)
    'v1_deprecated_at' => '2027-02-01 00:00:00', // date de dépréciation
    'v1_sunset_at' => '2027-04-30 23:59:59',     // date de suppression
    'v1_successor' => '/api/v2/events',          // version qui remplace la v1
    'currency' => 'XOF',
    'currency_decimals' => 0,
];
