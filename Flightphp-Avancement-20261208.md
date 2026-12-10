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

**Points du niveau 1 encore fragiles à corriger avant de continuer :** L'authentification et la gestion des clients sont deja en code, mais seule la liste des clients a été testée dans le navigateur. Les tests PHPUnit couvrent les règles métier, les produits et les commandes, mais il manque un test complet de l'application (HTTP).

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé (liste, detail, creation et modification ; test manuel à faire) | 09/12/2026 |
| 2 | Commandes et lignes de commande | Terminé (modification réservée au gestionnaire ; test manuel restant) | 09/12/2026 |
| 3 | Tri, recherche et filtres | Terminé (tri et filtres des commandes ; test volumétrique restant) | 09/12/2026 |
| 4 | Formulaires complets | En cours (clients, produits et commandes ; protection contre le double envoi partielle) | — |
| 5 | Suppression logique et suppression définitive | En cours (relations SQL définies, corbeille absente) | — |
| 6 | Tableau de bord | À faire | — |
| 7 | Profil et paramètres | À faire | — |
| 8 | Navigation et retours à l'utilisateur | En cours (messages et états vides sur plusieurs écrans ; retours à tester) | — |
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

Le schéma utilise `categories` et `products` avec une clé étrangère restrictive, un prix non négatif et un stock entier non négatif. Les catégories sont fournies par les données initiales ; leur gestion depuis l'interface reste à faire. La liste, le détail et les formulaires de création/modification des produits sont implémentés. Le formulaire de suppression visible sur le détail n'a pas de route correspondante : la suppression d'un produit n'est donc pas fonctionnelle.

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
| Modification des brouillons réservée au gestionnaire | [x] | 09/12/2026 | ETU4392 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 09/12/2026 | ETU004114 |
| Annulation d'une commande par le gestionnaire | [x] | 09/12/2026 | ETU4392 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

À la création, le prix du produit est copié dans chaque ligne et le total est la somme des `quantité × prix_unitaire`.
Lorsqu'un brouillon est modifié, les lignes et le total sont recalculés. À la validation, le code reprend le prix courant du produit, met à jour les lignes et le total, puis réserve le stock.
Après validation, ce prix est conservé dans la ligne ; le modèle ne lie donc pas le prix historique au tarif courant du produit.

**Vérification des droits sur la modification des commandes :**

