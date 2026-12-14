# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ                                       | Valeur                                                                  |
| ------------------------------------------- | ----------------------------------------------------------------------- |
| Membre 1 (user git)                         | hatih0                                                                  |
| ETU 1 (numéro étudiant du membre 1)       | ETU004111                                                               |
| Membre 2 (user git)                         | 6lovatiana                                                              |
| ETU 2 (numéro étudiant du membre 2)       | ETU004311                                                               |
| Contexte choisi (gargote, papeterie, autre) | Veterinaire                                                             |
| Nom du projet                               | AniMiaro                                                                |
| Adresse du dépôt Git                      | [github.com/Hatih0/AniMiaro.git](https://github.com/Hatih0/AniMiaro.git) |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [X] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [X] Tri, recherche et filtres fonctionnent côté serveur
- [X] La suppression logique (`deleted_at`) fonctionne
- [X] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [X] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** Les tests navigateur complets et les scénarios de démonstration restent à effectuer.

---

## Vue d'ensemble

| # | Étape                                             | Statut   | Date de fin |
| - | -------------------------------------------------- | -------- | ----------- |
| 1 | Mot de passe oublié                               | Terminé | 14/12/2026 |
| 2 | Vérification de l'adresse e-mail                  | Terminé | 14/12/2026 |
| 3 | Journal des actions sensibles                      | Terminé | 14/12/2026 |
| 4 | Historique des changements de statut des commandes | Terminé | 14/12/2026  |
| 5 | Tests de sécurité de la partie 1                 | Terminé | 14/12/2026 |
| 6 | Jalon de la partie 1                               | En cours | 14/12/2026 |

---

## Étape 1 : Mot de passe oublié

| Fonction                                                   | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ---------------------------------------------------------- | ---- | ---- | ---------------------------------------- |
| Page de demande de réinitialisation                       | [x]  | 14/12/2026 | ETU004111                               |
| Jeton aléatoire stocké avec une date d'expiration        | [x]  | 14/12/2026 | ETU004111                               |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x]  | 14/12/2026 | ETU004111                               |
| Page de saisie du nouveau mot de passe                     | [x]  | 14/12/2026 | ETU004111                               |
| Jeton à usage unique, invalidé après emploi             | [x]  | 14/12/2026 | ETU004111                               |
| Message identique que le compte existe ou non              | [x]  | 14/12/2026 | ETU004111                               |
| Limite du nombre de demandes par adresse ou par période   | [x]  | 14/12/2026 | ETU004111                               |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : une heure pour une réinitialisation. Cette durée permet de recevoir le lien rapidement sans laisser longtemps une autorisation active.
- Jeton stocké en clair ou haché, avec la raison : le jeton est haché avec SHA-256 avant stockage. Ainsi, la base ne contient pas le secret envoyé à l'utilisateur.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi simulé dans `var/mail.log`, avec le lien complet et des droits restreints sur le fichier.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le jeton expire pour réduire la durée pendant laquelle un lien intercepté reste utilisable.
Il ne peut servir qu'une fois afin d'éviter qu'un même lien change plusieurs fois le mot de passe.
Après utilisation ou expiration, le lien est refusé et l'utilisateur reçoit un message clair.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction                                                               | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ---------------------------------------------------------------------- | ---- | ---- | ---------------------------------------- |
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x]  | 14/12/2026 | ETU004111                               |
| Lien de vérification envoyé à l'inscription                         | [x]  | 14/12/2026 | ETU004111                               |
| Renvoi possible du lien                                                | [x]  | 14/12/2026 | ETU004111                               |
| Accès limité tant que l'adresse n'est pas vérifiée                 | [x]  | 14/12/2026 | ETU004111                               |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement  | [x]  | 14/12/2026 | ETU004111                               |
| Ancienne adresse conservée jusqu'à la confirmation                   | [x]  | 14/12/2026 | ETU004111                               |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Les utilisateurs non vérifiés ne peuvent pas se connecter jusqu'à confirmation de l'adresse.
Cette règle protège les comptes contre les inscriptions avec une adresse erronée ou non contrôlée.
Les comptes de démonstration du fichier de données sont considérés comme déjà vérifiés pour permettre les tests.

---

## Étape 3 : Journal des actions sensibles

