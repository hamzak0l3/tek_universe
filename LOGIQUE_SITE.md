# Documentation Logique - Tek Universe

Ce document explique le fonctionnement technique et l'organisation de votre site e-commerce Symfony 6.

## 1. Architecture Générale

Le site suit le motif **MVC** (Modèle-Vue-Contrôleur) avec une séparation stricte des responsabilités :
- **Entités (`src/Entity`)** : Représentent vos données en base (Produit, Categorie, User, etc.).
- **Repositories (`src/Repository`)** : Contiennent toute la **logique métier** et les requêtes SQL (ex: trouver les meilleurs ventes, filtrer par prix).
- **Contrôleurs (`src/Controller`)** : Font le lien entre les données et l'affichage. Ils restent "légers".
- **Templates (`templates/`)** : Définissent l'interface visuelle avec Twig.

## 2. Organisation des Pages

### Front-Office (Client)
Accessibles à tous les utilisateurs.
- **Accueil (`/`)** : Affiche les promos, nouveautés et best-sellers.
- **Catégories (`/categories`)** : Liste toutes les catégories disponibles.
- **Produits par Catégorie (`/category/{id}`)** : Liste filtrée avec pagination.
- **Détails Produit (`/product/{id}`)** : Fiche technique complète.
- **Recherche (`/search`)** : Recherche par mot-clé et catégorie.
- **Promotions (`/promotions`)** : Tous les produits avec rabais.

### Back-Office (Admin / Agent)
Accessibles via le préfixe `/admin/`. Sécurisés par rôles.
- **Dashboard (`/admin/`)** : Statistiques globales.
- **Produits (`/admin/product/`)** : Gestion complète (Ajout, Edition, Suppression, Image).
- **Catégories (`/admin/category/`)** : Gestion des catégories.
- **Promotions (`/admin/promotion/`)** : Vue dédiée aux produits en solde.
- **Commandes (`/admin/order/`)** : Consultation des ventes.

## 3. Sécurité et Accès

### Accès aux pages protégées
Toutes les pages sous `/admin` nécessitent le rôle **ROLE_AGENT** ou **ROLE_ADMIN**.
- Si vous essayez d'y accéder sans être connecté, Symfony vous redirigera vers la page de connexion (si configurée) ou affichera une erreur 403.
- Le fichier `config/packages/security.yaml` définit ces règles.

### Les Utilisateurs
Il existe deux types principaux d'utilisateurs (via l'entité `User`) :
1. **Client** : Prévu pour les acheteurs.
2. **Agent** : Prévu pour vous, les administrateurs du site.

## 4. Points Techniques Importants

- **CSS** : Le site utilise du CSS pur (Vanilla CSS) pour éviter les frameworks lourds.
    - `public/css/shop.css` : Styles pour le côté client.
    - `public/css/admin.css` : Styles pour le back-office.
- **Images** : Les images des produits uploadées via l'admin sont stockées dans `public/uploads/products`.
- **Pagination** : Utilisée sur toutes les listes de produits pour garantir la rapidité du site même avec des milliers de références.

## 5. Comment tester localement ?

1. Lancez le serveur : `symfony server:start`
2. Ouvrez votre navigateur : `http://127.0.0.1:8000/`
3. Pour l'admin : `http://127.0.0.1:8000/admin`
