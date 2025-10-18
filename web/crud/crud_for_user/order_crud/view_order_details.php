<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../authentication/user_auth/login_user.php');
    exit();
}

if (!isset($_GET['order_id'])) {
    echo "Geçersiz sipariş ID";
    exit();
}

$order_id = intval($_GET['order_id']);
$user_id = $_SESSION['user_id'];

// Siparişin detaylarını getir
$query = "SELECT * FROM ORDERS WHERE order_id = ? AND user_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("is", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();

if (!$order) {
    echo "Sipariş bulunamadı.";
    exit();
}

// Sipariş öğelerini getir
$query_items = "SELECT OI.*, P.name FROM ORDER_ITEMS OI JOIN PRODUCTS P ON OI.product_id = P.product_id WHERE OI.order_id = ?";
$stmt_items = $mysqli->prepare($query_items);
$stmt_items->bind_param("i", $order_id);
$stmt_items->execute();
$result_items = $stmt_items->get_result();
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
    <p><strong>Sipariş ID:</strong> <?php echo $order['order_id']; ?></p>
    <p><strong>Tarih:</strong> <?php echo $order['order_date']; ?></p>
    <p><strong>Durum:</strong> <?php echo ucfirst($order['status']); ?></p>
    <p><strong>Toplam Tutar:</strong> <?php echo number_format($order['total_price'], 2); ?> TL</p>
    <p><strong>Adres:</strong> <?php echo htmlspecialchars($order['shipping_address']); ?></p>
    <p><strong>Ödeme Durumu:</strong> <?php echo htmlspecialchars($order['payment_status']); ?></p>

    <h3>Ürünler</h3>
    <ul>
        <?php while ($item = $result_items->fetch_assoc()): ?>
            <li>
                <strong><?php echo htmlspecialchars($item['name']); ?></strong> - 
                <?php echo (int) $item['quantity']; ?> adet - 
                <?php echo number_format($item['price'], 2); ?> TL
            </li>
        <?php endwhile; ?>
    </ul>
    
    <br>
    <button onclick="window.location.href='view_order.php'">Geri Dön</button>
</body>
</html>
