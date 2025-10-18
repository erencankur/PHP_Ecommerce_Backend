<?php
include('../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../authentication/user_auth/login_user.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = $_GET['product_id'] ?? null;

if (!$product_id) {
    echo "Geçersiz ürün!";
    exit();
}

// Ürün bilgilerini getir
$query = "SELECT p.*, s.store_name, s.seller_id 
          FROM PRODUCTS p
          JOIN SELLERS s ON p.seller_id = s.seller_id
          WHERE p.product_id = ? AND p.deleted_at IS NULL";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if (!$product) {
    echo "Ürün bulunamadı!";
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

// Ürün değerlendirmelerini getir
$query = "SELECT r.*, u.first_name, u.last_name 
          FROM REVIEWS r
          JOIN USERS u ON r.user_id = u.user_id
          WHERE r.product_id = ? AND r.deleted_at IS NULL
          ORDER BY r.created_at DESC";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$reviews = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Kullanıcının bu ürün için daha önce yorum yapıp yapmadığını kontrol et
$query = "SELECT review_id FROM REVIEWS 
          WHERE product_id = ? AND user_id = ? AND deleted_at IS NULL";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("is", $product_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$userHasReviewed = $result->num_rows > 0;
$review_id = $result->fetch_assoc()['review_id'] ?? null;
$stmt->close();
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - Ürün Detayları</title>
    <style>
        .product-images {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .product-images img {
            max-width: 200px;
            border: 1px solid #ddd;
        }
        .review {
            margin-bottom: 15px;
            padding: 10px;
            border: 1px solid #eee;
        }
        .review-form {
            margin: 20px 0;
            padding: 15px;
            border: 1px solid #ddd;
            background-color: #f9f9f9;
        }
        .star-rating {
            margin: 10px 0;
        }
        .star-rating input {
            display: none;
        }
        .star-rating label {
            font-size: 25px;
            color: #ddd;
            cursor: pointer;
        }
        .star-rating input:checked ~ label {
            color: #ffcc00;
        }
        .star-rating label:hover,
        .star-rating label:hover ~ label {
            color: #ffcc00;
        }
    </style>
</head>
<body>
    <h1><?php echo htmlspecialchars($product['name']); ?></h1>
    
    <div class="product-images">
        <?php if (!empty($images)): ?>
            <?php foreach ($images as $image): ?>
                <img src="../../uploads/<?php echo htmlspecialchars($image['url']); ?>" alt="Ürün Resmi">
            <?php endforeach; ?>
        <?php else: ?>
            <p>Ürün resmi bulunmamaktadır.</p>
        <?php endif; ?>
    </div>
    
    <h2>Ürün Bilgileri</h2>
    <p><strong>Açıklama:</strong> <?php echo htmlspecialchars($product['description']); ?></p>
    <p><strong>Orijinal Fiyat:</strong> <?php echo number_format($product['original_price'], 2); ?> TL</p>
    
    <?php if ($product['discount_price']): ?>
        <p><strong>İndirimli Fiyat:</strong> <?php echo number_format($product['discount_price'], 2); ?> TL</p>
        <p><strong>Tasarruf:</strong> <?php echo number_format($product['original_price'] - $product['discount_price'], 2); ?> TL (<?php echo round((($product['original_price'] - $product['discount_price']) / $product['original_price']) * 100); ?>%)</p>
    <?php endif; ?>
    
    <p><strong>Stok Durumu:</strong> <?php echo $product['stock_quantity'] > 0 ? 'Stokta var (' . $product['stock_quantity'] . ')' : 'Stokta yok'; ?></p>
    <p><strong>Satıcı:</strong> <a href="view_seller_details.php?seller_id=<?php echo $product['seller_id']; ?>"><?php echo htmlspecialchars($product['store_name']); ?></a></p>
    
    <?php if (!empty($attributes)): ?>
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
    <?php endif; ?>
    
    <h2>İşlemler</h2>
    <form action="./wishlist_crud/add_to_wishlist.php" method="POST" style="display:inline;">
        <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
        <button type="submit">İstek Listesine Ekle</button>
    </form>
    
    <form action="./cart_crud/add_to_cart.php" method="POST" style="display:inline;">
        <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
        <button type="submit">Sepete Ekle</button>
    </form>
    
    <h2>Değerlendirmeler</h2>
    
    <?php if (!$userHasReviewed): ?>
        <div class="review-form">
            <h3>Ürünü Değerlendir</h3>
            
            <form action="review_crud/add_review.php" method="POST">
                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                <input type="hidden" name="seller_id" value="<?php echo $product['seller_id']; ?>">
                
                <div class="star-rating">
                    <p><strong>Puanınız:</strong></p>
                    <input type="radio" id="star5" name="rating" value="5" required>
                    <label for="star5">★</label>
                    <input type="radio" id="star4" name="rating" value="4">
                    <label for="star4">★</label>
                    <input type="radio" id="star3" name="rating" value="3">
                    <label for="star3">★</label>
                    <input type="radio" id="star2" name="rating" value="2">
                    <label for="star2">★</label>
                    <input type="radio" id="star1" name="rating" value="1">
                    <label for="star1">★</label>
                </div>
                
                <div>
                    <label for="comment"><strong>Yorumunuz:</strong></label><br>
                    <textarea id="comment" name="comment" rows="4" cols="50" required></textarea>
                </div>
                
                <button type="submit">Değerlendirmeyi Gönder</button>
            </form>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($reviews)): ?>
        <?php foreach ($reviews as $review): ?>
            <div class="review">
                <p><strong>Puan:</strong> 
                    <?php 
                    for ($i = 1; $i <= 5; $i++) {
                        echo $i <= $review['rating'] ? '★' : '☆';
                    }
                    ?> 
                    (<?php echo $review['rating']; ?>/5)
                </p>
                <p><strong>Yorum:</strong> <?php echo htmlspecialchars($review['comment']); ?></p>
                <p><strong>Değerlendiren:</strong> <?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></p>
                <p><small>Tarih: <?php echo date('d.m.Y H:i', strtotime($review['created_at'])); ?></small></p>
                
                <?php if ($review['user_id'] === $user_id): ?>
                    <div class="review-actions">
                        <a href="review_crud/update_review.php?review_id=<?php echo $review['review_id']; ?>&product_id=<?php echo $product_id; ?>">Düzenle</a>
                        
                        <form action="review_crud/delete_review.php" method="POST" style="display:inline;">
                            <input type="hidden" name="review_id" value="<?php echo $review['review_id']; ?>">
                            <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                            <button type="submit" onclick="return confirm('Değerlendirmenizi silmek istediğinize emin misiniz?')">Sil</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>Bu ürün için henüz değerlendirme yapılmamış.</p>
    <?php endif; ?>
    
    <br>
    <button onclick="window.location.href='view_all_products.php'">Ürün Listesine Dön</button>
</body>
</html> 