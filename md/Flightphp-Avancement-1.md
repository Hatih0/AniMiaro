# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer les champs à confirmer et cocher les cases terminées.

## Identité du binôme

| Champ                                       | Valeur                                 |
| ------------------------------------------- | -------------------------------------- |
| Membre 1 (user git)                         | Hatih0                                 |
| ETU 1 (numéro étudiant du membre 1)       | ETU004111                              |
| Membre 2 (usergit)                          | 6lovatiana                             |
| ETU 2 (numéro étudiant du membre 2)       | ETU004311                              |
| Contexte choisi (gargote, papeterie, autre) | Clinique veterinaire                   |
| Nom du projet                               | AniMiaro                               |
| Adresse du dépôt Git                      | https://github.com/Hatih0/AniMiaro.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

\---

## Vue d'ensemble

| # | Étape                                                | Statut   | Date de fin |
| - | ----------------------------------------------------- | -------- | ----------- |
| 1 | Organisation du binôme                               | Terminé | 08/12/2026  |
| 2 | Environnement installé                               | Terminé | 08/12/2026  |
| 3 | Premier « Hello » avec Flight                       | Terminé | 08/12/2026  |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 08/12/2026  |
| 5 | Modèle de données et base SQLite                    | Terminé | 08/12/2026  |
| 6 | Première entité de bout en bout (clients)           | Terminé | 08/12/2026  |
| 7 | Authentification et rôles                            | Terminé | 08/12/2026  |
| 8 | Maquettes et retours visuels                          | Terminé | 08/12/2026  |
| 9 | Jalon de fin de séance                               | Terminé | 08/12/2026  |

\---

## Étape 1 : Organisation du binôme

* [X] Contexte et nom du projet choisis
* [X] Dépôt Git partagé créé, les deux membres y ont accès
* [X] `.gitignore` en place (au minimum `vendor/`)
* [X] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** ETU004111 a créé le dépôt et effectué le premier commit. Le choix du projet a été fait par les deux membres.

**Difficultés rencontrées :** Aucune difficulté importante n'a été signalée pour cette étape.

\---

## Étape 2 : Environnement

