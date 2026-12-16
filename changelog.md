# Changelog

Toutes les évolutions notables de l'API TicketHub sont décrites ici.
Format inspiré de [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/).

## [2.0.0] — 2026-12-16

### Ajouté
- `GET /api/v2/events` et `GET /api/v2/events/{event}`.
- Prix au format `{ "amount": 15000, "currency": "XOF" }` : `amount` est un entier
  dans la plus petite unité de la devise (ISO 4217 ; le franc CFA n'a pas de sous-unité).

### Modifié — ⚠️ changement cassant
- `price_from` et le prix des catégories de billets passent d'une chaîne
  (`"15000.00"`) à un objet `{ amount, currency }`.

  | v1 | v2 |
  |---|---|
  | `"price_from": "15000.00"` | `"price_from": { "amount": 15000, "currency": "XOF" }` |

### Déprécié
- **L'API v1 est dépréciée à partir du 1er février 2027** et sera **supprimée le 30 avril 2027**.
- Chaque réponse v1 (erreurs comprises) porte les en-têtes :
  - `Deprecation: @1801440000` (RFC 9745)
  - `Sunset: Fri, 30 Apr 2027 23:59:59 GMT` (RFC 8594)
  - `Link: </api/v2/events>; rel="successor-version"`

### Migrer de la v1 à la v2
1. Remplacer le préfixe `/api/v1/` par `/api/v2/` pour le catalogue.
2. Lire `price_from.amount` (entier) au lieu de convertir la chaîne `price_from`.
3. Les paramètres (filtres, tri, recherche, pagination) et le format des erreurs ne changent pas.

## [1.0.0] — 2026-12-15

### Ajouté
- Catalogue `GET /api/v1/events` : filtres (ville, catégorie, dates, budget, disponibilité),
  recherche plein texte, tri sur liste blanche, pagination.
- Détail `GET /api/v1/events/{event}` avec places restantes.
- Erreurs uniformes au format `application/problem+json`.
- Authentification par jetons Sanctum, gestion des événements par les organisateurs.
- Limitation de débit (`API_RATE_LIMIT`).