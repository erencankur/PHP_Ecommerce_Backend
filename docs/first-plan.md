# E-Commerce Site Backend First Plan

## 1. Project Vision

The project is a professional PHP-based backend for an e-commerce website. It must be planned as a secure, maintainable, scalable backend system, not as a small CRUD demo.

The backend must support real store operations:

- Customer registration and login.
- Customer account and address management.
- Product, category, product image, and inventory management.
- Shopping cart and checkout preparation.
- Order creation, order item storage, order status management, and stock reduction.
- Admin operations for products, categories, customers, stock, orders, settings, and activity logs.
- Future payment, shipping, analytics, and frontend integrations.
- Coolify-compatible deployment.
- A documentation-first development workflow.

The first deliverable is this `first-plan.md` file only. No backend coding should begin until the required planning documents are created and reviewed.

## 2. Core Objectives

The backend must achieve the following objectives:

1. Provide a clean PHP 8.2+ architecture that future developers and AI agents can extend safely.
2. Use MySQL or MariaDB as the primary database.
3. Use PDO prepared statements for all database access.
4. Provide secure authentication and authorization for customers and admins.
5. Support customer-facing API operations and admin-facing management operations.
6. Define a normalized, relational database schema with clear constraints and indexes.
7. Use consistent validation, error handling, logging, and API response formats.
8. Keep payment and shipping integration provider-ready without storing sensitive card data.
9. Plan deployment using Coolify with environment-based configuration.
10. Maintain a markdown documentation system before and during implementation.
11. Keep the first version focused on a strong backend foundation.
12. Avoid marketplace, mobile app, ERP, CRM, advanced analytics, and custom payment gateway complexity in V1.

## 3. Project Scope

### In Scope for V1

- PHP backend application structure.
- MySQL or MariaDB database design.
- Environment configuration using `.env` and `.env.example`.
- Secure database connection using PDO.
- Routing, controllers, service layer, repositories, validators, and response helpers.
- Customer registration, login, logout planning, email verification planning, and password reset planning.
- Admin login and admin authorization.
- Fixed admin roles such as `super_admin`, `admin`, `product_manager`, `order_manager`, `support`, and `finance`.
- Product CRUD.
- Category CRUD with parent-child hierarchy.
- Product image management.
- Inventory and stock consistency.
- Cart operations for guests and authenticated customers.
- Order creation with database transactions.
- Order management for admins and customers.
- Payment record planning and future provider abstraction.
- Shipping record planning and future carrier integration.
- Basic admin dashboard planning.
- RESTful API planning.
- Security strategy.
- Testing and quality checklist.
- Coolify deployment strategy and manual setup documentation plan.
- Sample media planning through `sample-assets/`.

### Boundary of the First Version

The first version is primarily a backend project. Minimal admin pages may be used if they help operate and verify backend workflows, but the project must not become a full frontend design project. Customer-facing storefront UI is expected to be developed separately later.

## 4. Out-of-Scope Features

The following are out of scope for V1 unless explicitly requested later:

- Mobile application.
- Multi-seller marketplace.
- Supplier or seller onboarding workflows.
- Advanced recommendation engine.
- AI product recommendation system.
- Real-time chat system.
- Complex loyalty program.
- Advanced coupon engine.
- Subscription-based products.
- Multi-currency storefront.
- Multi-language storefront.
- Complex warehouse management.
- Accounting system.
- ERP integration.
- CRM integration.
- Advanced analytics dashboard.
- Custom payment gateway development.
- Raw credit card processing or card storage.
- Crypto payments.
- Auction or bidding system.

If existing prototype code contains marketplace or seller-specific concepts, later planning must decide whether those concepts are removed, converted into admin-owned catalog operations, or deferred as future optional work. They must not define the V1 product direction.

## 5. Technical Architecture

### Recommended Stack

- Language: PHP 8.2 or newer.
- Database: MySQL 8 or MariaDB 10.6+.
- Database access: PDO with prepared statements and emulated prepares disabled.
- Dependency manager: Composer.
- Autoloading: PSR-4.
- Architecture style: Layered architecture with Clean Architecture boundaries where practical.
- HTTP style: RESTful API as the primary interface.
- Authentication: Token-based authentication for APIs, with secure session-based admin forms only if server-rendered admin pages are used.
- Configuration: Environment variables loaded from `.env`.
- Logging: PSR-3 compatible logger, preferably Monolog.
- Mail: SMTP provider through an adapter, used for verification and password reset flows.
- Tests: PHPUnit for unit and integration tests.
- Static analysis: PHPStan.
- Code style: PHP-CS-Fixer with PSR-12 rules.
- Deployment: Coolify with PHP runtime, web server, MySQL or MariaDB, persistent upload storage, and production environment variables.

### Recommended Application Layers

```txt
public/
  index.php
src/
  Application/
    Auth/
    User/
    Admin/
    Product/
    Category/
    Media/
    Inventory/
    Cart/
    Order/
    Payment/
    Shipping/
    Dashboard/
  Domain/
    Entity/
    ValueObject/
    Repository/
    Exception/
  Infrastructure/
    Persistence/
    Auth/
    Config/
    Filesystem/
    Mail/
    Logging/
    Payment/
    Shipping/
  Http/
    Controller/
    Middleware/
    Request/
    Response/
    Router.php
  Support/
config/
database/
  migrations/
  seeders/
docs/
tests/
storage/
sample-assets/
```

### Request Flow

1. Request enters `public/index.php`.
2. Router matches HTTP method and path.
3. Middleware handles JSON parsing, CORS, rate limiting, authentication, authorization, CSRF for forms, and error boundaries.
4. Controller accepts a validated request object or raw request with validator.
5. Controller calls an application service.
6. Service enforces business rules and transaction boundaries.
7. Repository performs database operations using PDO prepared statements.
8. Service returns a DTO or array.
9. Controller returns a consistent JSON response envelope.
10. Errors are converted to safe error responses and logged without leaking secrets.

### First-Stage Recommendation

Use an API-first backend with optional minimal PHP-rendered admin pages only where they make backend management easier during development. REST endpoints should remain the source of truth. If admin pages are implemented, they must use server-side CSRF protection and secure sessions.

## 6. Backend Module Architecture

Each module must have a clear responsibility, validation rules, authorization rules, and API contract.

### Authentication Module

- Purpose: Register and authenticate customers and admins.
- Responsibilities: Registration, login, logout planning, password hashing, token/session issuance, email verification, password reset, login attempt protection.
- Tables: `users`, `admins`, `roles`, `permissions`, `password_resets`, `activity_logs`.
- Main operations: Register customer, login customer, login admin, verify email, request password reset, reset password, revoke session or token.
- Validation: Email format, unique email, strong password, name length, active account status.
- Security: `password_hash`, `password_verify`, generic auth errors, rate limiting, token expiry, secure cookies if sessions are used.
- Admin access: Admin authentication is separate from customer authentication.
- Customer access: Customers can only access their own account and order data.
- API expectations: Auth endpoints return a consistent envelope and never expose password hashes or reset tokens.
- Future extension: MFA, refresh tokens, device sessions, admin audit reporting.

### User / Customer Module

- Purpose: Manage customer profiles and account data.
- Responsibilities: Profile read/update, account status, email verification state, customer order history linkage.
- Tables: `users`, `addresses`, `orders`, `activity_logs`.
- Main operations: View profile, update profile, deactivate account planning, list customer addresses, list customer orders.
- Validation: Names, phone numbers, email uniqueness, address ownership.
- Security: Customers may only mutate their own records; admins need explicit permission for customer management.
- Admin access: Admins can search, view, suspend, and reactivate customers if authorized.
- Customer access: Own profile and own addresses only.
- API expectations: `/api/customer/me`, `/api/customer/addresses`, `/api/customer/orders`.
- Future extension: Customer notes, GDPR export/delete workflow, marketing preferences.

### Admin Module

- Purpose: Manage staff access and admin-only operations.
- Responsibilities: Admin accounts, roles, permissions, dashboard access, customer/product/order management.
- Tables: `admins`, `roles`, `permissions`, `admin_role_permissions`, `activity_logs`.
- Main operations: Admin login, create admin, assign role, suspend admin, view audit logs.
- Validation: Role must exist, email unique, no removal of last super admin.
- Security: Separate admin guard, strong password policy, MFA-ready design, least privilege.
- Admin access: Only `super_admin` can manage admins and global permissions in V1.
- Customer access: No customer access to admin module.
- API expectations: `/api/admin/*` endpoints require admin authentication and permission checks.
- Future extension: Fine-grained policy engine, MFA, IP allowlist.

### Product Module

- Purpose: Manage store products.
- Responsibilities: Product CRUD, slug, pricing, stock summary, status, visibility, category assignment, SEO metadata.
- Tables: `products`, `categories`, `product_images`, `inventory`, `stock_movements`.
- Main operations: Create, read, update, soft delete or disable, list, search, filter, sort.
- Validation: Required name, slug uniqueness, non-negative price, sale price lower than original price, valid category, valid status.
- Security: Product changes require admin permission; public reads expose only active and visible products.
- Admin access: Product managers and admins can manage products according to permissions.
- Customer access: Read public product data only.
- API expectations: Public `/api/products`; admin `/api/admin/products`.
- Future extension: Variants, bundles, advanced SEO, scheduled publishing.

### Category Module

- Purpose: Manage product taxonomy.
- Responsibilities: Category CRUD, parent-child hierarchy, slug, status, sort order, optional image, SEO metadata.
- Tables: `categories`, `products`, `product_images` or media table later.
- Main operations: Create, update, reorder, hide/show, soft delete, list hierarchy.
- Validation: Name required, slug unique, no circular parent relationship, parent must be active or allowed by policy.
- Security: Admin-only writes; public reads expose active categories only.
- Admin access: Product managers and admins can manage categories.
- Customer access: Read active category tree and products by category.
- API expectations: `/api/categories`, `/api/admin/categories`.
- Future extension: Category attributes, menu placement, collection pages.

### Product Image Module

- Purpose: Manage product media safely and consistently.
- Responsibilities: Upload, validate, store, attach to products, set main image, order gallery, alt text, delete/replace.
- Tables: `product_images`; future `media_assets` if central media library is needed.
- Main operations: Upload image, list product images, update alt text, reorder images, set primary image, delete image.
- Validation: Allowed file type, MIME type, extension, max size, image dimensions, ownership/product existence.
- Security: Prevent executable uploads, randomize file names, store outside executable path where possible.
- Admin access: Product managers and media-capable admins can manage images.
- Customer access: Read image URLs and alt text only.
- API expectations: `/api/admin/products/{id}/images`.
- Future extension: CDN, object storage, automatic thumbnails, duplicate detection.

### Inventory / Stock Module

- Purpose: Keep stock accurate.
- Responsibilities: Track quantity on hand, reorder level, stock movements, stock checks before cart and order operations.
- Tables: `inventory`, `stock_movements`, `products`, `order_items`.
- Main operations: Read stock, adjust stock, record movement, reserve/reduce stock during order creation.
- Validation: No negative final stock, movement reason required, product must exist.
- Security: Admin-only stock mutation; order service can mutate stock inside transaction.
- Admin access: Product managers and order managers can view; stock managers or admins can adjust.
- Customer access: Public stock availability only where appropriate.
- API expectations: `/api/admin/inventory`, `/api/admin/products/{id}/stock`.
- Future extension: Stock reservations, warehouse locations, low-stock alerts.

