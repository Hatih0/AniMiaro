# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ                                       | Valeur                                                                   |
| ------------------------------------------- | ------------------------------------------------------------------------ |
| Membre 1 (nom, prénom)                     | ANDRIANANTENAINA Fitahiana Tolojanahary                                  |
| ETU 1 (numéro étudiant du membre 1)       | ETU004111                                                                |
| Membre 2 (nom, prénom)                     | 6lovatiana                                                               |
| ETU 2 (numéro étudiant du membre 2)       | ETU004311                                                                |
| Contexte choisi (gargote, papeterie, autre) | veterinaire                                                              |
| Nom du projet                               | AniMiaro                                                                 |
| Adresse du dépôt Git                      | [github.com/Hatih0/AniMiaro.git](https://github.com/Hatih0/AniMiaro.git)  |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [X] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [X] Vérification de l'adresse e-mail fonctionnelle
- [X] Journal des actions sensibles consultable par l'administrateur
- [X] Historique des changements de statut visible dans le détail d'une commande
- [X] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** Les tests navigateur complets restent utiles pour confirmer les liens reçus par e-mail et les actions du journal.

---

## Vue d'ensemble

| # | Étape                                    | Statut   | Date de fin |
| - | ----------------------------------------- | -------- | ----------- |
| 1 | Corbeille et restauration                 | Terminé | 14/12/2026 |
| 2 | Alertes du tableau de bord                | Terminé | 14/12/2026 |
| 3 | Préférences de l'utilisateur            | Terminé | 14/12/2026 |
| 4 | Gestion de la perte de connexion          | Terminé | 14/12/2026 |
| 5 | Contrôle qualité final                  | Terminé | 14/12/2026 |
| 6 | Jalon final du niveau 3 et démonstration | En cours | 14/12/2026 |

---

## Étape 1 : Corbeille et restauration

| Fonction                                                                    | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| --------------------------------------------------------------------------- | ---- | ---- | ---------------------------------------- |
| Écran de la corbeille (éléments dont `deleted_at` est rempli)          | [X]  | 14/12/2026 | ETU004111                               |
| Restauration d'un élément                                                 | [X]  | 14/12/2026 | ETU004111                               |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [X]  | 14/12/2026 | ETU004111                               |
| Restauration et suppression définitive écrites dans le journal            | [X]  | 14/12/2026 | ETU004111                               |
| Règle appliquée aux données liées lors d'une restauration               | [X]  | 14/12/2026 | ETU004111                               |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

La restauration remet seulement `deleted_at` à NULL. Elle ne restaure pas une donnée liée supprimée séparément.
Les commandes, factures et rendez-vous existants restent reliés au produit ou au service restauré.
Les éléments encore liés ne peuvent pas être supprimés définitivement afin de préserver l'historique.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non. Une suppression automatique serait risquée car elle peut effacer définitivement un élément nécessaire à l'historique ou à une vérification. Nous préférons une gestion manuelle par l'administrateur.

---

## Étape 2 : Alertes du tableau de bord

| Fonction                                                             | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| -------------------------------------------------------------------- | ---- | ---- | ---------------------------------------- |
| Alerte de stock bas, avec un seuil défini                           | [X]  | 14/12/2026 | ETU004111                               |
| Alerte de commandes en retard                                        | [X]  | 14/12/2026 | ETU004111                               |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [X]  | 14/12/2026 | ETU004111                               |
| Lien de chaque alerte vers la liste filtrée correspondante          | [X]  | 14/12/2026 | ETU004111                               |
| Calcul des alertes réalisé côté base de données                 | [X]  | 14/12/2026 | ETU004111                               |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : seuil fixe à 5 unités pour tous les produits publiés.
- Critère d'une commande en retard : une commande validée depuis plus de 7 jours et toujours non livrée.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT id, name, stock
FROM product
WHERE deleted_at IS NULL
  AND is_published = 1
  AND stock <= 5
ORDER BY stock ASC, name ASC;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction                                                                                | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| --------------------------------------------------------------------------------------- | ---- | ---- | ---------------------------------------- |
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma            | [X]  | 14/12/2026 | ETU004111                               |
| Choix de la langue (au moins deux langues pour les libellés principaux)                | [X]  | 14/12/2026 | ETU004111                               |
| Activation et désactivation des notifications                                          | [X]  | 14/12/2026 | ETU004111                               |
| Préférences enregistrées côté serveur                                              | [X]  | 14/12/2026 | ETU004111                               |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [X]  | 14/12/2026 | ETU004111                               |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Les préférences sont stockées dans une table `user_preference` liée à `user`.
Cette organisation garde les paramètres disponibles depuis tout navigateur après reconnexion.
Les textes principaux utilisent deux langues : français et malgache.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction                                                   | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ---------------------------------------------------------- | ---- | ---- | ---------------------------------------- |
| Message clair lorsqu'une requête échoue faute de réseau | [X]  | 14/12/2026 | ETU004111                               |
| Saisie du formulaire conservée après l'échec            | [X]  | 14/12/2026 | ETU004111                               |
| Bouton pour réessayer                                     | [X]  | 14/12/2026 | ETU004111                               |
| Détection de l'état en ligne ou hors ligne               | [X]  | 14/12/2026 | ETU004111                               |
| Aucun doublon créé lorsque l'utilisateur réessaie       | [X]  | 14/12/2026 | ETU004111                               |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Le test consiste à ouvrir un formulaire, à activer le mode hors ligne dans les outils du navigateur puis à envoyer le formulaire. Une bannière indique l'état hors ligne, les champs restent présents ou sont conservés dans `sessionStorage`, et le bouton permet de réessayer.
Lors des actions panier et commande, une clé d'unicité empêche l'exécution répétée de la même action.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Un nouvel essai peut répéter automatiquement une création ou une modification si le serveur a reçu la première demande mais que le navigateur n'a pas reçu sa réponse.
Une clé `idempotency_key` permet au serveur de reconnaître la deuxième demande et de ne pas l'exécuter de nouveau.
La clé est limitée dans la session et chaque action conserve une seule fois son identifiant.

---

## Étape 5 : Contrôle qualité final

- [X] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [X] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [X] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [X] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [X] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [X] Tests automatisés sur les parcours critiques disponibles

**Faiblesses connues du projet, expliquées honnêtement :** Les e-mails restent simulés dans `var/mail.log`, les tests navigateur ne remplacent pas encore tous les tests sur des appareils réels et les fonctions hors ligne couvrent surtout les formulaires principaux.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [X] Dépôt Git propre, avec un historique de commits lisible
- [X] `README` à jour (installation, lancement, comptes de démonstration)
- [X] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit :** https://github.com/Hatih0/AniMiaro/commit/d961b3d

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
| ------ | -------------- | ------------------------- | ------------------------ | ------------------------------------- |
| Étape 1 | GitHub Copilot | Ajouter corbeille, restauration et purge | Vérification des routes, modèles et journal | Ajout des écrans, contrôles serveur et actions journalisées |
| Étape 2 | GitHub Copilot | Ajouter alertes stock bas et commandes en retard | Test SQL et vérification du tableau de bord | Ajout du champ stock, seuil fixe et liens filtrés |
| Étape 3 | GitHub Copilot | Ajouter les préférences serveur | Vérification de la table et de la reconnexion | Ajout français/malgache et activation des notifications |
| Étape 4 | GitHub Copilot | Gérer la perte de connexion | Test hors ligne et vérification des clés d'unicité | Ajout du bandeau hors ligne, conservation et réessai |
| Étape 5 | GitHub Copilot | Préparer les tests et la qualité finale | Tests PHP, migrations et recherche des conflits | Ajout du script de contrôle niveau 3 partie 2 |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Une mauvaise réponse peut proposer du code sans vérifier les migrations sur une base existante. Nous repérons cette faiblesse en lisant le schéma réel, en exécutant la migration puis en relançant les tests.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Nous avons compris que les préférences doivent être enregistrées sur le serveur pour survivre à une nouvelle connexion.
Une requête peut échouer après avoir été reçue, donc une clé d'unicité évite de créer deux fois la même donnée.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
| ---- | ------ | --------- | -------------- | -------- |
| 14/12/2026 | 3 h | Implémentation de la corbeille, des alertes, des préférences et de la gestion hors ligne | Vérifier les parcours navigateur et la démonstration finale | Note de recherche à finaliser |

---

## Répartition du travail pour la partie 2

| Membre           | Principales contributions |
| ---------------- | ------------------------- |
| Membre 1 (ETU 1) | Schéma, migrations, modèles, vues, alertes, préférences, corbeille et tests |
| Membre 2 (ETU 2) | À compléter avec les actions réellement effectuées en séance |

---

## Bilan final du projet

**Points réussis :** Nous avons obtenu une application plus robuste avec historique, journal, corbeille, alertes et préférences persistantes.

**Difficultés principales du projet :** La compatibilité entre les bases déjà existantes et le nouveau schéma demande des migrations soigneuses.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Les formulaires envoient des paramètres vérifiés côté serveur, les sessions conservent l'utilisateur et les jetons CSRF protègent les actions.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** Nous vérifions désormais chaque suggestion avec des migrations, des tests PHP, les logs et les droits d'accès.

**Points à reprendre avec l'enseignant :** La politique de conservation des données définitivement supprimées et la mise en place d'un véritable service d'e-mails en production.
