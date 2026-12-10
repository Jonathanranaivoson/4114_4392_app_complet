# Règles de gestion — Gargoty

## Objectif

Ces règles adaptent les rôles du cahier des charges à une gargote. Elles séparent les opérations quotidiennes sur les clients et les produits de l’administration des comptes et des droits.

## Rôles

- **Visiteur** : personne qui n’est pas connectée.
- **Utilisateur** : employé qui saisit les commandes, retrouve les clients et consulte les produits.
- **Gestionnaire** : responsable de l’activité, autorisé à corriger et superviser les fiches clients, les produits et les catégories.
- **Administrateur** : responsable des comptes employés et de leurs rôles.

## Matrice des droits

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|:---:|:---:|:---:|:---:|
| Consulter la liste des clients | Non | Oui | Oui | Non |
| Consulter une fiche client | Non | Oui | Oui | Non |
| Créer une fiche client | Non | Oui | Oui | Non |
| Modifier une fiche client | Non | Non | Oui | Non |
| Supprimer une fiche client | Non | Non | Oui | Non |
| Consulter la liste des produits avec leur catégorie | Non | Oui | Oui | Non |
| Consulter une fiche produit | Non | Oui | Oui | Non |
| Créer / modifier / supprimer un produit | Non | Non | Oui | Non |
| Gérer les catégories | Non | Non | Oui | Non |
| Gérer les comptes et les rôles | Non | Non | Non | Oui |

L’accès de l’administrateur aux clients et aux produits n’est pas accordé automatiquement : son rôle est la gestion des comptes, pas la gestion commerciale. Un accès exceptionnel devra être défini comme un droit explicite si le besoin est validé.

## Règles opérationnelles sur les clients

- Les clients sont accessibles uniquement après connexion, depuis l’espace de travail du personnel, dans une rubrique « Clients » liée aux opérations et aux commandes.
- Un utilisateur peut consulter et créer une fiche lorsqu’il prend une commande. Il ne peut pas modifier ni supprimer une fiche existante.
- Le gestionnaire peut consulter, créer, modifier et supprimer une fiche client.
- Les droits sont contrôlés côté serveur sur chaque route. Masquer un bouton dans une page ne remplace jamais ce contrôle.
- Une suppression n’est possible que si aucune commande ne référence le client. Les commandes et leur historique doivent être conservés ; l’archivage pourra remplacer la suppression définitive si le besoin apparaît.
- La validation des champs est faite côté serveur. Un email vide est permis ; s’il est renseigné, il doit être valide et unique.

## Règles opérationnelles sur les produits et catégories

- Les produits et les catégories sont des données commerciales accessibles uniquement après connexion, depuis l’espace de travail du personnel.
- Un utilisateur peut consulter la liste des produits avec leur catégorie afin de prendre une commande. Il ne peut pas créer, modifier ni supprimer un produit ou une catégorie.
- Le gestionnaire peut consulter, créer, modifier et supprimer les produits et les catégories.
- La liste des produits doit afficher le nom de la catégorie, et non son identifiant. La jointure se fait côté modèle avec `INNER JOIN categories`.
- La liste est paginée côté serveur avec `LIMIT` / `OFFSET`. Le tri par défaut est : catégorie, puis nom du produit.
- La récupération des produits et de leur catégorie doit se faire en une seule requête avec jointure, pour éviter le problème N+1.
- Un produit doit obligatoirement référencer une catégorie existante. La validation serveur vérifie : nom obligatoire, `prix >= 0`, `stock >= 0`, `categorie_id` existante.
- La suppression d’une catégorie est refusée si des produits y sont liés. La suppression d’un produit est refusée s’il est référencé par une ligne de commande.
- Les droits sont contrôlés côté serveur sur chaque route. Masquer un bouton dans la vue ne remplace jamais ce contrôle.

## Règles d’administration

- L’administrateur gère les comptes employés et leur attribue les rôles autorisés.
- L’inscription publique ne permet pas de choisir son rôle : un nouveau compte reçoit le rôle utilisateur.
- Les pages et actions d’administration seront séparées des pages métier, sous une rubrique « Administration ».
- L’administrateur dispose d’une liste de tous les comptes de connexion, distincte de la liste des clients et des produits.
- L’administrateur peut attribuer les rôles utilisateur, gestionnaire et administrateur aux autres comptes.
- Il ne peut pas modifier son propre rôle ni rétrograder le dernier administrateur.

## Mise en œuvre actuelle

