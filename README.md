# AniMiaro

AniMiaro est une application web de gestion de clinique vétérinaire développée avec FlightPHP et SQLite.

## Prérequis

- PHP 7.4 ou supérieur avec les extensions `pdo_sqlite` et `json`
- Composer

## Installation

```bash
composer install
php app/scripts/init_database.php
php app/scripts/migrate_soft_deletes.php
composer start
```

Ouvrir ensuite `http://localhost:8000`.

Pour recréer entièrement la base, arrêter l'application puis supprimer `app/database/database.sqlite`, puis relancer `php app/scripts/init_database.php`. La base est créée à partir de `app/database/schema.sql` et `app/database/seed.sql`.

## Comptes de démonstration

Tous les comptes utilisent le mot de passe `password`.

| Rôle | Nom d'utilisateur |
| --- | --- |
| Administrateur | `admin` |
| Vétérinaire | `veterinaire1` |
| Secrétaire | `secretaire1` |
| Client | `client1` |

## Fonctionnalités principales

- Comptes, rôles et profils utilisateurs.
- Gestion des clients, vétérinaires, secrétaires et stagiaires.
- Gestion des animaux, rendez-vous, services et produits.
- Boutique, panier, commandes et factures.
- Paiements, tableau de bord et filtres de factures.
- Recherche, tri et filtres côté serveur pour les commandes administrateur.
- Suppression logique des produits et services inutilisés.
- Historique chronologique des changements de statut des commandes.

## Migration de l'historique des commandes

Sur une base déjà créée, exécuter :

```bash
php app/scripts/migrate_order_status_history.php
```

## Test de sécurité de la partie 1

Exécuter le test disponible pour vérifier l'historique des statuts et les transitions :

```bash
php tests/security_level3_part1.php
```

## Structure

- `app/controllers` : contrôleurs des routes.
- `app/models` : accès aux données SQLite.
- `app/views` : vues PHP.
- `app/config/routes.php` : définition des routes.
- `app/database` : schéma, données de démonstration et base SQLite.
- `public` : racine web publique.
