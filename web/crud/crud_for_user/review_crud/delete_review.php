<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../authentication/user_auth/login_user.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$review_id = $_POST['review_id'] ?? null;
$product_id = $_POST['product_id'] ?? null;

if (!$review_id || !$product_id) {
    echo "Geçersiz istek!";
    exit();
}

// Değerlendirmenin kullanıcıya ait olup olmadığını kontrol et
$query = "SELECT r.*, p.seller_id 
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
    echo "Bu değerlendirmeyi silme yetkiniz yok veya değerlendirme bulunamadı!";
    exit();
}

$seller_id = $review['seller_id'];

// Değerlendirmeyi soft delete yap
$query = "UPDATE REVIEWS SET deleted_at = CURRENT_TIMESTAMP WHERE review_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $review_id);
$result = $stmt->execute();
$stmt->close();

if ($result) {
    // Satıcının ortalama puanını güncelle
    updateSellerRating($mysqli, $seller_id);
    
    header("Location: ../view_product_details.php?product_id=$product_id");
    exit();
} else {
    echo "Değerlendirme silinirken bir hata oluştu. Lütfen tekrar deneyin.";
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