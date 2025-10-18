<?php
include('../../../config.php');
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Kullanıcı girişi yapılmamış']);
    exit();
}

if (!isset($_POST['product_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Geçersiz işlem.']);
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = $_POST['product_id'];

// Kullanıcının sepet ID'sini al
$query = "SELECT cart_id FROM SHOPPING_CART WHERE user_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if (!$row) {
    // Eğer kullanıcının sepeti yoksa, oluştur
    $insert_cart = "INSERT INTO SHOPPING_CART (user_id) VALUES (?)";
    $stmt = $mysqli->prepare($insert_cart);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $cart_id = $mysqli->insert_id;
} else {
    $cart_id = $row['cart_id'];
}

// Ürünün sepette olup olmadığını kontrol et
$query = "SELECT * FROM CART_ITEMS WHERE cart_id = ? AND product_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ii", $cart_id, $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    // Ürünü ekle
    $insert_query = "INSERT INTO CART_ITEMS (cart_id, product_id, quantity) VALUES (?, ?, 1)";
    $stmt = $mysqli->prepare($insert_query);
    $stmt->bind_param("ii", $cart_id, $product_id);
    $stmt->execute();
    echo json_encode(['status' => 'success', 'message' => 'Ürün sepete eklendi.']);
} else {
    // Eğer ürün zaten sepette varsa, miktarını artır
    $cart_item = $result->fetch_assoc();
    $new_quantity = $cart_item['quantity'] + 1;

    $update_query = "UPDATE CART_ITEMS SET quantity = ? WHERE cart_item_id = ?";
    $stmt = $mysqli->prepare($update_query);
    $stmt->bind_param("ii", $new_quantity, $cart_item['cart_item_id']);
    $stmt->execute();

    echo json_encode(['status' => 'success', 'message' => 'Ürünün miktarı artırıldı.']);
}
?>