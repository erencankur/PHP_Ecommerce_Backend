<?php
global $mysqli;
$mysqli->query("CREATE TABLE SELLER_FINANCIAL_SUMMARY (
    summary_id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT,
    total_sales DECIMAL(10,2),
    total_commission DECIMAL(10,2),
    total_payments DECIMAL(10,2),
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (seller_id) REFERENCES SELLERS(seller_id) ON DELETE CASCADE
);");
?>