<?php
include('../../../config.php');
session_start();

$response = ['status' => 'error', 'message' => 'Bir hata oluştu.'];

if (!isset($_SESSION['user_id']) || !isset($_SESSION['order_id'])) {
    $response['message'] = 'Geçersiz işlem.';
    echo json_encode($response);
    exit();
}

$order_id = $_SESSION['order_id'];
unset($_SESSION['order_id']); // Sipariş ID'sini oturumdan kaldır

$response['status'] = 'success';
$response['message'] = 'Sipariş başarıyla tamamlandı.';
$response['order_id'] = $order_id;

echo json_encode($response);
exit();
?>