### Cart Module

- Purpose: Manage items before checkout.
- Responsibilities: Guest cart planning, logged-in cart, add/update/remove items, clear cart, calculate totals, validate availability.
- Tables: `carts` or existing `shopping_cart`, `cart_items`, `products`, `inventory`.
- Main operations: Add item, update quantity, remove item, clear cart, merge guest cart after login.
- Validation: Quantity must be positive, product must be active and visible, stock must be sufficient before checkout.
- Security: Customer owns cart; guest carts use secure session identifier.
- Admin access: No normal admin mutation of customer cart.
- Customer access: Own cart only.
- API expectations: `/api/cart`, `/api/cart/items`.
- Future extension: Cart expiration, cart recovery, promotions.

### Order Module

- Purpose: Create and manage orders reliably.
- Responsibilities: Order creation, order item storage, total calculation, address snapshot, payment status, order status, customer order history, admin order operations.
- Tables: `orders`, `order_items`, `addresses`, `payments`, `shipments`, `inventory`, `stock_movements`.
- Main operations: Create order, list customer orders, read order, admin list/search/filter, update status, cancel/refund planning.
- Validation: Stock available, active products, valid address, valid status transition, totals recalculated server-side.
- Security: Customer can read own orders; admins require order permissions.
- Admin access: Order managers and admins can manage order status and issue review.
- Customer access: Own order history and detail.
- API expectations: `/api/orders`, `/api/admin/orders`.
- Future extension: Returns, refunds, partial shipments, invoices.

### Address Module

- Purpose: Store customer billing and shipping addresses.
- Responsibilities: Address CRUD, default address, order address snapshots.
- Tables: `addresses`, `orders`.
- Main operations: Create address, update address, delete or soft delete, set default, attach to order.
- Validation: Required name/line/city/country/postal fields according to region policy.
- Security: Owner-only access for customers; admins limited to order/customer support workflows.
- Admin access: View addresses only when required for order support.
- Customer access: Own addresses.
- API expectations: `/api/customer/addresses`.
- Future extension: Address validation provider, geocoding.

### Payment Planning Module

- Purpose: Record payment state and prepare for future provider integration.
- Responsibilities: Payment record, status tracking, provider abstraction, webhook planning, refund planning.
- Tables: `payments`, `orders`, `activity_logs`.
- Main operations: Create pending payment record, mark paid/failed/refunded based on provider callback later.
- Validation: Payment amount must match order total; status transition must be valid.
- Security: Never store raw card data; verify webhooks; keep provider secrets in environment variables.
- Admin access: Finance and order managers can view payment status; refunds require explicit permission.
- Customer access: Own payment status only.
- API expectations: `/api/payments` later; initial checkout may only create placeholder records.
- Future extension: iyzico, Stripe, PayTR, PayPal adapters.

### Shipping Planning Module

- Purpose: Track shipment status and future carrier integration.
- Responsibilities: Shipment records, carrier, tracking number, shipping status, admin updates.
- Tables: `shipments`, `orders`, `addresses`.
- Main operations: Create shipment placeholder, update status, set carrier, set tracking number.
- Validation: Valid order, valid shipment status, tracking number length, carrier name length.
- Security: Admin-only mutation; customer reads own shipment status.
- Admin access: Order managers can update shipments.
- Customer access: Own shipment details.
- API expectations: `/api/admin/orders/{id}/shipment`, `/api/customer/orders/{id}/shipment`.
- Future extension: Carrier API integration and tracking events.

### Admin Dashboard Module

- Purpose: Give admins quick operational visibility.
- Responsibilities: Product counts, low-stock alerts, pending orders, revenue summary, customer count, recent activity.
- Tables: `orders`, `order_items`, `payments`, `products`, `inventory`, `users`, `activity_logs`.
- Main operations: Read dashboard metrics and task lists.
- Validation: Date ranges and filters.
- Security: Admin-only with permission-based metric visibility.
- Admin access: Admin dashboard roles only.
- Customer access: None.
- API expectations: `/api/admin/dashboard`.
- Future extension: Exports, analytics provider integration.

### API Response Module

- Purpose: Enforce consistent API responses.
- Responsibilities: Success envelope, error envelope, status codes, pagination metadata.
- Tables: None.
- Main operations: Return JSON success, validation errors, auth errors, not found, conflict, server errors.
- Validation: Response shape must be stable.
- Security: Do not expose stack traces in production.
- Admin access: Applies to all admin APIs.
- Customer access: Applies to all customer APIs.
- API expectations:

```json
{ "success": true, "message": "Operation completed successfully.", "data": {} }
```

```json
{ "success": false, "message": "Validation failed.", "errors": {} }
```

- Future extension: Trace IDs, localization, API versioning.

### Validation Module

- Purpose: Centralize server-side validation.
- Responsibilities: Field validation, DTO construction, reusable validation rules, safe error messages.
- Tables: None directly.
- Main operations: Validate request body, query parameters, path parameters, file uploads.
- Validation: Required fields, types, min/max, enums, unique checks, relationship checks.
- Security: Never trust client-side validation alone.
- Admin access: Applies to admin mutations.
- Customer access: Applies to customer mutations.
- API expectations: Validation failures return HTTP 422 with field-level errors.
- Future extension: Localized validation messages.

### Error Handling Module

- Purpose: Convert exceptions into safe responses and logs.
- Responsibilities: Error middleware, domain exceptions, validation exceptions, logging.
- Tables: `activity_logs` for audit events; log files for system logs.
- Main operations: Catch exceptions, map status code, log details, return safe message.
- Validation: Error response shape must remain consistent.
- Security: Production must not expose stack traces, SQL errors, secrets, or file paths.
- Admin access: Admin UI/API receives safe error messages.
- Customer access: Customer API receives safe error messages.
- API expectations: 400, 401, 403, 404, 409, 422, 429, 500 mapping.
- Future extension: Error monitoring service.

### Security Module

- Purpose: Apply security controls across the application.
- Responsibilities: Auth guards, password hashing, CSRF, CORS, rate limiting, security headers, upload safety.
- Tables: `activity_logs`, `admins`, `users`, `password_resets`.
- Main operations: Protect routes, check permissions, rate limit sensitive endpoints, log suspicious activity.
- Validation: Access checks must be server-side and tested.
- Security: Defense-in-depth across all modules.
- Admin access: Admin routes require admin guard and permission checks.
- Customer access: Customer routes require customer guard.
- API expectations: 401 unauthenticated, 403 unauthorized, 429 rate limited.
- Future extension: MFA, IP allowlist, audit dashboards.

### Configuration Module

- Purpose: Load environment configuration safely.
- Responsibilities: `.env` loading, typed config access, default values, required variable checks.
- Tables: `settings` for non-secret application settings only.
- Main operations: Read env values, validate required variables, expose typed config.
- Validation: Production must require strong secrets and `APP_DEBUG=false`.
- Security: Secrets only from environment; never from committed files.
- Admin access: Non-secret settings may be managed by super admins later.
- Customer access: None.
- API expectations: No public endpoint exposes private config.
- Future extension: Runtime settings cache.

### Database Module

- Purpose: Provide safe database access and migration support.
- Responsibilities: PDO connection, transactions, repositories, migrations, seeders.
- Tables: All application tables.
- Main operations: Open connection, run migrations, begin/commit/rollback transactions.
- Validation: Connection config required; migrations are ordered and forward-only.
- Security: Prepared statements only; least-privilege DB user in production.
- Admin access: No direct DB access through UI.
- Customer access: No direct DB access.
- API expectations: Repositories return domain data, not raw request data.
- Future extension: Read replicas, migration locks, backup automation.

### Logging Module

- Purpose: Make important system and audit events traceable.
- Responsibilities: System logs, activity logs, auth events, admin mutations, order status changes.
- Tables: `activity_logs`; log files under `storage/logs`.
- Main operations: Log security events, admin actions, errors, deployment health info.
- Validation: Log entries require actor, action, entity type, entity ID, timestamp where possible.
- Security: Do not log passwords, card data, tokens, or secrets.
- Admin access: Audit log viewing requires permission.
- Customer access: None.
- API expectations: No sensitive logs exposed publicly.
- Future extension: Central log collector or error monitoring.

## 7. Database Architecture

### Database Principles

- Use InnoDB for transactions and foreign key support.
- Use `utf8mb4` character set and `utf8mb4_unicode_ci` collation.
- Use singular business concepts but plural table names.
- Prefer integer auto-increment primary keys for catalog and commerce tables.
- Use UUID or string IDs for identities if token and distributed generation requirements justify it.
- Use foreign keys for referential integrity.
- Use soft deletes for user-generated or operational data where historical records matter.
- Use `created_at` and `updated_at` on mutable tables.
- Use `deleted_at` where soft delete is required.
- Avoid polymorphic relationships unless clearly documented and indexed.
- Store money as `DECIMAL(10,2)` or `DECIMAL(12,2)`, never floating point.
- Recalculate totals on the server instead of trusting client totals.

### Required Tables and Planning Details

#### `users`

- Purpose: Customer accounts.
- Main columns: `user_id VARCHAR(255)`, `first_name VARCHAR(255)`, `last_name VARCHAR(255)`, `email VARCHAR(255)`, `password VARCHAR(255)`, `phone VARCHAR(30)`, `gender VARCHAR(20)`, `role VARCHAR(50) DEFAULT 'customer'`, `status VARCHAR(30) DEFAULT 'active'`, `email_verified BOOLEAN DEFAULT FALSE`, `created_at`, `updated_at`, `deleted_at`.
- Primary key: `user_id`.
- Foreign keys: None.
- Indexes: `idx_users_email`, `idx_users_status`.
- Unique constraints: `email`.
- Nullable fields: `phone`, `gender`, verification/reset fields, `deleted_at`.
- Default values: `role='customer'`, `status='active'`, `email_verified=false`.
- Relationships: One user has many addresses, carts, orders, reviews, password reset records.
- Soft delete: Required.
- Timestamp strategy: `created_at` on insert, `updated_at` on update.

#### `admins`

- Purpose: Staff/admin accounts separated from customers.
- Main columns: `admin_id VARCHAR(255)`, `role_id INT`, `name VARCHAR(255)`, `email VARCHAR(255)`, `password VARCHAR(255)`, `status VARCHAR(30) DEFAULT 'active'`, `last_login_at TIMESTAMP NULL`, `created_at`, `updated_at`, `deleted_at`.
- Primary key: `admin_id`.
- Foreign keys: `role_id` references `roles(role_id)`.
- Indexes: `idx_admins_email`, `idx_admins_role`, `idx_admins_status`.
- Unique constraints: `email`.
- Nullable fields: `last_login_at`, `deleted_at`.
- Default values: `status='active'`.
- Relationships: Admin belongs to a role and creates activity log entries.
- Soft delete: Required.
- Timestamp strategy: Standard timestamps.

#### `roles`

