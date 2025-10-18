<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../authentication/user_auth/login_user.php');
    exit();
}

if (!isset($_POST['product_id'])) {
    $_SESSION['message'] = "Geçersiz işlem.";
    header('Location: ../view_all_products.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = $_POST['product_id'];

// Kullanıcının wishlist ID'sini al
$query = "SELECT wishlist_id FROM WISHLISTS WHERE user_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if (!$row) {
    // Eğer kullanıcının wishlist'i yoksa, oluştur
    $insert_wishlist = "INSERT INTO WISHLISTS (user_id) VALUES (?)";
    $stmt = $mysqli->prepare($insert_wishlist);
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $wishlist_id = $mysqli->insert_id;
} else {
    $wishlist_id = $row['wishlist_id'];
}

// Ürünün zaten ekli olup olmadığını kontrol et
$query = "SELECT * FROM WISHLIST_ITEMS WHERE wishlist_id = ? AND product_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ii", $wishlist_id, $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    // Ürünü ekle
    $insert_query = "INSERT INTO WISHLIST_ITEMS (wishlist_id, product_id) VALUES (?, ?)";
    $stmt = $mysqli->prepare($insert_query);
    $stmt->bind_param("ii", $wishlist_id, $product_id);
    $stmt->execute();
    $_SESSION['message'] = "Ürün istek listesine eklendi.";
} else {
    $_SESSION['message'] = "Bu ürün zaten istek listenizde.";
}

header('Location: ../view_all_products.php');
exit();
?>