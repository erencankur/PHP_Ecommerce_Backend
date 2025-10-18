<?php
include('../../../config.php');
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Kullanıcı girişi yapılmamış']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Kullanıcının sepetini getir
$query = "SELECT P.*, CI.quantity, CI.cart_item_id 
          FROM CART_ITEMS CI 
          JOIN PRODUCTS P ON CI.product_id = P.product_id 
          JOIN SHOPPING_CART SC ON CI.cart_id = SC.cart_id 
          WHERE SC.user_id = ? 
          ORDER BY CI.added_at DESC";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$total_cart_price = 0;

// Kuponu kontrol et
$coupon_code = isset($_POST['coupon_code']) ? $_POST['coupon_code'] : null;
$discount = 0;

if ($coupon_code) {
    $coupon_query = "SELECT * FROM COUPONS WHERE code = ? AND active = TRUE AND expiration_date > CURRENT_TIMESTAMP AND usage_limit > used_count";
    $coupon_stmt = $mysqli->prepare($coupon_query);
    $coupon_stmt->bind_param("s", $coupon_code);
    $coupon_stmt->execute();
    $coupon_result = $coupon_stmt->get_result();

    if ($coupon_result->num_rows > 0) {
        $coupon = $coupon_result->fetch_assoc();
        // İndirim hesapla
        if ($coupon['discount_type'] == 'fixed') {
            $discount = $coupon['discount_value'];
        } elseif ($coupon['discount_type'] == 'percentage') {
            $discount = $coupon['discount_value'];
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Geçersiz kupon kodu.']);
        exit();
    }
}

$cart_items = [];
while ($row = $result->fetch_assoc()) {
    $price = $row['discount_price'] ?: $row['original_price'];
    $total_price = $price * $row['quantity'];
    $total_cart_price += $total_price;

    $cart_items[] = [
        'cart_item_id' => $row['cart_item_id'],
        'name' => $row['name'],
        'description' => $row['description'],
        'price' => number_format($price, 2),
        'quantity' => (int) $row['quantity'],
        'total_price' => number_format($total_price, 2)
    ];
}

// İndirimli toplam hesaplama
if ($discount > 0) {
    if ($coupon['discount_type'] == 'fixed') {
        $total_cart_price -= $discount;
    } elseif ($coupon['discount_type'] == 'percentage') {
        $total_cart_price *= (1 - ($discount / 100));
    }
}

echo json_encode([
    'status' => 'success',
    'data' => $cart_items,
    'total_cart_price' => number_format($total_cart_price, 2)
]);
?>