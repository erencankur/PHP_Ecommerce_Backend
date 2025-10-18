<?php
include('../../../config.php');
session_start();

$response = ['status' => 'error', 'message' => 'Bir hata oluştu.'];

if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Oturum açık değil.';
    echo json_encode($response);
    exit();
}

if (!isset($_GET['order_id'])) {
    $response['message'] = 'Geçersiz sipariş ID.';
    echo json_encode($response);
    exit();
}

$order_id = intval($_GET['order_id']);
$user_id = $_SESSION['user_id'];

// Siparişin detaylarını getir
$query = "SELECT * FROM ORDERS WHERE order_id = ? AND user_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();

if (!$order) {
    $response['message'] = 'Sipariş bulunamadı.';
    echo json_encode($response);
    exit();
}

// Sipariş öğelerini getir
$query_items = "SELECT OI.*, P.name FROM ORDER_ITEMS OI JOIN PRODUCTS P ON OI.product_id = P.product_id WHERE OI.order_id = ?";
$stmt_items = $mysqli->prepare($query_items);
$stmt_items->bind_param("i", $order_id);
$stmt_items->execute();
$result_items = $stmt_items->get_result();

$order_items = [];
while ($item = $result_items->fetch_assoc()) {
    $order_items[] = $item;
}

$response['status'] = 'success';
$response['order'] = $order;
$response['items'] = $order_items;

echo json_encode($response);
exit();
?>