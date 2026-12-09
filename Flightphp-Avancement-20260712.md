# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | fabrajo19032004 |
| ETU 1 (numéro étudiant du membre 1) | 4114 |
| Membre 2 (nom, prénom) | Jonathanranaivoson (absent)|
| ETU 2 (numéro étudiant du membre 2) | 4392 |
| Contexte choisi (gargote, papeterie, autre) | gargote |
| Nom du projet | Gargoty |
| Adresse du dépôt Git | https://github.com/Jonathanranaivoson/4114_4392_app_complet.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 07/12/2026 |
| 2 | Environnement installé | Terminé (sur le poste de travail) | 07/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 07/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | En cours (conception technique consultée) | 07/12/2026 |
| 5 | Modèle de données et base SQLite | En cours (exemple « posts » uniquement) | 07/12/2026 |
| 6 | Première entité de bout en bout (clients) | À faire | — |
| 7 | Authentification et rôles | En cours | 07/12/2026 |
| 8 | Maquettes et retours visuels | À faire | — |
| 9 | Jalon de fin de séance | À faire | — |

---

## Étape 1 : Organisation du binôme

- [oui] Contexte et nom du projet choisis
- [oui] Dépôt Git partagé créé, les deux membres y ont accès
- [oui] `.gitignore` en place (au minimum `vendor/`)
- [oui] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** 4114 et 4392 (la matinée)

**Difficultés rencontrées :** sur la décision à choisir quelle projet choisir .

---

## Étape 2 : Environnement

- [oui] PHP installé (version : PHP 8.5.11)
- [oui] Composer installé (version : Composer version 2.11.3)
- [oui] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [oui] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** le second membre étant absent, son environnement reste à vérifier à son retour.

---

## Étape 3 : Premier « Hello » avec Flight

- [oui] FlightPHP installé
- [oui] Une première route répond dans le navigateur
- [oui] Choix de départ : squelette (barrer la mention inutile)
- [non] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Navigateur : L'utilisateur clique sur un lien ou valide un formulaire, le navigateur envoie une requête HTTP interceptée par le point d'entrée unique public/index.php.

Route : Flight analyse le fichier app/config/routes.php, trouve la correspondance avec l'URL demandée et exécute la méthode du Contrôleur associé (qui interroge le Modèle si nécessaire).