- Purpose: Fixed role definitions for admin authorization.
- Main columns: `role_id INT AUTO_INCREMENT`, `name VARCHAR(100)`, `slug VARCHAR(100)`, `description TEXT`, `is_system BOOLEAN DEFAULT TRUE`, `created_at`, `updated_at`.
- Primary key: `role_id`.
- Foreign keys: None.
- Indexes: `idx_roles_slug`.
- Unique constraints: `slug`.
- Nullable fields: `description`.
- Default values: `is_system=true`.
- Relationships: One role has many admins and many permissions through `role_permissions`.
- Soft delete: Not required for system roles; use status only if needed.
- Timestamp strategy: Standard timestamps.

#### `permissions`

- Purpose: Named capabilities used by authorization checks.
- Main columns: `permission_id INT AUTO_INCREMENT`, `name VARCHAR(150)`, `slug VARCHAR(150)`, `description TEXT`, `created_at`, `updated_at`.
- Primary key: `permission_id`.
- Foreign keys: None.
- Indexes: `idx_permissions_slug`.
- Unique constraints: `slug`.
- Nullable fields: `description`.
- Default values: None.
- Relationships: Many-to-many with roles through `role_permissions`.
- Soft delete: Not required in V1.
- Timestamp strategy: Standard timestamps.

#### `role_permissions`

- Purpose: Join table between roles and permissions.
- Main columns: `role_id INT`, `permission_id INT`, `created_at`.
- Primary key: Composite `role_id`, `permission_id`.
- Foreign keys: `role_id` references `roles`; `permission_id` references `permissions`.
- Indexes: Composite primary key is enough; optional `idx_role_permissions_permission`.
- Unique constraints: Composite primary key.
- Nullable fields: None.
- Default values: None.
- Relationships: Defines allowed admin actions.
- Soft delete: Not required.
- Timestamp strategy: `created_at` only is acceptable.

#### `categories`

- Purpose: Product taxonomy.
- Main columns: `category_id INT AUTO_INCREMENT`, `parent_id INT NULL`, `name VARCHAR(255)`, `slug VARCHAR(255)`, `description TEXT`, `image_path VARCHAR(1024)`, `sort_order INT DEFAULT 0`, `status VARCHAR(30) DEFAULT 'active'`, `meta_title VARCHAR(255)`, `meta_description TEXT`, `created_at`, `updated_at`, `deleted_at`.
- Primary key: `category_id`.
- Foreign keys: `parent_id` references `categories(category_id)` with `ON DELETE SET NULL`.
- Indexes: `idx_categories_parent`, `idx_categories_status`, `idx_categories_sort`.
- Unique constraints: `slug`.
- Nullable fields: `parent_id`, `description`, `image_path`, metadata, `deleted_at`.
- Default values: `sort_order=0`, `status='active'`.
- Relationships: Category has many products and child categories.
- Soft delete: Required.
- Timestamp strategy: Standard timestamps.

#### `products`

- Purpose: Store product records.
- Main columns: `product_id INT AUTO_INCREMENT`, `category_id INT NULL`, `name VARCHAR(255)`, `slug VARCHAR(255)`, `sku VARCHAR(100)`, `short_description TEXT`, `description TEXT`, `original_price DECIMAL(10,2)`, `sale_price DECIMAL(10,2) NULL`, `status VARCHAR(30) DEFAULT 'draft'`, `visibility VARCHAR(30) DEFAULT 'hidden'`, `meta_title VARCHAR(255)`, `meta_description TEXT`, `created_at`, `updated_at`, `deleted_at`.
- Primary key: `product_id`.
- Foreign keys: `category_id` references `categories(category_id)`.
- Indexes: `idx_products_category`, `idx_products_status`, `idx_products_visibility`, `idx_products_price`.
- Unique constraints: `slug`, `sku`.
- Nullable fields: `category_id`, sale price, descriptions, metadata, `deleted_at`.
- Default values: `status='draft'`, `visibility='hidden'`.
- Relationships: Product has many images, inventory row, cart items, order items, reviews.
- Soft delete: Required.
- Timestamp strategy: Standard timestamps.

#### `product_variants`

- Purpose: Optional future table for size/color/configuration variants.
- Main columns: `variant_id INT AUTO_INCREMENT`, `product_id INT`, `sku VARCHAR(100)`, `name VARCHAR(255)`, `price_delta DECIMAL(10,2) DEFAULT 0.00`, `status VARCHAR(30) DEFAULT 'active'`, `created_at`, `updated_at`, `deleted_at`.
- Primary key: `variant_id`.
- Foreign keys: `product_id` references `products(product_id)` with `ON DELETE CASCADE`.
- Indexes: `idx_variants_product`, `idx_variants_status`.
- Unique constraints: `sku`.
- Nullable fields: `deleted_at`.
- Default values: `price_delta=0.00`, `status='active'`.
- Relationships: Variant belongs to product; inventory can later point to variant.
- Soft delete: Required if implemented.
- Timestamp strategy: Standard timestamps.

#### `product_images`

- Purpose: Product gallery and primary image metadata.
- Main columns: `image_id INT AUTO_INCREMENT`, `product_id INT`, `file_path VARCHAR(1024)`, `url VARCHAR(1024)`, `alt_text VARCHAR(255)`, `position INT DEFAULT 0`, `is_primary BOOLEAN DEFAULT FALSE`, `created_at`, `updated_at`, `deleted_at`.
- Primary key: `image_id`.
- Foreign keys: `product_id` references `products(product_id)` with `ON DELETE CASCADE`.
- Indexes: `idx_product_images_product`, `idx_product_images_position`.
- Unique constraints: At most one primary image per product should be enforced by service logic or DB-specific index strategy.
- Nullable fields: `alt_text`, `deleted_at`.
- Default values: `position=0`, `is_primary=false`.
- Relationships: Image belongs to product.
- Soft delete: Required.
- Timestamp strategy: Standard timestamps.

#### `inventory`

- Purpose: Current stock state.
- Main columns: `inventory_id INT AUTO_INCREMENT`, `product_id INT`, `quantity_on_hand INT DEFAULT 0`, `reserved_quantity INT DEFAULT 0`, `reorder_level INT DEFAULT 0`, `created_at`, `updated_at`, `deleted_at`.
- Primary key: `inventory_id`.
- Foreign keys: `product_id` references `products(product_id)` with `ON DELETE CASCADE`.
- Indexes: `idx_inventory_product`.
- Unique constraints: `product_id`.
- Nullable fields: `deleted_at`.
- Default values: Quantities default to `0`.
- Relationships: One inventory row per product.
- Soft delete: Required if product soft delete requires inventory history.
- Timestamp strategy: Standard timestamps.

#### `stock_movements`

- Purpose: Audit trail for stock changes.
- Main columns: `movement_id INT AUTO_INCREMENT`, `product_id INT`, `change_quantity INT`, `movement_type VARCHAR(30)`, `reference_type VARCHAR(50)`, `reference_id VARCHAR(255)`, `note TEXT`, `created_by VARCHAR(255)`, `created_at`, `deleted_at`.
- Primary key: `movement_id`.
- Foreign keys: `product_id` references `products(product_id)`.
- Indexes: `idx_stock_product`, `idx_stock_reference`, `idx_stock_created_at`.
- Unique constraints: None.
- Nullable fields: Reference fields, note, created_by, `deleted_at`.
- Default values: None.
- Relationships: Product has many stock movement rows.
- Soft delete: Usually not required; if included, never hide from financial audit without permission.
- Timestamp strategy: `created_at`; no update expected.

#### `carts`

- Purpose: Shopping cart header for guest or authenticated user.
- Main columns: `cart_id INT AUTO_INCREMENT`, `user_id VARCHAR(255) NULL`, `guest_token VARCHAR(255) NULL`, `status VARCHAR(30) DEFAULT 'active'`, `expires_at TIMESTAMP NULL`, `created_at`, `updated_at`, `deleted_at`.
- Primary key: `cart_id`.
- Foreign keys: `user_id` references `users(user_id)` with `ON DELETE CASCADE`.
- Indexes: `idx_carts_user`, `idx_carts_guest_token`, `idx_carts_status`.
- Unique constraints: One active cart per user should be enforced by service logic or partial unique index where supported.
- Nullable fields: `user_id`, `guest_token`, `expires_at`, `deleted_at`.
- Default values: `status='active'`.
- Relationships: Cart has many cart items.
- Soft delete: Required.
- Timestamp strategy: Standard timestamps.

#### `cart_items`

- Purpose: Product quantities in cart.
- Main columns: `cart_item_id INT AUTO_INCREMENT`, `cart_id INT`, `product_id INT`, `quantity INT DEFAULT 1`, `unit_price_snapshot DECIMAL(10,2) NULL`, `created_at`, `updated_at`, `deleted_at`.
- Primary key: `cart_item_id`.
- Foreign keys: `cart_id` references `carts(cart_id)` or current `shopping_cart(cart_id)`; `product_id` references `products(product_id)`.
- Indexes: `idx_cart_items_cart`, `idx_cart_items_product`.
- Unique constraints: `cart_id`, `product_id` to prevent duplicates.
- Nullable fields: `unit_price_snapshot`, `deleted_at`.
- Default values: `quantity=1`.
- Relationships: Cart item belongs to cart and product.
- Soft delete: Required.
- Timestamp strategy: Standard timestamps.

#### `orders`

- Purpose: Order header.
- Main columns: `order_id INT AUTO_INCREMENT`, `order_number VARCHAR(50)`, `user_id VARCHAR(255)`, `billing_address_id INT NULL`, `shipping_address_id INT NULL`, `subtotal DECIMAL(10,2)`, `discount_total DECIMAL(10,2) DEFAULT 0.00`, `shipping_total DECIMAL(10,2) DEFAULT 0.00`, `tax_total DECIMAL(10,2) DEFAULT 0.00`, `total_amount DECIMAL(10,2)`, `status VARCHAR(30) DEFAULT 'pending'`, `payment_status VARCHAR(30) DEFAULT 'unpaid'`, `created_at`, `updated_at`, `deleted_at`.
- Primary key: `order_id`.
- Foreign keys: `user_id` references `users`; address IDs reference `addresses`.
- Indexes: `idx_orders_user`, `idx_orders_status`, `idx_orders_payment_status`, `idx_orders_created_at`.
- Unique constraints: `order_number`.
- Nullable fields: Address references if snapshot columns are used instead, `deleted_at`.
- Default values: Status fields and totals.
- Relationships: Order has many order items, one or many payments, zero or many shipments.
- Soft delete: Required only for admin visibility; financial records should never be physically deleted.
- Timestamp strategy: Standard timestamps.

#### `order_items`

- Purpose: Immutable ordered product lines.
- Main columns: `order_item_id INT AUTO_INCREMENT`, `order_id INT`, `product_id INT`, `product_name_snapshot VARCHAR(255)`, `sku_snapshot VARCHAR(100)`, `quantity INT`, `unit_price DECIMAL(10,2)`, `line_total DECIMAL(10,2)`, `created_at`, `updated_at`, `deleted_at`.
- Primary key: `order_item_id`.
- Foreign keys: `order_id` references `orders`; `product_id` references `products`.
- Indexes: `idx_order_items_order`, `idx_order_items_product`.
- Unique constraints: None.
- Nullable fields: `product_id` may be nullable if product is deleted and snapshots are retained; `deleted_at`.
- Default values: None.
- Relationships: Order has many items.
- Soft delete: Avoid deleting order items; if soft delete exists, restrict heavily.
- Timestamp strategy: Standard timestamps.

