<?php
global $mysqli;
$mysqli->query("CREATE TABLE ORDER_STATISTICS (
    stat_id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT,
    total_orders INT DEFAULT 0,
    pending_delivery INT DEFAULT 0,
    delivered_orders INT DEFAULT 0,
    cancelled_orders INT DEFAULT 0,
    returned_orders INT DEFAULT 0,
    complaint_count INT DEFAULT 0,
    computed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (seller_id) REFERENCES SELLERS(seller_id) ON DELETE CASCADE
);");
?>