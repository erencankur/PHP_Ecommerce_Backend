<?php
global $mysqli;
$mysqli->query("CREATE TABLE SUPPORT_QUESTIONS (
    support_question_id INT AUTO_INCREMENT PRIMARY KEY,
    asker_type VARCHAR(255) CHECK (asker_type IN ('USER', 'SELLER')),
    asker_id INT,
    question_content TEXT,
    answer_content TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    answered_at TIMESTAMP NULL,
    status VARCHAR(255) CHECK (status IN ('open', 'closed')),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (asker_id) REFERENCES USERS(user_id) ON DELETE CASCADE,
    FOREIGN KEY (asker_id) REFERENCES SELLERS(seller_id) ON DELETE CASCADE
);");
?>