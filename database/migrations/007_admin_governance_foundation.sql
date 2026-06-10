-- ─────────────────────────────────────────────────────────────
-- 007 — V1 admin governance, audit, password reset, settings, shipments
-- ─────────────────────────────────────────────────────────────

ALTER TABLE users
    ADD COLUMN status VARCHAR(30) NOT NULL DEFAULT 'active' AFTER role,
    ADD INDEX idx_users_status (status);

ALTER TABLE sellers
    ADD COLUMN status VARCHAR(30) NOT NULL DEFAULT 'active' AFTER support_line,
    ADD INDEX idx_sellers_status (status);

CREATE TABLE IF NOT EXISTS roles (
    role_id         INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    slug            VARCHAR(100) NOT NULL,
    description     TEXT NULL,
    is_system       BOOLEAN NOT NULL DEFAULT TRUE,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_roles_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
    permission_id   INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(150) NOT NULL,
    slug            VARCHAR(150) NOT NULL,
    description     TEXT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_permissions_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
    role_id         INT NOT NULL,
    permission_id   INT NOT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES roles(role_id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(permission_id) ON DELETE CASCADE,
    INDEX idx_role_permissions_permission (permission_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admins (
    admin_id        VARCHAR(255) PRIMARY KEY,
    role_id         INT NOT NULL,
    name            VARCHAR(255) NOT NULL,
    email           VARCHAR(255) NOT NULL,
    password        VARCHAR(255) NOT NULL,
    status          VARCHAR(30) NOT NULL DEFAULT 'active',
    last_login_at   TIMESTAMP NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      TIMESTAMP NULL,
    UNIQUE KEY uq_admins_email (email),
    FOREIGN KEY (role_id) REFERENCES roles(role_id) ON DELETE RESTRICT,
    INDEX idx_admins_role (role_id),
    INDEX idx_admins_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
    reset_id        INT AUTO_INCREMENT PRIMARY KEY,
    actor_type      VARCHAR(20) NOT NULL,
    actor_id        VARCHAR(255) NOT NULL,
    email           VARCHAR(255) NOT NULL,
    token_hash      VARCHAR(255) NOT NULL,
    expires_at      TIMESTAMP NOT NULL,
    used_at         TIMESTAMP NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_password_resets_email (email),
    INDEX idx_password_resets_actor (actor_type, actor_id),
    INDEX idx_password_resets_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
    log_id          INT AUTO_INCREMENT PRIMARY KEY,
    actor_type      VARCHAR(30) NULL,
    actor_id        VARCHAR(255) NULL,
    action          VARCHAR(150) NOT NULL,
    entity_type     VARCHAR(100) NULL,
    entity_id       VARCHAR(255) NULL,
    ip_address      VARCHAR(45) NULL,
    user_agent      VARCHAR(512) NULL,
    metadata        JSON NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_activity_logs_actor (actor_type, actor_id),
    INDEX idx_activity_logs_entity (entity_type, entity_id),
    INDEX idx_activity_logs_action (action),
    INDEX idx_activity_logs_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
    setting_id      INT AUTO_INCREMENT PRIMARY KEY,
    key_name        VARCHAR(150) NOT NULL,
    value           TEXT NULL,
    value_type      VARCHAR(30) NOT NULL DEFAULT 'string',
    is_public       BOOLEAN NOT NULL DEFAULT FALSE,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_settings_key_name (key_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shipments (
    shipment_id     INT AUTO_INCREMENT PRIMARY KEY,
    order_id        INT NOT NULL,
    shipping_method VARCHAR(100) NULL,
    carrier_name    VARCHAR(100) NULL,
    tracking_number VARCHAR(150) NULL,
    status          VARCHAR(30) NOT NULL DEFAULT 'pending',
    shipped_at      TIMESTAMP NULL,
    delivered_at    TIMESTAMP NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      TIMESTAMP NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    INDEX idx_shipments_order (order_id),
    INDEX idx_shipments_status (status),
    INDEX idx_shipments_tracking (tracking_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO roles (name, slug, description) VALUES
    ('Super Admin', 'super_admin', 'Full administrative access, including users, roles, settings, and audit history.'),
    ('Admin', 'admin', 'General store administration access.'),
    ('Product Manager', 'product_manager', 'Product, category, media, and stock management access.'),
    ('Order Manager', 'order_manager', 'Order, shipment, and issue management access.'),
    ('Support', 'support', 'Customer support and limited order visibility access.'),
    ('Finance', 'finance', 'Payment, revenue, and reporting visibility access.');

INSERT IGNORE INTO permissions (name, slug, description) VALUES
    ('View Admin Dashboard', 'admin.dashboard.view', 'View admin dashboard metrics.'),
    ('Manage Products', 'products.manage', 'Create, update, disable, and archive products.'),
    ('Manage Categories', 'categories.manage', 'Create, update, hide, show, and order categories.'),
    ('Manage Media', 'media.manage', 'Upload, replace, and maintain product/category media.'),
    ('Manage Inventory', 'inventory.manage', 'Adjust stock and review stock movements.'),
    ('Manage Orders', 'orders.manage', 'View orders and update order statuses.'),
    ('Manage Shipments', 'shipments.manage', 'Update shipment carrier, tracking, and status.'),
    ('View Customers', 'customers.view', 'View customer profiles for support and operations.'),
    ('Manage Customers', 'customers.manage', 'Suspend or reactivate customer accounts.'),
    ('View Finance', 'finance.view', 'View payment, revenue, and reporting data.'),
    ('Manage Admin Users', 'admins.manage', 'Invite, create, suspend, reactivate, and assign admin roles.'),
    ('View Audit Logs', 'audit_logs.view', 'View administrative and security audit history.'),
    ('Manage Settings', 'settings.manage', 'Manage non-secret global system settings.');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p
WHERE r.slug = 'super_admin';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p ON p.slug IN (
    'admin.dashboard.view',
    'products.manage',
    'categories.manage',
    'media.manage',
    'inventory.manage',
    'orders.manage',
    'shipments.manage',
    'customers.view',
    'finance.view'
)
WHERE r.slug = 'admin';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p ON p.slug IN (
    'admin.dashboard.view',
    'products.manage',
    'categories.manage',
    'media.manage',
    'inventory.manage'
)
WHERE r.slug = 'product_manager';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p ON p.slug IN (
    'admin.dashboard.view',
    'orders.manage',
    'shipments.manage',
    'customers.view'
)
WHERE r.slug = 'order_manager';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p ON p.slug IN (
    'admin.dashboard.view',
    'customers.view',
    'orders.manage'
)
WHERE r.slug = 'support';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p ON p.slug IN (
    'admin.dashboard.view',
    'finance.view'
)
WHERE r.slug = 'finance';
