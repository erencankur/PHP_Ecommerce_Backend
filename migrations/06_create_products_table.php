<?php
global $mysqli;
$mysqli->query("CREATE TABLE PRODUCTS (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255),
    description TEXT,
    original_price DECIMAL(10,2),
    discount_price DECIMAL(10,2) NULL,
    stock_quantity INT,
    category_id INT,
    seller_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (category_id) REFERENCES CATEGORIES(category_id) ON DELETE CASCADE,
    FOREIGN KEY (seller_id) REFERENCES SELLERS(seller_id) ON DELETE CASCADE
);");
?>