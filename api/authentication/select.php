<?php
include('../config.php');
session_start();

if (isset($_SESSION['user_id']) || isset($_SESSION['seller_id'])) {
    session_unset();
    session_destroy();
    session_start();
}

$response = [
    "success" => true,
    "message" => "Giriş seçeneklerinizi seçin.",
    "login_options" => [
        "user_login" => "./user_auth/check_user.php",
        "seller_login" => "./seller_auth/check_seller.php"
    ]
];

header('Content-Type: application/json');
echo json_encode($response);
?>