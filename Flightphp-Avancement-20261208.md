# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | fabrajo19032004 |
| ETU 1 (numéro étudiant du membre 1) | 4114 |
| Membre 2 (user git) | Jonathanranaivoson |
| ETU 2 (numéro étudiant du membre 2) | 4392 |
| Contexte choisi (gargote, papeterie, autre) | gargote |
| Nom du projet | Gargoty |
| Adresse du dépôt Git | https://github.com/Jonathanranaivoson/4114_4392_app_complet.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** les parcours sont codés, mais on n'a pas noté de test HTTP complet. Nos tests portent sur les rôles et quelques règles d'administration, pas sur l'inscription, la connexion ou le CRUD client. Le README est encore celui du squelette et ne donne pas les comptes de démonstration. Les produits et les commandes n'existent que dans le SQL.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | En cours (tables SQL provisoires, pas d'interface) | — |
| 2 | Commandes et lignes de commande | En cours (tables SQL provisoires, pas de logique métier) | — |
| 3 | Tri, recherche et filtres | À faire | — |
| 4 | Formulaires complets | En cours (clients seulement) | — |
| 5 | Suppression logique et suppression définitive | À faire | — |
| 6 | Tableau de bord | À faire | — |
| 7 | Profil et paramètres | À faire | — |
| 8 | Navigation et retours à l'utilisateur | En cours (quelques messages sur les écrans clients) | — |
| 9 | Design finalisé | À faire | — |
| 10 | Jalon final et démonstration | À faire | — |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 09/12/2026 | ETU004114 |
| Liste des produits avec leur catégorie | [x] | 09/12/2026 | ETU004114 |
| Détail d'un produit | [x] | 09/12/2026 | ETU004114 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 09/12/2026 | ETU004114 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 09/12/2026 | ETU004114 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Pour l'instant on a une table `plats` avec un prix et une catégorie en texte, plus quelques plats d'exemple. Il manque la table des catégories, le stock, la contrainte de prix positif, ainsi que le modèle, les routes et les écrans. On justifiera la modélisation quand elle sera complète.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 08/12/2026 | ETU 4114 (schéma SQL seulement) |
| Création d'une commande avec plusieurs lignes | [x] | 09/12/2026 | ETU004114 |
| Prix unitaire copié dans la ligne (`prix_unitaire`) | [x] | 09/12/2026 | ETU004114 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 09/12/2026 | ETU004114 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 09/12/2026 | ETU004114 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 09/12/2026 | ETU004114 |
| Un utilisateur ne modifie que ses propres commandes | [ ] | — | — |
| Annulation d'une commande par le gestionnaire | [ ] | — | — |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Les champs `total` et `prix_unitaire` sont dans le schéma, mais le calcul n'est pas encore codé.
Le total sera la somme des `quantite × prix_unitaire` de chaque ligne.
On copie le prix pour qu'une ancienne commande ne change pas si le prix du plat change.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Pas encore fait, car il n'y a ni route de commande ni règle de propriété. Nos tests actuels ne vérifient que les accès aux clients et à l'administration.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [ ] | — | — |
| Recherche textuelle avec délai de déclenchement | [ ] | — | — |
| Filtres (statut, date, catégorie) | [ ] | — | — |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [ ] | — | — |
| Message clair quand aucun résultat ne correspond | [ ] | — | — |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Pas encore fait. La liste des clients a seulement la pagination (paramètre `page`), sans recherche, filtre ni tri.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** pas encore testé.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné (formulaires clients)
- [x] Saisie conservée après une erreur (formulaires clients)
- [x] Protection contre le double envoi (boutons des formulaires clients désactivés à l'envoi)
- [x] Validation côté serveur au moins aussi stricte que côté client (formulaires clients)
- [x] Règles des formulaires actuellement présents renseignées ci-dessous ; les formulaires des fonctionnalités restantes n'existent pas encore

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Création d'un client | Nom et téléphone obligatoires ; email facultatif, mais valide et unique | Sous le champ, la saisie est gardée |
| Modification d'un client | Nom et téléphone obligatoires ; email facultatif, mais valide | Sous le champ, la saisie est gardée |
| Inscription | Nom obligatoire ; email valide et unique ; mot de passe de 6 caractères minimum | Message général dans le formulaire |
| Connexion | Email et mot de passe comparés au compte (mot de passe haché) | « Email ou mot de passe incorrect. » |

Il faudra faire pareil pour les formulaires produit et commande. À noter : en modifiant un client, on ne vérifie pas que le nouvel email est unique.

---

## Étape 5 : Suppression logique et suppression définitive

- [ ] Champ `deleted_at` présent sur les entités concernées
- [ ] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [ ] Les listes et les recherches ignorent les lignes supprimées
- [ ] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée pour les clients et les relations SQL existantes

**Règle choisie pour les données liées et justification :**

On ne peut pas supprimer un client qui a une commande (`ON DELETE RESTRICT`), c'est écrit dans `regles-de-gestion.md`. Même blocage pour un plat déjà commandé. Par contre, supprimer une commande supprime aussi ses lignes (`ON DELETE CASCADE`). Ces règles sont dans le SQL, mais l'application ne gère pas encore les commandes. Il n'y a pas de `deleted_at` ni de corbeille : aujourd'hui, la suppression d'un client est définitive et c'est le gestionnaire qui la fait, pas l'administrateur.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [ ] | — | — |
| Chiffre d'affaires | [ ] | — | — |
| Commandes en attente | [ ] | — | — |
| Choix de la période | [ ] | — | — |
| Graphique d'évolution adapté à la donnée | [ ] | — | — |
| Totaux identiques à ceux des listes | [ ] | — | — |

**Type de graphique choisi et justification :** pas encore choisi. Le tableau de bord n'affiche que le nom et le rôle de l'utilisateur.

**Requête SQL principale du tableau de bord (à coller) :**

```
-- Aucune requête pour l'instant : le tableau de bord ne calcule rien.
```

---

## Étape 7 : Profil et paramètres

- [ ] Modification du nom et de l'e-mail
- [ ] Changement de mot de passe avec saisie de l'ancien
- [ ] Aucun champ « rôle » accepté dans une requête de profil
- [ ] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** pas fait, il n'y a pas encore de page profil ni de changement de mot de passe. Le rôle se change seulement dans l'administration des comptes, et des tests unitaires vérifient qu'on ne peut pas modifier son propre rôle.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [ ] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action (boutons des formulaires clients)
- [x] État « liste vide » avec consigne (liste des clients et comptes)
- [ ] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur (messages existants)

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** aucun test noté. Quand on revient à la liste des clients, on perd la page où on était.

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (aucune mesure réalisée)
- [ ] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

Personne n'a encore testé et le contraste n'a pas été mesuré. L'interface est basique : pas de charte, de maquette ni de vérification sur téléphone dans le dépôt.

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible (état vérifié le 08/12/2026)
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit :** https://github.com/Jonathanranaivoson/4114_4392_app_complet/commit/19ef71ff644ab2bd964e38af9770075424e71a60

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Suivi d'avancement | Assistant IA (Copilot SDK dans VS Code) | Comparer ce suivi avec ce qu'il y a vraiment dans le dépôt | Lecture des routes, contrôleurs, vues, migrations, tests et documentation ; code non modifié | Seul ce fichier a été complété, les fonctions manquantes restent décochées |
| Suivi d'avancement | Claude | Reformuler les réponses dans un style plus simple | À relire par le binôme | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Pas d'exemple vérifié pendant cette séance. À compléter avec un cas qu'on aura vraiment rencontré.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

À valider à deux : la route relie une URL à un contrôleur. Le contrôleur traite la demande, passe par un modèle pour lire ou écrire en base, puis affiche une vue. Les migrations servent à faire évoluer la structure de la base.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/2026 | Non suivie | ETU 4114 : installation locale, routes de test, migrations SQLite, premières pages de connexion. | Valider l'authentification, définir les rôles, puis les fonctions métier. | ETU 4392 absent ; environnement non vérifié. |
| 08/12/2026 | Non suivie | ETU 4114 : gestion des clients (liste, pagination, détail, ajout, modification, suppression), rôles et administration des comptes. Ébauches SQL des plats et commandes. | Produits, commandes, recherche, filtres, tableau de bord, profil, maquettes et tests HTTP complets. | ETU 4392 absent ; participation non confirmée. |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | 4114 : base FlightPHP, migrations SQLite, authentification, clients, protection par rôle et administration des comptes. |
| Membre 2 (ETU 2) | 4392 : pas de contribution notée dans le suivi ; absent les 07 et 08/12/2026. |

---

## Bilan du binôme

**Points réussis :** le projet FlightPHP démarre, et on a la connexion, les clients et la gestion des rôles. Les rôles et quelques règles administrateur ont des tests unitaires. Les tables pour la suite sont ébauchées.

**Difficultés principales du projet :** les produits, les commandes et le tableau de bord restent à faire, et le schéma actuel est trop provisoire pour valider ces parcours. On n'a pas non plus de tests HTTP complets, de maquettes ni de tests utilisateurs.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** une requête HTTP passe par une route jusqu'à un contrôleur. Il vérifie les données reçues, utilise un modèle pour accéder à SQLite et renvoie une vue Twig. Les migrations créent les tables, et les clés étrangères contrôlent les liens entre elles.

**Points à reprendre avec l'enseignant :** la modélisation des catégories, produits et commandes (statuts, historique des prix), les règles de suppression, et ce qui est attendu pour la démonstration et le design.