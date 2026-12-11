# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `\[x]`.

## Identité du binôme

| Champ                                       | Valeur                                 |
| ------------------------------------------- | -------------------------------------- |
| Membre 1 (usergit)                          | Hatih0                                 |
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
| 8 | Maquettes et retours visuels                          | À faire | …          |
| 9 | Jalon de fin de séance                               | À faire | …          |

\---

## Étape 1 : Organisation du binôme

* \[X] Contexte et nom du projet choisis
* \[X] Dépôt Git partagé créé, les deux membres y ont accès
* \[X] `.gitignore` en place (au minimum `vendor/`)
* \[X] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :**  creation du depot git fais par ETU004111 et le choix du projet par ETU004111 et ETU004311 et le premier commit par ETU004111

**Difficultés rencontrées :**  rien

\---

## Étape 2 : Environnement

* \[X] PHP installé (version : …)
* \[X] Composer installé (version : …)
* \[X] Extension `pdo\_sqlite` présente (vérifiée avec `php -m`)
* \[X] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :**  toute a ete deja en place

\---

## Étape 3 : Premier « Hello » avec Flight

* \[X] FlightPHP installé
* \[X] Une première route répond dans le navigateur
* \[X] Choix de départ : minimal / squelette (barrer la mention inutile)
* \[X] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Dans le route.php on recoit l' URL (la requete) via la mehode GET ou POST et on dit ensuite quelle page afficher ou quelle fonction du controller executer pour cette URL et on renvoye la reponse

\---

## Étape 4 : Cahier des charges et note de recherche

* \[ ] Cahier des charges lu par les deux membres
* \[X] Rôles et droits de chaque rôle définis (tableau ci-dessous)
* \[X] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action                                                                                                                                                                                                                                                                                                                                        | Visiteur                                                                                                                                                                                    | Utilisateur                                                                                                                                                                                  | Gestionnaire                                                                                                                                                                       | Administrateur                                                                                                                               |
| --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| Se connecter<br /><br />Voir un tableau de bord<br /><br />Ajouter un client<br /><br />Voir La liste des client/details<br /><br />modifier une commande<br /><br />Supprimer une commande/clients<br /><br />Consulter la liste des offre/service et details<br /><br />Modifier liste des offres / supprimer<br /><br />modifier le profil | Pas besoin<br /><br />Peuvent pas<br /><br />Peuvent pas<br /><br />Peuvent pas<br /><br />Peuvent pas<br /><br />Peuvent pas<br /><br />Peuvent<br /><br />Peuvent pas<br /><br />peut pas | Se connecter<br /><br />Peuvent pas<br /><br />Peuvent pas<br /><br />Peuvent pas<br /><br />Peuvent pas<br /><br />peuvent pas<br /><br />Peuvent<br /><br />Peuvent pas<br /><br />Peuvent | Se connecter<br /><br />Peuvent pas<br /><br />Peuvent<br /><br />Peuvent<br /><br />Peuvent<br /><br />peuvent pas<br /><br />Peuvent<br /><br />Peuvent pas<br /><br />Peuvent  | Se connecter<br /><br />Peut<br /><br />Peut<br /><br />Peut<br /><br />Peut<br /><br />Peut<br /><br />peut<br /><br />peut<br /><br />peut |

**Pistes de recherche traitées :**

| Piste                             | Réponse en 3 à 5 lignes                                                   | Source consultée |
| --------------------------------- | --------------------------------------------------------------------------- | ----------------- |
| Ce que fait utilisateur connecter | les utilisateur peut demander un rendez vous et soliciter de devenir client | …                |

\---

## Étape 5 : Modèle de données et base SQLite

* \[X] Attributs, types, clés et contraintes définis pour chaque entité
* \[X] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
* \[X] Fichier `schema.sql` écrit
* \[X] Fichier `seed.sql` avec des données de démonstration
* \[X] Base SQLite créée à partir des scripts
* \[X] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

l enregistrement de la facture s est fais en 2 table la mere et la fille et le payement peut se payer en plusieur fois dans ce cas la

**Difficultés rencontrées :**  connection PDO , y avait quelque ereurs au debut

\---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction                                               | Fait   | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------ | ------ | ---------- | ---------------------------------------- |
| Liste                                                  | \[ OK] | 08/12/2026 | ETU004111                                |
| Pagination                                             | [OK]   | 08/12/2026 | ETU004111                                |
| Détail                                                | \[OK]  | 08/12/2026 | ETU004111                                |
| Page 404 pour un identifiant inexistant                | \[OK]  | 08/12/2026 | ETU004111                                |
| Formulaire de création avec validation côté serveur | [OK]   | 08/12/2026 | ETU004111                                |
| Modification                                           | \[OK]  | 08/12/2026 | ETU004111                                |
| Suppression avec confirmation                          | \[OK ] | 08/12/2026 | ETU004111                                |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

on a utiliser l architecture MVC (Model,View,Controller) qui est vraiment adapter a flight et les ereurs liées a des identifiants introuvable est traité

\---

## Étape 7 : Authentification et rôles

| Fonction                              | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------- | ---- | ---- | ---------------------------------------- |
| Inscription                           | \[ ] | …   | …                                       |
| Connexion avec mot de passe haché    | \[ ] | …   | …                                       |
| Déconnexion                          | \[ ] | …   | …                                       |
| Protection des pages selon le rôle   | \[ ] | …   | …                                       |
| Contrôle des droits sur chaque route | \[ ] | …   | …                                       |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

…

\---

## Étape 8 : Maquettes et retours visuels

* [ok] Croquis ou maquettes des écrans principaux ajoutés au dépôt
* \[ok] Messages de succès et d'erreur présents
* \[ok] État « liste vide » présent
* \[ok] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

le police c est du serif elegant et la palete de couleur c est du Beige creme , vert foret fonce , blanc casse , vert sauge et teracotta

## Étape 9 : Jalon de fin de séance

* \[ok] Dépôt Git propre, avec un historique de commits lisible
* \[ok] `README` expliquant comment installer et lancer le projet
* \[ ok] Base SQLite créée par script
* \[ ok] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

\---

## Journal de séance

Une ligne par séance de travail.

| Date       | Durée | Réalisé | Reste à faire | Blocages |
| ---------- | ------ | --------- | -------------- | -------- |
| 08/12/2026 | …     | …        | …             | …       |

\---

## Répartition globale du travail

| Membre   | Principales contributions |
| -------- | ------------------------- |
| Membre 1 | …                        |
| Membre 2 | …                        |

\---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
