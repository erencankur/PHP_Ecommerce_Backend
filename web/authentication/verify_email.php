<?php
include('../config.php');
session_start();

if (isset($_GET['user_id']) && isset($_GET['code'])) {
    $user_id = $_GET['user_id'];
    $code = $_GET['code'];

    $stmt = $mysqli->prepare("SELECT * FROM USERS WHERE user_id = ? AND verification_code = ?");
    $stmt->bind_param("ss", $user_id, $code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Kullanıcının bilgilerini al
        $user = $result->fetch_assoc();

        $stmt = $mysqli->prepare("UPDATE USERS SET email_verified = TRUE, verification_code = NULL WHERE user_id = ?");
        $stmt->bind_param("s", $user_id);
        $stmt->execute();

        // Kullanıcıyı giriş yapmış olarak ayarla
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['user_email'] = $user['email'];

        header("Location: ./user_auth/dashboard_user.php");
        exit;
    } else {
        echo "Geçersiz veya süresi dolmuş doğrulama bağlantısı.";
    }
} elseif (isset($_GET['seller_id']) && isset($_GET['code'])) {
    $seller_id = $_GET['seller_id'];
    $code = $_GET['code'];

    $stmt = $mysqli->prepare("SELECT * FROM SELLERS WHERE seller_id = ? AND verification_code = ?");
    $stmt->bind_param("ss", $seller_id, $code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Satıcının bilgilerini al
        $seller = $result->fetch_assoc();

        $stmt = $mysqli->prepare("UPDATE SELLERS SET email_verified = TRUE, verification_code = NULL WHERE seller_id = ?");
        $stmt->bind_param("s", $seller_id);
        $stmt->execute();

        // Satıcıyı giriş yapmış olarak ayarla
        $_SESSION['seller_id'] = $seller['seller_id'];
        $_SESSION['store_name'] = $seller['store_name'];
        $_SESSION['seller_email'] = $seller['email'];

        header("Location: ./seller_auth/dashboard_seller.php");
        exit;
    } else {
        echo "Geçersiz veya süresi dolmuş doğrulama bağlantısı.";
    }
} else {
    echo "Eksik veya hatalı istek.";
}
?>