<?php
global $mysqli;
$mysqli->query("CREATE TABLE SELLERS (
    seller_id VARCHAR(255) PRIMARY KEY
    store_name VARCHAR(255),
    email VARCHAR(255) UNIQUE,
    password VARCHAR(255),
    description TEXT,
    rating DECIMAL(3,2),
    tax_number VARCHAR(50),
    official_name VARCHAR(255),
    support_line VARCHAR(255),
    email_verified BOOLEAN DEFAULT FALSE,
    verification_code VARCHAR(255) NULL,
    password_reset_token VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);");
?>