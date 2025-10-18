<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['seller_id']) || !isset($_GET['coupon_id'])) {
    die("Geçersiz işlem.");
}

$seller_id = $_SESSION['seller_id'];
$coupon_id = $_GET['coupon_id'];

// Kuponu sil
$sql = "DELETE FROM COUPONS WHERE coupon_id = ? AND seller_id = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("is", $coupon_id, $seller_id);
$stmt->execute();

echo "Kupon başarıyla silindi.";
header("Location: read_coupon.php");
exit();