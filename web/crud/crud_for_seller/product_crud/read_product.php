<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['seller_id'])) {
    header("Location: ../../../authentication/seller_auth/login_seller.php");
    exit();
}

$seller_id = $_SESSION['seller_id'];

$query = "SELECT p.product_id, p.name, p.description, p.original_price, p.discount_price, p.stock_quantity, MAX(pi.url) AS url
        FROM PRODUCTS p
        LEFT JOIN PRODUCT_IMAGES pi ON p.product_id = pi.product_id
        WHERE p.seller_id = ? AND p.deleted_at IS NULL
        GROUP BY p.product_id, p.name, p.description, p.original_price, p.discount_price, p.stock_quantity";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $seller_id);
$stmt->execute();
$result = $stmt->get_result();
$products = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ürün Listesi</title>
</head>
<body>
    <h1>Ürünlerim</h1>
    <table border="1">
        <tr>
            <th>Ürün Adı</th>
            <th>Orijinal Fiyat</th>
            <th>İndirimli Fiyat</th>
            <th>Stok</th>
            <th>Detay</th>
        </tr>
        <?php foreach ($products as $product): ?>
            <tr>
                <td><?php echo htmlspecialchars($product['name']); ?></td>
                <td><?php echo number_format($product['original_price'], 2); ?> TL</td>
                <td><?php echo $product['discount_price'] !== null ? number_format($product['discount_price'], 2) . " TL" : "-"; ?></td>
                <td><?php echo (int) $product['stock_quantity']; ?></td>
                <td><a href="read_product_attributes.php?product_id=<?php echo $product['product_id']; ?>">Ürün Detaylarını Görüntüle</a></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <button onclick="window.location.href='create_product.php'">Ürün Oluştur</button>
    <button onclick="window.location.href='../../../authentication/seller_auth/dashboard_seller.php'">Geri Dön</button>
</body>
</html>