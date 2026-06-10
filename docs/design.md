# E-Commerce Site Backend Design

## 1. Purpose

This document translates `docs/first-plan.md` into concrete implementation design for the current PHP backend. It is the working design companion for development and should be updated when architecture, schema, route, or security decisions change.

## 2. Current Implementation Baseline

The project already contains a PHP 8.2+ API backend with:

- A front controller in `public/index.php`.
- A custom router and middleware pipeline.
- Clean-ish layering across `Application`, `Domain`, `Infrastructure`, `Http`, and `Support`.
- PDO persistence with repositories.
- JWT authentication for customer and legacy seller actors.
- User and seller registration, login, email verification, and password reset flows.
- Category and product read APIs.
- Seller-owned product management APIs.
- Ordered SQL migrations.
- PHPUnit, PHPStan, and PHP-CS-Fixer configuration.

The V1 target from `docs/first-plan.md` is a single-store e-commerce backend with admin-owned catalog and operations. Existing seller-oriented code is treated as legacy/prototype behavior until it is either removed, absorbed into admin workflows, or explicitly kept as future scope.

## 3. Design Principles

- Keep the backend API-first.
- Keep controllers thin.
- Put business rules in application services.
- Put SQL behind repository interfaces.
- Use PDO prepared statements for all database access.
- Use database transactions for checkout, stock changes, and multi-write operations.
- Keep admin, customer, and guest access boundaries explicit.
- Never store raw credit card data.
- Never commit production secrets.
- Prefer forward-only migrations.
- Document every meaningful implementation step in `docs/report.md`.

## 4. Runtime Architecture

Request flow:

1. `public/index.php` boots dependencies.
2. `config/container.php` wires services, repositories, middleware, logging, mail, auth, and persistence.
3. `config/routes.php` maps request paths to controllers.
4. Middleware handles error boundaries, CORS, rate limiting, and authentication.
5. Controllers validate request shape and call application services.
6. Services enforce business rules and transactions.
7. Repositories execute prepared SQL through PDO.
8. Controllers return consistent JSON envelopes.

## 5. Source Layout

```txt
src/
  Application/       Use cases and business workflows
  Domain/            Entities, repository contracts, domain exceptions
  Infrastructure/    PDO, JWT, config, mail, logging, external adapters
  Http/              Controllers, middleware, request/response/router
  Support/           Validators and shared helpers
config/              DI and routes
database/            Migrations and migration runner
docs/                Planning, design, reports, deployment docs
sample-assets/       Development-only placeholder media
storage/             Logs, cache, uploads
tests/               Unit and integration tests
```

## 6. Database Design Direction

The current schema covers users, sellers, categories, products, product images, cart/order/payment basics, engagement, inventory, and stock movement records.

The V1 foundation adds:

- `roles`
- `permissions`
- `role_permissions`
- `admins`
- `password_resets`
- `activity_logs`
- `settings`
- `shipments`
- `users.status`
- `sellers.status` for legacy account state while seller code still exists

Next schema work should add or reconcile:

- Product `slug`, `sku`, `status`, and `visibility`.
- Category `slug`, `status`, `sort_order`, and SEO fields.
- A canonical `carts` naming decision versus existing `shopping_cart`.
- Order address snapshots and richer totals.
- Payment provider fields and webhook idempotency.

## 7. Authentication and Authorization Design

Current customer auth uses JWT. V1 admin auth should use a separate admin actor type and must not rely on customer tokens.

Admin authorization will use:

- Fixed roles stored in `roles`.
- Named permissions stored in `permissions`.
- Many-to-many grants through `role_permissions`.
- Server-side permission checks for admin routes and mutations.
- `activity_logs` for admin and security-sensitive events.

Implemented admin auth foundations:

- `AdminAuthService`
- `AdminRepositoryInterface`
- `PdoAdminRepository`
- `AdminAuthController`
- `AdminAuthMiddleware`
- `PermissionMiddleware`
- `POST /api/admin/auth/login`
- `GET /api/admin/auth/me`

The next implementation step is admin user creation/invite/suspend/reactivate plus broader admin route permission coverage.

## 8. Environment Design

The project uses environment variables loaded by `Config`.

Preferred current names:

- `DB_DATABASE`
- `JWT_SECRET`

Backward-compatible names currently supported:

- `DB_NAME`
- `JWT_SECRET_KEY`

Every variable used by code must appear in `.env.example` and later in `docs/14-env-configuration-plan.md`.

## 9. Migration Design

Migrations are SQL files under `database/migrations/` and are applied in lexical order.

The migration runner must:

- Track applied files in `migrations`.
- Run each file once.
- Ignore SQL comments safely.
- Run each migration in a transaction.
- Roll back on failure.

New schema changes must be added as new migration files. Do not rewrite already-applied production migrations.

## 10. Media Design

`sample-assets/` is the development-only source for placeholder media:

```txt
sample-assets/
  products/
  categories/
  banners/
  brands/
  icons/
  placeholders/
```

Production uploads should use persistent storage under `storage/uploads` or an object-storage adapter when that feature is implemented.

## 11. Immediate Next Implementation Steps

1. Implement admin user creation, invite, suspend, reactivate, and role assignment.
2. Reconcile product/category schema with V1 fields.
3. Add admin-owned catalog routes to replace the legacy seller-first product workflow.
4. Add cart and order transaction services.
5. Create the remaining documentation files required by `docs/first-plan.md`.

## 12. Completion Rules

A slice is complete only when:

- Code compiles.
- Tests pass.
- Static analysis passes or known failures are documented.
- Formatting check passes or required formatting changes are documented.
- `docs/report.md` is updated with files changed, tests run, decisions, and next steps.
