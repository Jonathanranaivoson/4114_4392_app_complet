# Règles de gestion — Gargoty

Ce document rassemble les règles métier des différents niveaux du projet. Il distingue les comportements présents dans l'application des fonctions encore à décider ou à réaliser. Les droits doivent être vérifiés côté serveur, pas seulement en masquant des boutons.

## 1. Rôles et accès

- **Visiteur** : personne non connectée. Peut s'inscrire, se connecter, demander une réinitialisation de mot de passe et vérifier son adresse e-mail; n'accède pas aux données métier.
- **Utilisateur** : employé qui consulte les clients, les produits et les commandes; peut créer des clients et des commandes, et modifier ses propres commandes brouillon.
- **Gestionnaire** : responsable de l'activité. Dispose des droits métier de consultation et création et peut modifier/archiver les clients et produits, modifier toutes les commandes brouillon et faire évoluer leur statut.
- **Administrateur** : gère les comptes et les rôles. Les droits d'administration ne lui donnent pas automatiquement accès aux écrans métier.

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|:---:|:---:|:---:|:---:|
| S'inscrire, se connecter, demander un lien de sécurité | Oui | — | — | — |
| Consulter/créer des clients | Non | Oui | Oui | Non |
| Modifier/archiver un client | Non | Non | Oui | Non |
| Consulter les produits et leurs catégories | Non | Oui | Oui | Non |
| Créer/modifier/archiver un produit | Non | Non | Oui | Non |
| Consulter/créer une commande | Non | Oui | Oui | Non |
| Modifier un brouillon | Non | Ses commandes | Toutes | Non |
| Valider, livrer ou annuler une commande | Non | Non | Oui | Non |
| Consulter la corbeille, restaurer ou supprimer définitivement | Non | Non | Non | Oui |
| Gérer les comptes et leurs rôles | Non | Non | Non | Oui |
| Consulter le journal d'audit | Non | Non | Non | Oui |

Une session authentifiée est nécessaire pour toute route métier. Un visiteur est redirigé vers la connexion; un compte authentifié sans le rôle requis reçoit un refus d'accès. Un formulaire qui modifie l'état doit aussi avoir un jeton CSRF valide.

## 2. Comptes, authentification et profil

### Inscription et connexion

- Le nom est obligatoire, l'adresse e-mail doit être valide et unique, et le mot de passe d'inscription comporte au moins 6 caractères.
- L'adresse est normalisée avant comparaison et stockage. Le rôle ne vient jamais du formulaire public : tout nouveau compte reçoit `utilisateur`.
- Le mot de passe est stocké sous forme de hachage; il n'est jamais écrit en clair dans la base ou le journal.
- Un compte ne peut pas se connecter avant la vérification de son adresse e-mail. Le lien peut être redemandé; le message de renvoi ne révèle pas si l'adresse correspond à un compte.
- Les identifiants incorrects donnent un message générique. Les échecs de connexion et les connexions bloquées pour adresse non vérifiée sont journalisés sans mot de passe ni jeton.

### Réinitialisation du mot de passe et vérification de l'adresse

- Les liens sont produits avec un jeton aléatoire, dont seul le hachage SHA-256 est stocké.
- Un jeton expire après 60 minutes, n'est utilisable qu'une fois et est invalidé après utilisation. L'émission d'un nouveau jeton pour le même compte et le même usage rend les jetons précédents inutilisables.
- Les demandes de réinitialisation et de renvoi de vérification sont limitées à 3 demandes sur 15 minutes par adresse et par usage. Une demande de réinitialisation affiche le même message que l'adresse existe ou non.
- Le mot de passe défini par le lien de réinitialisation comporte au moins 12 caractères et doit être confirmé à l'identique.
- Les e-mails sont actuellement simulés localement; les liens de développement sont écrits dans l'outbox locale. Aucun envoi réel n'est supposé.
- Le lien de vérification initial est envoyé après l'inscription. Le jeton de changement d'adresse confirme la nouvelle adresse avant son remplacement; l'adresse actuelle reste active jusque-là. Une adresse déjà utilisée par un autre compte ne peut pas être reprise.

### Profil

