<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../authentication/user_auth/login_user.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Kullanıcının siparişlerini getir
$query = "SELECT order_id, order_date, status, total_price, payment_status 
          FROM ORDERS 
          WHERE user_id = ? 
          ORDER BY order_date DESC";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Siparişlerim</title>
</head>
<body>
    <h2>Siparişlerim</h2>
    <?php
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            echo "<div>
                    <p><strong>Sipariş ID:</strong> " . htmlspecialchars($row['order_id']) . "</p>
                    <p><strong>Tarih:</strong> " . htmlspecialchars($row['order_date']) . "</p>
                    <p><strong>Durum:</strong> " . htmlspecialchars($row['status']) . "</p>
                    <p><strong>Toplam Tutar:</strong> " . number_format($row['total_price'], 2) . " TL</p>
                    <p><strong>Ödeme Durumu:</strong> " . htmlspecialchars($row['payment_status']) . "</p>
                    <a href='view_order_details.php?order_id=" . $row['order_id'] . "'>Detayları Gör</a>
                  </div><hr>";
        }
    } else {
        echo "<p>Henüz siparişiniz bulunmamaktadır.</p>";
    }
    ?>

    <br>
    <button onclick="window.location.href='../../../authentication/user_auth/dashboard_user.php'">Geri Dön</button>
</body>
</html>