<?php
include('../../../config.php');
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['seller_id'])) {
    echo json_encode(['error' => 'Oturum açık değil.']);
    exit();
}

$seller_id = $_SESSION['seller_id'];

// Satıcının oluşturduğu kuponları getir
$sql = "SELECT * FROM COUPONS WHERE seller_id = ? AND deleted_at IS NULL";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $seller_id);
$stmt->execute();
$result = $stmt->get_result();

$coupons = [];
while ($row = $result->fetch_assoc()) {
    $coupons[] = $row;
}

echo json_encode(['coupons' => $coupons]);
?>