- Un utilisateur connecté ne modifie que son propre profil.
- Le nom est obligatoire et limité à 100 caractères; l'adresse doit être valide, limitée à 150 caractères et unique.
- Pour changer le mot de passe depuis le profil, il faut confirmer le mot de passe actuel; le nouveau mot de passe a au moins 6 caractères et doit être confirmé. La session est régénérée après ce changement.

## 3. Clients

- Seuls les utilisateurs et gestionnaires connectés peuvent consulter les clients; les deux rôles peuvent créer une fiche.
- Seul le gestionnaire peut modifier ou archiver une fiche.
- Le nom et le téléphone sont obligatoires. L'e-mail est facultatif; s'il est fourni, il doit être valide et unique parmi les clients, y compris les clients archivés.
- L'archivage renseigne `deleted_at` et masque le client des listes actives et des formulaires de commande.
- Un client ayant une commande en `brouillon` ou `validee` ne peut pas être archivé. Les commandes livrées ou annulées sont conservées et ne bloquent pas l'archivage.
- La suppression définitive est distincte de l'archivage et reste empêchée par une référence de commande.

## 4. Produits et catégories

- Les utilisateurs et gestionnaires connectés consultent les produits actifs avec le nom de leur catégorie. Seul le gestionnaire crée, modifie et archive les produits.
- Un produit a un nom obligatoire, un prix positif ou nul, un stock entier positif ou nul et une catégorie active existante.
- Les produits archivés et ceux dont la catégorie est archivée sont exclus des listes de vente, des formulaires de commande et des alertes.
- Un produit utilisé dans une commande en brouillon ou validée ne peut pas être archivé. L'historique des commandes ne doit pas être détruit.
- La corbeille permet à l'administrateur d'archiver une catégorie active. Il n'existe pas d'écran général de création/modification des catégories dans le parcours actuel; la création ou le renommage doit être traité comme une évolution tant qu'une route dédiée n'est pas ajoutée.
- Restaurer une catégorie ne restaure que cette catégorie. Ses produits encore actifs redeviennent visibles; un produit déjà archivé reste archivé.
- La suppression définitive d'une catégorie est refusée tant que des produits la référencent. La suppression définitive d'un produit est refusée tant qu'une ligne de commande le référence.
- Le tri par défaut des produits est par catégorie, puis par nom; les listes sont paginées côté serveur.

## 5. Commandes, lignes et stock

### Création et modification

- Une commande nécessite un client actif et au moins une ligne; chaque ligne référence un produit actif et une quantité strictement positive.
- Le prix unitaire est repris depuis le catalogue en base, jamais depuis une valeur de prix soumise par le navigateur. Le total est calculé côté serveur comme la somme des quantités multipliées par les prix unitaires.
- La commande et ses lignes sont enregistrées dans une transaction. Une commande enregistre l'identifiant de son créateur.
- Toute commande commence en `brouillon`; sa création ne décrémente pas le stock.
- Un utilisateur ne modifie que ses propres brouillons; un gestionnaire peut modifier tous les brouillons. Seuls le client et les lignes sont modifiables. Chaque mise à jour recalcule les prix et le total depuis la base.
- Les commandes sont listées par pages de 10 et peuvent être filtrées notamment par statut, date, catégorie et nom du client. L'utilisateur et le gestionnaire peuvent consulter les commandes.

### Statuts et transitions

| Statut | Sens | Transitions autorisées |
|---|---|---|
| `brouillon` | Saisie non confirmée | `validee`, `annulee` |
| `validee` | Commande confirmée | `livree`, `annulee` |
| `livree` | Commande remise au client | Aucune |
| `annulee` | Commande abandonnée | Aucune |

- Seul le gestionnaire change le statut. Toute autre transition est refusée côté serveur.
- La validation vérifie le stock disponible, relit les prix, recalcule le total et décrémente les quantités. Si le stock est insuffisant, la commande reste brouillon sans changement partiel.
- La livraison n'a pas d'effet sur le stock, déjà décrémenté lors de la validation.
- L'annulation d'un brouillon ne change pas le stock. L'annulation d'une commande validée restitue les quantités.
- Changement de statut, mise à jour du stock et écriture de l'historique sont réalisés dans la même transaction. Une commande livrée ou annulée est figée.
- Les commandes ne sont pas supprimées : l'annulation conserve leur historique.
- La base impose quantité > 0, prix unitaire >= 0 et total >= 0. Une commande garde ses références client et produits; les clés étrangères empêchent de supprimer les données encore référencées.

