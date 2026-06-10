# E-Commerce Site Backend Report

## Current Status

Implementation has started from `docs/first-plan.md`.

Implementation is progressing from source integrity and governance foundations into admin authentication and authorization.

## Completed Tasks

- Created `docs/design.md`.
- Created `docs/report.md`.
- Fixed the migration runner so SQL files that start with comments do not skip the first real statement.
- Added SQLite-compatible migration tracking for migrator unit tests.
- Added a regression test for comment-leading SQL migrations.
- Added `database/migrations/007_admin_governance_foundation.sql`.
- Added fixed admin roles and permissions seed data.
- Added V1 governance tables:
  - `roles`
  - `permissions`
  - `role_permissions`
  - `admins`
  - `password_resets`
  - `activity_logs`
  - `settings`
  - `shipments`
- Added `status` columns to `users` and legacy `sellers`.
- Updated `.env.example` to match the first-plan environment strategy.
- Added compatibility support for `DB_DATABASE` while keeping `DB_NAME`.
- Added compatibility support for `JWT_SECRET` while keeping `JWT_SECRET_KEY`.
- Created `sample-assets/` development media folders.
- Added `Admin` domain entity.
- Added `AdminRepositoryInterface`.
- Added `PdoAdminRepository`.
- Added `AdminAuthService`.
- Added `AdminAuthController`.
- Added `AdminAuthMiddleware`.
- Added reusable `PermissionMiddleware`.
- Added `AuthenticatedPrincipal::isAdmin()`.
- Added admin auth routes:
  - `POST /api/admin/auth/login`
  - `GET /api/admin/auth/me`
- Extended the router to support an optional per-route `required_permission` attribute.
- Added admin auth and admin permission tests.
- Created a local-only `.env` file for Docker Compose development.
- Started Docker Desktop and ran the project locally with Docker Compose.
- Applied all database migrations to the local MySQL container.
- Created a local super admin account for development login.
- Verified local health, category listing, admin login, and authenticated admin profile routes.

## Current Tasks

- None for this slice.

## Pending Tasks

- Implement admin user creation, invite, suspend, reactivate, and role assignment.
- Apply permission middleware to future admin APIs as they are added.
- Create `docs/14-env-configuration-plan.md`.
- Create `docs/13-coolify-manual-setup.md`.
- Reconcile product and category schema with V1 fields such as slug, SKU, status, visibility, sort order, and SEO metadata.
- Implement cart services for guest and authenticated customers.
- Implement order creation with transaction-safe stock reduction.
- Replace or absorb legacy seller-oriented workflows if the V1 single-store scope remains final.

## Technical Decisions

- `docs/first-plan.md` is treated as the current source of truth because it is the only current first-plan file in the project.
- `docs/design.md` is used as the requested design document instead of creating a separate `architecture.md` in this slice.
- V1 admin/governance schema is added with a new forward migration instead of modifying earlier migrations.
- Existing seller APIs are preserved for now to avoid breaking the current tested baseline.
- Environment variables now prefer `DB_DATABASE` and `JWT_SECRET`, while supporting existing `DB_NAME` and `JWT_SECRET_KEY`.
- Admin JWTs use the separate `admin` actor type. Customer or legacy seller tokens are rejected on admin routes.
- Route-level permission requirements are attached by the router as `required_permission` and enforced by `PermissionMiddleware`.
- Local development runs through Docker Compose on `http://localhost:8080` with MySQL exposed on host port `3306`.

## Problems Found

- The migration runner skipped any SQL chunk whose trimmed text started with `--`, which can skip the first `CREATE TABLE` in migration files that begin with comments.
- The repository already contains seller-oriented APIs, which conflicts with the first-plan V1 single-store direction.
- Admin authorization did not previously exist beyond schema planning.
- MySQL auto-commits DDL statements, so the migrator could not safely wrap MySQL migrations in a transaction.
- The first Docker rebuild after the migrator patch hit a transient Docker Hub TLS metadata timeout.

## Solutions Applied

- SQL block comments and line comments are stripped before splitting migration statements.
- Migrator tests now run against SQLite with a compatible `migrations` table.
- Seller-era code was left intact pending a deliberate migration path to admin-owned catalog operations.
- Added admin auth and reusable permission checks as the first server-side authorization layer for admin APIs.
- Updated the migrator so MySQL migrations run without an explicit DDL transaction, while SQLite/test migrations still use transactions.
- Rebuilt the app image after the Docker Hub metadata check recovered, then recreated the app container from the rebuilt image.

