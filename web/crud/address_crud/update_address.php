<?php
include('../../config.php');
session_start();

if (!isset($_GET['owner_type']) || !isset($_GET['owner_id'])) {
    header('Location: ../../authentication/select.php');
    exit();
}

$owner_type = $_GET['owner_type'];
$owner_id = $_GET['owner_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['address_id'])) {
    $address_id = $_POST['address_id'];
    $province = $_POST['province'];
    $district = $_POST['district'];
    $street = $_POST['street'];
    $neighborhood = $_POST['neighborhood'];
    $building_number = $_POST['building_number'];
    
    // Kullanıcının mevcut enlem ve boylam bilgilerini al
    include('get_location.php');
    $latitude = isset($json['lat']) ? $json['lat'] : NULL;
    $longitude = isset($json['lon']) ? $json['lon'] : NULL;
    
    $sql = "UPDATE ADDRESSES SET province=?, district=?, street=?, neighborhood=?, building_number=?, latitude=?, longitude=? WHERE address_id=? AND owner_id=? AND owner_type=?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param('ssssssssss', $province, $district, $street, $neighborhood, $building_number, $latitude, $longitude, $address_id, $owner_id, $owner_type);
    
    if ($stmt->execute()) {
        echo "Adres başarıyla güncellendi.";
    } else {
        echo "Adres güncellenirken hata oluştu.";
    }
    $stmt->close();
    header("Location: read_address.php?owner_type=$owner_type&owner_id=$owner_id");
    exit();
}

// Kullanıcının mevcut adresini getir
if (isset($_GET['address_id'])) {
    $address_id = $_GET['address_id'];
    $sql = "SELECT * FROM ADDRESSES WHERE address_id=? AND owner_id=? AND owner_type=?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param('sss', $address_id, $owner_id, $owner_type);
    $stmt->execute();
    $result = $stmt->get_result();
    $address = $result->fetch_assoc();
    $stmt->close();
} else {
    echo "Adres bulunamadı.";
    exit();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adres Güncelle</title>
</head>
<body>
    <h1>Adres Güncelle</h1>
    <form method="POST" action="">
        <input type="hidden" name="address_id" value="<?php echo $address['address_id']; ?>">
        <label>İl: <input type="text" name="province" value="<?php echo $address['province']; ?>" required></label><br>
        <label>İlçe: <input type="text" name="district" value="<?php echo $address['district']; ?>" required></label><br>
        <label>Mahalle: <input type="text" name="neighborhood" value="<?php echo $address['neighborhood']; ?>" required></label><br>
        <label>Sokak: <input type="text" name="street" value="<?php echo $address['street']; ?>" required></label><br>
        <label>Bina No: <input type="text" name="building_number" value="<?php echo $address['building_number']; ?>" required></label><br>
        <?php if (isset($latitude) && isset($longitude)): ?>
            <label>Enlem: <input type="text" name="latitude" value="<?php echo $latitude; ?>"></label><br>
            <label>Boylam: <input type="text" name="longitude" value="<?php echo $longitude; ?>"></label><br>
            <small>* Konum bilgileriniz otomatik olarak alınmıştır. Değiştirmek isterseniz düzenleyebilirsiniz.</small><br>
        <?php endif; ?>
        <button type="submit">Güncelle</button>
    </form>
    <button onclick="window.location.href='read_address.php?owner_type=<?php echo $owner_type; ?>&owner_id=<?php echo $owner_id; ?>'">Geri Dön</button>
</body>
</html>
