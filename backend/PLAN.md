# LinkMarket Backend – Rapport et Plan de Finalisation

Dernière maj: 2025-08-22

## 1) Vue d’ensemble
- Framework: Symfony (API + Admin EasyAdmin)
- Bundles/Libs: EasyAdmin, API Platform, Doctrine ORM, Validator, Security
- Archi: `src/Controller/Api/*` (REST), `src/Controller/Admin/*` (Back-office), `src/Entity/*` (modèle), `config/` (services, routes, packages)
- Admin: EasyAdmin avec menu par domaines (Catalogue, Commandes, Support, Live, etc.)

## 2) Domaines couverts
- Catalogue: `Product`, `ProductVariant`, `Category`, `Inventory`, `Promotion`, `Coupon`
- Commandes & Paiements: `Order`, `OrderItem`, `Payment`, `RecurringPayment`, `ShippingMethod`
- Utilisateurs: `User`, `Address`, `UserSettings`, `KYCDocument`
- Communication & Support: `Message`, `SupportTicket`, `SupportMessage`, `Notification`, `Subscription`, `SocialShare`
- Panier & Souhaits: `Cart`, `CartItem`, `Wishlist`, `WishlistItem`
- Live & Funnels: `LiveStream`, `LiveStreamMessage`, `LiveStreamViewer`, `Funnel`, `FunnelPage`
- Analytique: `Analytics`

## 3) Admin (EasyAdmin)
- Dashboard: `src/Controller/Admin/DashboardController.php`
  - Thème: dark mode configurable
  - Locales: EN/FR via `setLocales(['en','fr'])`
  - Menu: chaque entité accessible. Exemple spécifique: `ProductVariant` lié à `ProductVariantCrudController`.
- Contrôleurs CRUD principaux présents dans `src/Controller/Admin/` (base: `BaseCrudController` avec préfixe `/admin` et `ROLE_ADMIN`).

## 4) API (REST)
- API Platform exposée sur les entités clés (ex: `ProductVariant` via `#[ApiResource]`)
- Contrôleurs métiers sous `src/Controller/Api/*` (ex: `AddressController` avec validation et formatage d’erreurs)
- Sérialisation: groupes via `#[Groups]` sur entités.

## 5) Sécurité
- Auth routes: `AuthController` (`/login`, etc.)
- Rôles: `ROLE_ADMIN`, `ROLE_SUPPLIER`, etc. Contrôles d’accès côté CRUD (ex: `ProductCrudController`).

## 6) Données & Entités
- Doctrine annotations/attributes complètes (relations, contraintes, callbacks lifecycle)
- Méthodes utilitaires fréquentes (ex: `ProductVariant::isLowOnStock()`, `getDisplayName()`)

---

# Plan de finalisation (priorisé)

## A) Stabilisation Fonctionnelle (haute priorité)
1. Vérifier parité Admin menu ↔ CRUD controllers
   - Assurer un contrôleur CRUD pour chaque entrée du menu
   - Corriger les liaisons avec `->setController()` si nécessaire
2. Harmoniser validations API (+ messages)
   - Revue de `src/Controller/Api/*` et contraintes `Assert\*` sur entités
   - Centraliser format d’erreurs (structure, i18n) – ex. helper comme `formatValidationErrors()` dans `AddressController`
3. Internationalisation (EN/FR)
   - Fichiers `translations/` pour domaine `admin` et messages API
   - Vérifier libellés Admin et erreurs API
4. Parcours critiques (smoke tests)
   - Auth: login/logout
   - Catalogue: liste produit, détail, variantes
   - Panier/Commande: add to cart → checkout → paiement (mock si besoin)
   - Support: création ticket

## B) Qualité & Tests (haute priorité)
1. Tests fonctionnels API (PHPUnit)
   - Endpoints clés: produits, variantes, panier, commandes, adresses
2. Tests Admin (Panther/BrowserKit) pour navigation et CRUD de base
3. Données de démo (fixtures)
   - Produits, catégories, utilisateurs de rôles variés, coupons, promotions

## C) Performance & Robuste (moyenne priorité)
1. Caching
   - HTTP cache pour API Platform (ETag/Cache-Control) si pertinent
   - Query optimizations (indexes, `JOIN FETCH` pour listes)
2. Uploads/Assets
   - Politique stockage images (local vs CDN), nettoyages, taille max
3. Tâches asynchrones
   - Emails, notifications, tâches lourdes (Messenger si nécessaire)

## D) Sécurité & Conformité (moyenne priorité)
1. Rate limiting sur endpoints sensibles (login, paiement)
2. Logs & Audit
   - Monolog: niveaux, handlers prod
   - Traçabilité commandes/paiements
3. RGPD
   - Politique rétention données, export/suppression compte

## E) Déploiement & Ops (moyenne priorité)
1. Environnements et secrets
   - `.env`, `.env.local`, `.env.prod` modèles
   - Variables: DB, mailer, storage, API keys
2. Build & déploiement
   - Script de déploiement (cache:clear, migrations, assets)
   - Healthcheck
3. Monitoring
   - Sentry/Logs centralisés, métriques (status endpoints)

