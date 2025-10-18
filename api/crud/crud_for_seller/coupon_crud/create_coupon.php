<?php
include('../../../config.php');
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['seller_id'])) {
    echo json_encode(['error' => 'Oturum açık değil.']);
    exit();
}

$seller_id = $_SESSION['seller_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = $_POST['code'] ?? '';
    $discount_value = $_POST['discount_value'] ?? '';
    $discount_type = $_POST['discount_type'] ?? '';
    $expiration_date = $_POST['expiration_date'] ?? '';

    if (empty($code) || empty($discount_value) || empty($discount_type) || empty($expiration_date)) {
        echo json_encode(['error' => 'Tüm alanlar gereklidir.']);
        exit();
    }

    // Kuponu veritabanına ekle
    $sql = "INSERT INTO COUPONS (code, discount_value, discount_type, expiration_date, seller_id) VALUES (?, ?, ?, ?, ?)";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("ssssi", $code, $discount_value, $discount_type, $expiration_date, $seller_id);

    if ($stmt->execute()) {
        echo json_encode(['success' => 'Kupon başarıyla oluşturuldu.']);
    } else {
        echo json_encode(['error' => 'Kupon oluşturulurken hata oluştu.']);
    }
}
?>