#### `addresses`

- Purpose: Customer address book and order address source.
- Main columns: `address_id INT AUTO_INCREMENT`, `user_id VARCHAR(255)`, `type VARCHAR(30)`, `title VARCHAR(255)`, `recipient_name VARCHAR(255)`, `phone VARCHAR(30)`, `line1 VARCHAR(255)`, `line2 VARCHAR(255)`, `city VARCHAR(255)`, `state VARCHAR(255)`, `postal_code VARCHAR(30)`, `country VARCHAR(100)`, `is_default BOOLEAN DEFAULT FALSE`, `created_at`, `updated_at`, `deleted_at`.
- Primary key: `address_id`.
- Foreign keys: `user_id` references `users(user_id)`.
- Indexes: `idx_addresses_user`, `idx_addresses_default`.
- Unique constraints: At most one default per user/type should be service-enforced or DB-enforced where practical.
- Nullable fields: `line2`, `state`, `postal_code`, `deleted_at`.
- Default values: `is_default=false`.
- Relationships: User has many addresses; orders reference or snapshot addresses.
- Soft delete: Required.
- Timestamp strategy: Standard timestamps.

#### `payments`

- Purpose: Payment attempts and payment status.
- Main columns: `payment_id INT AUTO_INCREMENT`, `order_id INT`, `provider VARCHAR(50)`, `method VARCHAR(30)`, `amount DECIMAL(10,2)`, `currency VARCHAR(3) DEFAULT 'TRY'`, `status VARCHAR(30) DEFAULT 'pending'`, `transaction_ref VARCHAR(255)`, `provider_payload JSON NULL`, `paid_at TIMESTAMP NULL`, `created_at`, `updated_at`, `deleted_at`.
- Primary key: `payment_id`.
- Foreign keys: `order_id` references `orders(order_id)`.
- Indexes: `idx_payments_order`, `idx_payments_status`, `idx_payments_transaction_ref`.
- Unique constraints: Provider transaction reference should be unique when present.
- Nullable fields: Provider fields before integration, `transaction_ref`, `provider_payload`, `paid_at`, `deleted_at`.
- Default values: `currency='TRY'`, `status='pending'`.
- Relationships: Payment belongs to order.
- Soft delete: Required only as visibility marker; do not physically delete financial records.
- Timestamp strategy: Standard timestamps.

#### `shipments`

- Purpose: Shipment tracking and fulfillment state.
- Main columns: `shipment_id INT AUTO_INCREMENT`, `order_id INT`, `carrier_name VARCHAR(100)`, `tracking_number VARCHAR(150)`, `status VARCHAR(30) DEFAULT 'pending'`, `shipped_at TIMESTAMP NULL`, `delivered_at TIMESTAMP NULL`, `created_at`, `updated_at`, `deleted_at`.
- Primary key: `shipment_id`.
- Foreign keys: `order_id` references `orders(order_id)`.
- Indexes: `idx_shipments_order`, `idx_shipments_status`, `idx_shipments_tracking`.
- Unique constraints: Optional unique `tracking_number` per carrier when present.
- Nullable fields: Carrier, tracking, shipped/delivered timestamps, `deleted_at`.
- Default values: `status='pending'`.
- Relationships: Shipment belongs to order.
- Soft delete: Required for operational corrections.
- Timestamp strategy: Standard timestamps.

#### `password_resets`

- Purpose: Secure password reset token records.
- Main columns: `reset_id INT AUTO_INCREMENT`, `actor_type VARCHAR(20)`, `actor_id VARCHAR(255)`, `email VARCHAR(255)`, `token_hash VARCHAR(255)`, `expires_at TIMESTAMP`, `used_at TIMESTAMP NULL`, `created_at`.
- Primary key: `reset_id`.
- Foreign keys: Optional, because actor can be customer or admin; if separated, use `user_password_resets` and `admin_password_resets`.
- Indexes: `idx_password_resets_email`, `idx_password_resets_actor`, `idx_password_resets_expires`.
- Unique constraints: None, or unique active token hash if desired.
- Nullable fields: `used_at`.
- Default values: None.
- Relationships: References user/admin by actor fields.
- Soft delete: Not required.
- Timestamp strategy: `created_at`, `expires_at`, `used_at`.

#### `activity_logs`

- Purpose: Audit log for security and admin actions.
- Main columns: `log_id INT AUTO_INCREMENT`, `actor_type VARCHAR(30)`, `actor_id VARCHAR(255)`, `action VARCHAR(150)`, `entity_type VARCHAR(100)`, `entity_id VARCHAR(255)`, `ip_address VARCHAR(45)`, `user_agent VARCHAR(512)`, `metadata JSON NULL`, `created_at`.
- Primary key: `log_id`.
- Foreign keys: Optional due to mixed actor/entity types.
- Indexes: `idx_logs_actor`, `idx_logs_entity`, `idx_logs_action`, `idx_logs_created_at`.
- Unique constraints: None.
- Nullable fields: Actor and entity fields may be null for system actions; metadata nullable.
- Default values: None.
- Relationships: Used by all modules.
- Soft delete: Not required; audit logs should be append-only.
- Timestamp strategy: `created_at` only.

#### `settings`

- Purpose: Non-secret global configuration.
- Main columns: `setting_id INT AUTO_INCREMENT`, `key_name VARCHAR(150)`, `value TEXT`, `value_type VARCHAR(30) DEFAULT 'string'`, `is_public BOOLEAN DEFAULT FALSE`, `created_at`, `updated_at`.
- Primary key: `setting_id`.
- Foreign keys: None.
- Indexes: `idx_settings_key`.
- Unique constraints: `key_name`.
- Nullable fields: `value`.
- Default values: `value_type='string'`, `is_public=false`.
- Relationships: Used by configuration/admin modules.
- Soft delete: Not required; use explicit removal with audit log.
- Timestamp strategy: Standard timestamps.

### Database Normalization

- Use normalized tables for identities, products, categories, carts, orders, payments, and shipments.
- Avoid duplicating mutable product data except where snapshots are required for order history.
- Store order item product name, SKU, and price snapshots because products may change after purchase.
- Keep settings limited to non-secret global values.
- Do not store environment secrets in the database.

### Relationship Design

- Users own addresses, carts, orders, and reviews.
- Categories can self-reference through `parent_id`.
- Products belong to categories and have images, inventory, cart items, order items, and reviews.
- Orders belong to users and contain order items.
- Payments and shipments belong to orders.
- Admins belong to roles, and roles have permissions.
- Activity logs reference actors and entities generically for audit coverage.

### Indexing Strategy

- Index foreign keys.
- Index lookup fields such as email, slug, SKU, status, and created date.
- Index list filters used by admin screens, such as order status, payment status, product status, and low stock.
- Add composite indexes for common queries after actual query patterns are known.
- Avoid over-indexing write-heavy tables before measuring.

### Transaction Strategy for Orders

Order creation must use a database transaction:

1. Start transaction.
2. Lock inventory rows for cart products using `SELECT ... FOR UPDATE`.
3. Validate product status, visibility, and available stock.
4. Recalculate item prices, subtotal, discounts, shipping, taxes, and total.
5. Insert order header.
6. Insert order items with immutable snapshots.
7. Insert pending payment row if payment is planned.
8. Insert shipment placeholder if shipping is required.
9. Reduce or reserve stock.
10. Insert stock movement rows.
11. Clear or mark cart converted.
12. Commit transaction.
13. Roll back on any failure.

### Stock Consistency Strategy

- The database is the source of truth for stock.
- Never trust stock quantities sent by the client.
- Use row-level locking during checkout.
- Keep `inventory.quantity_on_hand` and `stock_movements` consistent.
- Record every manual stock adjustment with actor and reason.
- Prevent negative stock unless a documented backorder policy is explicitly added later.

### Migration Strategy

- Use ordered migration files under `database/migrations/`.
- Migrations must be forward-only and idempotent where practical.
- Track executed migrations in a `migrations` table.
- Never edit an already-applied production migration; create a new migration.
- Migration files must include foreign keys, indexes, and defaults.

### Seed Data Strategy

- Seed fixed roles and permissions.
- Seed initial super admin only through a secure local or deployment process.
- Seed sample categories for development.
- Do not seed real customer data or real secrets.
- Development-only sample products may reference `sample-assets/`.

## 8. Authentication and Authorization Plan

### User Types

- Guest user: Can browse active products and categories, use a guest cart, and register/login.
- Registered customer: Can manage own profile, addresses, cart, orders, reviews, and checkout.
- Admin user: Can access admin routes according to role permissions.
- Super admin: Can manage admin users, roles, global settings, and audit visibility.

### Password Rules

- Passwords must never be stored in plain text.
- Use PHP `password_hash()` with `PASSWORD_DEFAULT`.
- Use `password_verify()` for login.
- Enforce minimum password length, preferably 12+ characters for admins and 8+ for customers.
- Never log passwords or password reset tokens.

### Authentication Strategy

- For public/customer REST APIs, use token-based authentication.
- For admin APIs, use a separate admin token guard or secure session guard.
- If using server-rendered admin forms, use secure HTTP-only cookies and CSRF tokens.
- JWT secrets or session secrets must come from environment variables.
- Tokens must include actor ID, actor type, issued time, expiry time, and audience.
- Customer tokens must not authenticate admin routes.
- Admin tokens must not be treated as customer tokens unless a specific impersonation feature is later designed and audited.

### Authorization Strategy

- Use role-based access control for admins.
- V1 roles are fixed; do not build a custom role builder UI.
- Suggested roles:
  - `super_admin`
  - `admin`
  - `product_manager`
  - `order_manager`
  - `support`
  - `finance`
- Use permissions internally for server-side checks.
- Frontend hiding is never enough; every mutation requires server-side authorization.
- Route access, mutation access, and data access must be checked separately.

### Password Reset Flow

1. User or admin submits email.
2. System returns a generic success message whether or not the email exists.
3. If account exists and is active, generate a random token.
4. Store only the token hash.
5. Email the raw token link.
6. Validate token hash, expiry, and unused state.
7. Hash and update the new password.
8. Mark token used.
9. Log the password reset event.

### Login Attempt Protection

- Rate limit login and password reset endpoints.
- Log failed admin login attempts.
- Consider account lockout or cooldown for repeated admin failures.
- Always return generic login failure messages.

### CSRF Protection

- Required for server-rendered forms.
- Not required for pure bearer-token JSON APIs if cookies are not used for auth.
- If cookie auth is used, CSRF is mandatory.

### Secure Cookie Strategy

If sessions are used:

- Use `HttpOnly`.
- Use `Secure` in production.
- Use `SameSite=Lax` or `Strict`.
- Regenerate session ID after login.
- Destroy session on logout.

## 9. Product and Category Management Plan

