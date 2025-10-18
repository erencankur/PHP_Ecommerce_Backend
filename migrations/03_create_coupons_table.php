<?php
global $mysqli;
$mysqli->query("CREATE TABLE COUPONS (
    coupon_id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50),
    discount_type ENUM('fixed', 'percentage'),
    discount_value DECIMAL(10,2),
    seller_id INT,
    expiration_date TIMESTAMP,
    usage_limit INT,
    used_count INT DEFAULT 0,
    active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (seller_id) REFERENCES SELLERS(seller_id) ON DELETE SET NULL
);");
?>