<?php
global $mysqli;
$mysqli->query("CREATE TABLE CATEGORIES (
    category_id INT PRIMARY KEY,
    name VARCHAR(255),
    parent_category_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (parent_category_id) REFERENCES CATEGORIES(category_id) ON DELETE SET NULL
);");
?>