### Product Required Fields

- Name.
- Slug.
- SKU.
- Original price.
- Category.
- Status.
- Visibility.
- Stock quantity or inventory row.

### Product Optional Fields

- Sale price.
- Short description.
- Full description.
- SEO title.
- SEO description.
- Product images.
- Product attributes.
- Product variants.

### Product Statuses

- `draft`: Not ready for public display.
- `active`: Available for public display if visibility is public.
- `disabled`: Not purchasable.
- `archived`: Removed from active admin workflows but retained historically.

### Product Visibility

- `visible`: Public listing and detail are available.
- `hidden`: Admin-only, not visible publicly.

### Product Validation Rules

- Name is required and must have a reasonable max length.
- Slug is generated from name by default and must be unique.
- SKU is required and must be unique.
- Price must be non-negative.
- Sale price must be null or lower than original price.
- Category must exist and be active unless admin explicitly allows draft category assignment.
- Product cannot be purchasable without sufficient required fields.
- Stock cannot be negative.
- SEO metadata must respect max lengths.

### Slug Generation Rules

- Generate from product/category name.
- Lowercase and URL-safe.
- Convert spaces to hyphens.
- Remove unsafe characters.
- Ensure uniqueness with suffixes such as `-2`, `-3`.
- Do not silently change slug on update if product is already public unless admin confirms.

### Product Image Assignment

- Products may have zero or more images.
- One image can be marked as primary.
- Gallery order uses `position`.
- Missing primary image should produce an admin warning but not break saving.

### Admin Product Operations

- List products with filters for status, category, stock level, price range, search, and sort.
- Create product.
- Edit product.
- Disable or archive product.
- Manage product images.
- Manage stock.
- View product order references where useful.

### Customer-Facing Product Data

Public product responses include only active, visible data:

- ID.
- Name.
- Slug.
- Short description.
- Description.
- Price and sale price.
- Category summary.
- Image URLs and alt text.
- Availability.
- Review summary if implemented.

Public responses must not expose admin notes, deleted records, internal logs, or cost/profit data.

### Category Hierarchy Strategy

- Categories support parent-child nesting.
- Prevent circular hierarchy.
- Use sort order for display ordering.
- Use slugs for URL structure.
- Soft delete categories where historical product relationships matter.
- If a parent category is hidden, children should be hidden from public tree unless explicitly designed otherwise.

### Category URL Strategy

- Public category URLs can use `/category/{slug}` in the future frontend.
- API uses IDs for mutations and may expose slug for reads.
- Slug history/redirection can be added later if SEO requirements grow.

### Category-Product Relationship

- V1 can use one primary category per product.
- Many-to-many product/category assignment may be added later with `product_categories`.
- Product filters should use indexed `category_id` in V1.

## 10. Product Image and Media Handling Plan

### Temporary Development Asset Source

During first development, all sample images and temporary media assets should live under:

```txt
sample-assets/
  products/
  categories/
  banners/
  brands/
  icons/
  placeholders/
```

The `sample-assets/` folder is a development source for placeholder images only. It is not the production upload destination. It can later be replaced by production uploads, persistent storage, object storage, or CDN-backed media.

### Upload Strategy

- Validate file before moving it to storage.
- Store uploads outside executable PHP paths where possible.
- If files must be publicly accessible, serve only static files and block script execution.
- Use randomized file names.
- Preserve original file name only as metadata if needed.
- Store file path, public URL, MIME type, size, and dimensions if a media table is added.

### Storage Structure

Recommended local storage:

```txt
storage/
  uploads/
    products/
      yyyy/
        mm/
    categories/
      yyyy/
        mm/
public/
  uploads -> symlink or controlled public serving path
```

### Allowed File Types

- `jpg`
- `jpeg`
- `png`
- `webp`

SVG should be disabled for product uploads unless sanitized because it can contain scripts.

### File Validation

- Check extension.
- Check MIME type using server-side inspection.
- Check image dimensions.
- Enforce max file size from `UPLOAD_MAX_SIZE_MB`.
- Reject executable files.
- Reject files with double extensions such as `image.php.jpg` if validation detects risk.

### Image Rules

- Product images require associated `product_id`.
- `alt_text` should be editable.
- Exactly one primary image is recommended per product.
- Deleting the primary image should assign another primary image or leave a warning.
- Reordering images must update `position` values atomically.

### Future CDN/Object Storage Strategy

- Add `STORAGE_DRIVER=local|s3`.
- Add object storage variables only when the implementation actually supports them.
- CDN URLs should be generated through a storage service, not hardcoded in product records.
- Keep original files and generated derivatives traceable.

## 11. Cart System Plan

### Cart Types

- Guest cart: Stored by secure session ID or random guest token.
- Logged-in customer cart: Stored in database and linked to `user_id`.

### Cart Operations

- Create or retrieve active cart.
- Add item to cart.
- Update item quantity.
- Remove item from cart.
- Clear cart.
- Read cart summary.
- Validate stock before checkout.
- Merge guest cart into customer cart after login.

### Cart Calculations

- Subtotal equals sum of server-side current item prices multiplied by quantities.
- Tax is optional placeholder in V1.
- Shipping is optional placeholder in V1.
- Total is calculated server-side.
- Client totals are never trusted.

### Cart Validation Rules

- Product must exist.
- Product must be active and visible.
- Quantity must be positive integer.
- Quantity must not exceed stock at checkout.
- Disabled or archived products cannot be ordered.
- Cart item uniqueness should be maintained per product per cart.

### Cart Merge Strategy After Login

1. Identify guest cart from session/guest token.
2. Identify or create customer active cart.
3. For duplicate products, sum quantities up to available stock or return a validation warning.
4. Move guest-only items into customer cart.
5. Mark guest cart merged or deleted.
6. Return the updated customer cart.

### API Endpoint Expectations

- `GET /api/cart`: Read current cart.
- `POST /api/cart/items`: Add item.
- `PUT /api/cart/items/{cart_item_id}`: Update quantity.
- `DELETE /api/cart/items/{cart_item_id}`: Remove item.
- `DELETE /api/cart`: Clear cart.

## 12. Order System Plan

### Order Statuses

- `pending`
- `confirmed`
- `processing`
- `shipped`
- `delivered`
- `cancelled`
- `refunded`

### Payment Statuses

- `unpaid`
- `pending`
- `paid`
- `failed`
- `refunded`

### Order Creation Flow

1. Customer starts checkout from cart.
2. Server loads cart and cart items.
3. Server validates product status, visibility, and stock.
4. Server validates shipping and billing addresses.
5. Server recalculates subtotal, discounts, shipping, tax, and total.
6. Server starts database transaction.
7. Server locks inventory rows.
8. Server creates order.
9. Server creates order items with product snapshots.
10. Server creates payment placeholder if needed.
11. Server creates shipment placeholder if needed.
12. Server reduces stock or reserves stock according to selected strategy.
13. Server records stock movements.
14. Server clears or converts cart.
15. Server commits transaction.
16. Server returns order summary.

### Stock Reduction Flow

- V1 recommended behavior: reduce stock when order is created if payment is offline or placeholder.
- If real online payment is added later, decide whether to reserve stock before payment and reduce after successful payment.
- Failed payment must release reserved stock if reservations are implemented.

### Failure Handling

- Any validation failure returns HTTP 422.
- Insufficient stock returns HTTP 409 or 422 with product-specific error.
- Any transaction failure rolls back all writes.
- Payment provider failures should not leave inconsistent stock/order state.
- Logs must include traceable order context without sensitive payment data.

### Admin Workflow

- List orders with filters for status, payment status, customer, date range, and search.
- View order detail with items, customer, addresses, payment status, shipment status, and activity.
- Update order status using valid transitions.
- Update shipment fields.
- Handle cancellation/refund planning.
- Export filtered orders later if needed.

### Customer Workflow

- View own order history.
- View own order detail.
- See order status, payment status, shipment status, items, totals, and addresses.
- Request cancellation only if a future policy is implemented.

### Email Notification Planning

Email can be added later for:

- Order confirmation.
- Payment success/failure.
- Shipment update.
- Password reset.
- Email verification.

Mail sending should be done through an adapter and should not block transaction commit if avoidable.

## 13. Payment and Shipping Planning

### Payment Planning

V1 does not need to include a real payment gateway unless explicitly requested later. It must still be structured to support future integration.

Required payment design:

- `payments` table stores order payment records.
- Payment amount must match server-calculated order total.
- Payment provider abstraction should expose methods such as `createPayment`, `verifyWebhook`, `refundPayment`, and `getPaymentStatus`.
- Supported future providers may include iyzico, Stripe, PayTR, or PayPal.
- Provider credentials must be environment variables.
- Webhook endpoints must verify signatures.
- Failed payments must update payment and order state safely.
- Refunds must be recorded and audited.
- The system must never store raw credit card data.
- Sensitive payment processing must be handled by certified payment providers.

### Payment Security Rules

- Do not store card number, CVV, magnetic stripe data, or raw payment credentials.
- Do not log payment provider secrets.
- Do not expose payment provider payloads to customers unless sanitized.
- Use HTTPS in production.
- Verify webhook signatures and idempotency keys.

### Shipping Planning

Required shipment statuses:

- `pending`
- `preparing`
- `shipped`
- `in_transit`
- `delivered`
- `returned`

Required shipping fields:

- Shipping address.
- Shipping method.
- Carrier name.
- Tracking number.
- Shipment status.
- Shipped timestamp.
- Delivered timestamp.

Admin shipment operations:

- Set carrier.
- Set tracking number.
- Update shipment status.
- Record shipment activity.

Future carrier integration:

- Provider abstraction for carrier APIs.
- Tracking event import.
- Webhook or scheduled sync where supported.
- Carrier API credentials stored in environment variables.

## 14. Admin Panel Plan

### Admin Panel Approach Options

#### Option A: Simple PHP-Rendered Admin Pages

Benefits:

- Faster to operate during early backend development.
- Easier to use session-based auth and CSRF.
- No separate frontend project required.

Tradeoffs:

- More frontend responsibility inside backend.
- May be less flexible for future SPA/admin frontend.

#### Option B: Admin REST API Consumed by Separate Frontend

Benefits:

- Clean separation between backend and frontend.
- Better for future frontend development.
- Same API can support multiple clients.

Tradeoffs:

- Requires separate UI work.
- Requires more API completeness before admins can operate the store.

### Recommendation

Use API-first architecture. Add minimal PHP-rendered admin pages only if needed for development and internal verification. The admin API should remain the stable contract.

### Admin Pages / Workflows

#### Admin Login

- Purpose: Authenticate staff.
- Required data: Email, password, CSRF token if form-based.
- Main actions: Login, logout, forgot password.
- Validation: Email/password required.
- Security: Rate limiting, generic errors, secure session/token, audit log.
- Access permissions: Guest-only login; authenticated admins redirected to dashboard.
- Error states: Invalid credentials, suspended account, rate limited.
- Empty states: Not applicable.

#### Dashboard Overview

