# Flight PHP Skeleton App

Use this skeleton application to quickly setup and start working on a new Flight PHP application. This application uses the latest version of Flight PHP v3.

This skeleton is designed to be AI-friendly out of the box, with predefined instructions files for popular AI coding assistants such as GitHub Copilot, Cursor, and Windsurf. This helps streamline development and ensures your project is ready for modern, AI-assisted workflows.

This skeleton application was built for Composer. You also could download a zip of this repo, downloading a zip of the [flightphp/core](https://github.com/flightphp/core) repo, and manually autoload the files by running `require('flight/autoload.php')` in your `app/config/# FlightPHP Skeleton Project Instructions

This document provides guidelines and best practices for structuring and developing a project using the FlightPHP framework.

## Installation

Run this command from the directory in which you want to install your new Flight PHP application. (this will require PHP 7.4 or newer)

```bash
composer create-project flightphp/skeleton cool-project-name
```

Replace `cool-project-name` with the desired directory name for your new application.

After you create the project, make sure you go to the `app/config/config.php` and `app/config/services.php` and uncomment the lines related to the database you want to use before you get started.

> _Tip: This skeleton includes configuration files for AI coding assistants (Copilot, Cursor, Windsurf) to help you get the most out of AI-driven development tools from the start._

### Robust Setup of the Application

This skeleton will come with 2 versions of a starter application. The robust version is a fully structured application meant for projects that you anticipate will be a bigger size. This is setup with object oriented programming in mind so that it is easier to unit test and scale your project with multiple developers (or make it easier on yourself).

The robust version adds an `app/` directory where everything has a basic structure. This is how this skeleton is configured by default.meant

### Simple Setup of the Application

This is basically a single file application. The only exception to this is the config file which is still in the `app/config/` directory. This is a good starting point for smaller projects or projects that you don't anticipate will grow much.

To use the simple version, you'll need to move the `index-simple.php` file to the `public/` directory and rename it to `index.php`. You can delete any other controllers, views, or config files (except the `config.php` file of course).

With the simple setup, there is two very import security steps to be aware of.

- **DO NOT SAVE SENSITIVE CREDENTIALS TO THE `index.php` FILE**.
- **DO NOT COMMIT ANY TYPE OF SENSITIVE CREDENTIALS TO YOUR REPOSITORY**.

This is what the config file is for. If you need to save sensitive credentials, save them to the config file and then reference them in the `index.php` file.

## Running the Application

### No Dependency Setup

To run the application in development, you can run these commands

```bash
cd cool-project-name
composer start
```

After that, open `http://localhost:8000` in your browser.

__Note: If you run into an error similar to this `Failed to listen on localhost:8000 (reason: Address already in use)` then you'll need to change the port that the application is running on. You can do this by editing the `composer.json` file and changing the port in the `scripts.start` key.__

### Docker Setup

You can [install Docker](https://docs.docker.com/engine/install/) and use `docker-compose` to run the app with `docker`, so you can run these commands:

```bash
cd cool-project-name
docker-compose up -d
# or if a newer version of docker
docker compose up -d
```

After that, open `http://localhost:8000` in your browser.

### Vagrant Setup

You can [install Vagrant](https://vagrantup.com/download) and a provider like [VirtualBox](https://www.virtualbox.org/wiki/Downloads) and use simple run the following command to bring up an environment with PHP/MariaDB already setup based on [n0nag0n/firefly](https://github.com/n0nag0n/firefly)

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

Un administrateur connecté accède à `/admin` pour consulter les listes de clients, vétérinaires, secrétaires, rendez-vous, services et produits. Les services et les produits peuvent être créés, modifiés et publiés/dépubliés depuis leurs pages de gestion.

Pour une base existante, exécuter `php app/scripts/migrate_services_publication.php` afin d'ajouter l'état de publication des services. Les services existants sont publiés par défaut.

Les photos et le rôle stagiaire utilisent aussi des migrations idempotentes pour les bases existantes : `php app/scripts/migrate_service_images.php` et `php app/scripts/migrate_trainee_role.php`. Les images JPEG, PNG et WebP (5 Mo maximum) sont stockées dans `public/images/services`. Le format est vérifié à partir du contenu réel de l'image.

La suppression d'un service est bloquée s'il figure dans un rendez-vous ou une facture ; celle d'un produit est bloquée s'il figure sur une facture. La suppression d'un vétérinaire est bloquée s'il a des rendez-vous assignés. Ces opérations passent par une page de confirmation.

## Facturation

Après mise à jour d'une base existante, exécuter `php app/scripts/migrate_partial_clients_and_appointment_invoices.php` pour ajouter les clients non connectés et le lien de facturation des rendez-vous. La migration conserve les factures et peut être relancée sans risque.

L'espace secrétaire (`/secretaire/factures`) permet de créer une facture à partir d'un client connecté ou d'un client non connecté ajouté par son nom complet. La recherche de clients propose des suggestions dynamiques. La secrétaire peut enregistrer des paiements partiels ou complets et filtrer les factures par période, client et état de paiement.

Les produits publiés sont affichés dans la catégorie « Produits » de la vitrine, classés par catégorie et paginés par quatre. Chaque fiche produit est consultable sur `/produits/{id}`. L'administration les gère depuis `/admin/produits` : création, modification, publication et suppression après confirmation. Les photos JPEG, PNG et WebP (5 Mo maximum) sont stockées dans `public/images/products`. Le formulaire de facturation permet d'ajouter plusieurs services et produits sur une même facture, avec quantité et prix enregistrés pour chaque ligne. Les catégories et produits de démonstration sont insérés lors de l'initialisation de la base.

Pour une base existante, exécuter `php app/scripts/migrate_products_and_invoices.php`, puis `php app/scripts/migrate_product_categories.php`. Ces migrations ajoutent les données de démonstration et catégorisent les produits déjà enregistrés, tout en conservant les lignes de facture ; elles peuvent être relancées sans risque.

Les clients connectés peuvent ajouter plusieurs produits au panier flottant depuis la vitrine ou une fiche produit, modifier les quantités puis confirmer la commande. Chaque commande conserve le prix unitaire au moment de l’ajout ; le total est recalculé après chaque modification de ligne. La confirmation valide la commande et crée automatiquement une facture impayée. `/mes-commandes` affiche uniquement les commandes du client connecté ; l’administration les consulte et gère leur statut depuis `/admin/commandes`. Une commande sans paiement peut être annulée, ce qui annule aussi sa facture ; l’annulation est bloquée dès qu’un paiement existe. Pour une base existante, exécuter `php app/scripts/migrate_orders.php` après les migrations produits et factures.

Le menu `/secretaire/rendez-vous-a-facturer` liste les rendez-vous terminés non encore facturés. Une facture reprend le client et le service du rendez-vous, et un rendez-vous ne peut être facturé qu'une seule fois. Le tableau de bord admin affiche les commandes du jour, les commandes validées en attente de livraison, le CA encaissé pour une période choisie, le CA total et le solde restant à payer. Son graphique journalier regroupe le CA selon la date de facture afin de correspondre au montant payé de la liste filtrée `/admin/factures`.
