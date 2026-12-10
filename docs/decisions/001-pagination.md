# 001 : Stratégie de pagination

## Contexte

`paginate()` (offset) fait sauter à MySQL toutes les lignes précédentes et compte le total.
`cursorPaginate()` (curseur) reprend après le dernier élément vu, grâce à un index.

## Protocole

- Base `full` (`SEED_SCALE=full`), table `tickets`, tri par `id`, 15 éléments par page
- Médiane de 7 exécutions, après une exécution de chauffe
- Script : `scripts/mesure_pagination.php`
- Nombre de billets : <!--TOTAL--> à mesurer

## Mesures

| Méthode            | Page 1                  | Page 20 000                 |
| ------------------ | ----------------------- | --------------------------- |
| `paginate()`       | <!--P1--> 34,76 ms      | <!--P20000-->92,37 ms   |
| `cursorPaginate()` | <!--C1--> 0,71 ms       | <!--C20000--> 1,00 ms   |

## Décision

### Catalogue public : `paginate()`

- Le volume reste modeste (20 000 événements au total, filtrés sur les publiés à venir) et les visiteurs consultent surtout les premières pages.
- La réponse donne le total et le numéro de la dernière page, utiles à l'application et au site.
- On peut aller directement à une page précise.
- Limite acceptée : un `COUNT(*)` à chaque appel et un coût qui augmente avec la profondeur. À revoir si le catalogue grossit fortement ou passe en défilement infini.

### Export de billets : `cursorPaginate()`

- L'export parcourt toute la table dans l'ordre : le saut à une page précise ne sert à rien.
- Le temps par page reste stable, même très loin.
- Aucun `COUNT(*)`.
- Un billet ajouté ou supprimé pendant l'export ne décale pas les pages suivantes, contrairement à l'offset.
- Pour un export exécuté côté serveur (commande ou job), `lazyById()` applique le même principe.

## Conséquences

- Le tri d'une pagination par curseur doit être unique et indexé. Pour trier par date, ajouter `id` comme second critère.
- La réponse par curseur n'a ni `total` ni `last_page` : les clients de l'API doivent le savoir.