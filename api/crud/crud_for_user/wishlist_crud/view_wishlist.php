<?php
include('../../../config.php');
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'User not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch the user's wishlist items
$query = "SELECT P.product_id, P.name, P.description, P.original_price FROM WISHLIST_ITEMS WI 
          JOIN PRODUCTS P ON WI.product_id = P.product_id 
          JOIN WISHLISTS W ON WI.wishlist_id = W.wishlist_id 
          WHERE W.user_id = ? 
          ORDER BY WI.added_at DESC";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$wishlist_items = [];
while ($row = $result->fetch_assoc()) {
    $wishlist_items[] = [
        'product_id' => $row['product_id'],
        'name' => $row['name'],
        'description' => $row['description'],
        'price' => number_format($row['original_price'], 2)
    ];
}

echo json_encode(['wishlist' => $wishlist_items]);
?>