<?php
include('../../../config.php');
session_start();

// API yanıtı için gerekli başlıkları ayarla
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, DELETE, OPTIONS");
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

// Sadece POST veya DELETE isteklerini kabul et
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    $response = [
        "status" => "error",
        "message" => "Sadece POST veya DELETE istekleri kabul edilir."
    ];
    echo json_encode($response);
    exit();
}

// İstek verilerini al
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    // JSON verisini al
    $input_data = json_decode(file_get_contents("php://input"), true);
    
    // URL'den parametreleri al
    if (!$input_data && isset($_GET['review_id'])) {
        $input_data = [
            'review_id' => $_GET['review_id']
        ];
    }
} else {
    // POST verilerini al
    $input_data = $_POST;
    
    // JSON verisi de olabilir
    if (empty($input_data)) {
        $json_data = file_get_contents("php://input");
        $input_data = json_decode($json_data, true);
    }
}

// Gerekli alanların varlığını kontrol et
$review_id = $input_data['review_id'] ?? null;

if (!$review_id) {
    $response = [
        "status" => "error",
        "message" => "Değerlendirme ID parametresi gereklidir."
    ];
    echo json_encode($response);
    exit();
}

// Değerlendirmenin kullanıcıya ait olup olmadığını kontrol et
$check_query = "SELECT r.*, p.seller_id, p.product_id, p.name as product_name
               FROM REVIEWS r
               JOIN PRODUCTS p ON r.product_id = p.product_id
               WHERE r.review_id = ? AND r.user_id = ? AND r.deleted_at IS NULL";
$check_stmt = $mysqli->prepare($check_query);
$check_stmt->bind_param("is", $review_id, $user_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();
$review = $check_result->fetch_assoc();
$check_stmt->close();

if (!$review) {
    $response = [
        "status" => "error",
        "message" => "Bu değerlendirmeyi silme yetkiniz yok veya değerlendirme bulunamadı."
    ];
    echo json_encode($response);
    exit();
}

$product_id = $review['product_id'];
$seller_id = $review['seller_id'];

// Değerlendirmeyi soft delete yap
$delete_query = "UPDATE REVIEWS SET deleted_at = CURRENT_TIMESTAMP WHERE review_id = ?";
$delete_stmt = $mysqli->prepare($delete_query);
$delete_stmt->bind_param("i", $review_id);
$delete_result = $delete_stmt->execute();
$delete_stmt->close();

if ($delete_result) {
    // Satıcının ortalama puanını güncelle
    $avg_rating = updateSellerRating($mysqli, $seller_id);
    
    $response = [
        "status" => "success",
        "message" => "Değerlendirmeniz başarıyla silindi.",
        "data" => [
            "review_id" => (int)$review_id,
            "product_id" => (int)$product_id,
            "product_name" => $review['product_name'],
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
        "message" => "Değerlendirme silinirken bir hata oluştu: " . $mysqli->error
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