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
php app/scripts/migrate_security_part1.php
composer start
```

Ouvrir ensuite `http://localhost:8000`.

Les e-mails de réinitialisation et de vérification sont simulés : les liens sont ajoutés dans `var/mail.log` (à garder privé). Les jetons expirent après une heure pour une réinitialisation et 24 heures pour une vérification. Ils sont aléatoires, hachés en base, à usage unique; les demandes sont limitées à trois par compte et par heure. Les nouveaux comptes doivent vérifier leur adresse avant de se connecter. Les comptes du seed sont déjà vérifiés.

Le journal des actions sensibles est disponible pour les administrateurs à `/admin/journal`.

Pour recréer entièrement la base, arrêter l'application puis supprimer `app/database/database.sqlite`, puis relancer `php app/scripts/init_database.php`. La base est créée à partir de `app/database/schema.sql` et `app/database/seed.sql`.

## Comptes de démonstration

Tous les comptes utilisent le mot de passe `password`.

| Rôle          | Nom d'utilisateur |
| -------------- | ----------------- |
| Administrateur | `admin`         |
| Vétérinaire  | `veterinaire1`  |
| Secrétaire    | `secretaire1`   |
| Client         | `client1`       |

## Fonctionnalités principales

- Comptes, rôles et profils utilisateurs.
- Gestion des clients, vétérinaires, secrétaires et stagiaires.
- Gestion des animaux, rendez-vous, services et produits.
- Boutique, panier, commandes et factures.
- Paiements, tableau de bord et filtres de factures.
- Recherche, tri et filtres côté serveur pour les commandes administrateur.
- Suppression logique des produits et services inutilisés.
- Historique chronologique des changements de statut des commandes.
- Réinitialisation du mot de passe, vérification d’e-mail et journal d’administration.
- Corbeille avec restauration et suppression définitive des produits/services.
- Alertes de stock bas et de commandes validées depuis plus de 7 jours.
- Préférences serveur de langue et notifications.
- Conservation des saisies et bouton de réessai lors d’une perte de connexion.

## Migration de l'historique des commandes

Sur une base déjà créée, exécuter :

```bash
php app/scripts/migrate_order_status_history.php
```

## Migration du niveau 3 partie 2

Sur une base existante, exécuter :

```bash
php app/scripts/migrate_level3_part2.php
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

### Fonction non terminé :

- mot de passe oublié
- test de securité partie 1
- journal des actions sensibles
