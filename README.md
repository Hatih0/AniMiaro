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

## Structure

<<<<<<< HEAD
```bash
cd cool-project-name
vagrant up
```

After that, open `http://localhost:8000` in your browser.

## Project Structure

This skeleton is organized for clarity and maintainability, and is also structured to be easily navigable by AI coding assistants. The following layout is recommended:

```
project-root/
│
├── app/                # Application-specific code
│   ├── controllers/    # Route controllers (e.g., HomeController.php)
│   ├── middlewares/    # Custom middleware classes/functions
│   ├── models/         # Data models (if needed)
│   ├── utils/          # Utility/helper functions
│   ├── views/          # View templates (if using)
│   └── commands/       # Custom CLI commands for Runway
│
├── public/             # Web root (index.php, assets, etc.)
│
├── config/             # Configuration files (database, app settings, routes)
│
├── vendor/             # Composer dependencies
│
├── tests/              # Unit and integration tests
│
├── composer.json       # Composer config
│
└── README.md           # Project overview
```

> _Predefined instructions for AI tools are included in this skeleton, making it easier for AI assistants to understand and help you with this structure._

## Do it!

That's it! Go build something flipping sweet!

## Rendez-vous client et vétérinaire

Les clients connectés peuvent créer une demande depuis leur espace, en choisissant un animal de leur compte, un vétérinaire, un service et une date future. La demande apparaît dans `/veterinaire/rendez-vous` uniquement pour le vétérinaire choisi ; son acceptation passe son statut à `planifie`.

Après mise à jour d'une base existante, exécuter une fois `php app/scripts/migrate_appointments.php` pour ajouter le vétérinaire assigné aux rendez-vous. Le script peut être relancé sans risque.

## Espace d'administration

Un administrateur connecté accède à `/admin` pour consulter les listes de clients, vétérinaires, secrétaires, rendez-vous et services. La gestion des services permet de les ajouter, modifier et publier/dépublier ; seuls les services publiés sont montrés sur la vitrine et proposés lors d'une demande de rendez-vous.

Pour une base existante, exécuter `php app/scripts/migrate_services_publication.php` afin d'ajouter l'état de publication des services. Les services existants sont publiés par défaut.

Les photos et le rôle stagiaire utilisent aussi des migrations idempotentes pour les bases existantes : `php app/scripts/migrate_service_images.php` et `php app/scripts/migrate_trainee_role.php`. Les images JPEG, PNG et WebP (5 Mo maximum) sont stockées dans `public/images/services`. Le format est vérifié à partir du contenu réel de l'image.

La suppression d'un service est bloquée s'il figure dans un rendez-vous ou une facture ; celle d'un vétérinaire est bloquée s'il a des rendez-vous assignés. Les deux opérations passent par une page de confirmation.

## Facturation

Après mise à jour d'une base existante, exécuter `php app/scripts/migrate_partial_clients_and_appointment_invoices.php` pour ajouter les clients non connectés et le lien de facturation des rendez-vous. La migration conserve les factures et peut être relancée sans risque.

L'archivage des comptes, services et animaux utilise une suppression logique. Après mise à jour d'une base existante, exécuter une fois `php app/scripts/migrate_soft_deletes.php` pour ajouter les colonnes d'archivage. Les administrateurs peuvent restaurer les éléments depuis `/admin/archive`. La suppression définitive reste bloquée lorsqu'un rendez-vous ou une facture conserve une référence historique.

L'espace secrétaire (`/secretaire/factures`) permet de créer une facture à partir d'un client connecté ou d'un client non connecté ajouté par son nom complet. La recherche de clients propose des suggestions dynamiques. La secrétaire peut enregistrer des paiements partiels ou complets et filtrer les factures par période, client et état de paiement.

Le menu `/secretaire/rendez-vous-a-facturer` liste les rendez-vous terminés non encore facturés. Une facture reprend le client et le service du rendez-vous, et un rendez-vous ne peut être facturé qu'une seule fois. Le tableau de bord admin affiche le CA encaissé et le solde restant à payer ; `/admin/factures` donne accès à la liste filtrable des factures.
=======
- `app/controllers` : contrôleurs des routes.
- `app/models` : accès aux données SQLite.
- `app/views` : vues PHP.
- `app/config/routes.php` : définition des routes.
- `app/database` : schéma, données de démonstration et base SQLite.
- `public` : racine web publique.
>>>>>>> fitahiana3
