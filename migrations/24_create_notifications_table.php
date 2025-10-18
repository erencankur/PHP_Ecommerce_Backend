<?php
global $mysqli;
$mysqli->query("CREATE TABLE NOTIFICATIONS (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    recipient_type VARCHAR(255) CHECK (recipient_type IN ('USER', 'SELLER')),
    recipient_id INT,
    notification_text TEXT,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (recipient_id) REFERENCES USERS(user_id) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES SELLERS(seller_id) ON DELETE CASCADE
);");
?>