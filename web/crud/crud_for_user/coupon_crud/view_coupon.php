<?php
include('../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    die("Oturum açık değil.");
}

$user_id = $_SESSION['user_id'];

// Kullanıcının uyguladığı kuponları getir
$sql = "SELECT c.coupon_code, c.discount, c.expiration_date 
        FROM USER_COUPONS uc 
        JOIN COUPONS c ON uc.coupon_id = c.coupon_id 
        WHERE uc.user_id = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<h3>Kullandığınız Kuponlar:</h3>";
    while ($coupon = $result->fetch_assoc()) {
        echo "<p>Kupon Kodu: " . $coupon['coupon_code'] . "<br>";
        echo "İndirim: " . $coupon['discount'] . "%<br>";
        echo "Son Kullanma Tarihi: " . $coupon['expiration_date'] . "<br>";
        echo "<form action='remove_coupon.php' method='post'>
                <input type='hidden' name='coupon_code' value='" . $coupon['coupon_code'] . "'>
                <button type='submit'>Kuponu Kaldır</button>
              </form><br>";
    }
} else {
    echo "Henüz herhangi bir kupon kullanmadınız.";
}

$stmt->close();
?>