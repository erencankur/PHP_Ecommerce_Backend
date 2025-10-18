<?php
include('../../config.php');
session_start();

// Çıkış işlemi
session_destroy();

// JSON yanıtı döndürme
$response = [
    "status" => "success",
    "message" => "Çıkış yapıldı. Yönlendiriliyorsunuz.",
    "redirect" => "../select.php"
];

echo json_encode($response);
?>