Choix retenu : seul le gestionnaire peut modifier les brouillons et gérer les changements de statut ; les employés peuvent créer et consulter les commandes, mais ne peuvent pas les modifier. Le middleware gestionnaire a un test unitaire de refus pour les autres rôles. Ce comportement n'a pas encore été vérifié manuellement en HTTP.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 09/12/2026 | ETU4392 |
| Recherche textuelle avec délai de déclenchement | [x] | 09/12/2026 | ETU4392 |
| Filtres (statut, date, catégorie) | [x] | 09/12/2026 | ETU4392 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 09/12/2026 | ETU4392 |
| Message clair quand aucun résultat ne correspond | [x] | 09/12/2026 | ETU4392 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire GET transmet la recherche, le statut, les dates et la catégorie à la route des commandes.
Le contrôleur valide les paramètres ; le modèle construit des conditions SQL paramétrées et n'accepte que des colonnes de tri autorisées.
La recherche se déclenche après 300 ms ; les liens de tri et de pagination conservent les autres filtres dans l'adresse.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** pas encore testé.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné (clients, produits et commandes)
- [x] Saisie conservée après une erreur (clients, produits et commandes)
- [x] Protection contre le double envoi (boutons des formulaires clients désactivés à l'envoi)
- [x] Validation côté serveur au moins aussi stricte que côté client (clients, produits et commandes)
- [x] Règles des formulaires actuellement présents renseignées ci-dessous ; les formulaires produit/commande ne bloquent pas encore le double envoi

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Création d'un client | Nom et téléphone obligatoires ; email facultatif, mais valide et unique | Sous le champ, la saisie est gardée |
| Modification d'un client | Nom et téléphone obligatoires ; email facultatif et valide ; l'unicité du nouvel email n'est pas vérifiée | Sous le champ, la saisie est gardée |
| Inscription | Nom obligatoire ; email valide et unique ; mot de passe de 6 caractères minimum | Message général dans le formulaire |
| Connexion | Email et mot de passe comparés au compte (mot de passe haché) | « Email ou mot de passe incorrect. » |
| Création/modification d'un produit | Nom obligatoire ; prix numérique positif ou nul ; stock entier positif ou nul ; catégorie existante | Sous le champ concerné ; saisie conservée |
| Création/modification d'une commande | Client existant ; au moins une ligne ; produit existant ; quantité entière supérieure à zéro. Le stock est vérifié lors de la validation | Sous le champ concerné ou message récapitulatif ; saisie conservée |

À noter : les produits et commandes ont des validations serveur, mais leurs formulaires n'empêchent pas encore le double envoi. En modifiant un client, on ne vérifie pas que le nouvel email est unique.

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées (`clients`, `products`, `categories`)
- [x] L'archivage des clients et produits remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes, détails et choix de formulaire ignorent les clients, produits et catégories archivés
- [x] La corbeille et la suppression définitive sont réservées à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée pour les clients et les relations SQL existantes

**Règle choisie pour les données liées et justification :**

L'archivage d'un client est refusé tant qu'il possède une commande en brouillon ou validée ; l'archivage d'un produit est refusé tant qu'il est utilisé par une commande en brouillon ou validée. Les clients et produits archivés disparaissent des listes et des formulaires, mais leurs données restent en base pour préserver l'historique. La corbeille `/admin/trash`, visible aux administrateurs, permet de restaurer un élément ou de le supprimer définitivement. La suppression définitive reste soumise aux clés étrangères : un client ou un produit encore référencé ne peut pas être effacé ; supprimer une commande supprime ses lignes (`ON DELETE CASCADE`). Les catégories ont un champ `deleted_at` et sont filtrées des sélections et listes, mais l'interface actuelle ne propose pas encore de commande pour les archiver. Les catégories déjà archivées apparaissent néanmoins dans la corbeille.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 09/12/2026 | ETU004114 |
| Chiffre d'affaires | [x] | 09/12/2026 | ETU004114 |
| Commandes en attente | [x] | 09/12/2026 | ETU004114 |
| Choix de la période | [x] | 10/12/2026 | ETU004114 |
| Graphique d'évolution adapté à la donnée | [x] | 10/12/2026 | ETU004114 |
| Totaux identiques à ceux des listes | [x] | 10/12/2026 | ETU004114 |

**Type de graphique choisi et justification :** graphique combiné par jour, avec une courbe pour le chiffre d'affaires et des barres pour le nombre de commandes validées ou livrées. La courbe rend visible la tendance du chiffre d'affaires, tandis que les barres facilitent la comparaison des volumes de commandes d'un jour à l'autre. Deux axes verticaux sont utilisés, car les montants en ariary et les nombres de commandes n'ont pas la même unité. Le graphique porte sur la période choisie par le gestionnaire (aujourd'hui par défaut) ; les jours sans commande sont affichés à zéro. Les brouillons et les commandes annulées sont exclus des séries, comme des totaux des commandes engagées. La bibliothèque Chart.js est servie localement pour ne pas dépendre du CDN externe et respecter la politique CSP de l'application.

**Requête SQL principale du tableau de bord (à coller) :**

