<?php
global $mysqli;
$mysqli->query("CREATE TABLE STOCK_MOVEMENTS (
    movement_id INT AUTO_INCREMENT PRIMARY KEY,
    inventory_id INT,
    movement_type VARCHAR(255) CHECK (movement_type IN ('IN', 'OUT', 'RESERVE', 'RELEASE')),
    quantity INT,
    note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (inventory_id) REFERENCES INVENTORY(inventory_id) ON DELETE CASCADE
);");
?>