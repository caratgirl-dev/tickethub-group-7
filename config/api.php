<?php

return [
    // Requêtes par minute, par utilisateur connecté ou par adresse IP.
    // Relevée pendant les tests de charge (BIL-306).
    'rate_limit' => (int) env('API_RATE_LIMIT', 60),

    // Format des prix en v2 (BIL-304) : ISO 4217
    'currency' => 'XOF',
    'currency_decimals' => 0, // le franc CFA n'a pas de sous-unité

];
