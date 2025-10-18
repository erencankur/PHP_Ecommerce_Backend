<?php
include('../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    echo '<h2>Kullanıcı Girişi</h2>';
    echo '<a href="register_user.php">Kayıt Ol</a> | ';
    echo '<a href="login_user.php">Giriş Yap</a> | ';
} else {
    header("Location: dashboard_user.php");
    exit();
}
?>

<form method="POST" action="../select.php">
    <button type="submit">Geri Dön</button>
</form>