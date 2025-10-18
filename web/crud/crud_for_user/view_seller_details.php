<?php
include('../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../authentication/user_auth/login_user.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$seller_id = $_GET['seller_id'] ?? null;

if (!$seller_id) {
    echo "Geçersiz satıcı!";
    exit();
}

// Satıcı bilgilerini getir
$query = "SELECT * FROM SELLERS WHERE seller_id = ? AND deleted_at IS NULL";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $seller_id);
$stmt->execute();
$result = $stmt->get_result();
$seller = $result->fetch_assoc();
$stmt->close();

if (!$seller) {
    echo "Satıcı bulunamadı!";
    exit();
}

// Satıcının adres bilgilerini getir
$query = "SELECT * FROM ADDRESSES WHERE owner_id = ? AND owner_type = 'SELLER' AND deleted_at IS NULL";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $seller_id);
$stmt->execute();
$result = $stmt->get_result();
$addresses = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Kullanıcının konum bilgilerini al
$user_location_sql = "SELECT latitude, longitude FROM ADDRESSES WHERE owner_id = ? AND owner_type = 'USER' AND deleted_at IS NULL LIMIT 1";
$user_location_stmt = $mysqli->prepare($user_location_sql);
$user_location_stmt->bind_param("s", $user_id);
$user_location_stmt->execute();
$user_location_result = $user_location_stmt->get_result();
$user_location = $user_location_result->fetch_assoc();
$user_location_stmt->close();

// Satıcının ürünlerini getir
$query = "SELECT p.product_id, p.name, p.original_price, p.discount_price, p.stock_quantity, MAX(pi.url) AS url
          FROM PRODUCTS p
          LEFT JOIN PRODUCT_IMAGES pi ON p.product_id = pi.product_id
          WHERE p.seller_id = ? AND p.deleted_at IS NULL
          GROUP BY p.product_id, p.name, p.original_price, p.discount_price, p.stock_quantity
          ORDER BY p.created_at DESC";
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
    <title><?php echo htmlspecialchars($seller['store_name']); ?> - Satıcı Bilgileri</title>
    <style>
        .seller-info {
            margin-bottom: 20px;
        }
        .address-card {
            margin-bottom: 15px;
            padding: 10px;
            border: 1px solid #eee;
        }
        .product-list {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        .product-card {
            width: 200px;
            padding: 10px;
            border: 1px solid #ddd;
        }
        .product-card img {
            max-width: 100%;
        }
        .message-button {
            display: inline-block;
            margin-top: 10px;
            padding: 8px 15px;
            background-color: #2ecc71;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <h1><?php echo htmlspecialchars($seller['store_name']); ?></h1>
    
    <div class="seller-info">
        <p><strong>Açıklama:</strong> <?php echo htmlspecialchars($seller['description'] ?? 'Açıklama bulunmamaktadır.'); ?></p>
        <p><strong>Puan:</strong> <?php echo $seller['rating'] ? $seller['rating'] . '/5' : 'Henüz puanlanmamış'; ?></p>
        <p><strong>Resmi İsim:</strong> <?php echo htmlspecialchars($seller['official_name'] ?? 'Belirtilmemiş'); ?></p>
        <p><strong>Destek Hattı:</strong> <?php echo htmlspecialchars($seller['support_line'] ?? 'Belirtilmemiş'); ?></p>
        
        <a href="../message_crud/chat.php?receiver_id=<?php echo $seller_id; ?>" class="message-button">Mesaj Gönder</a>
    </div>
    
    <?php if (!empty($addresses)): ?>
        <h2>Adres Bilgileri</h2>
        <?php foreach ($addresses as $address): ?>
            <div class="address-card">
                <p><strong>Adres:</strong> <?php echo htmlspecialchars($address['full_address'] ?? ''); ?></p>
                
                <?php if ($user_location && $user_location['latitude'] && $user_location['longitude'] && $address['latitude'] && $address['longitude']): ?>
                    <?php
                        // Haversine formülü ile mesafe hesaplama
                        $earth_radius = 6371; // km
                        $lat1 = deg2rad($user_location['latitude']);
                        $lon1 = deg2rad($user_location['longitude']);
                        $lat2 = deg2rad($address['latitude']);
                        $lon2 = deg2rad($address['longitude']);
                        
                        $dlat = $lat2 - $lat1;
                        $dlon = $lon2 - $lon1;
                        
                        $a = sin($dlat/2) * sin($dlat/2) + cos($lat1) * cos($lat2) * sin($dlon/2) * sin($dlon/2);
                        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
                        $distance = $earth_radius * $c;
                    ?>
                    <p><strong>Mesafe:</strong> <?php echo number_format($distance, 2); ?> km</p>
                    <p>
                        <a href="https://www.google.com/maps?q=<?php echo $address['latitude']; ?>,<?php echo $address['longitude']; ?>" target="_blank">
                            Haritada Göster
                        </a>
                    </p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>Bu satıcı için adres bilgisi bulunmamaktadır.</p>
    <?php endif; ?>
    
    <h2>Satıcının Ürünleri</h2>
    <?php if (!empty($products)): ?>
        <div class="product-list">
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <?php if ($product['url']): ?>
                        <img src="../../uploads/<?php echo htmlspecialchars($product['url']); ?>" alt="Ürün Resmi">
                    <?php else: ?>
                        <div style="height: 100px; background: #eee; display: flex; align-items: center; justify-content: center;">
                            Resim Yok
                        </div>
                    <?php endif; ?>
                    
                    <h3>
                        <a href="view_product_details.php?product_id=<?php echo $product['product_id']; ?>">
                            <?php echo htmlspecialchars($product['name']); ?>
                        </a>
                    </h3>
                    
                    <p><strong>Fiyat:</strong> 
                        <?php if ($product['discount_price']): ?>
                            <span style="text-decoration: line-through;"><?php echo number_format($product['original_price'], 2); ?> TL</span>
                            <span style="color: red;"><?php echo number_format($product['discount_price'], 2); ?> TL</span>
                        <?php else: ?>
                            <?php echo number_format($product['original_price'], 2); ?> TL
                        <?php endif; ?>
                    </p>
                    
                    <p><strong>Stok:</strong> <?php echo (int) $product['stock_quantity']; ?></p>
                    
                    <form action="./cart_crud/add_to_cart.php" method="POST">
                        <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                        <button type="submit">Sepete Ekle</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
        
        <p>
            <a href="view_all_products.php?seller_id=<?php echo $seller_id; ?>">
                Bu satıcının tüm ürünlerini görüntüle
            </a>
        </p>
    <?php else: ?>
        <p>Bu satıcının henüz ürünü bulunmamaktadır.</p>
    <?php endif; ?>
    
    <br>
    <button onclick="window.location.href='view_all_products.php'">Geri Dön</button>
</body>
</html> 