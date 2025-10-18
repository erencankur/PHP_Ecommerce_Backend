<?php
include('../../../config.php');
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['seller_id']) || !isset($_GET['coupon_id'])) {
    echo json_encode(['error' => 'Geçersiz işlem.']);
    exit();
}

$seller_id = $_SESSION['seller_id'];
$coupon_id = $_GET['coupon_id'];

// Kuponu getir
$sql = "SELECT * FROM COUPONS WHERE coupon_id = ? AND seller_id = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("ii", $coupon_id, $seller_id);
$stmt->execute();
$result = $stmt->get_result();
$coupon = $result->fetch_assoc();

if (!$coupon) {
    echo json_encode(['error' => 'Bu kupona erişiminiz yok.']);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $code = $_POST['code'] ?? '';
    $discount_value = $_POST['discount_value'] ?? '';
    $discount_type = $_POST['discount_type'] ?? '';
    $expiration_date = $_POST['expiration_date'] ?? '';

    // Kuponu güncelle
    $sql = "UPDATE COUPONS SET code = ?, discount_value = ?, discount_type = ?, expiration_date = ? WHERE coupon_id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("ssssi", $code, $discount_value, $discount_type, $expiration_date, $coupon_id);

    if ($stmt->execute()) {
        echo json_encode(['success' => 'Kupon başarıyla güncellendi.']);
    } else {
        echo json_encode(['error' => 'Kupon güncellenirken hata oluştu.']);
    }
}
?>