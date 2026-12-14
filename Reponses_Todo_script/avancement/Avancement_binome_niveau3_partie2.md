# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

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

## Prérequis : niveau 3, partie 1 validée

- [ ] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [ ] Vérification de l'adresse e-mail fonctionnelle
- [ ] Journal des actions sensibles consultable par l'administrateur
- [ ] Historique des changements de statut visible dans le détail d'une commande
- [ ] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 14/12/2026 |
| 2 | Alertes du tableau de bord | Terminé | 14/12/2026 |
| 3 | Préférences de l'utilisateur | À faire | … |
| 4 | Gestion de la perte de connexion | En cours | … |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 14/12/2026 | 4114 |
| Restauration d'un élément | [x] | 14/12/2026 | 4114 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 14/12/2026 | 4114 |
| Restauration et suppression définitive écrites dans le journal | [x] | 14/12/2026 | 4114 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 14/12/2026 | 4114 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Pour une catégorie, la restauration remet `deleted_at` à `NULL` uniquement sur cette catégorie. Ses produits qui n'ont pas été supprimés séparément redeviennent visibles automatiquement; les produits déjà dans la corbeille le restent. La suppression définitive est refusée tant que des produits référencent la catégorie.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Pas de purge automatique : conserver les catégories archivées permet une restauration volontaire et évite une perte de données inattendue. La suppression définitive reste une action manuelle de l'administrateur.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 14/12/2026 | 4114 |
| Alerte de commandes en retard | [x] | 14/12/2026 | 4114 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 14/12/2026 | 4114 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 14/12/2026 | 4114 |
| Calcul des alertes réalisé côté base de données | [x] | 14/12/2026 | 4114 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : seuil fixe de 5 unités ou moins; seuls les produits et catégories actifs sont comptés.
- Critère d'une commande en retard : commande validée et non livrée depuis plus de 24 heures; le délai part de la date de validation enregistrée dans l'historique du statut, ou de la date de commande si cet historique n'existe pas.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT COUNT(*)
FROM products p
INNER JOIN categories c ON c.id = p.categorie_id
WHERE p.deleted_at IS NULL
  AND c.deleted_at IS NULL
  AND p.stock <= 5;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [ ] | … | … |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [ ] | … | … |
| Activation et désactivation des notifications | [ ] | … | … |
| Préférences enregistrées côté serveur | [ ] | … | … |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [ ] | … | … |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

…

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [ ] | … | … |
| Saisie du formulaire conservée après l'échec | [ ] | … | … |
| Bouton pour réessayer | [x] | 14/12/2026 | 4114 |
| Détection de l'état en ligne ou hors ligne | [x] | 14/12/2026 | 4114 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [ ] | … | … |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Le bandeau global réagit aux événements navigateur `offline` et `online`; le bouton « Réessayer » recharge la page. Cela ne couvre pas encore l'échec d'une requête pendant l'envoi d'un formulaire si le navigateur n'a pas signalé l'état hors ligne.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Un nouvel essai peut envoyer deux fois une demande si le serveur a traité le premier envoi sans que la réponse soit arrivée au navigateur. Une clé d'idempotence enregistrée et vérifiée côté serveur permettrait de reconnaître le même envoi. Cette protection et la conservation des champs du formulaire restent à implémenter et tester.

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** …

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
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

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étape 1 (catégories) | Copilot (aide ponctuelle) | Repérer les éléments manquants du parcours des catégories et proposer des pistes | Tests PHPUnit exécutés sur l'archivage, la restauration et les produits liés; changements à relire et expliquer par le binôme avant remise | Le binôme garde la responsabilité des choix et de la validation; ajout de l'accès à l'archivage depuis la corbeille et mise à jour du suivi |
| Étape 2 (alertes) | Copilot (aide ponctuelle) | Aider à relier les compteurs d'alerte aux filtres des listes de produits et de commandes | Tests PHPUnit ciblés (13 tests, 54 assertions), PHPStan sans erreur et compilation des trois templates; relecture conjointe à faire avant remise | Seuil de 5 unités et délai de 24 h retenus; compteurs SQL et filtres ajoutés. Les deux membres doivent relire et pouvoir expliquer le code avant la remise |
| Étape 4 (états d'erreur) | Copilot (aide ponctuelle) | Ajouter un état hors ligne avec nouvelle tentative et une page 404 cohérente | Test HTTP de la route inconnue (404), simulation des événements navigateur hors ligne/en ligne et du bouton, compilation Twig et tests PHPUnit ciblés; relecture conjointe à faire avant remise | Ajout du bandeau hors ligne et du bouton de rechargement, ainsi que de la page 404. La conservation des formulaires et la prévention des doublons restent à réaliser |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Au départ, l'IA a considéré que la corbeille des catégories était complète parce que l'écran permettait déjà de restaurer et de supprimer définitivement une catégorie. En vérifiant les routes et l'écran, on a constaté qu'il n'y avait pas encore d'action pour y archiver une catégorie active. On l'a repéré en suivant le parcours depuis la liste des catégories jusqu'à la corbeille.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Une alerte et son lien doivent appliquer le même filtre côté base de données : ici, les deux comptent ou affichent les produits actifs avec 5 unités ou moins. Pour les commandes, l'historique permet de mesurer le délai depuis la validation plutôt que depuis la création d'un brouillon.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
