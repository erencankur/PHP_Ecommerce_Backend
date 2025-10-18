<?php
include('../../../config.php');
session_start();

// API yanıtı için gerekli başlıkları ayarla
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS");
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

// GET isteği - değerlendirme bilgilerini getir
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $review_id = isset($_GET['review_id']) ? (int)$_GET['review_id'] : null;
    
    if (!$review_id) {
        $response = [
            "status" => "error",
            "message" => "Değerlendirme ID parametresi gereklidir."
        ];
        echo json_encode($response);
        exit();
    }
    
    $query = "SELECT r.*, p.name as product_name, p.product_id, p.seller_id 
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
        $response = [
            "status" => "error",
            "message" => "Bu değerlendirmeyi düzenleme yetkiniz yok veya değerlendirme bulunamadı."
        ];
        echo json_encode($response);
        exit();
    }
    
    $response = [
        "status" => "success",
        "message" => "Değerlendirme bilgileri başarıyla getirildi",
        "data" => [
            "review" => [
                "review_id" => (int)$review['review_id'],
                "rating" => (int)$review['rating'],
                "comment" => $review['comment'],
                "created_at" => $review['created_at'],
                "updated_at" => $review['updated_at']
            ],
            "product" => [
                "product_id" => (int)$review['product_id'],
                "product_name" => $review['product_name'],
                "seller_id" => $review['seller_id']
            ],
            "form_schema" => [
                "rating" => [
                    "type" => "rating",
                    "label" => "Puanınız",
                    "min" => 1,
                    "max" => 5,
                    "required" => true,
                    "value" => (int)$review['rating']
                ],
                "comment" => [
                    "type" => "textarea",
                    "label" => "Yorumunuz",
                    "required" => true,
                    "value" => $review['comment']
                ]
            ],
            "actions" => [
                "submit" => "update_review.php",
                "delete" => "delete_review.php",
                "cancel" => "../../crud_for_user/view_product_details.php?product_id=" . $review['product_id']
            ]
        ]
    ];
    
    echo json_encode($response);
    exit();
}

// POST veya PUT isteği - değerlendirmeyi güncelle
if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'PUT') {
    // JSON verisini al
    $input_data = json_decode(file_get_contents("php://input"), true);
    
    // Eğer JSON veri alınamazsa form verilerini kontrol et
    if (!$input_data) {
        $input_data = $_POST;
    }
    
    // Gerekli alanların varlığını kontrol et
    $review_id = $input_data['review_id'] ?? null;
    $rating = $input_data['rating'] ?? null;
    $comment = $input_data['comment'] ?? null;
    
    if (!$review_id || !$rating || !$comment) {
        $response = [
            "status" => "error",
            "message" => "Eksik bilgi! Değerlendirme ID, puan ve yorum alanları zorunludur."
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
            "message" => "Bu değerlendirmeyi düzenleme yetkiniz yok veya değerlendirme bulunamadı."
        ];
        echo json_encode($response);
        exit();
    }
    
    $product_id = $review['product_id'];
    $seller_id = $review['seller_id'];
    
    // Değerlendirmeyi güncelle
    $update_query = "UPDATE REVIEWS SET rating = ?, comment = ?, updated_at = CURRENT_TIMESTAMP WHERE review_id = ?";
    $update_stmt = $mysqli->prepare($update_query);
    $update_stmt->bind_param("isi", $rating, $comment, $review_id);
    $update_result = $update_stmt->execute();
    $update_stmt->close();
    
    if ($update_result) {
        // Satıcının ortalama puanını güncelle
        $avg_rating = updateSellerRating($mysqli, $seller_id);
        
        $response = [
            "status" => "success",
            "message" => "Değerlendirmeniz başarıyla güncellendi.",
            "data" => [
                "review" => [
                    "review_id" => (int)$review_id,
                    "product_id" => (int)$product_id,
                    "rating" => (float)$rating,
                    "comment" => $comment,
                    "updated_at" => date("Y-m-d H:i:s")
                ],
                "product" => [
                    "product_id" => (int)$product_id,
                    "product_name" => $review['product_name']
                ],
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
            "message" => "Değerlendirme güncellenirken bir hata oluştu: " . $mysqli->error
        ];
    }
    
    echo json_encode($response);
    exit();
}

// Desteklenmeyen metot için yanıt
$response = [
    "status" => "error",
    "message" => "Desteklenmeyen HTTP metodu. GET, POST veya PUT kullanın."
];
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