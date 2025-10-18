<?php
global $mysqli;
$mysqli->query("CREATE TABLE ADDRESSES (
    address_id INT AUTO_INCREMENT PRIMARY KEY,
    owner_type ENUM('USER', 'SELLER'),
    owner_id INT,
    province VARCHAR(255),
    district VARCHAR(255),
    street VARCHAR(255),
    neighborhood VARCHAR(255),
    building_number VARCHAR(50),
    full_address VARCHAR(255) GENERATED ALWAYS AS (CONCAT(street, ', ', neighborhood, ', ', district, ', ', province)) STORED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);");
?>