- Les routes de liste, détail et création des clients sont réservées aux rôles utilisateur et gestionnaire.
- Les routes de modification et de suppression des clients sont réservées au rôle gestionnaire.
- Les routes de consultation des produits sont réservées aux rôles utilisateur et gestionnaire.
- Les routes de création, modification et suppression des produits et des catégories sont réservées au rôle gestionnaire.
- Les actions de modification et de suppression ne sont affichées qu’au gestionnaire dans les vues clients et produits.
- La base refuse déjà la suppression d’un client lié à une commande.
- La base refuse déjà la suppression d’une catégorie liée à un produit et d’un produit lié à une ligne de commande.
- L’inscription crée uniquement des comptes utilisateur ; l’interface permettant à l’administrateur d’attribuer le rôle gestionnaire n’est pas encore développée.
- L’administration liste les comptes et permet de modifier leur rôle, avec interdiction d’auto-rétrogradation et protection du dernier administrateur.
- La liste des produits avec leur catégorie est portée par `ProductController::index()` ; le modèle `Product` exécute la jointure avec `categories` ; la vue `products/index.twig` ne fait qu’afficher.
- Les commandes, les filtres/recherches avancés et la validation HTTP des refus d’accès restent à réaliser.


# Règles de gestion — Commandes et lignes de commande

## Création

- Une commande a un client existant obligatoire et au moins une ligne.
- Chaque ligne a un produit existant et une quantité > 0.
- Le prix unitaire est lu en base (`products.prix`), jamais depuis le formulaire.
- Le total est calculé côté serveur : Σ(`quantite` × `prix_unitaire`).
- La commande et ses lignes sont enregistrées dans une transaction.
- Chaque commande enregistre l'identifiant de l'utilisateur connecté comme propriétaire (`orders.user_id`).
- Statut initial : `brouillon`. Aucun stock n'est décrémenté à la création.
- Le stock est vérifié et réservé lors de la validation ; le total et les prix sont alors recalculés depuis le catalogue.
- Droits : utilisateur et gestionnaire.

## Consultation

- Liste paginée (10 par page) : numéro, date, client, statut, total.
- Recherche par nom de client.
- Détail : client, téléphone, statut, total, lignes avec produit, quantité, prix unitaire, sous-total.
- Le tableau de bord compte les commandes créées aujourd'hui dont le statut est `validee` ou `livree`. Les brouillons et les commandes annulées ne sont pas comptés.
- Le tableau de bord affiche aussi les commandes en attente : toutes les commandes au statut `brouillon`, quelle que soit leur date. Les commandes validées, livrées ou annulées ne sont pas comptées comme en attente.
- Erreur 404 si la commande n'existe pas.
- Droits : utilisateur et gestionnaire.

## Modification

- Un utilisateur peut modifier uniquement ses propres commandes ; un gestionnaire peut modifier les commandes de tous les utilisateurs.
- Seules les commandes `brouillon` sont modifiables. Champs modifiables : client et lignes.
- Le prix unitaire est relu en base à chaque ligne.
- Le total est recalculé côté serveur après la modification.
- Toute la modification est transactionnelle : tout change ensemble ou rien.

## Suppression / annulation

- Réservée au gestionnaire.
- Les commandes sont annulées via une transition de statut, et non supprimées, afin de conserver l'historique.
- Une annulation depuis `validee` restitue le stock dans la même transaction que le changement de statut.
- Une annulation depuis `brouillon` ne modifie pas le stock.

## Contraintes base

- `orders.client_id` → `clients.id` (`ON DELETE RESTRICT`).
- `order_lines.order_id` → `orders.id` (`ON DELETE CASCADE`).
- `order_lines.product_id` → `products.id` (`ON DELETE RESTRICT`).
- `quantity > 0`, `prix_unitaire >= 0`, `total >= 0`.

## Droits

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|:---:|:---:|:---:|:---:|
| Lister / voir | Non | Oui | Oui | Non |
| Créer | Non | Oui | Oui | Non |
| Modifier un brouillon | Non | Oui, ses commandes | Oui, toutes | Non |
| Changer le statut | Non | Non | Oui | Non |
| Supprimer / annuler | Non | Non | Oui | Non |

## Évolutions possibles

- Filtres avancés (statut, date, produit).
- Page d'erreur dédiée pour les 403.

# Règles de gestion — Statuts de commande

## 1. Statuts retenus

