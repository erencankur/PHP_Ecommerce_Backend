<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../authentication/user_auth/login_user.php');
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
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$total_cart_price = 0;

// Kuponu kontrol et
$coupon_code = isset($_POST['coupon_code']) ? $_POST['coupon_code'] : null;
$discount = 0;

// Kuponu geçerli ise uygula
if ($coupon_code) {
    $coupon_query = "SELECT * FROM COUPONS WHERE code = ? AND active = TRUE AND expiration_date > CURRENT_TIMESTAMP AND usage_limit > used_count";
    $coupon_stmt = $mysqli->prepare($coupon_query);
    $coupon_stmt->bind_param("s", $coupon_code);
    $coupon_stmt->execute();
    $coupon_result = $coupon_stmt->get_result();

    if ($coupon_result->num_rows > 0) {
        $coupon = $coupon_result->fetch_assoc();
        // Kupon geçerli ise, indirim hesapla
        if ($coupon['discount_type'] == 'fixed') {
            $discount = $coupon['discount_value'];
        } elseif ($coupon['discount_type'] == 'percentage') {
            $discount = $coupon['discount_value'];
        }
    } else {
        echo "<p>Geçersiz kupon kodu.</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sepetim</title>
</head>
<body>
    <h2>Sepetim</h2>

    <h4>Kupon Kodu</h4>
    <form method="POST" action="view_cart.php">
        <input type="text" name="coupon_code" placeholder="Kupon Kodu" required>
        <button type="submit">Kuponu Uygula</button>
    </form>

    <?php
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $price = $row['discount_price'] ?: $row['original_price'];
            $total_price = $price * $row['quantity'];
            $total_cart_price += $total_price;

            echo "<div>
                    <h3>" . htmlspecialchars($row['name']) . "</h3>
                    <p>" . htmlspecialchars($row['description']) . "</p>
                    <p><strong>Fiyat: </strong>" . number_format($price, 2) . " TL</p>
                    <p><strong>Miktar: </strong>" . (int) $row['quantity'] . "</p>
                    <p><strong>Toplam: </strong>" . number_format($total_price, 2) . " TL</p>
                    <form method='POST' action='increase_cart.php' style='display:inline;'>
                        <input type='hidden' name='cart_item_id' value='" . $row['cart_item_id'] . "'>
                        <input type='hidden' name='action' value='increase'>
                        <button type='submit'>Ekle</button>
                    </form>
                    <form method='POST' action='decrease_cart.php' style='display:inline;'>
                        <input type='hidden' name='cart_item_id' value='" . $row['cart_item_id'] . "'>
                        <input type='hidden' name='action' value='decrease'>
                        <button type='submit'>Kaldır</button>
                    </form>
                  </div><hr>";
        }

        // İndirimli toplam hesaplama
        if ($discount > 0) {
            if (isset($coupon) && $coupon['discount_type'] == 'fixed') {
                $total_cart_price -= $discount;
            } elseif (isset($coupon) && $coupon['discount_type'] == 'percentage') {
                $total_cart_price *= (1 - ($discount / 100));
            }
            echo "<h3>Kupon İle İndirimli Toplam Ücret: " . number_format($total_cart_price, 2) . " TL</h3>";
        } else {
            echo "<h3>Toplam Ücret: " . number_format($total_cart_price, 2) . " TL</h3>";
        }

        echo "<form method='POST' action='../order_crud/create_order.php'>
                <button type='submit'>Sipariş Oluştur</button>
              </form>";
    } else {
        echo "<p>Sepetinizde ürün bulunmamaktadır.</p>";
    }
    ?>

    <br>
    <button onclick="window.location.href='../../../authentication/user_auth/dashboard_user.php'">Geri Dön</button>
</body>
</html>