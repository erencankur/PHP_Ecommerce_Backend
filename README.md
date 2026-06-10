# E-Commerce Backend (PHP 8.2+)

Production-ready, security-first e-commerce API built with Clean Architecture,
PDO prepared statements, stateless JWT auth, and a PSR-11 DI container.

> Development plan and phases: see [roadmap.md](roadmap.md).

## Status — Phase 1 + Phase 2 Catalog Slice ✅

- Front controller + middleware pipeline (Error boundary → CORS → Rate limit → Auth)
- PDO persistence with the Repository pattern (no string-interpolated SQL)
- Stateless JWT for both `user` and `seller` audiences
- User & Seller: register, login, email verification, password reset
- 27-table schema via a forward-only migrator
- Category and inherited category-attribute read APIs
- Public product list/detail APIs with seller, category, image, attribute and review data
- Seller-owned product create/update/delete APIs with image URLs, category-scoped attributes, inventory sync and stock movement audit rows
- 25 passing tests, PHPStan level 6 clean, PSR-12 clean, `composer audit` clean

## Requirements

- PHP 8.2+ (`pdo`, `mbstring`, `openssl`)
- Composer 2
- MySQL 8 / MariaDB (SQLite is used for the test suite)

## Quick start (local)

```bash
composer install
cp .env.example .env            # set DB_* and a 32+ char JWT_SECRET_KEY
php database/migrate.php        # create the schema
composer serve                  # http://localhost:8080
```

## Quality gates

```bash
composer test                   # PHPUnit
composer stan                   # PHPStan (use --memory-limit=512M if needed)
composer cs                     # PHP-CS-Fixer (dry run)
```

## API

| Method | Path | Description |
|--------|------|-------------|
| GET  | `/health` | Liveness + DB readiness |
| POST | `/api/user/register` | Register a customer |
| POST | `/api/user/login` | Login → JWT |
| POST | `/api/user/verify-email` | Verify with emailed code |
| POST | `/api/user/forgot-password` | Request reset token |
| POST | `/api/user/reset-password` | Reset with token |
| POST | `/api/seller/*` | Same set for sellers |
| GET  | `/api/categories` | List root categories or children with `?parent_id=` |
| GET  | `/api/categories/{category_id}` | Read a category |
| GET  | `/api/categories/{category_id}/attributes` | Read category attributes; includes parents by default |
| GET  | `/api/products` | Public product list with `search`, `category_id`, `seller_id`, `page`, `per_page`, `sort` |
| GET  | `/api/products/{product_id}` | Public product detail with images, attributes, reviews and review summary |
| GET  | `/api/seller/products` | Seller product list, JWT required |
| POST | `/api/seller/products` | Create seller product, JWT required |
| GET  | `/api/seller/products/{product_id}` | Read seller-owned product detail |
| PUT  | `/api/seller/products/{product_id}` | Update seller-owned product; omitted images/attributes are preserved |
| PUT  | `/api/seller/products/{product_id}/attributes` | Replace product attribute values |
| POST | `/api/seller/products/{product_id}/images` | Add product image URLs |
| DELETE | `/api/seller/products/{product_id}` | Soft-delete product, images, attributes and inventory |

Response envelope:

```json
{ "success": true, "message": "...", "data": { } }
{ "success": false, "message": "...", "errors": { "field": "..." } }
```

Authenticated requests send `Authorization: Bearer <jwt>`.
Seller product operations require a seller JWT in `Authorization: Bearer <jwt>`.

## Deployment (Coolify)

Build from [docker/php/Dockerfile](docker/php/Dockerfile) (PHP-FPM + nginx +
supervisor) or [docker-compose.yml](docker-compose.yml); a
[nixpacks.toml](nixpacks.toml) alternative is also provided. The healthcheck
targets `/health`.

## Security highlights

- All queries use bound parameters (PDO, `EMULATE_PREPARES=false`)
- `password_hash`/`password_verify` (bcrypt cost 12); login is constant-ish to
  reduce user enumeration
- JWT secret enforced ≥ 32 chars at boot
- Generic auth errors; password-reset never reveals whether an email exists
- Central error handler hides internals unless `APP_DEBUG=true`
- Rate limiting on auth endpoints; security headers on every response
