# LinkMarket Frontend – Plan de Finalisation (Next.js)

Dernière maj: 2025-08-22

## 1) Vue d’ensemble
- Stack: Next.js 15 (App Router), React 19, TypeScript, TailwindCSS, Radix UI, Zustand, Zod
- Thème: `next-themes`, design system via `components/ui/*`
- API: Symfony backend (API Platform + contrôleurs métiers)

## 2) Objectifs fonctionnels
- Catalogue: liste/filtre/tri produits, détail produit, variantes
- Panier & Checkout: panier persistant, codes promo, adresse, paiement
- Compte: auth, profil, adresses, commandes, wishlist
- Live: pages/sections pour stream & interaction (lecture côté front)
- Admin: non concerné (géré par EasyAdmin)

## 3) Intégrations Backend (endpoints cibles)
- Produits: `/api/products`, `/api/product_variants`
- Catégories: `/api/categories`
- Panier: endpoints custom `/api/cart`, `/api/cart/items`
- Commandes & Paiements: `/api/orders`, `/api/payments`
- Adresses: `/api/addresses`
- Wishlist: `/api/wishlists`, `/api/wishlist-items`
- Support: `/api/support-tickets`, `/api/support-messages`
- Auth: `/login`, `/logout`, éventuellement JWT si activé

> Adapter aux routes exactes du backend. Créer un fichier `lib/api.ts` centralisant axios et interceptors (auth, erreurs).

## 4) Structure & pages
- `app/` (App Router):
  - `app/(public)/` → accueil, catalogue, produit `[slug]`
  - `app/(checkout)/cart`, `app/(checkout)/checkout`
  - `app/(auth)/login`, `app/(auth)/register`, `app/(auth)/forgot-password`
  - `app/(account)/account/*` → profil, adresses, commandes, wishlist
  - `app/(live)/live` → intégration live
- `components/` UI, formulaires, blocs catalogue
- `hooks/` (zustand stores, useAuth/useCart)
- `lib/` (`api.ts`, utils, mappers DTO → UI)

## 5) État & formulaires
- État global: Zustand (`store.ts` déjà présent) pour auth/cart/preferences
- Formulaires: `react-hook-form` + `zod` pour schémas et messages
- Gestion erreurs: toasts (`hooks/use-toast.ts` + Sonner), mapping erreurs backend

## 6) i18n & thème
- Langues: EN/FR (aligné au backend)
- Stratégie: simple dictionnaires par namespace (UI, catalog, checkout). Option: `next-intl` si nécessaire.
- Thème: clair/sombre via `next-themes`, respecter tokens Tailwind

## 7) Authentification
- Stratégie minimale: session cookie backend (`/login`), SSR-friendly
- Interceptors axios → rediriger 401 vers `/login`
- Pages protégées: wrapper `components/auth-guard.tsx`

## 8) Performance
- Images: `next/image` + loader local/CDN
- RSC & Streaming: privilégier fetch côté serveur pour SEO (catalogue, produit)
- Caching: `revalidate`/`cache` pour listes de produits
- Lazy & code-splitting: composants lourds (charts, éditeurs)

## 9) Tests & QA
- Lint/Types: `next lint`, TS strict
- Tests e2e: Playwright ou Cypress (smoke: ajout panier, checkout mock, login)
- Tests unitaires: composants critiques (prix, variantes, panier)

## 10) Déploiement
- Env: `.env.local` (API_URL, AUTH_COOKIES, etc.)
- Scripts: `dev`, `build`, `start`, `lint`
- Hébergement: Vercel/Netlify (Next 15 compatible). Vérifier images & headers.

---

# Roadmap priorisée (1 semaine)

## J1-J2: Base API + Catalog
- [ ] `lib/api.ts` (axios baseURL, interceptors, auth)
- [ ] Types DTO + mappers (product, variant, category)
- [ ] Pages: `catalog/`, `product/[slug]` (RSC + revalidate)
- [ ] Composants: carte produit, filtre simple, pagination

## J3: Panier & Wishlist
- [ ] Store Zustand: cart (add/remove/update), persistance (localStorage)
- [ ] Pages: `cart`, intégration coupons (UI et appels)
- [ ] Wishlist: store + page (si endpoints prêts)

## J4: Auth & Compte
- [ ] Pages `login/register/forgot`
- [ ] `AuthGuard` pour pages `account/*`
- [ ] Pages profil, adresses (CRUD via API), commandes

## J5: Checkout (mock) & QA
- [ ] Page `checkout` (étapes: adresse → paiement mock → confirmation)
- [ ] Tests e2e smoke (login, ajout panier, checkout mock)
- [ ] i18n EN/FR base (textes UI, toasts)

## J6: Perf & Live
- [ ] Optimisation images, caches, lazy-heavy comps
- [ ] Page `live` (lecture flux + messages si read-only)

## J7: Polissage & Déploiement
- [ ] Pass QA, fixer régressions
- [ ] Build prod, config env, déploiement
- [ ] Documentation rapide (README Frontend)

---

# Checklists détaillées

## API & Erreurs
- [ ] Centraliser erreurs (axios) → toast + mapping champ/form
- [ ] Rejouer requêtes 401 après refresh si token/cookie

## UI/UX
- [ ] États chargement/squelette
- [ ] Accessibilité Radix (labels, focus rings)
- [ ] Responsive (mobile-first)

## Sécurité
- [ ] CSRF si formulaires cross-site
- [ ] Sanitize contenus dynamiques (descriptions)

---

# Variables d’environnement (exemple)
- `NEXT_PUBLIC_API_URL=https://api.example.com`
- `AUTH_COOKIE_NAME=SESSIONID`
- `IMAGE_BASE=https://cdn.example.com` (optionnel)

---

# Actions rapides proposées
- Créer `lib/api.ts` + `lib/types.ts`
- Ajouter `hooks/use-auth.ts`, `hooks/use-cart.ts`
- Esquisser pages `catalog`, `product/[slug]`, `cart`, `login`
- Mettre en place i18n simple et `next-themes`
