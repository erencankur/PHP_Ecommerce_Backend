<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['seller_id'])) {
    header("Location: ../../../authentication/seller_auth/login_seller.php");
    exit();
}

$seller_id = $_SESSION['seller_id'];
$product_id = $_GET['product_id'] ?? null;

if (!$product_id) {
    echo "Geçersiz ürün!";
    exit();
}

// Ürün bilgilerini getir
$query = "SELECT name, description, original_price, discount_price, stock_quantity FROM PRODUCTS WHERE product_id = ? AND seller_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("is", $product_id, $seller_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if (!$product) {
    echo "Ürün bulunamadı veya yetkiniz yok!";
    exit();
}

// Ürün resimlerini getir
$query = "SELECT url FROM PRODUCT_IMAGES WHERE product_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$images = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Ürün özelliklerini getir
$query = "SELECT ca.attribute_name, pav.value FROM PRODUCT_ATTRIBUTE_VALUES pav 
          JOIN CATEGORY_ATTRIBUTES ca ON pav.attribute_id = ca.attribute_id 
          WHERE pav.product_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$attributes = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ürün Detayları</title>
</head>
<body>
    <h1><?php echo htmlspecialchars($product['name']); ?> Detayları</h1>
    <p><strong>Açıklama:</strong> <?php echo htmlspecialchars($product['description']); ?></p>
    <p><strong>Orijinal Fiyat:</strong> <?php echo number_format($product['original_price'], 2); ?> TL</p>
    <p><strong>İndirimli Fiyat:</strong> <?php echo $product['discount_price'] !== null ? number_format($product['discount_price'], 2) . " TL" : "-"; ?></p>
    <p><strong>Stok Miktarı:</strong> <?php echo (int) $product['stock_quantity']; ?></p>

    <h2>Ürün Resimleri</h2>
    <?php if (!empty($images)): ?>
        <?php foreach ($images as $image): ?>
            <img src="../../uploads/<?php echo htmlspecialchars($image['url']); ?>" width="150" alt="Ürün Resmi">
        <?php endforeach; ?>
    <?php else: ?>
        <p>Görsel bulunamadı</p>
    <?php endif; ?>
    
    <h2>Ürün Özellikleri</h2>
    <table border="1">
        <tr>
            <th>Özellik</th>
            <th>Değer</th>
        </tr>
        <?php foreach ($attributes as $attribute): ?>
            <tr>
                <td><?php echo htmlspecialchars($attribute['attribute_name']); ?></td>
                <td><?php echo htmlspecialchars($attribute['value']); ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    
    <br>
    <button onclick="window.location.href='update_product.php?product_id=<?php echo $product_id; ?>'">Düzenle</button>
    <button onclick="if(confirm('Ürünü silmek istediğinize emin misiniz?')) window.location.href='delete_product.php?product_id=<?php echo $product_id; ?>'">Kaldır</button>
    <button onclick="window.location.href='read_product.php'">Geri Dön</button>
</body>
</html>