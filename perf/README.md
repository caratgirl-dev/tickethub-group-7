# Mesure de référence (avant optimisation)

- Date : 22 décembre 2026
- Machine : HP EliteBook 830 G8, 11th Gen Intel(R) Core(TM) i7-1185G7 @ 3.00GHz, 32 Go de RAM, Windows, Docker Desktop
- Jeu de données : full (20000 événements)
- API_RATE_LIMIT pendant le test : 100000 (remis à 60 ensuite)
- Charge : 20 utilisateurs virtuels pendant 1 minute (liste filtrée triée par prix, puis détail)

## Résultats

| Mesure | Valeur |
|---|---|
| p50 | 21,48 s |
| p95 | 51,22 s |
| Moyenne / maximum | 24,03 s / 57,38 s |
| Débit | 0,64 requête/s (65 requêtes) |
| Erreurs | 0 %, aucune réponse 429 |

Le seuil p95 < 500 ms n'est pas respecté : c'est le point de départ.

## Facteurs qui peuvent fausser la mesure

- OPcache est désactivé dans docker-compose.yml.
- Le code est monté depuis le disque Windows dans le conteneur, ce qui ralentit les lectures.
- k6 tourne sur la même machine que l'API et la base.

## Après mise en cache (BIL-402)

- Date : 30 décembre 2026
- Même machine, même jeu de données (full), API_RATE_LIMIT à 100000 pendant le test (remis à 60 ensuite)
- Même script k6/baseline.js (20 utilisateurs virtuels, 1 minute), lancé avec l'image Docker grafana/k6
- Cache vidé juste avant le test
- Résultat détaillé : perf/apres-cache.json

| Mesure | Avant cache | Après cache | Évolution |
|---|---|---|---|
| p50 | 21,48 s | 10,86 s | -49 % |
| p95 | 51,22 s | 30,33 s | -41 % |
| Moyenne | 24,03 s | 13,45 s | -44 % |
| Maximum | 57,38 s | 34,79 s | -39 % |
| Débit | 0,64 requête/s | 1,17 requête/s | x 1,8 |
| Erreurs | 0 % | 0 % | - |

Le cache divise environ par deux le temps de réponse médian, mais le seuil p95 < 500 ms n'est toujours pas atteint. Causes probables : OPcache désactivé et code monté depuis le disque Windows (non mesurées séparément).
