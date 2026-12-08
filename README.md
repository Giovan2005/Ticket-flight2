# Gestion commerciale

Application web FlightPHP avec SQLite. Le périmètre retenu est le niveau 3 cumulatif. La matrice de rôles de [docs/roles.md](docs/roles.md) est une proposition de Misaina à faire relire par le partenaire.

## Prérequis

- PHP compatible avec `composer.json`, avec PDO SQLite activé.
- Composer 2 pour installer les dépendances.

## Installation et lancement

Depuis la racine du dépôt :

```powershell
if (!(Test-Path app/config/config.php)) { Copy-Item app/config/config_sample.php app/config/config.php }
composer install
php bin/init_db.php
php -S 127.0.0.1:8000 -t public public/index.php
```

Ouvrir `http://127.0.0.1:8000`. L'initialiseur crée les tables manquantes et insère des données fictives idempotentes ; il ne supprime pas la base existante.

## Premier administrateur

Créer d'abord un compte sur `/register`, puis promouvoir son adresse depuis la machine locale :

```powershell
php bin/promote_admin.php compte@example.invalid
```

La commande ne prend aucun mot de passe et ne crée aucun compte par défaut.

## Réinitialisation par e-mail

Configurer `APP_BASE_URL` et `APP_MAIL_FROM`, puis configurer le transport `mail()` de PHP :

```powershell
$env:APP_BASE_URL = 'http://127.0.0.1:8000'
$env:APP_MAIL_FROM = 'no-reply@example.invalid'
```

Sans ces paramètres ou sans transport mail fonctionnel, la réponse reste neutre mais le lien n'est pas livré. L'envoi réel n'a pas été vérifié dans cet environnement.

## Rôles et périmètre

La matrice proposée est dans [docs/roles.md](docs/roles.md). Les routes de comptes, profil, reset, journal et corbeille sont présentes. Les routes CRUD des clients, produits et commandes restent à intégrer par B ; le parcours complet de démonstration dépend de cette intégration.

## Validation

Les résultats sont consignés dans [todo_misaina.md](todo_misaina.md). `composer.json` ne définit pas de suite automatisée ; la validation repose sur le lint PHP, les contrôles du schéma et des essais HTTP manuels.