| Fonction                                                                | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ----------------------------------------------------------------------- | ---- | ---- | ---------------------------------------- |
| Table `AuditLog` ajoutée au schéma                                  | [x]  | 14/12/2026 | ETU004111                               |
| Connexions échouées enregistrées                                     | [x]  | 14/12/2026 | ETU004111                               |
| Suppressions (logiques et définitives) enregistrées                   | [x]  | 14/12/2026 | ETU004111                               |
| Changements de rôle enregistrés                                       | [x]  | 14/12/2026 | ETU004111                               |
| Écran `/admin/journal` réservé à l'administrateur                 | [x]  | 14/12/2026 | ETU004111                               |
| Liste paginée avec filtre par action, utilisateur et date              | [x]  | 14/12/2026 | ETU004111                               |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x]  | 14/12/2026 | ETU004111                               |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
| ------ | ------------------------ |
| `login_failed` | Identifier les tentatives de connexion refusées |
| `password_reset_requested` | Suivre les demandes de réinitialisation |
| `password_reset_completed` | Conserver une trace du changement de mot de passe |
| `email_change_requested` | Suivre les changements d’adresse en attente |
| `role_changed` | Connaître l’ancien rôle et le nouveau rôle |
| `product_soft_deleted` | Rechercher les produits masqués |
| `product_purged` | Tracer une suppression définitive de produit |
| `service_soft_deleted` | Rechercher les services masqués |
| `service_purged` | Tracer une suppression définitive de service |
| `user_deleted` | Conserver la suppression d’un utilisateur avec son ancien rôle |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction                                                                        | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------------------- | ---- | ---------- | ---------------------------------------- |
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x]  | 14/12/2026 | ETU004111                                |
| Enregistrement automatique à chaque changement de statut                       | [x]  | 14/12/2026 | ETU004111                                |
| Affichage chronologique dans le détail d'une commande                          | [x]  | 14/12/2026 | ETU004111                                |
| Transitions de statut autorisées définies et contrôlées côté serveur      | [x]  | 14/12/2026 | ETU004111                                |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé                           |
| ----------------- | ------------------------- | ----------------------------------------- |
| `draft`         | `cancelled`             | Administrateur                            |
| `validated`     | `delivered`             | Administrateur                            |
| `validated`     | `cancelled`             | Administrateur, sans paiement enregistré |
| `delivered`     | Aucun autre statut        | Aucun                                     |
| `cancelled`     | Aucun autre statut        | Aucun                                     |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test                                                   | Résultat attendu                         | Résultat constaté                                                                     |
| ------------------------------------------------------ | ----------------------------------------- | --------------------------------------------------------------------------------------- |
| Jeton de réinitialisation expiré                     | Refusé avec un message clair             | Réussi : le test CLI refuse un jeton dont la date est passée |
| Jeton de réinitialisation déjà utilisé             | Refusé                                   | Réussi : le test CLI refuse une seconde utilisation |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Réussi : aucune adresse connue n'est révélée |
| Plusieurs demandes rapprochées                        | Limite appliquée                         | Réussi : trois demandes sont autorisées, la quatrième est refusée |
| Accès au journal avec un compte non administrateur    | Refus (403)                               | Réussi : le compte `client1` reçoit HTTP 403 sur une route d'administration         |
| Changement de statut non autorisé par un utilisateur  | Refus                                     | Réussi : les statuts finaux n'ont aucune transition suivante                           |

**Autres tests réalisés :** Exécution du script `php tests/security_level3_part1.php`. Le test confirme que la table d'historique existe, que les colonnes obligatoires sont présentes, qu'aucun mot de passe ou jeton n'est enregistré et que les transitions `delivered` et `cancelled` sont finales.

---

## Étape 6 : Jalon de la partie 1

- [X] Dépôt Git propre, avec un historique de commits lisible
- [X] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [X] `schema.sql` et `seed.sql` à jour
- [X] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit :** https://github.com/Hatih0/AniMiaro/commit/501f2a5cbc81e3c52d5936996016e86c7ada6c35

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape   | Outil utilisé | Demande faite (résumée)                                   | Vérification effectuée                                      | Modifications apportées au résultat                                                     |
| -------- | -------------- | ----------------------------------------------------------- | ------------------------------------------------------------- | ----------------------------------------------------------------------------------------- |
| Étape 4 | GitHub Copilot | Ajouter la table et l'affichage de l'historique des statuts | Vérification du schéma, du modèle, des vues et syntaxe PHP | Ajout de la migration, de l'enregistrement transactionnel et de l'affichage chronologique |
| Étape 5 | GitHub Copilot | Ajouter les tests de sécurité disponibles                 | Test CLI SQLite et test HTTP avec le compte client            | Ajout du script de test et réponse 403 pour les comptes non administrateurs              |
| Étapes 1 à 3 | GitHub Copilot | Compléter réinitialisation, vérification e-mail et journal | Vérification des migrations, des jetons et des accès HTTP | Ajout des routes, des vues, des modèles et des journaux d'actions |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Nous avons vérifié que l'historique était enregistré dans la même transaction que le nouveau statut et que chaque ligne indiquait l'utilisateur connecté.

---

## Journal de séance

Une ligne par séance de travail.

| Date       | Durée | Réalisé                                                               | Reste à faire                                                   | Blocages                                |
| ---------- | ------ | ----------------------------------------------------------------------- | ---------------------------------------------------------------- | --------------------------------------- |
| 14/12/2026 | 2 h    | Implémentation de l'historique des changements de statut des commandes | Tester un changement de statut réel dans la page administrateur | sur le verification de l adresse e-mail |

---

## Répartition du travail pour la partie 1

| Membre           | Principales contributions                                                                           |
| ---------------- | --------------------------------------------------------------------------------------------------- |
| Membre 1 (ETU 1) | Implémentation du modèle, du schéma, de la migration, des contrôles de statut et de l'affichage |
| Membre 2 (ETU 2) | À compléter avec les tâches réellement réalisées pendant les séances                         |

---

## Bilan de la partie 1

**Points réussis :** La partie 4 conserve automatiquement chaque changement de statut avec l'ancien statut, le nouveau statut, l'utilisateur et la date.

**Difficultés principales :** Vérifier que toutes les modifications passent par la même transaction et que l'affichage reste lisible.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Les changements importants doivent être contrôlés côté serveur. Il faut aussi conserver une trace des opérations pour savoir qui a modifié une commande et quand.

**Points à reprendre avec l'enseignant :** La méthode à utiliser pour conserver les anciens statuts lors d'une mise à jour de données déjà présente en production.