## 6. Tableau de bord et alertes

- Les indicateurs et alertes sont calculés côté serveur/base de données, pas à partir de valeurs saisies ou calculées dans le navigateur.
- Par défaut, la période des indicateurs de commandes commence et finit aujourd'hui. Le gestionnaire peut choisir une période au format `AAAA-MM-JJ`; elle doit être valide, ordonnée et ne pas dépasser un an. Une période invalide est remplacée par aujourd'hui avec une erreur affichée.
- Les commandes comptées comme engagées sont celles en `validee` ou `livree`; les brouillons et les commandes annulées sont exclues. Le compteur de brouillons inclut toutes les dates.
- **Stock bas :** seuil fixe de 5 unités ou moins. Seuls les produits actifs rattachés à une catégorie active sont comptés. Le lien de l'alerte ouvre la liste filtrée par ce même seuil.
- **Commande en retard :** commande toujours en statut `validee` depuis plus de 24 heures. Le délai part de la date de validation dans l'historique des statuts; si cet historique est absent, la date de commande sert de repli. Les brouillons, commandes livrées et annulées ne sont pas en retard. Le lien de l'alerte ouvre le filtre `en_retard`.
- Le texte et l'icône accompagnent chaque alerte : la couleur seule ne porte pas l'information.

## 7. Corbeille et suppression définitive

- `deleted_at IS NULL` signifie que l'élément est actif; une valeur non nulle signifie qu'il est archivé et apparaît dans la corbeille.
- Clients, produits et catégories peuvent être affichés dans la corbeille; les actions de restauration et de suppression définitive sont réservées à l'administrateur. L'archivage de clients et de produits est soumis aux droits et règles métier ci-dessus; l'archivage de catégorie est accessible à l'administrateur depuis la corbeille.
- La restauration remet uniquement l'élément choisi à l'état actif et ne restaure pas automatiquement ses dépendances.
- Une suppression définitive est manuelle, après confirmation, et peut être refusée lorsqu'une clé étrangère empêche la suppression. Les références et l'historique ne sont pas effacés en cascade depuis la corbeille.
- Aucune purge automatique après délai n'est appliquée; cela évite une perte de données sans action explicite de l'administrateur.
- Archivages, restaurations et suppressions définitives sont journalisés.

## 8. Comptes employés et administration

- L'administrateur consulte la liste des comptes et peut attribuer les rôles `utilisateur`, `gestionnaire` ou `administrateur`.
- L'administrateur ne peut pas changer son propre rôle; le dernier administrateur ne peut pas être rétrogradé.
- La gestion des comptes, la corbeille et le journal sont des espaces administratifs distincts des opérations commerciales.

## 9. Journal d'audit et historique

- Le journal d'audit est consultable uniquement par l'administrateur. La liste est paginée et filtrable par action, utilisateur et date.
- Les actions sensibles suivies comprennent notamment les échecs de connexion, les connexions bloquées avant vérification, les réinitialisations terminées, les vérifications/changements d'adresse, les changements de rôle, les archivages, restaurations et suppressions définitives.
- Les mots de passe et jetons utilisables ne sont jamais inscrits au journal.
- L'historique de statut d'une commande conserve l'ancien statut, le nouveau, l'auteur et la date; il est affiché chronologiquement dans le détail de la commande.

## 10. Préférences et perte de connexion — à réaliser

Les éléments ci-dessous sont requis dans le suivi de la partie 2, mais leur comportement n'est pas encore implémenté ni complètement décidé. Ils ne doivent pas être présentés comme des fonctions disponibles.

- **Préférences :** prévoir le stockage côté serveur par utilisateur et leur conservation après reconnexion depuis un autre navigateur. Le choix des langues, les libellés à traduire et la portée des notifications restent à définir par le binôme avant réalisation.
- **Perte de connexion :** en cas d'échec réseau, afficher un message explicite, conserver les données saisies et proposer une nouvelle tentative. Il reste à décider et tester la stratégie empêchant la création d'un doublon lors d'un nouvel envoi (par exemple une clé d'idempotence).
- Ces fonctionnalités devront être couvertes par des tests et par un scénario de démonstration avant que leur statut passe à « terminé ».

