<?php

return [
    // Requêtes par minute, par utilisateur connecté ou par adresse IP.
    // Relevée pendant les tests de charge (BIL-306).
    'rate_limit' => (int) env('API_RATE_LIMIT', 60),
];
