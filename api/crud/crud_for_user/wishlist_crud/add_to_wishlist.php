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

// Get the user's wishlist ID
$query = "SELECT wishlist_id FROM WISHLISTS WHERE user_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if (!$row) {
    // Create a new wishlist if the user does not have one
    $insert_wishlist = "INSERT INTO WISHLISTS (user_id) VALUES (?)";
    $stmt = $mysqli->prepare($insert_wishlist);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $wishlist_id = $mysqli->insert_id;
} else {
    $wishlist_id = $row['wishlist_id'];
}

// Check if the product is already in the wishlist
$query = "SELECT * FROM WISHLIST_ITEMS WHERE wishlist_id = ? AND product_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ii", $wishlist_id, $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    // Add the product to the wishlist
    $insert_query = "INSERT INTO WISHLIST_ITEMS (wishlist_id, product_id) VALUES (?, ?)";
    $stmt = $mysqli->prepare($insert_query);
    $stmt->bind_param("ii", $wishlist_id, $product_id);
    $stmt->execute();
    echo json_encode(['message' => 'Product added to wishlist']);
} else {
    echo json_encode(['message' => 'Product already in wishlist']);
}
?>