- Purpose: Operational overview.
- Required data: Order counts, revenue summary, low stock, recent products, recent activity.
- Main actions: Navigate to orders, products, stock, customers.
- Validation: Date range filters.
- Security: Admin-only; metric visibility may depend on role.
- Access permissions: Admin dashboard permission.
- Error states: Metrics failed to load.
- Empty states: No orders yet, no low-stock products.

#### Product Management

- Purpose: Manage products.
- Required data: Products, categories, inventory, images.
- Main actions: Create, edit, disable/archive, upload image, update stock.
- Validation: Product rules from product plan.
- Security: Product management permission.
- Access permissions: Product manager/admin.
- Error states: Validation failed, duplicate SKU/slug, upload failed.
- Empty states: No products yet.

#### Category Management

- Purpose: Manage taxonomy.
- Required data: Category tree, product usage count.
- Main actions: Create, edit, reorder, hide/show, disable.
- Validation: Category rules.
- Security: Category management permission.
- Access permissions: Product manager/admin.
- Error states: Circular parent, duplicate slug.
- Empty states: No categories yet.

#### Product Image Management

- Purpose: Manage product media.
- Required data: Product image list, primary image, alt text, positions.
- Main actions: Upload, reorder, set primary, edit alt text, delete/replace.
- Validation: File upload rules.
- Security: Upload permission and file validation.
- Access permissions: Product manager/admin.
- Error states: Invalid type, too large, storage failure.
- Empty states: No images uploaded.

#### Stock Management

- Purpose: Maintain inventory.
- Required data: Products, current stock, reorder level, movement history.
- Main actions: Adjust stock, set reorder level, view movement history.
- Validation: Non-negative stock, required reason.
- Security: Stock mutation permission.
- Access permissions: Product manager/admin.
- Error states: Invalid adjustment, concurrent update conflict.
- Empty states: No inventory records.

#### Order Management

- Purpose: Operate orders.
- Required data: Orders, order items, customer, payment status, shipment status.
- Main actions: Filter/search, view detail, update status, update shipment, initiate refund planning.
- Validation: Valid status transitions.
- Security: Order management permission.
- Access permissions: Order manager/admin.
- Error states: Invalid transition, order not found.
- Empty states: No orders yet.

#### Customer Management

- Purpose: Support customer operations.
- Required data: Customer profile, status, orders, addresses.
- Main actions: Search, view, suspend/reactivate, reset support notes if later added.
- Validation: Valid status transitions.
- Security: Customer data access permission.
- Access permissions: Support/admin.
- Error states: Customer not found, unauthorized.
- Empty states: No customers yet.

#### Basic Settings Management

- Purpose: Manage non-secret global settings.
- Required data: Public settings, operational defaults.
- Main actions: View/update safe settings.
- Validation: Type-specific validation.
- Security: Super admin only for sensitive settings.
- Access permissions: Super admin/admin depending on setting.
- Error states: Invalid setting value.
- Empty states: No custom settings.

#### Activity Log View

- Purpose: Audit admin and security actions.
- Required data: Actor, action, entity, IP, timestamp, metadata.
- Main actions: Filter logs, view detail.
- Validation: Date range filters.
- Security: Audit permission required.
- Access permissions: Super admin/security role.
- Error states: Log load failure.
- Empty states: No activity logs yet.

## 15. API Architecture

### API Response Format

Success:

```json
{
  "success": true,
  "message": "Operation completed successfully.",
  "data": {}
}
```

Error:

```json
{
  "success": false,
  "message": "Validation failed.",
  "errors": {}
}
```

Pagination:

```json
{
  "success": true,
  "message": "Products retrieved successfully.",
  "data": [],
  "meta": {
    "page": 1,
    "per_page": 20,
    "total": 100,
    "total_pages": 5
  }
}
```

### Status Code Rules

- `200 OK`: Successful read/update/delete response.
- `201 Created`: Resource created.
- `204 No Content`: Successful delete where no body is returned.
- `400 Bad Request`: Malformed request.
- `401 Unauthorized`: Missing or invalid authentication.
- `403 Forbidden`: Authenticated but not allowed.
- `404 Not Found`: Resource does not exist or is hidden from actor.
- `409 Conflict`: Duplicate or conflicting state.
- `422 Unprocessable Entity`: Validation errors.
- `429 Too Many Requests`: Rate limit exceeded.
- `500 Internal Server Error`: Unexpected server error.

### Authentication Endpoints

| Method | Path | Purpose | Request Body | Response Body | Auth | Errors |
|---|---|---|---|---|---|---|
| POST | `/api/auth/register` | Register customer | name, email, password | customer summary, token optional | Guest | 422, 409 |
| POST | `/api/auth/login` | Customer login | email, password | token, customer summary | Guest | 401, 429 |
| POST | `/api/auth/logout` | Logout/revoke token | token or none | success | Customer | 401 |
| POST | `/api/auth/forgot-password` | Request reset | email | generic success | Guest | 429 |
| POST | `/api/auth/reset-password` | Reset password | token, password | success | Guest | 422 |
| POST | `/api/admin/auth/login` | Admin login | email, password | admin token/session | Guest | 401, 429 |
| POST | `/api/admin/auth/logout` | Admin logout | none | success | Admin | 401 |

Validation:

- Email format required.
- Password required.
- Strong password required for registration/reset.
- Generic auth errors to avoid enumeration.

### Product Endpoints

| Method | Path | Purpose | Request Body | Response Body | Auth | Errors |
|---|---|---|---|---|---|---|
| GET | `/api/products` | Public product listing | Query filters | Product list | Guest | 400 |
| GET | `/api/products/{product_id}` | Public product detail | None | Product detail | Guest | 404 |
| GET | `/api/admin/products` | Admin product listing | Query filters | Product list | Admin | 401, 403 |
| POST | `/api/admin/products` | Create product | Product payload | Product detail | Admin product permission | 422, 409 |
| GET | `/api/admin/products/{product_id}` | Admin product detail | None | Product detail | Admin product permission | 404 |
| PUT | `/api/admin/products/{product_id}` | Update product | Product payload | Product detail | Admin product permission | 422, 409 |
| DELETE | `/api/admin/products/{product_id}` | Disable/archive product | None or reason | Success | Admin product permission | 404, 409 |

### Category Endpoints

| Method | Path | Purpose | Request Body | Response Body | Auth | Errors |
|---|---|---|---|---|---|---|
| GET | `/api/categories` | Public category tree | Query parent/status | Category list | Guest | 400 |
| GET | `/api/categories/{category_id}` | Public category detail | None | Category detail | Guest | 404 |
| GET | `/api/admin/categories` | Admin category list | Query filters | Category list | Admin | 401, 403 |
| POST | `/api/admin/categories` | Create category | Category payload | Category detail | Admin category permission | 422, 409 |
| PUT | `/api/admin/categories/{category_id}` | Update category | Category payload | Category detail | Admin category permission | 422, 409 |
| DELETE | `/api/admin/categories/{category_id}` | Disable/archive category | None or reason | Success | Admin category permission | 404, 409 |

### Cart Endpoints

| Method | Path | Purpose | Request Body | Response Body | Auth | Errors |
|---|---|---|---|---|---|---|
| GET | `/api/cart` | Read cart | None | Cart summary | Guest/customer | 401 optional |
| POST | `/api/cart/items` | Add item | product_id, quantity | Cart summary | Guest/customer | 422, 409 |
| PUT | `/api/cart/items/{cart_item_id}` | Update quantity | quantity | Cart summary | Guest/customer | 422, 404 |
| DELETE | `/api/cart/items/{cart_item_id}` | Remove item | None | Cart summary | Guest/customer | 404 |
| DELETE | `/api/cart` | Clear cart | None | Success | Guest/customer | 404 |

### Order Endpoints

| Method | Path | Purpose | Request Body | Response Body | Auth | Errors |
|---|---|---|---|---|---|---|
| POST | `/api/orders` | Create order from cart | address/payment/shipping fields | Order summary | Customer | 422, 409 |
| GET | `/api/orders` | Customer order history | Query filters | Order list | Customer | 401 |
| GET | `/api/orders/{order_id}` | Customer order detail | None | Order detail | Customer owner | 404 |
| GET | `/api/admin/orders` | Admin order listing | Query filters | Order list | Admin order permission | 401, 403 |
| GET | `/api/admin/orders/{order_id}` | Admin order detail | None | Order detail | Admin order permission | 404 |
| PUT | `/api/admin/orders/{order_id}/status` | Update order status | status, note | Order detail | Admin order permission | 422, 409 |

### Customer Endpoints

| Method | Path | Purpose | Request Body | Response Body | Auth | Errors |
|---|---|---|---|---|---|---|
| GET | `/api/customer/me` | Current customer profile | None | Customer profile | Customer | 401 |
| PUT | `/api/customer/me` | Update profile | Profile fields | Customer profile | Customer | 422 |
| GET | `/api/customer/addresses` | List addresses | None | Address list | Customer | 401 |
| POST | `/api/customer/addresses` | Create address | Address payload | Address detail | Customer | 422 |
| PUT | `/api/customer/addresses/{address_id}` | Update address | Address payload | Address detail | Owner | 422, 404 |
| DELETE | `/api/customer/addresses/{address_id}` | Delete address | None | Success | Owner | 404 |

### Admin Dashboard Endpoints

| Method | Path | Purpose | Request Body | Response Body | Auth | Errors |
|---|---|---|---|---|---|---|
| GET | `/api/admin/dashboard` | Read dashboard metrics | Query date range | Metrics | Admin dashboard permission | 401, 403 |
| GET | `/api/admin/activity-logs` | Read audit logs | Query filters | Log list | Audit permission | 401, 403 |

## 16. Security Strategy

### Required Security Controls

- Password hashing with PHP `password_hash`.
- Password verification with PHP `password_verify`.
- PDO prepared statements for every SQL query.
- Input validation on all server-side entry points.
- Output escaping in any server-rendered HTML.
- CSRF protection for any cookie-authenticated form.
- XSS protection through escaping and content security policy planning.
- Session security if sessions are used.
- Secure cookie flags in production.
- Role-based authorization.
- File upload validation.
- MIME type checking.
- File extension validation.
- Secure error handling.
- Environment variable protection.
- Rate limiting on sensitive endpoints.
- Login attempt limitation.
- Admin route protection.
- Sensitive data protection.
- HTTPS required in production.
- Security headers on all responses.
- Suspicious action logging.
- Prevention of direct execution of uploaded files.

### Security Headers

Recommended production headers:

- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: DENY` or CSP `frame-ancestors 'none'`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy` with minimal permissions
- `Content-Security-Policy` for server-rendered pages
- `Strict-Transport-Security` when HTTPS is stable

### What Must Never Be Done

- Never store plain text passwords.
- Never concatenate raw SQL queries with user input.
- Never commit real `.env` files.
- Never expose private secrets to frontend JavaScript.
- Never store raw credit card data.
- Never trust client-side validation alone.
- Never allow unrestricted file uploads.
- Never expose stack traces in production.
- Never log passwords, tokens, card data, or provider secrets.
- Never give customer tokens access to admin routes.

## 17. Environment Variable Strategy

The project must include a separate environment configuration document later:

```txt
docs/14-env-configuration-plan.md
```

This document must define every environment variable, `.env.example` structure, security rules, local setup, and Coolify production setup.

