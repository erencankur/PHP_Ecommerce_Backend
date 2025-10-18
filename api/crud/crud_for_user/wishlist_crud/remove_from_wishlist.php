<?php
include('../../../config.php');
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'User not authenticated']);
    exit();
}

if (!isset($_POST['product_id'])) {
    echo json_encode(['error' => 'Invalid product ID']);
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = $_POST['product_id'];

$query = "DELETE FROM WISHLIST_ITEMS 
          WHERE wishlist_id = (SELECT wishlist_id FROM WISHLISTS WHERE user_id = ? AND deleted_at IS NULL)
          AND product_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ii", $user_id, $product_id);
$stmt->execute();

echo json_encode(['message' => 'Product removed from wishlist']);
?>