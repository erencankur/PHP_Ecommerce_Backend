<?php
include('../../../config.php');
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Kullanıcı girişi yapılmamış']);
    exit();
}

$user_id = $_SESSION['user_id'];
$cart_item_id = $_POST['cart_item_id'];

if ($_POST['action'] === 'increase') {
    $query = "UPDATE CART_ITEMS SET quantity = quantity + 1 WHERE cart_item_id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $cart_item_id);
    $stmt->execute();
    echo json_encode(['status' => 'success', 'message' => 'Ürün miktarı artırıldı.']);
}
?>