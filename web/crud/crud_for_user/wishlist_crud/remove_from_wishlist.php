<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../authentication/user_auth/login_user.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = $_POST['product_id'];

$query = "DELETE FROM WISHLIST_ITEMS 
          WHERE wishlist_id = (SELECT wishlist_id FROM WISHLISTS WHERE user_id = ? AND deleted_at IS NULL)
          AND product_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("si", $user_id, $product_id);
$stmt->execute();

header('Location: view_wishlist.php');
exit();
?>