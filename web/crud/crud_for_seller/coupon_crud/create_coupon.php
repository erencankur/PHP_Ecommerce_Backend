<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['seller_id'])) {
    die("Oturum açık değil.");
}

$seller_id = $_SESSION['seller_id'];

?>
<h2>Yeni Kupon Oluştur</h2>
<form action="create_coupon_process.php" method="post">
    <label for="code">Kupon Kodu:</label>
    <input type="text" name="code" required><br>
    <label for="discount_value">İndirim Tutarı:</label>
    <input type="number" name="discount_value" required><br>
    <label for="discount_type">İndirim Tipi:</label>
    <select name="discount_type" required>
        <option value="fixed">Sabit</option>
        <option value="percentage">Yüzde</option>
    </select><br>
    <label for="expiration_date">Geçerlilik Tarihi:</label>
    <input type="date" name="expiration_date" required><br>
    <button type="submit">Kuponu Oluştur</button>
</form>
<a href="read_coupon.php">Geri Dön</a>