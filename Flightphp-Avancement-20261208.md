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

**Points du niveau 1 encore fragiles à corriger avant de continuer :** l'authentification et la gestion des clients sont présentes dans le code, mais seule la liste des clients est déclarée comme testée dans le navigateur. Les tests PHPUnit couvrent certaines règles métier et les contrôleurs produits/commandes ; aucun test HTTP complet de l'application n'est consigné.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | En cours (gestion des catégories et test manuel à faire) | — |
| 2 | Commandes et lignes de commande | En cours (fonctionnalités codées ; validation manuelle restante) | — |
| 3 | Tri, recherche et filtres | En cours (fonctionnalités codées ; test volumétrique restant) | — |
| 4 | Formulaires complets | En cours (double envoi couvert ; unicité de l'e-mail lors de la modification d'un client à compléter) | — |
| 5 | Suppression logique et suppression définitive | En cours (corbeille présente ; archivage des catégories à compléter) | — |
| 6 | Tableau de bord | Terminé | 10/12/2026 |
| 7 | Profil et paramètres | Terminé (fonctionnalités implémentées et tests unitaires passés ; essai manuel HTTP restant) | 11/12/2026 |
| 8 | Navigation et retours à l'utilisateur | En cours (navigation et retours visuels implémentés ; vérification manuelle restante) | — |
| 9 | Design finalisé | En cours (charte et composants harmonisés ; tests visuels et utilisateur restants) | — |
| 10 | Jalon final et démonstration | À faire | — |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 09/12/2026 | ETU 4114 |
| Liste des produits avec leur catégorie | [x] | 09/12/2026 | ETU 4114 |
| Détail d'un produit | [x] | 09/12/2026 | ETU 4114 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 09/12/2026 | ETU 4114 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 09/12/2026 | ETU 4114 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Le schéma utilise `categories` et `products` avec une clé étrangère restrictive, un prix non négatif et un stock entier non négatif. Les catégories sont fournies par les données initiales ; leur création, modification et archivage depuis l'interface restent à faire. La liste, le détail et les formulaires de création/modification des produits sont implémentés. L'archivage des produits est réservé au gestionnaire et la corbeille permet à l'administrateur de les restaurer ou de les supprimer définitivement. Les parcours restent à vérifier manuellement.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 08/12/2026 | ETU 4114 (schéma SQL seulement) |
| Création d'une commande avec plusieurs lignes | [x] | 09/12/2026 | ETU 4114 |
| Prix unitaire copié dans la ligne (`prix_unitaire`) | [x] | 09/12/2026 | ETU 4114 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 09/12/2026 | ETU 4114 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 09/12/2026 | ETU 4114 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 09/12/2026 | ETU 4114 |
| Modification d'un brouillon : l'utilisateur pour ses commandes, le gestionnaire pour toutes | [x] | 09/12/2026 | ETU 4392 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 09/12/2026 | ETU 4114 |
| Annulation d'une commande par le gestionnaire | [x] | 09/12/2026 | ETU 4392 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

À la création, le prix du produit est copié dans chaque ligne et le total est la somme des `quantité × prix_unitaire`.
Lorsqu'un brouillon est modifié, les lignes et le total sont recalculés. À la validation, le code reprend le prix courant du produit, met à jour les lignes et le total, puis réserve le stock.
Après validation, ce prix est conservé dans la ligne ; le modèle ne lie donc pas le prix historique au tarif courant du produit.

**Vérification des droits sur la modification des commandes :**

