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
- Tout se fait dans une transaction : commande + lignes + stock. Si une étape échoue, rollback.
- Le stock est décrémenté dans la transaction. Stock insuffisant : refus.
- Statut initial : *En attente*.
- Droits : utilisateur et gestionnaire.

## Consultation

- Liste paginée (10 par page) : numéro, date, client, statut, total.
- Recherche par nom de client.
- Détail : client, téléphone, statut, total, lignes avec produit, quantité, prix unitaire, sous-total.
- Erreur 404 si la commande n'existe pas.
- Droits : utilisateur et gestionnaire.

## Modification

- Réservée au gestionnaire (`ManagerMiddleware` + `requireGestionnaire()`).
- Champs modifiables : client, statut (*En attente*, *Servie*, *Annulée*), lignes.
- Le prix unitaire est relu en base à chaque ligne.
- Le total est recalculé côté serveur à chaque validation.
- Les anciennes lignes sont supprimées et le stock restauré, puis les nouvelles lignes sont insérées et le stock redécrémenté.
- La disponibilité tient compte du stock actuel + les quantités déjà réservées par l'ancienne commande.
- Toute la modification est transactionnelle : tout change ensemble ou rien.
- Validation identique à la création.

## Suppression / annulation

- Réservée au gestionnaire.
- Suppression : lignes supprimées par `ON DELETE CASCADE` ; le stock doit être restauré dans une transaction.
- Une commande *Servie* ou *Annulée* doit plutôt être annulée que supprimée si l'historique doit être conservé.
- À terme : statut *Annulée* → restitution du stock ; sortie de *Annulée* → nouvelle déduction avec contrôle.

## Contraintes base

- `orders.client_id` → `clients.id` (`ON DELETE RESTRICT`).
- `order_lines.order_id` → `orders.id` (`ON DELETE CASCADE`).
- `order_lines.product_id` → `products.id` (`ON DELETE RESTRICT`).
- `quantite > 0`, `prix_unitaire >= 0`, `total >= 0`.

## Droits

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|:---:|:---:|:---:|:---:|
| Lister / voir | Non | Oui | Oui | Non |
| Créer | Non | Oui | Oui | Non |
| Modifier / statut | Non | Non | Oui | Non |
| Supprimer / annuler | Non | Non | Oui | Non |

## À implémenter

- Suppression / annulation avec restauration du stock.
- Gestion du stock selon le statut *Annulée*.
- Filtres avancés (statut, date, produit).
- Page d'erreur dédiée pour les 403.