### Required `.env.example` Strategy

The implementation phase must create or update `.env.example` with realistic variable names, placeholder values, and comments.

Recommended variables:

```env
# -----------------------------------------------------------------------------
# Application
# -----------------------------------------------------------------------------
APP_NAME="E-Commerce Backend"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8080
APP_TIMEZONE=Europe/Istanbul

# -----------------------------------------------------------------------------
# Database
# -----------------------------------------------------------------------------
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ecommerce_backend
DB_USERNAME=root
DB_PASSWORD=
DB_CHARSET=utf8mb4

# -----------------------------------------------------------------------------
# Security
# -----------------------------------------------------------------------------
APP_KEY=
SESSION_SECRET=
PASSWORD_RESET_SECRET=
JWT_SECRET=
JWT_EXPIRE_TIME=3600
JWT_REFRESH_EXPIRE_TIME=1209600
JWT_ALGORITHM=HS256

# -----------------------------------------------------------------------------
# Admin
# -----------------------------------------------------------------------------
ADMIN_PANEL_URL=/admin
DEFAULT_ADMIN_EMAIL=admin@example.com

# -----------------------------------------------------------------------------
# Mail / Notifications
# -----------------------------------------------------------------------------
MAIL_HOST=
MAIL_PORT=
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=no-reply@example.com
MAIL_FROM_NAME="E-Commerce Backend"

# -----------------------------------------------------------------------------
# File Uploads
# -----------------------------------------------------------------------------
UPLOAD_DISK=local
UPLOAD_MAX_SIZE_MB=5
UPLOAD_ALLOWED_IMAGE_TYPES=jpg,jpeg,png,webp

# -----------------------------------------------------------------------------
# Payment / Future Integration
# -----------------------------------------------------------------------------
PAYMENT_PROVIDER=
PAYMENT_API_KEY=
PAYMENT_SECRET_KEY=
PAYMENT_WEBHOOK_SECRET=

# -----------------------------------------------------------------------------
# Shipping / Future Integration
# -----------------------------------------------------------------------------
SHIPPING_PROVIDER=
SHIPPING_API_KEY=

# -----------------------------------------------------------------------------
# Analytics / Optional
# -----------------------------------------------------------------------------
GOOGLE_ANALYTICS_ID=
META_PIXEL_ID=

# -----------------------------------------------------------------------------
# Production / Deployment
# -----------------------------------------------------------------------------
FORCE_HTTPS=false
TRUSTED_PROXIES=
```

### Environment Rules

- Real production secrets must be entered manually in Coolify or on the production server.
- `.env` must not be committed to Git.
- `.env.example` should be committed.
- Any variable used in code must exist in `.env.example`.
- Any variable added to `.env.example` must be documented in `docs/14-env-configuration-plan.md`.
- Private secrets must never be exposed in frontend JavaScript.
- `APP_DEBUG` must be `false` in production.
- Production JWT/session secrets must be strong random values.
- Database production users must use least-privilege credentials.

## 18. Coolify Deployment Strategy

### Runtime Requirements

- PHP 8.2+ runtime with required extensions:
  - `pdo`
  - `pdo_mysql`
  - `json`
  - `mbstring`
  - `openssl`
  - fileinfo extension for upload validation
- Composer 2.
- Web server such as Nginx or Apache.
- MySQL 8 or MariaDB service.
- Persistent storage for uploaded files.

### Build and Start Command Planning

Possible build command:

```bash
composer install --no-dev --optimize-autoloader
```

Possible migration command:

```bash
php database/migrate.php
```

Possible start options:

- Use Docker image with Nginx/PHP-FPM.
- Use Coolify Nixpacks if configured and verified.
- Use `public/` as the web root.

### Environment Variable Strategy in Coolify

- Set all production variables in Coolify dashboard.
- Do not bake secrets into Docker images.
- Keep `.env.example` committed as documentation only.
- Ensure `APP_ENV=production`.
- Ensure `APP_DEBUG=false`.
- Set correct `APP_URL`.
- Set database variables from Coolify service credentials.

### Domain and SSL Checklist

- Configure production domain in Coolify.
- Point DNS records to the server.
- Enable SSL certificate.
- Verify HTTPS redirect if `FORCE_HTTPS=true`.
- Confirm cookies use secure mode if session auth exists.

### Persistent Storage

Uploaded images must be stored on a persistent volume. Container-local temporary storage is not enough because uploads would be lost on redeploy.

Required persistent paths:

- `storage/uploads`
- `storage/logs` if logs are file-based and need retention
- `storage/cache` only if needed

### Database Migration Strategy

- Run migrations after deployment and before opening traffic.
- Back up database before production migrations.
- Use migration locking or deployment discipline to avoid concurrent migration execution.
- Never run destructive migrations without a rollback/backup plan.

### Database Backup Strategy

- Configure automated MySQL/MariaDB backups in Coolify or server cron.
- Store backups outside the application container.
- Test restore process.
- Retain backups according to business needs.

### Log Handling

- Application logs should go to stdout/stderr or persistent log storage.
- Security and audit events should be queryable through `activity_logs`.
- Production errors should be monitored.
- Logs must not contain secrets.

### Post-Deployment Checklist

- `/health` endpoint returns healthy.
- Database connection works.
- Migrations are current.
- `APP_DEBUG=false`.
- HTTPS works.
- Admin login works.
- Customer auth works.
- Product list works.
- Upload path is writable and persistent.
- Logs are available.
- Backup job exists.

## 19. Coolify Manual Setup Strategy

The project must later include:

```txt
docs/13-coolify-manual-setup.md
```

This file must document all actions that must be done manually inside Coolify and on the server.

### Required Sections for `13-coolify-manual-setup.md`

```md
# Coolify Manual Setup Guide

## 1. Purpose of This Document
## 2. Required Server Information
## 3. Required Domain Information
## 4. Coolify Project Creation
## 5. Git Repository Connection
## 6. PHP Application Configuration
## 7. MySQL / MariaDB Service Setup
## 8. Environment Variables Setup
## 9. Persistent Storage Setup
## 10. Domain and SSL Setup
## 11. Preview / Staging Deployment Setup
## 12. Production Deployment Setup
## 13. Database Migration and Seed Setup
## 14. File Upload and Media Handling
## 15. Mail Service Setup
## 16. Payment Provider Setup for Future Integration
## 17. Backup Requirements
## 18. Log and Error Monitoring
## 19. Post-Deployment Checks
## 20. Common Deployment Problems
## 21. Rollback Plan
## 22. Final Manual Checklist
```

### Manual Setup Rules

The manual guide must explain:

- Which steps are manual.
- Which steps are handled by the codebase.
- Which values must be entered manually in Coolify.
- Which checks must be done after deployment.
- Which tasks must not be hardcoded.
- Which data requires persistent storage.
- Which data requires database backups.

## 20. Markdown Documentation System

The project must be planned and developed through markdown documentation.

Master planning file:

```txt
first-plan.md
```

Progress tracking file:

```txt
report.md
```

Architecture file:

```txt
architecture.md
```

Database design file:

```txt
database.md
```

Documentation directory:

```txt
docs/
```

### Documentation Workflow

1. Create `first-plan.md`.
2. Create `architecture.md`.
3. Create `database.md`.
4. Create `report.md`.
5. Create the remaining required files under `docs/`.
6. Only then begin backend coding or refactoring.
7. Update `report.md` after every meaningful development step.
8. Keep documentation aligned with actual implementation.

## 21. Required Documentation Files

The documentation system must include the following files.

| File | Purpose | Required Sections | Creation Order | Dependencies | Completion Criteria |
|---|---|---|---:|---|---|
| `first-plan.md` | Master implementation plan | Sections 1-30 in this file | 1 | User request | Complete, actionable, English-only plan exists |
| `architecture.md` | Code architecture and organization rules | Structure, routing, controllers, services, repositories, middleware, validation, responses, errors, auth, config, testing | 2 | `first-plan.md` | Developer can implement project structure from it |
| `database.md` | Complete database design | ERD explanation, table schemas, keys, indexes, constraints, transactions, seeds, backups | 3 | `first-plan.md`, `architecture.md` | All tables and relationships are implementation-ready |
| `report.md` | Ongoing development log | Completed, current, pending, decisions, problems, solutions, files, DB/API/security changes, tests, next step | 4 | `first-plan.md` | Updated after each meaningful step |
| `docs/01-project-overview.md` | Product and project overview | Goals, scope, actors, workflows, constraints | 5 | `first-plan.md` | Stakeholder-readable overview exists |
| `docs/02-technical-architecture.md` | Expanded technical design | Runtime, layers, dependencies, request flow | 6 | `architecture.md` | Matches implementation direction |
| `docs/03-database-schema.md` | Schema implementation detail | Tables, columns, constraints, indexes | 7 | `database.md` | Matches migrations |
| `docs/04-authentication-authorization-plan.md` | Auth design | User/admin auth, roles, permissions, reset, sessions/tokens | 8 | `architecture.md`, `database.md` | Auth is implementation-ready |
| `docs/05-api-architecture.md` | API contract | Routes, methods, payloads, responses, errors, auth | 9 | `architecture.md` | API groups are documented |
| `docs/06-admin-panel-plan.md` | Admin operations plan | Pages, data, actions, permissions, states | 10 | `first-plan.md` | Admin workflows are clear |
| `docs/07-product-category-plan.md` | Catalog plan | Products, categories, media, stock, validation | 11 | `database.md` | Catalog is implementation-ready |
| `docs/08-cart-order-payment-plan.md` | Commerce plan | Cart, checkout, orders, payments, shipping | 12 | `database.md` | Order flow and transactions are clear |
| `docs/09-security-plan.md` | Security requirements | Passwords, SQL, CSRF, XSS, uploads, headers, logs | 13 | `architecture.md` | Security checklist is actionable |
| `docs/10-file-upload-media-plan.md` | Upload/media plan | Storage, validation, paths, CDN future, sample assets | 14 | `first-plan.md` | Upload implementation rules are clear |
| `docs/11-testing-quality-checklist.md` | Quality gates | Unit, integration, security, API, upload, transaction tests | 15 | All design docs | Test checklist is complete |
| `docs/12-development-roadmap.md` | Step-by-step implementation | Phases, task order, gates | 16 | `first-plan.md` | Work can proceed in small steps |
| `docs/13-coolify-manual-setup.md` | Manual deployment guide | Required 22 sections from Coolify strategy | 17 | Deployment decisions | Manual Coolify setup is documented |
| `docs/14-env-configuration-plan.md` | Environment variable plan | Variable list, `.env.example`, local/prod, security | 18 | Architecture and deployment plans | Every env variable is documented |
| `docs/15-deployment-plan.md` | Deployment readiness plan | Build, start, migrations, storage, backup, monitoring | 19 | Coolify docs | Deployment is repeatable |
| `docs/16-maintenance-and-future-features.md` | Maintenance and future scope | Maintenance tasks, future integrations, out-of-scope backlog | 20 | All docs | Future work is separated from V1 |

Do not remove these required files from the plan.

## 22. architecture.md Requirements

The `architecture.md` file must be created after `first-plan.md`.

