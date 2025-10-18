<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../authentication/user_auth/login_user.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$cart_item_id = $_POST['cart_item_id'];

if ($_POST['action'] === 'increase') {
    $query = "UPDATE CART_ITEMS SET quantity = quantity + 1 WHERE cart_item_id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $cart_item_id);
    $stmt->execute();
}

header('Location: view_cart.php');
exit();
?>