Un utilisateur peut modifier uniquement ses propres brouillons ; le gestionnaire peut modifier les brouillons et gérer les changements de statut. Des tests unitaires couvrent la restriction au propriétaire et les refus de modification d'une commande appartenant à un autre utilisateur. Ces règles n'ont pas encore été vérifiées manuellement en HTTP.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 09/12/2026 | ETU 4392 |
| Recherche textuelle avec délai de déclenchement | [x] | 09/12/2026 | ETU 4392 |
| Filtres (statut, date, catégorie) | [x] | 09/12/2026 | ETU 4392 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 09/12/2026 | ETU 4392 |
| Message clair quand aucun résultat ne correspond | [x] | 09/12/2026 | ETU 4392 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire GET transmet la recherche, le statut, les dates et la catégorie à la route des commandes.
Le contrôleur valide les paramètres ; le modèle construit des conditions SQL paramétrées et n'accepte que des colonnes de tri autorisées.
La recherche se déclenche après 300 ms ; les liens de tri et de pagination conservent les autres filtres dans l'adresse.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** pas encore testé ; aucun nombre de lignes ni temps de réponse ne peut donc être renseigné.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné (clients, produits, commandes et profil)
- [x] Saisie conservée après une erreur (clients, produits, commandes et profil)
- [x] Protection contre le double envoi sur les formulaires POST (désactivation du bouton et état d'envoi communs)
- [x] Validation côté serveur au moins aussi stricte que côté client (clients, produits, commandes et profil)
- [x] Règles des formulaires actuellement présents renseignées ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Création d'un client | Nom et téléphone obligatoires ; email facultatif, mais valide et unique | Sous le champ, la saisie est gardée |
| Modification d'un client | Nom et téléphone obligatoires ; email facultatif et valide ; l'unicité du nouvel email n'est pas vérifiée | Sous le champ, la saisie est gardée |
| Inscription | Nom obligatoire ; email valide et unique ; mot de passe de 6 caractères minimum | Message général dans le formulaire |
| Connexion | Email et mot de passe comparés au compte (mot de passe haché) | « Email ou mot de passe incorrect. » |
| Création/modification d'un produit | Nom obligatoire ; prix numérique positif ou nul ; stock entier positif ou nul ; catégorie existante | Sous le champ concerné ; saisie conservée |
| Création/modification d'une commande | Client existant ; au moins une ligne ; produit existant ; quantité entière supérieure à zéro. Le stock est vérifié lors de la validation | Sous le champ concerné ou message récapitulatif ; saisie conservée |
| Modification du profil | Nom obligatoire (100 caractères maximum) ; email valide, obligatoire et unique | Erreur sous le champ ; saisie conservée |
| Changement de mot de passe | Vérification du mot de passe actuel ; nouveau mot de passe d'au moins 6 caractères ; confirmation identique | Erreur sous le champ concerné |

À noter : la protection contre le double envoi s'applique aux formulaires POST via le script commun chargé par la mise en page. En modifiant un client, on ne vérifie pas que le nouvel email est unique.

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées (`clients`, `products`, `categories`)
- [x] L'archivage des clients et produits remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes, détails et choix de formulaire ignorent les clients, produits et catégories archivés
- [x] La corbeille et la suppression définitive sont réservées à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée pour les clients et les relations SQL existantes

**Règle choisie pour les données liées et justification :**

L'archivage d'un client est refusé tant qu'il possède une commande en brouillon ou validée ; l'archivage d'un produit est refusé tant qu'il est utilisé par une commande en brouillon ou validée. Les clients et produits archivés disparaissent des listes et des formulaires, mais leurs données restent en base pour préserver l'historique. La corbeille `/admin/trash`, réservée aux administrateurs, permet de restaurer un élément ou de le supprimer définitivement. La suppression définitive reste soumise aux clés étrangères : un client ou un produit encore référencé ne peut pas être effacé ; supprimer une commande supprime ses lignes (`ON DELETE CASCADE`). Les catégories ont un champ `deleted_at`, sont filtrées des sélections et listes, et apparaissent dans la corbeille si elles sont archivées ; toutefois, aucune action ne permet encore de les archiver depuis l'application.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 09/12/2026 | ETU 4114 |
| Chiffre d'affaires | [x] | 09/12/2026 | ETU 4114 |
| Commandes en attente | [x] | 09/12/2026 | ETU 4114 |
| Choix de la période | [x] | 10/12/2026 | ETU 4114 |
| Graphique d'évolution adapté à la donnée | [x] | 10/12/2026 | ETU 4114 |
| Totaux identiques à ceux des listes | [x] | 10/12/2026 | ETU 4114 |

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

- [x] Modification du nom et de l'e-mail avec validation et contrôle de l'unicité de l'adresse
- [x] Changement de mot de passe avec vérification de l'ancien et confirmation du nouveau
- [x] Aucun champ « rôle » n'est utilisé par la mise à jour du profil
- [x] Test unitaire vérifiant qu'une requête qui tente de changer le rôle ne le modifie pas

**Mise en œuvre :** les routes `GET /profile`, `POST /profile` et `POST /profile/password` sont protégées par l'authentification. La page affiche le rôle en lecture seule ; la mise à jour SQL ne modifie que le nom et l'e-mail. Les deux formulaires utilisent un jeton CSRF. Après changement du mot de passe, la session est régénérée.

**Résultat des tests :** les tests ciblés du profil passent (6 tests, 16 assertions) et PHPStan ne signale aucune erreur sur les fichiers concernés. Ils vérifient notamment l'enregistrement du profil sans changement du rôle malgré un champ forgé, le refus d'une adresse déjà utilisée, la vérification de l'ancien mot de passe, le stockage du nouveau mot de passe haché et le rejet d'un jeton CSRF invalide. Le parcours complet n'a pas encore été essayé manuellement dans un navigateur.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire (clients, produits, commandes et profil)
- [x] Retour arrière et rafraîchissement sans perte de contexte (pagination conservée pour clients et produits ; filtres des commandes conservés dans l'URL ; formulaires POST suivis d'une redirection)
- [x] Message de succès et d'erreur après les actions métier (clients, produits, commandes, profil et administration)
- [x] Indicateur de chargement ou retour visuel après une action (formulaires POST)
- [x] État vide avec message dans les listes de clients, comptes, produits et commandes
- [ ] Aucune trace technique affichée à l'utilisateur (mode de production à vérifier)
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** aucun parcours complet n'a encore été validé manuellement. Les retours de clients et de produits transmettent maintenant la page d'origine ; les formulaires utilisent le schéma POST-redirection-GET pour éviter de répéter une action lors d'un rafraîchissement. Les filtres et le tri des commandes restent dans l'URL. La barre Tracy est visible en environnement de développement ; le mode de production n'a pas été vérifié.

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil pour les combinaisons principales de la charte
- [ ] Affichage correct sur téléphone (règles responsive mises en place ; test visuel réel restant)
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Charte appliquée :** logo Gargoty ; vert foncé `#2f7d55` pour l'action principale, vert pâle `#f4faf6` pour les fonds, texte `#1f2d26`, gris `#5f6f66` pour les textes secondaires et rouge `#c0392b` pour les erreurs/actions destructives. Les boutons sont regroupés visuellement en trois niveaux : principal, secondaire et destructif. Les messages conservent une formulation explicite et un indicateur textuel. Ratios calculés : texte/fond pâle 13,58:1 ; vert/blanc 5,02:1 ; gris/blanc 5,31:1 ; rouge/blanc 5,44:1.

**Remarques de la personne qui a testé et corrections apportées :**

Les écrans de connexion et d'inscription partagent maintenant la charte de l'application ; les faux liens de connexion sociale et de récupération de mot de passe non implémentés ont été retirés. La page de connexion a été vérifiée dans un navigateur à 390 px de large sans débordement horizontal ; les autres parcours mobiles restent à vérifier. Aucun retour d'une personne extérieure au binôme n'est encore consigné.

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible (des modifications locales et des fichiers non suivis sont présents)
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour avec les tables et données initiales produits/commandes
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

**Adresse du dernier commit :** https://github.com/Jonathanranaivoson/4114_4392_app_complet/commit/fa44409280c5fad639ca6700d58451911409692e

Les modifications locales de l'interface et de ce suivi ne sont pas incluses dans ce dernier commit.

Les fichiers `Reponses_Todo_script/schema.sql` et `Reponses_Todo_script/seed.sql` contiennent les tables et les données initiales pour `categories`, `products`, `orders` et `order_lines`. Le README de `gargoty/` reste celui du squelette FlightPHP et ne documente pas encore les parcours ni les comptes de démonstration.

---

## Usage de l'IA

J'ai utilisé ponctuellement Copilot dans VS Code pour m'aider à vérifier et compléter le code des commandes et du tableau de bord.

| Travail | Aide utilisée | Vérification et résultat |
|---|---|---|
| Commandes et tableau de bord | Aide pour corriger et compléter le code | J'ai lancé les tests ciblés : 11 tests réussis, 45 assertions. PHPStan et le modèle Twig passent aussi. J'ai relu les changements et les ai adaptés au projet. |
| Suivi du projet | J'ai demandé à Claude de reformuler une partie du texte | La reformulation reste à relire avec le binôme. |
| Suivi du projet | J'ai demandé à Copilot de vérifier les informations du dépôt | J'ai mis à jour ce document sans cocher les fonctions qui restent à faire. |
| Vérification du suivi (11/12/2026) | Assistant IA Copilot dans VS Code | Comparaison des routes, contrôleurs, modèles, vues, migrations et fichiers de suivi ; statuts et tâches actualisés après vérification ; aucun code applicatif ni test modifié/exécuté. |
| Mise à jour du suivi (11/12/2026) | Assistant IA Copilot dans VS Code | Relecture des changements locaux de l'interface et de l'état réel du profil ; mise à jour de la vue d'ensemble, des étapes 7 et 9, et du dernier commit ; aucun test exécuté. |
| Profil (11/12/2026) | Assistant IA Copilot dans VS Code | Routes, contrôleur, modèle, formulaires Twig et tests unitaires ajoutés ; 6 tests ciblés réussis (16 assertions) et PHPStan ciblé sans erreur. |
| Navigation et design (11/12/2026) | Assistant IA Copilot dans VS Code | Fils d'Ariane, retour de pagination, messages de confirmation, protection de double envoi compatible CSP, charte responsive et retrait des commentaires/liens d'interface inutiles ; tests ciblés, compilation Twig, mesures de contraste et contrôle navigateur effectués. La suite PHPUnit complète reste bloquée par une colonne `deleted_at` déclarée deux fois dans le fixture d'`OrderControllerTest`. |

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
| 10/12/2026 | Non suivie | ETU 4114 : choix de période du tableau de bord, graphique, cohérence des totaux avec les listes, archivage logique et suppression définitive via la corbeille administrateur. | Ajouter l'archivage des catégories, développer le profil, compléter le design et effectuer les validations manuelles/HTTP. | Les parcours produits/commandes et le comportement de la corbeille restent à vérifier manuellement. |
| 11/12/2026 | Non suivie | Profil utilisateur implémenté et testé (6 tests, 16 assertions). Navigation et charte harmonisées ; tests ciblés (2 tests, 14 assertions), compilation Twig, contraste et rendu navigateur mobile vérifiés. | Tester les parcours dans le navigateur, contrôler toutes les pages sur téléphone, obtenir un retour extérieur sur une commande ; terminer catégories, tests HTTP et démonstration. | La suite PHPUnit complète rencontre un fixture de test avec `deleted_at` en double ; le typage préexistant de `ClientController` génère encore des alertes PHPStan. |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | 4114 : base FlightPHP, migrations SQLite, authentification, clients, protection par rôle, administration des comptes et contributions au tableau de bord indiquées dans le suivi. |
| Membre 2 (ETU 2) | 4392 : fonctionnalités produits/commandes et recherche/tri/filtres attribuées dans le suivi au 09/12/2026 ; absent les 07 et 08/12/2026. |

---

## Bilan du binôme

**Points réussis :** le projet FlightPHP démarre ; l'authentification, les rôles, les clients, les produits, les commandes, les filtres et le tableau de bord sont présents. Le suivi consigne une exécution antérieure de 35 tests et 121 assertions ; elle n'a pas été relancée lors de cette vérification. Le seul test manuel déclaré concerne la liste des clients.

**Difficultés principales du projet :** les parcours produits/commandes et le profil doivent encore être testés manuellement, ainsi que les filtres avec un grand volume. La gestion et l'archivage des catégories, la vérification mobile de toutes les pages, un test auprès d'une personne extérieure, les tests HTTP et la démonstration restent à faire. Le README doit être adapté au projet et détailler les comptes de démonstration. La suite PHPUnit échoue lors de la préparation des tests de commandes à cause d'une colonne `deleted_at` dupliquée dans leur schéma de test ; PHPStan signale aussi des erreurs de typage préexistantes dans `ClientController`.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** une requête HTTP passe par une route jusqu'à un contrôleur. Il vérifie les données reçues, utilise un modèle pour accéder à SQLite et renvoie une vue Twig. Les migrations créent les tables, et les clés étrangères contrôlent les liens entre elles.

**Points à reprendre avec l'enseignant :** confirmer que la règle actuelle (un utilisateur modifie ses propres brouillons et le gestionnaire peut modifier les brouillons de tous) répond à la consigne, préciser le comportement du prix entre brouillon et validation, et discuter des suppressions ainsi que des attentes de démonstration et de design.