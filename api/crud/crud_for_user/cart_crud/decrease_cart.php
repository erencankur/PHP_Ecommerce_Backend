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

if ($_POST['action'] === 'decrease') {
    // Mevcut miktarı kontrol et
    $query = "SELECT quantity, product_id FROM CART_ITEMS WHERE cart_item_id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $cart_item_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $cart_item = $result->fetch_assoc();

    if ($cart_item && $cart_item['quantity'] > 1) {
        $query = "UPDATE CART_ITEMS SET quantity = quantity - 1 WHERE cart_item_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("i", $cart_item_id);
        $stmt->execute();
        echo json_encode(['status' => 'success', 'message' => 'Ürün miktarı azaltıldı.']);
    } else {
        $product_id = $cart_item['product_id'];
        $query = "DELETE FROM CART_ITEMS WHERE cart_item_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("i", $cart_item_id);
        $stmt->execute();
        echo json_encode(['status' => 'success', 'message' => 'Ürün sepetten çıkarıldı.']);
    }
}
?>