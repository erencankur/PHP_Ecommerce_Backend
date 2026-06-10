-- ─────────────────────────────────────────────────────────────
-- 001 — Identities: sellers & users
-- ─────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS sellers (
    seller_id           VARCHAR(255) PRIMARY KEY,
    store_name          VARCHAR(255) NOT NULL,
    email               VARCHAR(255) NOT NULL UNIQUE,
    password            VARCHAR(255) NOT NULL,
    description         TEXT NULL,
    rating              DECIMAL(3,2) NOT NULL DEFAULT 0.00,
    tax_number          VARCHAR(50) NULL,
    official_name       VARCHAR(255) NULL,
    support_line        VARCHAR(255) NULL,
    email_verified      BOOLEAN NOT NULL DEFAULT FALSE,
    verification_code   VARCHAR(255) NULL,
    password_reset_token VARCHAR(255) NULL,
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at          TIMESTAMP NULL,
    INDEX idx_sellers_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    user_id             VARCHAR(255) PRIMARY KEY,
    first_name          VARCHAR(255) NOT NULL,
    last_name           VARCHAR(255) NOT NULL,
    email               VARCHAR(255) NOT NULL UNIQUE,
    password            VARCHAR(255) NOT NULL,
    phone               VARCHAR(15) NULL,
    gender              VARCHAR(10) NULL,
    role                VARCHAR(50) NOT NULL DEFAULT 'customer',
    email_verified      BOOLEAN NOT NULL DEFAULT FALSE,
    verification_code   VARCHAR(255) NULL,
    password_reset_token VARCHAR(255) NULL,
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at          TIMESTAMP NULL,
    INDEX idx_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
