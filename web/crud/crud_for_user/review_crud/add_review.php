<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../authentication/user_auth/login_user.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = $_POST['product_id'] ?? null;
$seller_id = $_POST['seller_id'] ?? null;
$rating = $_POST['rating'] ?? null;
$comment = $_POST['comment'] ?? null;

// Gerekli alanların kontrolü
if (!$product_id || !$rating || !$comment) {
    echo "Eksik bilgi! Lütfen tüm alanları doldurun.";
    exit();
}

// Rating değerinin 1-5 arasında olduğunu kontrol et
if ($rating < 1 || $rating > 5) {
    echo "Geçersiz puan! Puan 1 ile 5 arasında olmalıdır.";
    exit();
}

// Kullanıcının bu ürün için daha önce yorum yapıp yapmadığını kontrol et
$query = "SELECT review_id FROM REVIEWS 
          WHERE product_id = ? AND user_id = ? AND deleted_at IS NULL";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("is", $product_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$userHasReviewed = $result->num_rows > 0;
$stmt->close();

if ($userHasReviewed) {
    echo "Bu ürün için zaten bir değerlendirme yapmışsınız.";
    exit();
}

// Değerlendirmeyi veritabanına ekle
$query = "INSERT INTO REVIEWS (product_id, user_id, rating, comment) 
          VALUES (?, ?, ?, ?)";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("isis", $product_id, $user_id, $rating, $comment);
$result = $stmt->execute();
$stmt->close();

if ($result) {
    // Satıcının ortalama puanını güncelle
    updateSellerRating($mysqli, $seller_id);
    
    header("Location: ../view_product_details.php?product_id=$product_id");
    exit();
} else {
    echo "Değerlendirme eklenirken bir hata oluştu. Lütfen tekrar deneyin.";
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