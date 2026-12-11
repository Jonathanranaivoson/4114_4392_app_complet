# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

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

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** 12 diagnostics PHPStan préexistants subsistent, principalement dans le code clients et les types/session; à traiter séparément.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 11/12/2026 |
| 2 | Vérification de l'adresse e-mail | Terminé | 11/12/2026 |
| 3 | Journal des actions sensibles | Terminé | 11/12/2026 |
| 4 | Historique des changements de statut des commandes | Terminé | 11/12/2026 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 11/12/2026 |
| 6 | Jalon de la partie 1 | En cours | — |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11/12/2026 | ETU 4392 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 11/12/2026 | ETU 4392 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 11/12/2026 | ETU 4392 |
| Page de saisie du nouveau mot de passe | [x] | 11/12/2026 | ETU 4392 |
| Jeton à usage unique, invalidé après emploi | [x] | 11/12/2026 | ETU 4392 |
| Message identique que le compte existe ou non | [x] | 11/12/2026 | ETU 4392 |
| Limite du nombre de demandes par adresse ou par période | [x] | 11/12/2026 | ETU 4392 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 60 minutes, pour laisser le temps d'utiliser le lien tout en limitant la fenêtre d'exposition.
- Jeton stocké en clair ou haché, avec la raison : haché avec SHA-256 en base; une fuite de la base seule ne révèle pas le jeton utilisable.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi local simulé dans `gargoty/app/log/development-mail/outbox.log`; aucun e-mail n'est envoyé sur Internet.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

L'expiration limite la durée pendant laquelle un lien divulgué peut être utilisé.

L'usage unique empêche de rejouer le même lien après une réinitialisation réussie.

Le hachage évite de conserver en base le secret directement utilisable.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 11/12/2026 | ETU 4392 |
| Lien de vérification envoyé à l'inscription | [x] | 11/12/2026 | ETU 4392 |
| Renvoi possible du lien | [x] | 11/12/2026 | ETU 4392 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11/12/2026 | ETU 4392 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11/12/2026 | ETU 4392 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11/12/2026 | ETU 4392 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

La connexion et les fonctions protégées sont refusées tant que l'adresse n'est pas vérifiée; l'écran permet de demander un nouveau lien. Cela évite d'accorder l'accès à un compte dont l'adresse n'est pas contrôlée.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 11/12/2026 | ETU 4392 |
| Connexions échouées enregistrées | [x] | 11/12/2026 | ETU 4392 |
| Suppressions (logiques et définitives) enregistrées | [x] | 11/12/2026 | ETU 4392 |
| Changements de rôle enregistrés | [x] | 11/12/2026 | ETU 4392 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11/12/2026 | ETU 4392 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11/12/2026 | ETU 4392 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11/12/2026 | ETU 4392 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Échecs de connexion et accès bloqués avant vérification | Repérer les tentatives d'accès et les problèmes de compte |
| Suppressions logiques, restaurations et suppressions définitives de clients/produits/catégories | Garder une trace des opérations sur les données |
| Changements de rôle | Identifier les modifications de privilèges |
| Réinitialisations de mot de passe, vérifications et changements d'adresse e-mail | Tracer les opérations sensibles du compte sans consigner les secrets |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 11/12/2026 | ETU 4392 |
| Enregistrement automatique à chaque changement de statut | [x] | 11/12/2026 | ETU 4392 |
| Affichage chronologique dans le détail d'une commande | [x] | 11/12/2026 | ETU 4392 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 11/12/2026 | ETU 4392 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| brouillon | validée ou annulée | gestionnaire |
| validée | livrée ou annulée | gestionnaire |
| livrée | aucune (statut terminal) | — |
| annulée | aucune (statut terminal) | — |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Refusé par le service et couvert par PHPUnit |
| Jeton de réinitialisation déjà utilisé | Refusé | Refusé après le premier usage et couvert par PHPUnit |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Message neutre identique vérifié pour les deux cas par PHPUnit |
| Plusieurs demandes rapprochées | Limite appliquée | 4 demandes de test : 3 liens délivrés, la 4e limitée |
| Accès au journal avec un compte non administrateur | Refus (403) | Middleware testé : utilisateur non administrateur refusé en 403; visiteur redirigé vers la connexion |
| Changement de statut non autorisé par un utilisateur | Refus | Les routes sont réservées au gestionnaire; les transitions interdites sont rejetées par le modèle |

**Autres tests réalisés :** changements d'e-mail après confirmation seulement, hachage et invalidation des jetons, CSRF, journal des actions, transitions et ordre chronologique de l'historique. Suite complète : 58 tests, 213 assertions réussis. Migrations appliquées sur un ancien schéma SQLite sans `deleted_at` ni `orders.user_id`; les listes produits et commandes fonctionnent après mise à niveau, sans attribuer artificiellement les anciennes commandes à un utilisateur. `schema.sql` et `seed.sql` exécutés dans SQLite mémoire. Tests HTTP locaux : pages de compte en 200, pages protégées anonymes redirigées en 302, POST sans jeton CSRF refusé en 403.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit :** à renseigner après validation et commit; aucun commit n'a été créé pendant cette séance.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étapes 1 à 5 | Copilot via SDK dans VS Code | Implémenter les fonctions de sécurité du compte, le journal et l'historique des commandes | 57 tests/206 assertions, migration SQLite répétée, routes HTTP et CSRF vérifiés | Code intégré aux contrôleurs/modèles et migrations existants, tests ajoutés; compréhension et présentation par les deux membres à confirmer |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Une première correction proposait d'appeler `isDeleted()` dans Twig pour les lignes de clients. La liste active renvoie des résultats de requête qui ne doivent pas être traités comme des objets `Client` complets; le test de rendu a révélé le problème. La vue ne propose maintenant que les actions des clients actifs et la restauration reste dans la corbeille administrative.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | À préciser (durée non communiquée) | Implémentation des étapes 1 à 5, migrations SQLite/MySQL, scripts SQL, README et tests; correction de l'affichage des clients | Exécuter `php runway migrate` sur la base de développement après sauvegarde, démontrer les parcours avec l'outbox locale, faire relire/expliquer par les deux membres, traiter les diagnostics PHPStan préexistants et finaliser le commit | Aucun blocage technique identifié; contribution ETU 4114 et durée à confirmer |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Contribution à cette partie non précisée; à confirmer avec le membre |
| Membre 2 (ETU 2) | Contribution de réalisation déclarée pour cette partie; relecture et explication par les deux membres à confirmer |

---

## Bilan de la partie 1

**Points réussis :** flux de compte avec jetons à usage unique et hachés, vérification e-mail, limitation des demandes, journalisation des actions sensibles et historique transactionnel des commandes; 57 tests réussis.

**Difficultés principales :** préserver la compatibilité des comptes existants lors de la migration, simuler les e-mails sans SMTP et distinguer les résultats de requête des objets ActiveRecord dans les vues.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** un lien de sécurité doit être difficile à deviner, conservé sous forme hachée, limité dans le temps et invalidé après usage. À reformuler et valider par les deux membres.

**Points à reprendre avec l'enseignant :** confirmer la répartition des contributions et le jalon de démonstration; demander une revue des diagnostics PHPStan préexistants et des règles d'accès avant vérification de l'adresse.
