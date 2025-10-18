<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../authentication/user_auth/login_user.php');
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
    } else {
        $product_id = $cart_item['product_id'];
        $query = "DELETE FROM CART_ITEMS WHERE cart_item_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("i", $cart_item_id);
        $stmt->execute();
    }
}

header('Location: view_cart.php');
exit();
?>