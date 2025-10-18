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
    $response['message'] = 'Geçersiz sipariş kimliği.';
    echo json_encode($response);
    exit();
}

$order_id = intval($_GET['order_id']);
$user_id = $_SESSION['user_id'];

// Sipariş bilgilerini çek
$order_query = "SELECT * FROM ORDERS WHERE order_id = ? AND user_id = ?";
$order_stmt = $mysqli->prepare($order_query);
$order_stmt->bind_param("ii", $order_id, $user_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();

if ($order_result->num_rows == 0) {
    $response['message'] = 'Bu sipariş bulunamadı veya yetkiniz yok.';
    echo json_encode($response);
    exit();
}

$order = $order_result->fetch_assoc();

// Sipariş ürünlerini çek
$order_items_query = "SELECT P.name, P.description, OI.quantity, OI.price 
                      FROM ORDER_ITEMS OI 
                      JOIN PRODUCTS P ON OI.product_id = P.product_id 
                      WHERE OI.order_id = ?";
$order_items_stmt = $mysqli->prepare($order_items_query);
$order_items_stmt->bind_param("i", $order_id);
$order_items_stmt->execute();
$order_items_result = $order_items_stmt->get_result();

$order_items = [];
while ($item = $order_items_result->fetch_assoc()) {
    $order_items[] = $item;
}

$response['status'] = 'success';
$response['order'] = $order;
$response['items'] = $order_items;

echo json_encode($response);
exit();
?>