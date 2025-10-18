<?php
include('../../../config.php');
session_start();

$response = ['status' => 'error', 'message' => 'Bir hata oluştu.'];

if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Oturum açık değil.';
    echo json_encode($response);
    exit();
}

$user_id = $_SESSION['user_id'];

// Kullanıcının siparişlerini getir
$query = "SELECT order_id, order_date, status, total_price, payment_status 
          FROM ORDERS 
          WHERE user_id = ? 
          ORDER BY order_date DESC";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$orders = [];
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

$response['status'] = 'success';
$response['orders'] = $orders;

echo json_encode($response);
exit();
?>