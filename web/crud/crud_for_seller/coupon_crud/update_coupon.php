<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['seller_id']) || !isset($_GET['coupon_id'])) {
    die("Geçersiz işlem.");
}

$seller_id = $_SESSION['seller_id'];
$coupon_id = $_GET['coupon_id'];

// Kuponu getir
$sql = "SELECT * FROM COUPONS WHERE coupon_id = ? AND seller_id = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("ii", $coupon_id, $seller_id);
$stmt->execute();
$result = $stmt->get_result();
$coupon = $result->fetch_assoc();

if (!$coupon) {
    die("Bu kupona erişiminiz yok.");
}

?>
<h2>Kuponu Güncelle</h2>
<form action="update_coupon_process.php" method="post">
    <input type="hidden" name="coupon_id" value="<?php echo $coupon['coupon_id']; ?>">
    <label for="code">Kupon Kodu:</label>
    <input type="text" name="code" value="<?php echo htmlspecialchars($coupon['code']); ?>" required><br>
    <label for="discount_value">İndirim Tutarı:</label>
    <input type="number" name="discount_value" value="<?php echo $coupon['discount_value']; ?>" required><br>
    <label for="discount_type">İndirim Tipi:</label>
    <select name="discount_type" required>
        <option value="fixed" <?php echo ($coupon['discount_type'] == 'fixed' ? 'selected' : ''); ?>>Sabit</option>
        <option value="percentage" <?php echo ($coupon['discount_type'] == 'percentage' ? 'selected' : ''); ?>>Yüzde</option>
    </select><br>
    <label for="expiration_date">Geçerlilik Tarihi:</label>
    <input type="date" name="expiration_date" value="<?php echo $coupon['expiration_date']; ?>" required><br>
    <button type="submit">Kuponu Güncelle</button>
</form>
<a href="read_coupon.php">Geri Dön</a>