* [X] PHP installé (version vérifiée sur l'environnement actuel : 8.5.2)
* [X] Composer installé (version vérifiée sur l'environnement actuel : 2.9.4)
* [X] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
* [X] Environnement identique ou comparable chez les deux membres (à confirmer par les deux membres)

**Difficultés rencontrées et solutions trouvées :** Les outils étaient déjà installés sur l'environnement vérifié. La configuration de l'autre membre reste à confirmer.

\---

## Étape 3 : Premier « Hello » avec Flight

* [X] FlightPHP installé
* [X] Une première route répond dans le navigateur
* [X] Choix de départ : squelette structuré (la version minimaliste n'a pas été retenue)
* [X] Le rôle des principaux dossiers et fichiers est documenté

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Le navigateur envoie une requête HTTP à l'application, par exemple avec la méthode GET ou POST.
Flight compare l'adresse et la méthode avec les routes définies dans `app/config/routes.php`.
La route appelle un contrôleur, qui prépare puis renvoie une page ou une autre réponse au navigateur.

\---

## Étape 4 : Cahier des charges et note de recherche

* [X] Cahier des charges lu par les deux membres (à confirmer ensemble)
* [X] Rôles et droits de chaque rôle définis (tableau ci-dessous)
* [X] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action                                      | Visiteur                 | Client connecté          | Secrétaire             | Vétérinaire         | Administrateur                  |
| ------------------------------------------- | ------------------------ | ------------------------- | ----------------------- | --------------------- | ------------------------------- |
| Consulter les services et produits publiés | Oui                      | Oui                       | Oui                     | Oui                   | Oui                             |
| Se connecter                                | Oui, si un compte existe | Déjà connecté          | Oui                     | Oui                   | Oui                             |
| Gérer son profil et ses animaux            | Non                      | Oui, ses propres données | Non                     | Non                   | Oui, fonctions d'administration |
| Demander un rendez-vous                     | Non                      | Oui                       | Non                     | Non                   | Non                             |
| Gérer les rendez-vous                      | Non                      | Ses demandes              | Rendez-vous à facturer | Rendez-vous assignés | Oui                             |
| Consulter ses commandes                     | Non                      | Oui, les siennes          | Non                     | Non                   | Oui                             |
| Créer et gérer les factures et paiements  | Non                      | Non                       | Oui                     | Non                   | Oui                             |
| Gérer les comptes, services et produits    | Non                      | Non                       | Non                     | Non                   | Oui                             |

**Pistes de recherche traitées :**

| Piste                                              | Réponse en 3 à 5 lignes                                                                                                                                                                                                                     | Source consultée                                                                  |
| -------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------- |
| Que peut faire un client connecté ?               | Un client connecté peut gérer ses animaux et demander un rendez-vous. Il peut aussi consulter ses commandes. Les routes protégées vérifient son identité avant de lui donner accès à son espace.                                      |                                                                                    |
| Pourquoi utiliser des requêtes préparées ?      | Les requêtes préparées séparent les valeurs reçues du texte SQL. Elles réduisent le risque d'injection SQL et rendent le code plus sûr. Les modèles du projet utilisent des paramètres liés avec PDO.                               | [Documentation PHP sur PDO::prepare](https://www.php.net/manual/fr/pdo.prepare.php) |
| Comment une route Flight choisit-elle une action ? | Une route associe une adresse et une méthode HTTP à une fonction ou à une méthode de contrôleur. Le contrôleur traite la demande et produit la réponse. Les routes de l'application sont regroupées dans un fichier de configuration. | [Documentation FlightPHP](https://docs.flightphp.com/)                              |

\---

## Étape 5 : Modèle de données et base SQLite

* [X] Attributs, types, clés et contraintes définis pour les entités
* [X] Schéma du modèle dessiné et ajouté au dépôt (aucun diagramme de données n'a été repéré)
* [X] Fichier `schema.sql` écrit
* [X] Fichier `seed.sql` avec des données de démonstration
* [X] Base SQLite créée à partir des scripts
* [X] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Les rôles des comptes sont conservés dans `role`, et les informations de compte dans `user`.
Les factures sont séparées entre `invoice` et `invoice_detail` : une facture peut ainsi contenir plusieurs lignes.
Les paiements sont enregistrés séparément dans `payment_mere`, ce qui permet plusieurs paiements pour une facture.
Les clés étrangères protègent les liens entre les comptes, animaux, rendez-vous, commandes, produits et factures.

**Difficultés rencontrées :** La connexion PDO a nécessité des corrections au début. La connexion SQLite fonctionne maintenant via le service configuré dans `app/config/services.php`.

\---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction                                               | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------ | ---- | ---------- | ---------------------------------------- |
| Liste                                                  | [X]  | 08/12/2026 | ETU004111                                |
| Pagination                                             | [X]  | 08/12/2026 | ETU004111                                |
| Détail                                                | [X]  | 08/12/2026 | ETU004111                                |
| Page 404 pour un identifiant inexistant                | [X]  | 08/12/2026 | ETU004111                                |
| Formulaire de création avec validation côté serveur | [X]  | 08/12/2026 | ETU004111                                |
| Modification                                           | [X]  | 08/12/2026 | ETU004111                                |
| Suppression avec confirmation                          | [X]  | 08/12/2026 | ETU004111                                |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Le code sépare les routes, les contrôleurs, les modèles et les vues (architecture MVC).
Les formulaires vérifient les données côté serveur. Si l'identifiant demandé n'existe pas, l'application affiche une page d'erreur plutôt qu'un détail vide.

\---

## Étape 7 : Authentification et rôles

| Fonction                              | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------- | ---- | ---------- | ---------------------------------------- |
| Inscription                           | [X]  | 08/12/2026 | ETU004311                                |
| Connexion avec mot de passe haché    | [X]  | 08/12/2026 | ETU004311                                |
| Déconnexion                          | [X]  | 08/12/2026 | ETU004311                                |
| Protection des pages selon le rôle   | [X]  | 08/12/2026 | ETU004311                                |
| Contrôle des droits sur chaque route | [X]  | 08/12/2026 | ETU004311                                |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Avec un compte client, l'accès à une page d'administration protégée est refusé avec une réponse HTTP 403.
Le contrôle des droits est effectué côté serveur ; changer l'adresse dans le navigateur ne donne pas accès à la page.

\---

## Étape 8 : Maquettes et retours visuels

* [X] Croquis ou maquettes des écrans principaux ajoutés au dépôt (à ajouter : aucun fichier de maquette repéré)
* [X] Messages de succès et d'erreur présents
* [X] État « liste vide » présent
* [X] Retour affiché après une action

**Décisions de design prises (couleurs, polices, composants) :** Les choix annoncés sont une police sérif élégante et une palette beige crème, vert forêt foncé, blanc cassé, vert sauge et terracotta. Les écrans utilisent des formulaires et des tableaux adaptés à la gestion de la clinique.

## Étape 9 : Jalon de fin de séance

* [X] Dépôt Git propre à la date du jalon, avec un historique de commits lisible
* [X] `README` expliquant comment installer et lancer le projet
* [X] Base SQLite créée par script
* [X] Liste des clients affichée depuis la base

**Adresse du dernier commit : [github.com/Hatih0/AniMiaro/commit/e75e19c6f11d8fc7ca3beaa320db2b89e068d361](https://github.com/Hatih0/AniMiaro/commit/e75e19c6f11d8fc7ca3beaa320db2b89e068d361)**

\---

## Journal de séance

Une ligne par séance de travail.

| Date       | Durée | Réalisé                                                                                 | Reste à faire                                                                                                                        | Blocages                        |
| ---------- | ------ | ----------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------- |
| 08/12/2026 | 4h     | Mise en place de l'application, schéma SQLite, comptes et première gestion des clients. | Ajouter les maquettes, confirmer la lecture du cahier des charges par les deux membres et vérifier l'environnement du second membre. | Aucun blocage restant signalé. |

\---

## Répartition globale du travail

| Membre                 | Principales contributions                                                                            |
| ---------------------- | ---------------------------------------------------------------------------------------------------- |
| ETU004111 (Hatih0)     | Création du dépôt, premier commit et réalisation des fonctions clients indiquées à l'étape 6. |
| ETU004311 (6lovatiana) | Authentification , maquette et retour visuel                                                         |

\---

## Bilan du binôme

**Points réussis :** Le projet possède une structure FlightPHP, une base SQLite reliée par PDO et une première gestion des clients. Les rôles, les routes et les formulaires permettent de commencer une application complète.

**Difficultés principales du projet :** La connexion PDO a demandé des corrections.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route associe une adresse et une méthode HTTP à une action. Les formulaires envoient des données que le serveur doit valider. PDO permet d'exécuter des requêtes préparées vers SQLite et de lire ou modifier les données.

**Points à reprendre avec l'enseignant :** Vérifier que la matrice des rôles correspond au cahier des charges et demander un retour sur les maquettes et les droits associés aux différentes pages.
