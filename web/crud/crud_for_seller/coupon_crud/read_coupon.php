<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['seller_id'])) {
    die("Oturum açık değil.");
}

$seller_id = $_SESSION['seller_id'];

// Satıcının oluşturduğu kuponları getir
$sql = "SELECT * FROM COUPONS WHERE seller_id = ? AND deleted_at IS NULL";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("s", $seller_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<h2>Kupon Yönetimi</h2>

<?php
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "<div>
                <p><strong>Kupon Kodu:</strong> " . htmlspecialchars($row['code']) . "</p>
                <p><strong>İndirim Tutarı:</strong> " . htmlspecialchars($row['discount_value']) . "</p>
                <p><strong>İndirim Tipi:</strong> " . ($row['discount_type'] == 'fixed' ? 'Sabit' : 'Yüzde') . "</p>
                <p><strong>Geçerlilik Tarihi:</strong> " . htmlspecialchars($row['expiration_date']) . "</p>
                <a href='update_coupon.php?coupon_id=" . $row['coupon_id'] . "'>Güncelle</a> | 
                <a href='delete_coupon.php?coupon_id=" . $row['coupon_id'] . "' onclick='return confirm(\"Kuponu silmek istediğinize emin misiniz?\");'>Kaldır</a>
              </div><hr>";
    }
} else {
    echo "<p>Henüz oluşturduğunuz kupon bulunmamaktadır.</p>";
}
?>

<a href="create_coupon.php"><button>Kupon Oluştur</button></a>

<a href="dashboard_seller.php">Geri Dön</a>