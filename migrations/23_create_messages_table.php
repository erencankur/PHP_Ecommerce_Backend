<?php
global $mysqli;
$mysqli->query("CREATE TABLE MESSAGES (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    sender_type VARCHAR(255) CHECK (sender_type IN ('USER', 'SELLER')),
    sender_id INT,
    receiver_type VARCHAR(255) CHECK (receiver_type IN ('USER', 'SELLER')),
    receiver_id INT,
    message_content TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (sender_id) REFERENCES USERS(user_id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES SELLERS(seller_id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES USERS(user_id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES SELLERS(seller_id) ON DELETE CASCADE
);");
?>