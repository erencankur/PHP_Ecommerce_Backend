<?php
include('../../config.php');
session_start();

if (!isset($_GET['owner_type']) || !isset($_GET['owner_id'])) {
    header('Location: ../../authentication/select.php');
    exit();
}

$owner_type = $_GET['owner_type'];
$owner_id = $_GET['owner_id'];

// IP üzerinden konum verilerini alma
include('get_location.php');
$latitude = isset($json['lat']) ? $json['lat'] : NULL;
$longitude = isset($json['lon']) ? $json['lon'] : NULL;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $province = $_POST['province'];
    $district = $_POST['district'];
    $street = $_POST['street'];
    $neighborhood = $_POST['neighborhood'];
    $building_number = $_POST['building_number'];

    $sql = "INSERT INTO ADDRESSES (owner_type, owner_id, province, district, street, neighborhood, building_number, latitude, longitude) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param('ssssssddd', $owner_type, $owner_id, $province, $district, $street, $neighborhood, $building_number, $latitude, $longitude);

    if ($stmt->execute()) {
        header("Location: read_address.php?owner_type=$owner_type&owner_id=$owner_id");
        exit();
    } else {
        echo "Adres eklenirken hata oluştu.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adres Ekle</title>
</head>
<body>
    <h1>Yeni Adres Ekle</h1>
    <form method="POST" action="">
        <label>İl: <input type="text" name="province" required></label><br>
        <label>İlçe: <input type="text" name="district" required></label><br>
        <label>Mahalle: <input type="text" name="neighborhood" required></label><br>
        <label>Sokak: <input type="text" name="street" required></label><br>
        <label>Bina No: <input type="text" name="building_number" required></label><br>
        <?php if (isset($latitude) && isset($longitude)): ?>
            <label>Enlem: <input type="text" name="latitude" value="<?php echo $latitude; ?>"></label><br>
            <label>Boylam: <input type="text" name="longitude" value="<?php echo $longitude; ?>"></label><br>
            <small>* Konum bilgileriniz otomatik olarak alınmıştır. Değiştirmek isterseniz düzenleyebilirsiniz.</small><br>
        <?php endif; ?>
        <button type="submit">Ekle</button>
    </form>
    <button onclick="window.location.href='read_address.php?owner_type=<?php echo $owner_type; ?>&owner_id=<?php echo $owner_id; ?>'">Geri Dön</button>
</body>
</html>