## F) Documentation (moyenne priorité)
1. README backend
   - Setup local, commandes utiles, comptes démo
2. API Docs
   - Swagger UI (API Platform) – décrire auth, exemples requêtes
3. Guide Admin
   - Rôles, permissions, processus (ex: publier produit, gérer promos)

---

# Checklists d’exécution

## 1. Parité menu/CRUD
- [ ] Lister toutes les entrées `DashboardController::configureMenuItems()`
- [ ] Vérifier existence `*CrudController.php`
- [ ] Ajouter manquants en étendant `BaseCrudController`
- [ ] Lier via `->setController()` si résolution auto échoue

## 2. Validations & i18n
- [ ] Revue des `Assert` sur entités
- [ ] Unifier format d’erreur JSON (clé, message, code)
- [ ] Traductions EN/FR des messages

## 3. Tests
- [ ] PHPUnit: tests API critiques
- [ ] Fixtures: données de démo
- [ ] Tests admin de navigation CRUD

## 4. Déploiement
- [ ] `.env` templates prod/staging
- [ ] Scripts post-deploy: migrations, cache, assets
- [ ] Monitoring et alerting

## 5. Documentation
- [ ] README backend complet
- [ ] API docs (Swagger/collection Postman)
- [ ] Guide Admin rapide

---

# Commandes utiles
- Cache: `php bin/console cache:clear --no-warmup`
- Migrations: `php bin/console doctrine:migrations:diff && php bin/console doctrine:migrations:migrate`
- Fixtures (si bundle installé): `php bin/console doctrine:fixtures:load --no-interaction`

---

# Risques/Points d’attention
- Cohérence des contrôles d’accès (rôles, fournisseurs vs admin)
- Données relations (cascade, suppressions, contraintes uniques)
- Paiements: basculer de mock → réel (clé API, webhooks, état commande)

---

# Prochaines actions proposées (1 semaine)
- Jour 1-2: Parité menu/CRUD + validations + i18n Admin
- Jour 3: Fixtures + smoke tests API/Admin
- Jour 4: Perf légère (index, caches) + uploads policy
- Jour 5: Déploiement prod (env, scripts) + docs et handover



# Documentation des Routes Protégées

## Authentification

### Backend
- `POST /api/login` - Connexion utilisateur
- `POST /api/register` - Inscription utilisateur
- `GET /api/logout` - Déconnexion
- `GET /api/user/me` - Profil utilisateur connecté

## Administration (ROLE_ADMIN requis)

### Gestion des Utilisateurs
- `GET /api/admin/users` - Liste des utilisateurs
- `GET /api/admin/users/{id}` - Détails d'un utilisateur
- `POST /api/admin/users` - Créer un utilisateur
- `PUT /api/admin/users/{id}` - Mettre à jour un utilisateur
- `DELETE /api/admin/users/{id}` - Supprimer un utilisateur

### Gestion des Produits
- `POST /api/admin/products` - Créer un produit
- `PUT /api/admin/products/{id}` - Mettre à jour un produit
- `DELETE /api/admin/products/{id}` - Supprimer un produit

### Gestion des Commandes
- `GET /api/admin/orders` - Liste des commandes
- `GET /api/admin/orders/{id}` - Détails d'une commande
- `PUT /api/admin/orders/{id}/status` - Mettre à jour le statut d'une commande

## Fournisseurs (ROLE_SUPPLIER requis)

### Gestion des Produits
- `GET /api/supplier/products` - Liste des produits du fournisseur
- `POST /api/supplier/products` - Ajouter un produit
- `PUT /api/supplier/products/{id}` - Mettre à jour un produit

## Clients (ROLE_CUSTOMER requis)

### Panier
- `GET /api/cart` - Voir le panier
- `POST /api/cart/items` - Ajouter au panier
- `PUT /api/cart/items/{id}` - Mettre à jour la quantité
- `DELETE /api/cart/items/{id}` - Retirer du panier

### Commandes
- `POST /api/orders` - Passer commande
- `GET /api/orders` - Historique des commandes
- `GET /api/orders/{id}` - Détails d'une commande

## Routes Publiques (sans authentification)

### Produits
- `GET /api/products` - Liste des produits
- `GET /api/products/{id}` - Détails d'un produit
- `GET /api/categories` - Liste des catégories

### Authentification
- `GET /api/auth/check-email` - Vérifier la disponibilité d'un email
- `POST /api/auth/forgot-password` - Demande de réinitialisation de mot de passe
- `POST /api/auth/reset-password` - Réinitialiser le mot de passe

## Sécurité

### Rôles
- `ROLE_ADMIN` : Accès complet à l'administration
- `ROLE_SUPPLIER` : Gestion des produits et commandes fournisseur
- `ROLE_CUSTOMER` : Accès client standard

### Protection des Routes
- Les routes d'administration nécessitent le rôle `ROLE_ADMIN`
- Les routes fournisseur nécessitent le rôle `ROLE_SUPPLIER`
- Les routes client nécessitent le rôle `ROLE_CUSTOMER`
- Les tokens JWT sont requis pour les routes protégées
