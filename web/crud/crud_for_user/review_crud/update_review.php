<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../authentication/user_auth/login_user.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$review_id = $_POST['review_id'] ?? $_GET['review_id'] ?? null;
$product_id = $_POST['product_id'] ?? $_GET['product_id'] ?? null;

// Form gönderilmiş mi kontrol et
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rating']) && isset($_POST['comment'])) {
    $rating = $_POST['rating'];
    $comment = $_POST['comment'];
    
    // Rating değerinin 1-5 arasında olduğunu kontrol et
    if ($rating < 1 || $rating > 5) {
        echo "Geçersiz puan! Puan 1 ile 5 arasında olmalıdır.";
        exit();
    }
    
    // Değerlendirmenin kullanıcıya ait olup olmadığını kontrol et
    $query = "SELECT r.*, p.seller_id, p.product_id 
              FROM REVIEWS r
              JOIN PRODUCTS p ON r.product_id = p.product_id
              WHERE r.review_id = ? AND r.user_id = ? AND r.deleted_at IS NULL";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("is", $review_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $review = $result->fetch_assoc();
    $stmt->close();
    
    if (!$review) {
        echo "Bu değerlendirmeyi düzenleme yetkiniz yok veya değerlendirme bulunamadı!";
        exit();
    }
    
    $product_id = $review['product_id'];
    $seller_id = $review['seller_id'];
    
    // Değerlendirmeyi güncelle
    $query = "UPDATE REVIEWS SET rating = ?, comment = ?, updated_at = CURRENT_TIMESTAMP WHERE review_id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("isi", $rating, $comment, $review_id);
    $result = $stmt->execute();
    $stmt->close();
    
    if ($result) {
        // Satıcının ortalama puanını güncelle
        updateSellerRating($mysqli, $seller_id);
        
        header("Location: ../view_product_details.php?product_id=$product_id");
        exit();
    } else {
        echo "Değerlendirme güncellenirken bir hata oluştu. Lütfen tekrar deneyin.";
    }
} else {
    // Değerlendirme bilgilerini getir
    if (!$review_id || !$product_id) {
        echo "Geçersiz istek!";
        exit();
    }
    
    $query = "SELECT r.*, p.name as product_name, p.seller_id 
              FROM REVIEWS r
              JOIN PRODUCTS p ON r.product_id = p.product_id
              WHERE r.review_id = ? AND r.user_id = ? AND r.deleted_at IS NULL";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("is", $review_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $review = $result->fetch_assoc();
    $stmt->close();
    
    if (!$review) {
        echo "Bu değerlendirmeyi düzenleme yetkiniz yok veya değerlendirme bulunamadı!";
        exit();
    }
}

// Satıcının ortalama puanını hesaplayan ve güncelleyen fonksiyon
function updateSellerRating($mysqli, $seller_id) {
    // Satıcının tüm ürünlerine yapılan yorumların ortalama puanını hesapla
    $query = "SELECT AVG(r.rating) as avg_rating 
              FROM REVIEWS r
              JOIN PRODUCTS p ON r.product_id = p.product_id
              WHERE p.seller_id = ? AND r.deleted_at IS NULL";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("s", $seller_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $avg_rating = $result->fetch_assoc()['avg_rating'];
    $stmt->close();
    
    // Eğer hiç değerlendirme yoksa, ortalama puanı NULL olarak ayarla
    if ($avg_rating === null) {
        $avg_rating = 0;
    }
    
    // Satıcının puanını güncelle
    $query = "UPDATE SELLERS SET rating = ? WHERE seller_id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("ds", $avg_rating, $seller_id);
    $stmt->execute();
    $stmt->close();
    
    return $avg_rating;
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Değerlendirme Düzenle</title>
    <style>
        .star-rating {
            margin: 15px 0;
        }
        .star-rating input {
            display: none;
        }
        .star-rating label {
            font-size: 30px;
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
        .star-rating input:checked + label:hover,
        .star-rating input:checked ~ label:hover,
        .star-rating label:hover ~ input:checked ~ label,
        .star-rating input:checked ~ label:hover ~ label {
            color: #ffcc00;
        }
    </style>
</head>
<body>
    <h1>Değerlendirme Düzenle</h1>
    <h2><?php echo htmlspecialchars($review['product_name']); ?></h2>
    
    <form action="update_review.php" method="POST">
        <input type="hidden" name="review_id" value="<?php echo $review_id; ?>">
        <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
        
        <div class="star-rating">
            <p><strong>Puanınız:</strong></p>
            <input type="radio" id="star5" name="rating" value="5" <?php echo $review['rating'] == 5 ? 'checked' : ''; ?> required>
            <label for="star5">★</label>
            <input type="radio" id="star4" name="rating" value="4" <?php echo $review['rating'] == 4 ? 'checked' : ''; ?>>
            <label for="star4">★</label>
            <input type="radio" id="star3" name="rating" value="3" <?php echo $review['rating'] == 3 ? 'checked' : ''; ?>>
            <label for="star3">★</label>
            <input type="radio" id="star2" name="rating" value="2" <?php echo $review['rating'] == 2 ? 'checked' : ''; ?>>
            <label for="star2">★</label>
            <input type="radio" id="star1" name="rating" value="1" <?php echo $review['rating'] == 1 ? 'checked' : ''; ?>>
            <label for="star1">★</label>
        </div>
        
        <div>
            <label for="comment"><strong>Yorumunuz:</strong></label><br>
            <textarea id="comment" name="comment" rows="4" cols="50" required><?php echo htmlspecialchars($review['comment']); ?></textarea>
        </div>
        
        <button type="submit">Değerlendirmeyi Güncelle</button>
        <button type="button" onclick="window.location.href='../view_product_details.php?product_id=<?php echo $product_id; ?>'">İptal</button>
    </form>
</body>
</html> 