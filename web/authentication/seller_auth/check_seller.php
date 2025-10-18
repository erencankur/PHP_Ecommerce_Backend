<?php
include('../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    echo '<h2>Satıcı Girişi</h2>';
    echo '<a href="register_seller.php">Kayıt Ol</a> | ';
    echo '<a href="login_seller.php">Giriş Yap</a> | ';
} else {    
    header("Location: dashboard_seller.php");
    exit();
}
?>

<form method="POST" action="../select.php">
    <button type="submit">Geri Dön</button>
</form>