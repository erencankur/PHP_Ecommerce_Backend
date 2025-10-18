<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../authentication/user_auth/login_user.php');
    exit();
}

if (!isset($_GET['order_id'])) {
    echo "Geçersiz sipariş kimliği.";
    exit();
}

$order_id = intval($_GET['order_id']);
$user_id = $_SESSION['user_id'];

// Sipariş bilgilerini çek
$order_query = "SELECT * FROM ORDERS WHERE order_id = ? AND user_id = ?";
$order_stmt = $mysqli->prepare($order_query);
$order_stmt->bind_param("is", $order_id, $user_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();

if ($order_result->num_rows == 0) {
    echo "Bu sipariş bulunamadı veya yetkiniz yok.";
    exit();
}
$order = $order_result->fetch_assoc();

// Sipariş ürünlerini çek
$order_items_query = "SELECT P.name, P.description, OI.quantity, OI.price 
                      FROM ORDER_ITEMS OI 
                      JOIN PRODUCTS P ON OI.product_id = P.product_id 
                      WHERE OI.order_id = ?";
$order_items_stmt = $mysqli->prepare($order_items_query);
$order_items_stmt->bind_param("i", $order_id);
$order_items_stmt->execute();
$order_items_result = $order_items_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sipariş Detayları</title>
</head>
<body>
    <h2>Sipariş Detayları</h2>
    <p><strong>Sipariş ID:</strong> <?php echo htmlspecialchars($order['order_id']); ?></p>
    <p><strong>Sipariş Tarihi:</strong> <?php echo htmlspecialchars($order['order_date']); ?></p>
    <p><strong>Durum:</strong> <?php echo htmlspecialchars($order['status']); ?></p>
    <p><strong>Toplam Ücret:</strong> <?php echo number_format($order['total_price'], 2); ?> TL</p>
    <p><strong>Ödeme Durumu:</strong> <?php echo htmlspecialchars($order['payment_status']); ?></p>
    <p><strong>Kargo Adresi:</strong> <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
    
    <h3>Ürünler</h3>
    <?php if ($order_items_result->num_rows > 0) { ?>
        <ul>
            <?php while ($item = $order_items_result->fetch_assoc()) { ?>
                <li>
                    <strong><?php echo htmlspecialchars($item['name']); ?></strong><br>
                    <?php echo htmlspecialchars($item['description']); ?><br>
                    <strong>Miktar:</strong> <?php echo (int) $item['quantity']; ?><br>
                    <strong>Fiyat:</strong> <?php echo number_format($item['price'], 2); ?> TL
                </li>
                <hr>
            <?php } ?>
        </ul>
    <?php } else { ?>
        <p>Bu siparişe ait ürün bulunamadı.</p>
    <?php } ?>

    <br>
    <button onclick="window.location.href='user_orders.php'">Siparişlerime Dön</button>
    <button onclick="window.location.href='../../../authentication/user_auth/dashboard_user.php'">Ana Sayfaya Dön</button>
</body>
</html>