| Code interne | Libellé français | Rôle |
|---|---|---|
| `brouillon` | Brouillon | Commande en cours de saisie, non engageante |
| `validee` | Validée | Commande confirmée, stock réservé |
| `livree` | Livrée | Commande remise au client |
| `annulee` | Annulée | Commande annulée, stock restitué |

En base, `orders.statut` contient le code interne (`brouillon`, `validee`, `livree`, `annulee`) pour éviter les problèmes d'accents et de casse. L'affichage utilise le libellé français.

## 2. Transitions autorisées

| Depuis | Vers | Autorisé ? |
|---|---|:---:|
| `brouillon` | `validee` |  Oui |
| `brouillon` | `annulee` |  Oui |
| `validee` | `livree` |  Oui |
| `validee` | `annulee` |  Oui |
| `livree` | — |  Aucune (commande figée) |
| `annulee` | — |  Aucune (commande figée) |

Toute autre transition est refusée côté serveur avec un message clair : « Transition de statut non autorisée. »

## 3. Effet sur le stock

| Transition | Effet stock |
|---|---|
| `brouillon` → `validee` | Décrémentation des quantités, avec contrôle de disponibilité |
| `validee` → `livree` | Aucun changement (stock déjà décrémenté) |
| `validee` → `annulee` | Restauration des quantités |
| `brouillon` → `annulee` | Aucun changement (stock jamais décrémenté) |

Toutes ces opérations sont transactionnelles : statut + stock changent ensemble ou pas du tout.

## 4. Effet sur la modification des lignes

| Statut de la commande | Lignes modifiables ? | Client modifiable ? |
|---|:---:|:---:|
| `brouillon` |  Oui |  Oui |
| `validee` |  Non |  Non |
| `livree` |  Non |  Non |
| `annulee` |  Non |  Non |

Une fois la commande validée, seules les actions de statut sont possibles. Pour corriger une commande validée, il faut d'abord l'annuler.

## 5. Règles de création

- Une commande est créée avec le statut `brouillon`.
- Le stock n'est pas décrémenté à la création.
- Le total est calculé et stocké, mais il reste indicatif tant que la commande est en brouillon.
- Les lignes et le client peuvent être modifiés tant que le statut est `brouillon`.

## 6. Règles de validation

La validation (`brouillon` → `validee`) exige :

- un client valide ;
- au moins une ligne ;
- un stock suffisant pour chaque produit ;
- un total recalculé au moment de la validation (prix relus en base).

La validation décrémente le stock et fige le total et les lignes.

Si le stock est insuffisant, la validation est refusée et la commande reste en `brouillon`.

## 7. Règles de livraison

- La livraison (`validee` → `livree`) est purement administrative : aucun effet stock, aucun effet total.
- La livraison fige définitivement la commande : plus aucune modification possible.

## 8. Règles d'annulation

- L'annulation est possible depuis `brouillon` ou `validee`.
- Depuis `brouillon` : aucun effet stock.
- Depuis `validee` : restitution des quantités au stock.
- Une commande `livree` ne peut pas être annulée : elle est figée.

## 9. Droits

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|:---:|:---:|:---:|:---:|
| Créer (brouillon) | Non | Oui | Oui | Non |
| Modifier les lignes (brouillon) | Non | Oui, ses commandes | Oui, toutes | Non |
| Valider | Non | Non | Oui | Non |
| Livrer | Non | Non | Oui | Non |
| Annuler | Non | Non | Oui | Non |

L'utilisateur peut créer un brouillon, mais seul le gestionnaire peut le valider, le livrer ou l'annuler.


# periode (Tableau de bord )

1. **Accès :** le sélecteur de période est réservé au gestionnaire. L'utilisateur voit uniquement ses commandes du jour.

2. **Dates :** `date_debut` et `date_fin` sont obligatoires si l'une des deux est fournie.

3. **Format :** `YYYY-MM-DD` (input type `date`).

4. **Validation serveur :**
   - Format valide avec `DateTime::createFromFormat('Y-m-d', ...)`.
   - `date_debut <= date_fin`.
   - Période maximale : 1 an.

5. **Valeurs par défaut :** aujourd'hui pour les deux dates si aucun filtre n'est fourni.

6. **Calculs :** indicateurs recalculés côté serveur avec `BETWEEN` (dates inclusives).

7. **Statuts comptabilisés :** uniquement `validee` et `livree`.

8. **Vue :** affiche uniquement les données transmises par le contrôleur. Aucune requête SQL dans la vue.


