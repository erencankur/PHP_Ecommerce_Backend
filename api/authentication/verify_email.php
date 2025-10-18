<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include('../config.php');
include('../send_verification_email.php');  // PHPMailer fonksiyonlarını içeren dosya
session_start();

$response = ["success" => false, "message" => ""];

if (isset($_GET['user_id']) && isset($_GET['code'])) {
    $user_id = $_GET['user_id'];
    $code = $_GET['code'];

    // Kullanıcıyı sorgula
    $stmt = $mysqli->prepare("SELECT * FROM USERS WHERE user_id = ? AND verification_code = ?");
    $stmt->bind_param("is", $user_id, $code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Kullanıcı bulundu, doğrulamayı gerçekleştir
        $user = $result->fetch_assoc();

        $stmt = $mysqli->prepare("UPDATE USERS SET email_verified = 1, verification_code = NULL WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        // Oturumu başlat
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['user_email'] = $user['email'];

        $response["success"] = true;
        $response["message"] = "Hesabınız doğrulandı. Yönlendiriliyorsunuz.";
        $response["redirect"] = "./user_auth/dashboard_user.php";
    } else {
        $response["message"] = "Geçersiz veya süresi dolmuş doğrulama bağlantısı.";
    }
} elseif (isset($_GET['seller_id']) && isset($_GET['code'])) {
    $seller_id = $_GET['seller_id'];
    $code = $_GET['code'];

    // Satıcıyı sorgula
    $stmt = $mysqli->prepare("SELECT * FROM SELLERS WHERE seller_id = ? AND verification_code = ?");
    $stmt->bind_param("is", $seller_id, $code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $seller = $result->fetch_assoc();

        $stmt = $mysqli->prepare("UPDATE SELLERS SET email_verified = 1, verification_code = NULL WHERE seller_id = ?");
        $stmt->bind_param("i", $seller_id);
        $stmt->execute();

        $_SESSION['seller_id'] = $seller['seller_id'];
        $_SESSION['store_name'] = $seller['store_name'];

        $response["success"] = true;
        $response["message"] = "Hesabınız doğrulandı. Yönlendiriliyorsunuz.";
        $response["redirect"] = "./seller_auth/dashboard_seller.php";
    } else {
        $response["message"] = "Geçersiz veya süresi dolmuş doğrulama bağlantısı.";
    }
} else {
    $response["message"] = "Gerekli parametreler eksik.";
}

echo json_encode($response);
?>