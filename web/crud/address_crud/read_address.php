<?php
include('../../config.php');
session_start();

if (!isset($_GET['owner_type']) || !isset($_GET['owner_id'])) {
    header('Location: ../../authentication/select.php');
    exit();
}

$owner_type = $_GET['owner_type'];
$owner_id = $_GET['owner_id'];

$sql = "SELECT * FROM ADDRESSES WHERE owner_id = ? AND owner_type = ? AND deleted_at IS NULL";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("ss", $owner_id, $owner_type);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adres Bilgileri</title>
</head>
<body>
    <h1>Adres Bilgileriniz</h1>
    
    <?php if ($result->num_rows > 0): ?>
        <table border="1">
            <tr>
                <th>İl</th>
                <th>İlçe</th>
                <th>Mahalle</th>
                <th>Sokak</th>
                <th>Bina No</th>
                <th>Adres</th>
                <th>Enlem</th>
                <th>Boylam</th>
                <th>İşlemler</th>
            </tr>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['province']); ?></td>
                    <td><?php echo htmlspecialchars($row['district']); ?></td>
                    <td><?php echo htmlspecialchars($row['neighborhood']); ?></td>
                    <td><?php echo htmlspecialchars($row['street']); ?></td>
                    <td><?php echo htmlspecialchars($row['building_number']); ?></td>
                    <td><?php echo htmlspecialchars($row['full_address']); ?></td>
                    <td><?php echo htmlspecialchars($row['latitude']); ?></td>
                    <td><?php echo htmlspecialchars($row['longitude']); ?></td>
                    <td>
                        <button onclick="window.location.href='update_address.php?address_id=<?php echo $row['address_id']; ?>&owner_type=<?php echo $owner_type; ?>&owner_id=<?php echo $owner_id; ?>'">Adres Bilgisini Güncelle</button>
                        <button onclick="window.location.href='delete_address.php?address_id=<?php echo $row['address_id']; ?>&owner_type=<?php echo $owner_type; ?>&owner_id=<?php echo $owner_id; ?>'">Adres Bilgisini Sil</button>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p>Henüz adres bilgisi girilmemiş.</p>
    <?php endif; ?>
    
    <button onclick="window.location.href='create_address.php?owner_type=<?php echo $owner_type; ?>&owner_id=<?php echo $owner_id; ?>'">Adres Bilgisi Ekle</button>
    <button onclick="window.location.href='<?php echo ($owner_type == "USER") ? "../../authentication/user_auth/dashboard_user.php" : "../../authentication/seller_auth/dashboard_seller.php"; ?>'">Geri Dön</button>
</body>
</html>