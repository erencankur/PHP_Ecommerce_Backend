<?php
include('../config.php');
session_start();

if (isset($_SESSION['user_id']) || isset($_SESSION['seller_id'])) {
    session_unset();
    session_destroy();
    session_start();
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Seçeneği</title>
</head>
<body>
    <h2>Giriş Seçeneğinizi Belirleyin</h2>

    <form action="./user_auth/check_user.php" method="POST">
        <button type="submit" name="user_auth">Kullanıcı Girişi</button>
    </form>

    <br>

    <form action="./seller_auth/check_seller.php" method="POST">
        <button type="submit" name="seller_auth">Satıcı Girişi</button>
    </form>
</body>
</html>