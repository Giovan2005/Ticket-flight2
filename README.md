# Ticketo — billetterie taxi-brousse

Application web PHP avec FlightPHP et SQLite pour consulter les départs, créer des réservations et émettre les billets voyageurs.

## Périmètre métier

- Les visiteurs peuvent rechercher les départs publiés.
- Un utilisateur inscrit peut réserver de 1 à 8 voyageurs et consulter uniquement ses réservations et billets.
- Les gestionnaires et administrateurs gèrent les trajets, les départs et les dossiers passagers ; ils voient toutes les réservations et peuvent confirmer manuellement un paiement.
- La capacité est suivie en nombre de voyageurs. Il n'y a pas de numérotation ni de choix de siège.
- Une réservation commence « en attente / non payée ». Sa confirmation enregistre manuellement le paiement. L'annulation conserve l'historique et libère la capacité ; aucun remboursement n'est automatisé.
- Le tableau de bord résume les réservations, les billets confirmés et l'activité des départs.

Les montants sont des nombres entiers en ariary (`Ar`). Le tarif de chaque billet est figé au moment de la réservation.

## Prérequis

- PHP 7.4 ou supérieur avec `pdo_sqlite` et `mbstring`.
- Composer 2.

Vérifier les extensions avec `php -m`.

## Installation et lancement

Depuis la racine du dépôt :

```sh
composer install
php bin/init_db.php
php -S 127.0.0.1:8000 -t public public/index.php
```

Ouvrir <http://127.0.0.1:8000>. L'initialiseur crée le schéma SQLite et des trajets/départs fictifs. Il est idempotent et ne supprime pas les données existantes ; sur une ancienne base, il ajoute le rôle `manager` sans effacer les comptes.

Pour tester avec une base isolée, définir `TICKETO_DB_PATH` avant `php bin/init_db.php` et avant de lancer le serveur. Le chemin peut être absolu ou relatif à la racine du dépôt.

## Premier administrateur

Créer un compte depuis `/register`, puis promouvoir son adresse sur la machine locale :

```sh
php bin/promote_admin.php compte@example.invalid
```

La commande ne prend aucun mot de passe et aucun compte prédéfini n'est créé. Les gestionnaires et administrateurs peuvent ensuite attribuer les rôles selon les permissions décrites dans [docs/roles.md](docs/roles.md).

## Données et architecture

- [data/schema.sql](data/schema.sql) : utilisateurs, passagers/contacts, trajets, départs, réservations, billets, réinitialisations et audit.
- [data/seed.sql](data/seed.sql) : exemples fictifs de trajets taxi-brousse.
- [docs/schema.mmd](docs/schema.mmd) : diagramme relationnel.
- [docs/roles.md](docs/roles.md) : permissions appliquées côté serveur.
- [docs/recherche.md](docs/recherche.md) : notes techniques et sources.

Les routes principales sont `/departures`, `/routes`, `/reservations`, `/tickets/{id}` et `/dashboard`. Les opérations d'écriture utilisent des formulaires POST avec protection CSRF.

## Validation

Le dépôt ne définit pas de suite automatisée dans `composer.json`. Vérifier la syntaxe PHP avec :

```sh
find app bin public -name '*.php' -print0 | xargs -0 -n1 php -l
```

Puis initialiser une base de test et parcourir les scénarios du [todo de validation](todobinome/todo-liste.md), notamment la réservation, la capacité complète, les droits de propriété, la confirmation manuelle et l'annulation.

## Limites connues et tâches de rendu

Aucun paiement en ligne ni remboursement automatique n'est intégré. Les maquettes, le test utilisateur externe, la vérification formelle du contraste et la revue finale du binôme doivent être fournis avant de déclarer le rendu académique entièrement validé. Le suivi détaillé se trouve dans [Flightphp-Avancement-20261208.md](Flightphp-Avancement-20261208.md).
