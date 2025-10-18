<?php
include('../../config.php');
session_start();

// JSON yanıtı döndürme
header('Content-Type: application/json');

// Giriş işlemi
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $result = $mysqli->query("SELECT * FROM SELLERS WHERE email = '$email' AND deleted_at IS NULL AND email_verified IS TRUE");

    if ($result->num_rows > 0) {
        $seller = $result->fetch_assoc();

        if (password_verify($password, $seller['password'])) {
            $_SESSION['seller_id'] = $seller['seller_id'];
            $_SESSION['store_name'] = $seller['store_name'];
            $_SESSION['seller_email'] = $seller['email'];

            $response = [
                "status" => "success",
                "message" => "Giriş başarılı. Yönlendiriliyorsunuz.",
                "redirect" => "dashboard_seller.php"
            ];
        } else {
            $response = [
                "status" => "error",
                "message" => "Yanlış şifre."
            ];
        }
    } else {
        $response = [
            "status" => "error",
            "message" => "Satıcı bulunamadı."
        ];
    }

    echo json_encode($response);
}
?>