# Architecture Technique — STOCKPRO CLOUD (SaaS Multi-Entreprises)

## 1. Vue d'ensemble
`STOCKPRO CLOUD` est une application web SaaS multi-entreprises bâtie sur l'évolution directe de `stockpro-cloud` (**Laravel 13 + PHP 8.3 + Tailwind CSS + Alpine.js + Chart.js + DomPDF + Maatwebsite Excel**), avec une page d'accueil vitrine issue de `index-v2.html`.

## 2. Isolation Multi-Entreprises (`company_id`)
- **Table `companies`** : chaque entreprise inscrite dispose d'un enregistrement propre (`name`, `slug`, `status` [`active`/`suspended`/`archived`], `plan_code` pour les abonnements futurs, `trial_ends_at`, `subscription_ends_at`, `currency` = `XOF`).
- **Scope global *fail-closed*** (`App\Models\Concerns\BelongsToCompany`) :
  - Toute table métier (`categories`, `products`, `clients`, `suppliers`, `sales`, `sale_items`, `purchases`, `purchase_items`, `payments`, `stock_movements`, `settings`, `payment_methods`, `expenses`) porte une colonne indexée `company_id`.
  - Sans contexte actif dans `App\Support\TenantContext`, les requêtes Eloquent retournent `0` ligne (`1 = 0`) et toute création sans `company_id` lève une `RuntimeException`.
  - À la création, `company_id` est injecté automatiquement côté serveur depuis `TenantContext::id()`.
- **Middleware `ResolveTenant` (`tenant`)** :
  - Vérifie que l'utilisateur est actif (`is_active = true`), non `is_super_admin`, et rattaché à une entreprise `active`.
  - Injecte `TenantContext::set($user->company_id)` et synchronise `spatie/laravel-permission` avec `teams = true` (`team_foreign_key = company_id`).
  - Nettoie le contexte en `finally` à la fin de la requête.
- **Unicité scopée par entreprise** :
  - `(company_id, slug)` sur `categories`
  - `(company_id, reference)` et `(company_id, barcode)` sur `products`
  - `(company_id, invoice_number)` sur `sales`
  - `(company_id, reference)` sur `purchases`
  - `(company_id, key)` sur `settings`
  - `(company_id, code)` sur `payment_methods`

## 3. Rôles, Permissions & Super Administrateur
- **Rôles par entreprise** (`roles.company_id`) : `admin`, `gerant`, `vendeur`, `comptable`.
- `AppServiceProvider` restreint `Gate::before` à la propre entreprise de l'utilisateur (`TenantContext::id() === $user->company_id`).
- **Super Administrateur (`users.is_super_admin = true`, `company_id = null`)** :
  - Bloqué sur les routes métier privées (`ResolveTenant` renvoie `403`).
  - Toute action plateforme ou consultation autorisée est tracée dans `audit_logs`.

## 4. Portabilité Base de Données & Montants FCFA
- Tous les montants financiers sont stockés en nombres entiers FCFA (`decimal(12, 0)`).
- Les requêtes SQL évitent les fonctions propriétaires (`CAST(... AS SIGNED)` supprimé) pour fonctionner indifféremment sous **PostgreSQL 18**, **MySQL 8+** et **SQLite** (tests).
