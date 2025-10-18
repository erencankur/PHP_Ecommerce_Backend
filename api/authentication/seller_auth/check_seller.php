<?php
include('../../config.php');
session_start();

// JSON formatında yanıt döndürme
header('Content-Type: application/json');

// Eğer oturum açıksa, yönlendirme yapılır
if (isset($_SESSION['seller_id'])) {
    $response = [
        "status" => "success",
        "message" => "Oturum açık. Satıcı yönlendiriliyor.",
        "redirect" => "dashboard_seller.php"
    ];
} else {
    // Oturum açık değilse, satıcı giriş seçenekleri döndürülür
    $response = [
        "status" => "success",
        "message" => "Satıcı giriş seçenekleri veriliyor.",
        "data" => [
            "register_link" => "register_seller.php",
            "login_link" => "login_seller.php"
        ]
    ];
}

echo json_encode($response);
?>