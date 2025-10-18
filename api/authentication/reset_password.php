<?php
include('../config.php');
session_start();

$response = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $email = $_POST['email'];
    $new_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
    $token = $_POST['token'];

    if ($_SESSION['role'] == 'user') {
        $stmt = $mysqli->prepare("SELECT * FROM USERS WHERE email = ? AND password_reset_token = ?");
        $stmt->bind_param("ss", $email, $token);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $user_id = $user['user_id'];

            $stmt = $mysqli->prepare("UPDATE USERS SET password = ?, password_reset_token = NULL WHERE email = ?");
            $stmt->bind_param("ss", $new_password, $email);
            $stmt->execute();

            $_SESSION['user_email'] = $email;
            $_SESSION['user_id'] = $user_id;
            $response = ["status" => "success", "message" => "Şifreniz başarıyla yenilendi."];
        } else {
            $response = ["status" => "error", "message" => "Geçersiz token."];
        }
    } elseif ($_SESSION['role'] == 'seller') {
        $stmt = $mysqli->prepare("SELECT * FROM SELLERS WHERE email = ? AND password_reset_token = ?");
        $stmt->bind_param("ss", $email, $token);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $seller = $result->fetch_assoc();
            $seller_id = $seller['seller_id'];

            $stmt = $mysqli->prepare("UPDATE SELLERS SET password = ?, password_reset_token = NULL WHERE email = ?");
            $stmt->bind_param("ss", $new_password, $email);
            $stmt->execute();

            $_SESSION['seller_email'] = $email;
            $_SESSION['seller_id'] = $seller_id;
            $response = ["status" => "success", "message" => "Şifreniz başarıyla yenilendi."];
        } else {
            $response = ["status" => "error", "message" => "Geçersiz token."];
        }
    }
}

echo json_encode($response);
?>