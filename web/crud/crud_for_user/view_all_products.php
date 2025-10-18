<?php
include('../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../authentication/user_auth/login_user.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Kullanıcının konum bilgilerini al
$user_location_sql = "SELECT latitude, longitude FROM ADDRESSES WHERE owner_id = ? AND owner_type = 'USER' AND deleted_at IS NULL LIMIT 1";
$user_location_stmt = $mysqli->prepare($user_location_sql);
$user_location_stmt->bind_param("s", $user_id);
$user_location_stmt->execute();
$user_location_result = $user_location_stmt->get_result();
$user_location = $user_location_result->fetch_assoc();
$user_location_stmt->close();

// Kullanıcının konum bilgisi yoksa normal sıralama yap
if (!$user_location || !$user_location['latitude'] || !$user_location['longitude']) {
    $sql = "SELECT p.product_id, p.name, p.description, p.original_price, p.discount_price, p.stock_quantity, s.store_name, s.seller_id, MAX(pi.url) AS url
            FROM PRODUCTS p 
            JOIN SELLERS s ON p.seller_id = s.seller_id
            LEFT JOIN PRODUCT_IMAGES pi ON p.product_id = pi.product_id
            WHERE p.deleted_at IS NULL
            GROUP BY p.product_id, p.name, p.description, p.original_price, p.discount_price, p.stock_quantity, s.store_name, s.seller_id
            ORDER BY p.created_at DESC";
    $stmt = $mysqli->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
} else {
    // Kullanıcının konum bilgisi varsa, mesafeye göre sıralama yap
    $user_lat = $user_location['latitude'];
    $user_lng = $user_location['longitude'];
    
    // Haversine formülü ile mesafe hesaplama
    $sql = "SELECT p.product_id, p.name, p.description, p.original_price, p.discount_price, p.stock_quantity, 
                  s.store_name, s.seller_id, MAX(pi.url) AS url,
                  a.latitude AS seller_lat, a.longitude AS seller_lng,
                  (6371 * acos(cos(radians(?)) * cos(radians(a.latitude)) * cos(radians(a.longitude) - radians(?)) + sin(radians(?)) * sin(radians(a.latitude)))) AS distance
            FROM PRODUCTS p 
            JOIN SELLERS s ON p.seller_id = s.seller_id
            LEFT JOIN PRODUCT_IMAGES pi ON p.product_id = pi.product_id
            LEFT JOIN ADDRESSES a ON s.seller_id = a.owner_id AND a.owner_type = 'SELLER' AND a.deleted_at IS NULL
            WHERE p.deleted_at IS NULL
            GROUP BY p.product_id, p.name, p.description, p.original_price, p.discount_price, p.stock_quantity, s.store_name, s.seller_id, a.latitude, a.longitude
            ORDER BY distance ASC";
    
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("ddd", $user_lat, $user_lng, $user_lat);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ürünleri Görüntüle</title>
    <style>
        .clickable {
            color: blue;
            text-decoration: underline;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <h1>Ürün Listesi</h1>
    
    <?php if (!$user_location || !$user_location['latitude'] || !$user_location['longitude']): ?>
        <p><strong>Not:</strong> Konum bilginiz olmadığı için ürünler mesafeye göre sıralanamıyor. 
        <a href="../../crud/address_crud/read_address.php?owner_type=USER&owner_id=<?php echo $user_id; ?>">Adres bilgilerinizi eklemek için tıklayın</a>.</p>
    <?php else: ?>
        <p><strong>Not:</strong> Ürünler size en yakın satıcıdan başlayarak sıralanmıştır.</p>
    <?php endif; ?>
    
    <table border="1">
        <tr>
            <th>Ürün Adı</th>
            <th>Açıklama</th>
            <th>Orijinal Fiyat</th>
            <th>İndirimli Fiyat</th>
            <th>Stok Miktarı</th>
            <th>Satıcı</th>
            <?php if ($user_location && $user_location['latitude'] && $user_location['longitude']): ?>
                <th>Mesafe (km)</th>
            <?php endif; ?>
            <th>Resim</th>
            <th>İşlem</th>
        </tr>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td>
                    <a href="view_product_details.php?product_id=<?php echo $row['product_id']; ?>" class="clickable">
                        <?php echo htmlspecialchars($row['name']); ?>
                    </a>
                </td>
                <td><?php echo htmlspecialchars($row['description']); ?></td>
                <td><?php echo number_format($row['original_price'], 2); ?> TL</td>
                <td>
                    <?php echo ($row['discount_price'] !== null) 
                        ? number_format($row['discount_price'], 2) . " TL"
                        : "-"; ?>
                </td>
                <td><?php echo (int) $row['stock_quantity']; ?></td>
                <td>
                    <a href="view_seller_details.php?seller_id=<?php echo $row['seller_id']; ?>" class="clickable">
                        <?php echo htmlspecialchars($row['store_name']); ?>
                    </a>
                </td>
                <?php if ($user_location && $user_location['latitude'] && $user_location['longitude']): ?>
                    <td>
                        <?php 
                        if (isset($row['distance'])) {
                            echo number_format($row['distance'], 2) . " km";
                        } else {
                            echo "Mesafe hesaplanamadı";
                        }
                        ?>
                    </td>
                <?php endif; ?>
                <td>
                    <?php if ($row['url']): ?>
                        <img src="../../uploads/<?php echo htmlspecialchars($row['url']); ?>" width="100" alt="Ürün Resmi">
                    <?php else: ?>
                        Resim Yok
                    <?php endif; ?>
                </td>
                <td>
                    <form action="./wishlist_crud/add_to_wishlist.php" method="POST" style="display:inline;">
                        <input type="hidden" name="product_id" value="<?php echo $row['product_id']; ?>">
                        <button type="submit">İstek Listesine Ekle</button>
                    </form>
                    <form action="./cart_crud/add_to_cart.php" method="POST" style="display:inline;">
                        <input type="hidden" name="product_id" value="<?php echo $row['product_id']; ?>">
                        <button type="submit">Sepete Ekle</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>

    <button onclick="window.location.href='../../authentication/user_auth/dashboard_user.php'">Geri Dön</button>
</body>
</html>