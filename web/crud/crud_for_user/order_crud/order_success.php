<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['order_id'])) {
    header('Location: ../../../authentication/user_auth/dashboard_user.php');
    exit();
}

$order_id = $_SESSION['order_id'];
unset($_SESSION['order_id']); // Sipariş ID'sini oturumdan kaldır
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sipariş Başarılı</title>
</head>
<body>
    <h2>Siparişiniz Başarıyla Oluşturuldu!</h2>
    <p>Sipariş Numaranız: <strong>#<?php echo htmlspecialchars($order_id); ?></strong></p>
    <p>Sipariş detaylarınıza <a href="order_details.php?order_id=<?php echo $order_id; ?>">buradan</a> ulaşabilirsiniz.</p>
    <br>
    <button onclick="window.location.href='../../../authentication/user_auth/dashboard_user.php'">Ana Sayfaya Dön</button>
</body>
</html>