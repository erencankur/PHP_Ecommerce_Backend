<?php
global $mysqli;
$mysqli->query("CREATE TABLE COMPLAINTS (
    complaint_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    user_id INT,
    complaint_text TEXT,
    status VARCHAR(255) CHECK (status IN ('open', 'in_review', 'resolved', 'rejected')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (order_id) REFERENCES ORDERS(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES PRODUCTS(product_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES USERS(user_id) ON DELETE CASCADE
);");
?>