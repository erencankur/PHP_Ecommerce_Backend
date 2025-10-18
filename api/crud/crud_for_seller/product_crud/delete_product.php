<?php
include('../../../config.php');
session_start();

// API yanıtı için gerekli başlıkları ayarla
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// OPTIONS isteği için yanıt ver ve çık (CORS için gerekli)
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Satıcı oturumunu kontrol et
if (!isset($_SESSION['seller_id'])) {
    $response = [
        "status" => "error",
        "message" => "Oturum açık değil.",
        "redirect" => "../../../authentication/seller_auth/login_seller.php"
    ];
    echo json_encode($response);
    exit();
}

$seller_id = $_SESSION['seller_id'];

// Ürün ID parametresini al (GET, POST veya DELETE)
$product_id = null;

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['product_id'])) {
    $product_id = (int)$_GET['product_id'];
} else if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $json_data = file_get_contents("php://input");
    $data = json_decode($json_data, true);
    
    if ($data && isset($data['product_id'])) {
        $product_id = (int)$data['product_id'];
    }
}

if (!$product_id) {
    $response = [
        "status" => "error",
        "message" => "Ürün ID parametresi gerekli."
    ];
    echo json_encode($response);
    exit();
}

// Ürünün satıcıya ait olduğunu kontrol et
$check_query = "SELECT * FROM PRODUCTS WHERE product_id = ? AND seller_id = ? AND deleted_at IS NULL";
$check_stmt = $mysqli->prepare($check_query);
$check_stmt->bind_param("is", $product_id, $seller_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows === 0) {
    $response = [
        "status" => "error",
        "message" => "Ürün bulunamadı veya bu ürüne erişim yetkiniz yok."
    ];
    echo json_encode($response);
    $check_stmt->close();
    exit();
}
$check_stmt->close();

// Ürünü mantıksal olarak sil (deleted_at alanını güncelle)
$delete_sql = "UPDATE PRODUCTS SET deleted_at = NOW() WHERE product_id = ? AND seller_id = ?";
$delete_stmt = $mysqli->prepare($delete_sql);
$delete_stmt->bind_param("is", $product_id, $seller_id);

if ($delete_stmt->execute()) {
    // İlişkili resimleri de mantıksal olarak sil
    $img_sql = "UPDATE PRODUCT_IMAGES SET deleted_at = NOW() WHERE product_id = ?";
    $img_stmt = $mysqli->prepare($img_sql);
    $img_stmt->bind_param("i", $product_id);
    $img_stmt->execute();
    $img_stmt->close();
    
    // İlişkili öznitelikleri de mantıksal olarak sil
    $attr_sql = "UPDATE PRODUCT_ATTRIBUTE_VALUES SET deleted_at = NOW() WHERE product_id = ?";
    $attr_stmt = $mysqli->prepare($attr_sql);
    $attr_stmt->bind_param("i", $product_id);
    $attr_stmt->execute();
    $attr_stmt->close();
    
    $response = [
        "status" => "success",
        "message" => "Ürün başarıyla silindi",
        "data" => [
            "product_id" => $product_id,
            "redirect" => "read_product.php"
        ]
    ];
} else {
    $response = [
        "status" => "error",
        "message" => "Ürün silinirken bir hata oluştu: " . $mysqli->error
    ];
}

$delete_stmt->close();
echo json_encode($response);
?>