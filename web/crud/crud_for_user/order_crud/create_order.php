<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include('../../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../authentication/user_auth/login_user.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Kullanıcının sepetindeki ürünleri al
$query = "SELECT CI.product_id, CI.quantity, P.discount_price, P.original_price, P.stock_quantity
          FROM CART_ITEMS CI 
          JOIN PRODUCTS P ON CI.product_id = P.product_id 
          JOIN SHOPPING_CART SC ON CI.cart_id = SC.cart_id 
          WHERE SC.user_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$cart_items = [];
$total_price = 0;

while ($row = $result->fetch_assoc()) {
    if ($row['stock_quantity'] < $row['quantity']) {
        echo "Stok yetersiz: " . htmlspecialchars($row['product_id']);
        exit();
    }
    $price = $row['discount_price'] ?: $row['original_price'];
    $total_price += $price * $row['quantity'];
    $cart_items[] = $row;
}

if (empty($cart_items)) {
    echo "Sepetiniz boş, sipariş oluşturulamadı.";
    exit();
}

// Yeni sipariş oluştur
$order_query = "INSERT INTO ORDERS (user_id, total_price, status, payment_status) VALUES (?, ?, 'pending', 'unpaid')";
$order_stmt = $mysqli->prepare($order_query);
$order_stmt->bind_param("sd", $user_id, $total_price);
$order_stmt->execute();
$order_id = $order_stmt->insert_id;

// Sipariş ürünlerini ekle ve stok azalt
$item_query = "INSERT INTO ORDER_ITEMS (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
$stock_query = "UPDATE PRODUCTS SET stock_quantity = stock_quantity - ? WHERE product_id = ?";
$item_stmt = $mysqli->prepare($item_query);
$stock_stmt = $mysqli->prepare($stock_query);

foreach ($cart_items as $item) {
    $price = $item['discount_price'] ?: $item['original_price'];
    $item_stmt->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $price);
    $item_stmt->execute();
    
    $stock_stmt->bind_param("ii", $item['quantity'], $item['product_id']);
    $stock_stmt->execute();
}

// Sepeti temizle
$clear_cart_query = "DELETE FROM CART_ITEMS WHERE cart_id IN (SELECT cart_id FROM SHOPPING_CART WHERE user_id = ?)";
$clear_cart_stmt = $mysqli->prepare($clear_cart_query);
$clear_cart_stmt->bind_param("s", $user_id);
$clear_cart_stmt->execute();

header("Location: order_success.php?order_id=$order_id");
exit();
?>