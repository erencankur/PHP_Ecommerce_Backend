<?php
include('../../../config.php');
session_start();

// API yanıtı için gerekli başlıkları ayarla
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// OPTIONS isteği için yanıt ver ve çık (CORS için gerekli)
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Kullanıcı oturumunu kontrol et
if (!isset($_SESSION['user_id'])) {
    $response = [
        "status" => "error",
        "message" => "Oturum açık değil.",
        "redirect" => "../../../../authentication/user_auth/login_user.php"
    ];
    echo json_encode($response);
    exit();
}

$user_id = $_SESSION['user_id'];

// Sadece POST isteklerini kabul et
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response = [
        "status" => "error",
        "message" => "Sadece POST istekleri kabul edilir."
    ];
    echo json_encode($response);
    exit();
}

// JSON verisini al
$input_data = json_decode(file_get_contents("php://input"), true);

// Eğer JSON veri alınamazsa form verilerini kontrol et
if (!$input_data) {
    $input_data = $_POST;
}

// Gerekli alanların varlığını kontrol et
$product_id = $input_data['product_id'] ?? null;
$seller_id = $input_data['seller_id'] ?? null;
$rating = $input_data['rating'] ?? null;
$comment = $input_data['comment'] ?? null;

if (!$product_id || !$rating || !$comment) {
    $response = [
        "status" => "error",
        "message" => "Eksik bilgi! Ürün ID, puan ve yorum alanları zorunludur."
    ];
    echo json_encode($response);
    exit();
}

// Rating değerinin 1-5 arasında olduğunu kontrol et
if ($rating < 1 || $rating > 5) {
    $response = [
        "status" => "error",
        "message" => "Geçersiz puan! Puan 1 ile 5 arasında olmalıdır."
    ];
    echo json_encode($response);
    exit();
}

// Ürünün varlığını kontrol et
$product_check_query = "SELECT p.*, s.seller_id FROM PRODUCTS p 
                       JOIN SELLERS s ON p.seller_id = s.seller_id 
                       WHERE p.product_id = ? AND p.deleted_at IS NULL";
$product_check_stmt = $mysqli->prepare($product_check_query);
$product_check_stmt->bind_param("i", $product_id);
$product_check_stmt->execute();
$product_result = $product_check_stmt->get_result();
$product = $product_result->fetch_assoc();
$product_check_stmt->close();

if (!$product) {
    $response = [
        "status" => "error",
        "message" => "Ürün bulunamadı."
    ];
    echo json_encode($response);
    exit();
}

// Seller ID kullanıcı tarafından verilmediyse, ürün bilgisinden al
if (!$seller_id) {
    $seller_id = $product['seller_id'];
}

// Kullanıcının bu ürün için daha önce yorum yapıp yapmadığını kontrol et
$check_query = "SELECT review_id FROM REVIEWS 
                WHERE product_id = ? AND user_id = ? AND deleted_at IS NULL";
$check_stmt = $mysqli->prepare($check_query);
$check_stmt->bind_param("is", $product_id, $user_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();
$user_has_reviewed = $check_result->num_rows > 0;
$check_stmt->close();

if ($user_has_reviewed) {
    $response = [
        "status" => "error",
        "message" => "Bu ürün için zaten bir değerlendirme yapmışsınız.",
        "redirect" => "../../crud_for_user/view_product_details.php?product_id=" . $product_id
    ];
    echo json_encode($response);
    exit();
}

// Değerlendirmeyi veritabanına ekle
$insert_query = "INSERT INTO REVIEWS (product_id, user_id, rating, comment) 
                VALUES (?, ?, ?, ?)";
$insert_stmt = $mysqli->prepare($insert_query);
$insert_stmt->bind_param("isds", $product_id, $user_id, $rating, $comment);
$insert_result = $insert_stmt->execute();
$review_id = $insert_result ? $mysqli->insert_id : null;
$insert_stmt->close();

if ($insert_result) {
    // Satıcının ortalama puanını güncelle
    $avg_rating = updateSellerRating($mysqli, $seller_id);
    
    $response = [
        "status" => "success",
        "message" => "Değerlendirmeniz başarıyla eklendi.",
        "data" => [
            "review_id" => $review_id,
            "product_id" => $product_id,
            "user_id" => $user_id,
            "rating" => (float)$rating,
            "comment" => $comment,
            "created_at" => date("Y-m-d H:i:s"),
            "seller" => [
                "seller_id" => $seller_id,
                "updated_rating" => $avg_rating
            ],
            "redirect" => "../../crud_for_user/view_product_details.php?product_id=" . $product_id
        ]
    ];
} else {
    $response = [
        "status" => "error",
        "message" => "Değerlendirme eklenirken bir hata oluştu: " . $mysqli->error
    ];
}

echo json_encode($response);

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
    
    // Eğer hiç değerlendirme yoksa, ortalama puanı 0 olarak ayarla
    if ($avg_rating === null) {
        $avg_rating = 0;
    }
    
    // Satıcının puanını güncelle
    $query = "UPDATE SELLERS SET rating = ? WHERE seller_id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("ds", $avg_rating, $seller_id);
    $stmt->execute();
    $stmt->close();
    
    return round($avg_rating, 2);
}
?>