```sql

SELECT COUNT(*) FROM orders WHERE statut = 'brouillon';

SELECT date(date_commande, 'localtime') AS jour,
       COUNT(*) AS commandes,
       COALESCE(SUM(total), 0) AS ca
FROM orders
WHERE date(date_commande, 'localtime') BETWEEN ? AND ?
  AND statut IN (?, ?)
GROUP BY jour
ORDER BY jour ASC;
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
- [x] État vide avec message dans les listes de clients, comptes, produits et commandes
- [ ] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur (messages existants)

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** seul l'affichage de la liste des clients a été vérifié manuellement. Le comportement du bouton retour et du rafraîchissement n'a pas été testé ; la page de pagination des clients n'est pas conservée après retour à la liste.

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

**Adresse du dernier commit :** https://github.com/Jonathanranaivoson/4114_4392_app_complet/commit/882c68c29e5ddea565e19d4ced15b4a40ce47d2d

Les migrations actuelles contiennent le schéma et des données initiales, mais les fichiers `schema.sql` et `seed.sql` séparés livrés dans `Reponses_Todo_script/` ne sont pas à jour avec les tables `categories`, `products`, `orders` et `order_lines`.

---

## Usage de l'IA

J'ai utilisé ponctuellement Copilot dans VS Code pour m'aider à vérifier et compléter le code des commandes et du tableau de bord.

| Travail | Aide utilisée | Vérification et résultat |
|---|---|---|
| Commandes et tableau de bord | Aide pour corriger et compléter le code | J'ai lancé les tests ciblés : 11 tests réussis, 45 assertions. PHPStan et le modèle Twig passent aussi. J'ai relu les changements et les ai adaptés au projet. |
| Suivi du projet | J'ai demandé à Claude de reformuler une partie du texte | La reformulation reste à relire avec le binôme. |
| Suivi du projet | J'ai demandé à Copilot de vérifier les informations du dépôt | J'ai mis à jour ce document sans cocher les fonctions qui restent à faire. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

C'est surtout par rapport aux routes , controlleurs et les logiques des pages . Du coup , on doit faire nos changements nous même .

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

J'ai compris qu'une route envoie une demande au contrôleur, qui utilise un modèle pour accéder à la base et une vue pour afficher le résultat. Les migrations servent à faire évoluer la structure de la base.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/2026 | Non suivie | ETU 4114 : installation locale, routes de test, migrations SQLite, premières pages de connexion. | Valider l'authentification, définir les rôles, puis les fonctions métier. | ETU 4392 absent ; environnement non vérifié. |
| 08/12/2026 | Non suivie | ETU 4114 : gestion des clients (liste, pagination, détail, ajout, modification, suppression), rôles et administration des comptes. Ébauches SQL des plats et commandes. | Produits, commandes, recherche, filtres, tableau de bord, profil, maquettes et tests HTTP complets. | ETU 4392 absent ; participation non confirmée. |
| 09/12/2026 | Non suivie | ETU 4392 : fonctionnalités produits/commandes et tri, recherche et filtres des commandes ; tests PHPUnit : 35 réussis. Vérification manuelle déclarée : liste des clients seulement. | Tester manuellement produits et commandes ; tester les filtres avec un grand volume ; terminer suppressions, tableau de bord, profil, design et démonstration. | Les parcours produits/commandes ne sont pas encore validés manuellement. |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | 4114 : base FlightPHP, migrations SQLite, authentification, clients, protection par rôle et administration des comptes. |
| Membre 2 (ETU 2) | 4392 : fonctionnalités produits et commandes attribuées dans le suivi au 09/12/2026 ; absent les 07 et 08/12/2026. |

---

## Bilan du binôme

**Points réussis :** le projet FlightPHP démarre ; l'authentification, les rôles, les clients, les produits, les commandes et leur recherche/tri/filtres sont présents. Les tests PHPUnit passent (35 tests, 121 assertions). Le seul test manuel déclaré concerne la liste des clients.

**Difficultés principales du projet :** les parcours produits/commandes doivent encore être testés manuellement, ainsi que les filtres avec un grand volume. La corbeille, le tableau de bord, le profil, les maquettes, les tests HTTP et la démonstration restent à faire. Les scripts SQL séparés et le README doivent être actualisés.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** une requête HTTP passe par une route jusqu'à un contrôleur. Il vérifie les données reçues, utilise un modèle pour accéder à SQLite et renvoie une vue Twig. Les migrations créent les tables, et les clés étrangères contrôlent les liens entre elles.

**Points à reprendre avec l'enseignant :** confirmer que la modification des commandes réservée au gestionnaire répond à la consigne, préciser le comportement du prix entre brouillon et validation, et discuter des suppressions ainsi que des attentes de démonstration et de design.