Réponse : Le Contrôleur génère la réponse (affichage d'une vue Twig ou données JSON) et le serveur la renvoie au navigateur pour que l'utilisateur la voie.


---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis dans [regles-de-gestion.md](./regles-de-gestion.md)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Consulter/créer un client | Non | Oui | Oui | Non |
| Modifier/supprimer un client | Non | Non | Oui | Non |
| Gérer les comptes et les rôles | Non | Non | Non | Oui |

Le détail des règles métier et les choix de conservation de l'historique sont décrits dans [regles-de-gestion.md](./regles-de-gestion.md).

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Fonctionnement d'une route FlightPHP | La requête arrive dans `public/index.php`. Flight compare l'URL aux routes de `app/config/routes.php`, puis appelle le contrôleur associé. Le contrôleur renvoie une vue Twig ou des données JSON. | `gargoty/app/config/routes.php`, `gargoty/app/Controller/HomeController.php` |
| Besoins fonctionnels de la gargote | La conception technique indique trois besoins principaux : gérer les commandes, consulter les plats disponibles ou épuisés, et suivre le chiffre d'affaires. Les rôles et les règles détaillées restent à préciser à partir du cahier des charges. | `Conception_technique.txt` |
| Base SQLite et migrations | Le projet contient des migrations pour l'exemple `posts` et la table `users`. Elles sont lancées avec `php runway migrate`. L'entité « clients » n'est pas encore développée. | `gargoty/migrations/`, `gargoty/README.md` |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour l'exemple `posts` (entité `clients` à faire)
- [ ] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit (le schéma est actuellement dans des migrations)
- [x] Fichier `seed.sql` écrit (les exemples sont actuellement dans une migration)
- [x] Base SQLite créée à partir de la migration `posts`
- [x] Connexion PDO fonctionnelle pour l'exemple `posts`

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Les tables `posts` et `users` sont prévues par des migrations. `posts` sert à la démonstration ; `users` contient un identifiant, un nom, un email unique, un mot de passe haché, un rôle et une date de création. Le modèle métier des commandes et des plats reste à concevoir.

**Difficultés rencontrées :** la première ouverture de `/posts` a échoué car la table n'avait pas encore été créée. La migration `php runway migrate` a résolu le problème.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 08-12-2026 | ETU-4114 |
| Pagination | [x] | 08-12-2026 | ETU-4114 |
| Détail | [x] | 08-12-2026 | ETU-4114 |
| Page 404 pour un identifiant inexistant | [x] | 08-12-2026 | ETU-4114 |
| Formulaire de création avec validation côté serveur | [x] | 08-12-2026 | ETU-4114 |
| Modification | [x] | 08-12-2026 | ETU-4114 |
| Suppression avec confirmation | [x] | 08-12-2026 | ETU-4114 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

L'entité client a été gérer par étape . De ligne par ligne , suivant le tableau . Rencontrant des erreurs techniques et syntaxiques.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription (formulaire et enregistrement avec mot de passe haché) | [x] | 07/12/2026 | ETU 4114 |
| Connexion avec vérification du mot de passe haché | [x] | 07/12/2026 | ETU 4114 |
| Déconnexion | [x] | 07/12/2026 | ETU 4114 |
| Protection des routes Clients selon le rôle | [x] | 08/12/2026 | ETU 4114 |
| Contrôle des droits sur les routes Clients (employé/gestionnaire) | [x] | 08/12/2026 | ETU 4114 |
| Liste des comptes pour l'administrateur | [x] | 08/12/2026 | ETU 4114 |
| Attribution des rôles et protections administrateur | [x] | 08/12/2026 | ETU 4114 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Les routes Clients vérifient le rôle côté serveur : `utilisateur` et `gestionnaire` peuvent consulter/créer ; seul `gestionnaire` peut modifier/supprimer ; `administrateur` n'a pas d'accès client par défaut. Les routes `/admin/users` sont réservées à l'administrateur et permettent de lister les comptes et d'attribuer un rôle. Le rôle du compte connecté ne peut pas être modifié et le dernier administrateur ne peut pas être rétrogradé. Des tests unitaires couvrent les autorisations et le changement de rôle ; le test HTTP complet et les contrôles par rôle des autres modules restent à réaliser.

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents pour les actions clients déjà implémentées
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** le squelette utilise un thème sombre, une police système et des panneaux (« cards »). Aucune maquette propre au projet n'a encore été ajoutée.

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par migration
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit :** https://github.com/Jonathanranaivoson/4114_4392_app_complet/commit/d46b3b1622d7583ddd15751d58dbd216650ca066

---

## Usage de l'IA

J'ai utilisé Copilot dans VS Code pour m'aider à corriger et compléter certaines fonctionnalités. J'ai relu les changements et vérifié les derniers changements avec les tests : 11 tests réussis, 45 assertions.

Je n'ai pas relevé de réponse erronée pendant cette séance. J'ai mieux compris le rôle des routes, des contrôleurs, des modèles et des vues dans le fonctionnement de l'application.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/2026 | Non suivie | Travail réalisé seul par ETU 4114 : installation locale, routes `/hello` et `/rajo`, migration SQLite, affichage de `/posts`, correction des routes et vues d'authentification. | Tester inscription/connexion, protéger les pages, préciser les rôles, puis concevoir les tables commandes et plats. | Le second membre était absent aujourd'hui ; son environnement et sa contribution restent à vérifier. |
| 08/12/2026 | Non suivie | ETU 4114 : règles métier écrites, accès aux routes Clients séparé entre employé et gestionnaire, actions masquées selon le rôle, page d'administration des comptes et attribution des rôles. | Tester les accès HTTP interdits ; compléter commandes, recherche, tri et filtres. | Le second membre était absent ; sa participation reste à confirmer. |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 4114) | Travail réalisé seul aujourd'hui : installation, démarrage du squelette, routes et vues de test, migrations SQLite et correction des premières pages d'authentification. |
| Membre 2 (ETU 4392) | Absent aujourd'hui ; aucune contribution attribuée pour cette séance. |

---

## Bilan du binôme

**Points réussis :** le squelette FlightPHP démarre, les pages d'accueil et Hello répondent, les migrations SQLite sont présentes, et les pages de connexion/inscription sont câblées.

**Difficultés principales du projet :** installer les dépendances Composer et créer la configuration locale, lancer les migrations nécessaires et respecter le rendu Twig. Les parcours complets d'authentification restent à valider.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** une URL est associée à une route, qui appelle un contrôleur ; le contrôleur peut interroger la base via PDO et afficher une vue Twig. Les migrations créent les tables nécessaires.

**Points à reprendre avec l'enseignant :** confirmer les attentes du cahier des charges, les rôles et les droits, ainsi que le modèle de données attendu pour les clients.
