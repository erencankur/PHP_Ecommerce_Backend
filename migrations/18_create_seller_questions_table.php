<?php
global $mysqli;
$mysqli->query("CREATE TABLE SELLER_QUESTIONS (
    question_id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT,
    asker_id INT,
    content TEXT,
    answer TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    answer_date TIMESTAMP NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (seller_id) REFERENCES SELLERS(seller_id) ON DELETE CASCADE,
    FOREIGN KEY (asker_id) REFERENCES USERS(user_id) ON DELETE CASCADE
);");
?>