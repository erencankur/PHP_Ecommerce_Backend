<?php
include('../config.php');
session_start();

$response = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $email = $_POST['email'];

    $stmt_user = $mysqli->prepare("SELECT * FROM USERS WHERE email = ?");
    $stmt_user->bind_param("s", $email);
    $stmt_user->execute();
    $result_user = $stmt_user->get_result();

    $stmt_seller = $mysqli->prepare("SELECT * FROM SELLERS WHERE email = ?");
    $stmt_seller->bind_param("s", $email);
    $stmt_seller->execute();
    $result_seller = $stmt_seller->get_result();

    if ($result_user->num_rows > 0) {
        $user = $result_user->fetch_assoc();
        $_SESSION['email'] = $email;
        $_SESSION['role'] = 'user';
        include('send_password_reset_email.php');
        $response = ["status" => "success", "message" => "Şifre sıfırlama bağlantısı gönderildi. Lütfen gelen kutunuzu kontrol edin."];
    } elseif ($result_seller->num_rows > 0) {
        $seller = $result_seller->fetch_assoc();
        $_SESSION['email'] = $email;
        $_SESSION['role'] = 'seller';
        include('send_password_reset_email.php');
        $response = ["status" => "success", "message" => "Şifre sıfırlama bağlantısı gönderildi. Lütfen gelen kutunuzu kontrol edin."];
    } else {
        $response = ["status" => "error", "message" => "Bu e-posta adresi kayıtlı değil."];
    }
}

echo json_encode($response);
?>