Purpose: Define complete backend architecture and code organization rules.

Required content:

- Application structure.
- Folder structure.
- Routing strategy.
- Controller strategy.
- Model/entity strategy.
- Service layer strategy.
- Repository/database access strategy.
- Middleware strategy.
- Request validation strategy.
- Response format strategy.
- Error handling strategy.
- Authentication flow.
- Authorization flow.
- Configuration loading.
- Environment variable usage.
- Dependency management.
- Reusable helper rules.
- Security boundaries.
- API design rules.
- Admin panel architecture.
- Testing structure.
- Code style rules.

Completion criteria:

- A developer can create or refactor the PHP project structure from `architecture.md`.
- All layers have clear responsibilities.
- The file explicitly forbids raw SQL concatenation with user input.
- The file explains how services and repositories interact.
- The file defines how authentication and authorization are enforced.

## 23. database.md Requirements

The `database.md` file must be created after `architecture.md`.

Purpose: Define complete database design.

Required content:

- Database overview.
- Entity relationship explanation.
- Table list.
- Table-by-table schema.
- Column definitions.
- Data types.
- Primary keys.
- Foreign keys.
- Indexes.
- Unique constraints.
- Nullable fields.
- Default values.
- Relationships.
- Soft delete rules.
- Timestamp strategy.
- Order transaction strategy.
- Stock consistency strategy.
- Migration plan.
- Seed data plan.
- Backup strategy.
- Data integrity checklist.

Completion criteria:

- All V1 tables are defined.
- Required constraints and indexes are documented.
- Order and stock transaction behavior is clear.
- Migration and seed plan is implementation-ready.

## 24. report.md Usage Rules

The `report.md` file must be updated after every meaningful development step and before moving to the next major task.

Required sections:

- Completed tasks.
- Current tasks.
- Pending tasks.
- Technical decisions.
- Problems found.
- Solutions applied.
- Assumptions made.
- Files created or modified.
- Database changes.
- API changes.
- Security changes.
- Tests performed.
- Next recommended step.

Rules:

- Every coding task must update `report.md`.
- Every migration must be recorded.
- Every API contract change must be recorded.
- Every security-relevant change must be recorded.
- Failed tests and unresolved issues must be recorded.
- Do not use `report.md` as marketing text; it is an operational log.

## 25. Development Roadmap

### Phase 1: Planning and Documentation

- Create `first-plan.md`.
- Create `architecture.md`.
- Create `database.md`.
- Create `report.md`.
- Create all required documentation files.
- Define technical decisions before coding.
- Reconcile existing prototype code with the V1 scope.

### Phase 2: Project Foundation

- Initialize or verify PHP project structure.
- Set up Composer dependencies.
- Set up PSR-4 autoloading.
- Set up environment loading.
- Set up typed configuration.
- Set up PDO database connection.
- Set up routing.
- Set up middleware pipeline.
- Set up error handling.
- Set up reusable response helpers.
- Set up basic security configuration.

### Phase 3: Database Setup

- Create database schema.
- Create migrations or SQL setup files.
- Create migration tracking.
- Create seed data.
- Add initial fixed role and permission seeds.
- Add initial super admin seed plan.
- Validate relationships and indexes.

### Phase 4: Authentication and Authorization

- Implement customer registration.
- Implement customer login.
- Implement admin login.
- Implement logout/revocation behavior.
- Implement password hashing.
- Implement session or token authentication.
- Implement email verification planning or feature.
- Implement password reset flow.
- Implement role-based access protection.
- Add auth tests.

### Phase 5: Product and Category Management

- Implement category CRUD.
- Implement product CRUD.
- Implement slug generation.
- Implement product image handling.
- Implement stock handling.
- Implement product listing and filtering.
- Add product/category tests.

### Phase 6: Cart and Order System

- Implement cart logic.
- Implement guest cart strategy.
- Implement logged-in customer cart.
- Implement cart merge after login.
- Implement order creation.
- Implement order item storage.
- Implement stock validation.
- Implement transaction handling.
- Implement order status management.
- Add cart/order transaction tests.

### Phase 7: Admin Panel / Admin API

- Implement admin dashboard.
- Implement product management interface or endpoints.
- Implement category management interface or endpoints.
- Implement order management interface or endpoints.
- Implement customer management interface or endpoints.
- Implement activity log view.
- Add admin authorization tests.

### Phase 8: Security, Testing, and Quality

- Validate all inputs.
- Test authentication.
- Test authorization.
- Test file uploads.
- Test order transaction behavior.
- Test SQL injection protection.
- Test XSS protection.
- Test CSRF behavior if forms are used.
- Test error handling.
- Review environment variable security.
- Run code style checks.
- Run static analysis.

### Phase 9: Deployment Preparation

- Prepare `.env.example`.
- Prepare `docs/13-coolify-manual-setup.md`.
- Prepare `docs/14-env-configuration-plan.md`.
- Prepare production checklist.
- Prepare database backup strategy.
- Prepare persistent upload storage strategy.
- Verify Coolify build/start process.

### Phase 10: Final Review

- Review documentation.
- Review code quality.
- Review security.
- Review database consistency.
- Review deployment readiness.
- Run all tests.
- Update `report.md`.
- Confirm the project is ready for the next implementation cycle.

## 26. Agent Working Rules

1. Do not start coding the whole project immediately.
2. First create the markdown planning files.
3. Create `first-plan.md` first.
4. Create `architecture.md` after `first-plan.md`.
5. Create `database.md` after `architecture.md`.
6. Create `report.md` and keep it updated.
7. Create the remaining documentation files in the correct order.
8. Break all tasks into small, testable steps.
9. Update `report.md` after every meaningful step.
10. Document all technical decisions.
11. Document all assumptions.
12. Use secure password hashing.
13. Use PDO prepared statements for database queries.
14. Never write raw SQL with directly concatenated user input.
15. Never store plain text passwords.
16. Never store raw credit card data.
17. Never commit real `.env` files or real secrets.
18. Create and maintain a realistic `.env.example` file.
19. Document every required environment variable before using it in code.
20. Any variable used in code must exist in `.env.example`.
21. Any variable added to `.env.example` must be documented in `docs/14-env-configuration-plan.md`.
22. Production values must be entered manually in Coolify, not hardcoded.
23. Use `sample-assets/` for temporary images and media.
24. Keep the backend modular, clean, secure, and maintainable.
25. Do not add unnecessary features.
26. Do not build a marketplace system.
27. Do not build a mobile app.
28. Do not build an advanced CRM or ERP system.
29. Do not build a custom payment gateway.
30. If payment integration is planned, use a provider abstraction.
31. Keep frontend/admin UI minimal unless explicitly required.
32. Prioritize backend correctness, security, and database consistency.
33. Before coding, make sure all required documentation files are planned.
34. Use transactions for order creation and stock updates.
35. Validate all user input on the server.
36. Do not trust client-side validation alone.
37. Protect all admin routes.
38. Protect uploaded files from executable access.
39. Use clear API response formats.
40. Keep errors safe and do not expose sensitive internal details in production.
41. Preserve useful existing code only if it fits the documented V1 scope.
42. Remove or refactor prototype concepts that conflict with the V1 scope during later implementation phases.

## 27. Testing and Quality Checklist

### Required Test Coverage

- Database connection.
- Environment loading.
- Missing required environment variable behavior.
- User registration.
- User login.
- Admin login.
- Logout/revocation behavior.
- Password hashing and verification.
- Password reset token creation and use.
- Authorization rules.
- Admin-only access.
- Product CRUD.
- Category CRUD.
- Product image upload.
- Invalid file upload rejection.
- Cart operations.
- Guest cart behavior.
- Cart merge after login.
- Order creation.
- Stock reduction.
- Invalid stock scenarios.
- Order status updates.
- Payment placeholder creation.
- Shipment status updates.
- SQL injection attempts.
- XSS attempts.
- CSRF behavior if forms are used.
- Error handling.
- Rate limiting.
- Production debug mode disabled.
- `.env.example` completeness.

### Quality Gates

The project must pass:

- `composer install`
- PHPUnit test suite.
- PHPStan static analysis.
- PHP-CS-Fixer dry run.
- Application boot check.
- Database migration check.
- Health endpoint check.

### Code Quality Goals

- Clean folder structure.
- Readable PHP code.
- Small controllers.
- Business logic in services.
- Reusable database layer.
- Consistent validation.
- Consistent error responses.
- Secure defaults.
- Clear documentation.
- Maintainable architecture.

### Security Test Checklist

- Passwords are hashed.
- SQL injection attempts fail safely.
- Unauthorized customer cannot access another customer's data.
- Customer token cannot access admin route.
- Admin without permission cannot mutate restricted resource.
- Upload rejects executable and invalid files.
- Production error responses hide internals.
- `.env` is ignored by Git.
- Secrets are not printed in logs or responses.

## 28. Risks and Important Notes

### Existing Prototype Drift

The current repository may already contain implementation decisions, routes, or tables from an earlier prototype. Later implementation work must compare existing code against this plan and decide what to keep, refactor, or remove. Existing seller or marketplace-oriented code should not expand V1 scope unless explicitly approved.

### Scope Creep

The largest risk is turning the project into a marketplace, ERP, CRM, or full frontend platform. Keep V1 focused on backend correctness, security, and operational e-commerce basics.

### Payment Risk

Payment processing is high-risk. V1 must not store raw card data or implement a custom gateway. Use certified providers for sensitive payment processing.

### Stock Consistency Risk

Order creation and stock reduction must be transactional. Race conditions can oversell inventory if stock rows are not locked during checkout.

### Upload Security Risk

Uploads can become a security vulnerability if executable files are accepted or served incorrectly. Validate file type, MIME type, size, and storage path.

### Deployment Risk

Production failures often come from missing environment variables, non-persistent upload storage, or failed migrations. Coolify setup documentation must be explicit and tested.

### Documentation Drift

Documentation must be updated as implementation changes. `report.md` is required to prevent invisible drift between plan and code.

## 29. Completion Criteria

This planning stage is complete when:

- `first-plan.md` exists and is written fully in English.
- The file defines project vision, scope, architecture, modules, database, auth, product/category, media, cart, order, payment, shipping, admin, API, security, environment, Coolify, documentation, roadmap, agent rules, testing, risks, completion criteria, and next step.
- No PHP backend files are created as part of this planning-only task.
- No controllers, migrations, endpoints, or final application features are added during this task.
- Later required documentation files are clearly planned.
- `sample-assets/` is defined as the temporary asset source.
- `.env.example` strategy is documented.
- Coolify manual setup documentation is required.
- The plan is actionable for a professional PHP developer or AI coding agent.

The full project is complete only when:

- All required documentation exists.
- Backend implementation is functional end to end.
- Database schema is migrated.
- Auth and authorization are secure.
- Product, category, media, cart, order, payment placeholder, shipping placeholder, and admin workflows work.
- Quality gates pass.
- Security checklist passes.
- Coolify deployment is documented and verified.

## 30. Next Step

The next step is to create:

```txt
architecture.md
```

Do not begin backend coding before `architecture.md`, `database.md`, `report.md`, and the required documentation plan are created or explicitly reprioritized by the project owner.
