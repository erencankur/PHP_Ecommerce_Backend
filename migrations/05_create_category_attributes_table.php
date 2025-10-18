<?php
global $mysqli;
$mysqli->query("CREATE TABLE CATEGORY_ATTRIBUTES (
    attribute_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    attribute_name VARCHAR(255),
    attribute_description TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (category_id) REFERENCES CATEGORIES(category_id) ON DELETE CASCADE
);");
?>