## Assumptions Made

- `docs/first-plan.md` is the authoritative plan.
- The requested `design.md` and `report.md` should live in `docs/` beside `first-plan.md`.
- This implementation pass should start the plan with a safe, testable foundation rather than attempting the entire backend in one step.

## Files Created or Modified

Created:

- `docs/design.md`
- `docs/report.md`
- `database/migrations/007_admin_governance_foundation.sql`
- `tests/Unit/MigratorTest.php`
- `src/Domain/Entity/Admin.php`
- `src/Domain/Repository/AdminRepositoryInterface.php`
- `src/Infrastructure/Persistence/Repository/PdoAdminRepository.php`
- `src/Application/Auth/AdminAuthService.php`
- `src/Http/Controller/AdminAuthController.php`
- `src/Http/Middleware/AdminAuthMiddleware.php`
- `src/Http/Middleware/PermissionMiddleware.php`
- `tests/Integration/AdminAuthServiceTest.php`
- `tests/Unit/AdminMiddlewareTest.php`
- `.env`
- `sample-assets/products/.gitkeep`
- `sample-assets/categories/.gitkeep`
- `sample-assets/banners/.gitkeep`
- `sample-assets/brands/.gitkeep`
- `sample-assets/icons/.gitkeep`
- `sample-assets/placeholders/.gitkeep`

Modified:

- `.env.example`
- `src/Infrastructure/Persistence/Migrator.php`
- `src/Infrastructure/Persistence/Database.php`
- `src/Infrastructure/Auth/JwtService.php`
- `src/Http/AuthenticatedPrincipal.php`
- `src/Http/Router.php`
- `config/container.php`
- `config/routes.php`
- `tests/Support/TestDatabaseFactory.php`
- `docs/design.md`

## Database Changes

- Added forward migration `007_admin_governance_foundation.sql`.
- Added account status fields to existing identity tables.
- Added V1 admin RBAC and operational support tables.
- Added shipment tracking table.
- Added audit log and non-secret settings table.
- Local database now has all 7 migrations applied.

## API Changes

- Added `POST /api/admin/auth/login` for admin login.
- Added `GET /api/admin/auth/me` for authenticated admin identity inspection.
- Verified `GET /health`.
- Verified `GET /api/categories`.
- Verified `POST /api/admin/auth/login`.
- Verified `GET /api/admin/auth/me`.

## Security Changes

- Added foundations for server-side admin roles and permissions.
- Added audit log table for security-sensitive event tracking.
- Added standalone password reset table for hashed reset token storage in later auth refactors.
- Added `.env.example` entries for `APP_KEY`, `SESSION_SECRET`, `PASSWORD_RESET_SECRET`, and `JWT_SECRET`.
- Added admin-only JWT guard that rejects customer and legacy seller tokens.
- Added server-side permission middleware for admin route authorization.
- Created a hashed local-only super admin record for development.

## Tests Performed

- `composer test`: Passed, 33 tests and 78 assertions.
- `composer stan`: Passed with no errors.
- `composer cs`: Passed with no files needing changes.
- `composer audit`: Passed with no security vulnerability advisories.
- Migration sanity check: `007_admin_governance_foundation.sql` contains 8 `CREATE TABLE IF NOT EXISTS` statements, fixed role seed data, and fixed permission seed data.
- Docker Compose stack: running and healthy.
- Local health endpoint: healthy with database up.
- Local admin login: successful.
- Protected admin profile endpoint: successful with permission-protected admin token.
- Recreated app container from the rebuilt `ecommerce-backend:latest` image.

## Verification Notes

- The project directory is not currently inside a Git repository, so `git status --short` could not be used to inspect a worktree.
- PHP-CS-Fixer emitted its normal warning that it is running on PHP 8.5.0 while the project minimum is PHP 8.2; it still completed successfully and reported no changed files.
- `.env` contains local development secrets and must remain uncommitted.
- Docker Hub briefly timed out during one rebuild attempt, but a later cached rebuild completed successfully.

## Next Recommended Step

Implement admin user and access management:

1. Admin creation/invite endpoint.
2. Admin suspend/reactivate endpoint.
3. Admin role assignment endpoint.
4. Activity log writes for admin mutations.
5. Permission-protected admin user routes and tests.
