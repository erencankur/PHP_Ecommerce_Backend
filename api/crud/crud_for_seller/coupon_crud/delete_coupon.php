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

// Kuponu sil
$sql = "DELETE FROM COUPONS WHERE coupon_id = ? AND seller_id = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("ii", $coupon_id, $seller_id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo json_encode(['success' => 'Kupon başarıyla silindi.']);
} else {
    echo json_encode(['error' => 'Kupon silinirken hata oluştu.']);
}
?>