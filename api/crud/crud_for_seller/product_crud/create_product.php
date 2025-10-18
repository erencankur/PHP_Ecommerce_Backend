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

// Sadece POST isteklerini kabul et
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response = [
        "status" => "error",
        "message" => "Sadece POST istekleri kabul edilir."
    ];
    echo json_encode($response);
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

// JSON verisini al
$json_data = file_get_contents("php://input");
$data = json_decode($json_data, true);

// JSON verisi geçerli mi kontrol et
if (!$data) {
    $response = [
        "status" => "error",
        "message" => "Geçersiz JSON verisi."
    ];
    echo json_encode($response);
    exit();
}

// Gerekli alanları kontrol et
$required_fields = ['name', 'original_price', 'category_id'];
foreach ($required_fields as $field) {
    if (!isset($data[$field]) || empty($data[$field])) {
        $response = [
            "status" => "error",
            "message" => "Lütfen tüm gerekli alanları doldurun: $field eksik."
        ];
        echo json_encode($response);
        exit();
    }
}

// Verileri hazırla
$name = $data['name'];
$description = $data['description'] ?? '';
$original_price = (float)$data['original_price'];
$discount_price = isset($data['discount_price']) && !empty($data['discount_price']) ? (float)$data['discount_price'] : null;
$stock_quantity = isset($data['stock_quantity']) ? (int)$data['stock_quantity'] : 0;
$category_id = (int)$data['category_id'];

// Ürünü veritabanına ekle
$sql = "INSERT INTO PRODUCTS (name, description, original_price, discount_price, stock_quantity, category_id, seller_id) 
        VALUES (?, ?, ?, ?, ?, ?, ?)";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("ssddiis", $name, $description, $original_price, $discount_price, $stock_quantity, $category_id, $seller_id);

if ($stmt->execute()) {
    $product_id = $mysqli->insert_id;
    
    // Ürün resimleri varsa ekle
    $images = [];
    if (isset($data['images']) && is_array($data['images'])) {
        foreach ($data['images'] as $image) {
            if (isset($image['url']) && !empty($image['url'])) {
                $img_url = $image['url'];
                $img_alt = $image['alt_text'] ?? '';
                
                $img_sql = "INSERT INTO PRODUCT_IMAGES (product_id, url, alt_text) VALUES (?, ?, ?)";
                $img_stmt = $mysqli->prepare($img_sql);
                $img_stmt->bind_param("iss", $product_id, $img_url, $img_alt);
                
                if ($img_stmt->execute()) {
                    $images[] = [
                        'image_id' => $mysqli->insert_id,
                        'url' => $img_url,
                        'alt_text' => $img_alt
                    ];
                }
                $img_stmt->close();
            }
        }
    }
    
    $response = [
        "status" => "success",
        "message" => "Ürün başarıyla eklendi",
        "data" => [
            "product_id" => $product_id,
            "name" => $name,
            "description" => $description,
            "original_price" => $original_price,
            "discount_price" => $discount_price,
            "stock_quantity" => $stock_quantity,
            "category_id" => $category_id,
            "seller_id" => $seller_id,
            "images" => $images,
            "redirect" => "read_product.php",
            "add_attributes" => "create_product_attributes.php?product_id=" . $product_id
        ]
    ];
} else {
    $response = [
        "status" => "error",
        "message" => "Ürün eklenirken bir hata oluştu: " . $mysqli->error
    ];
}

$stmt->close();
echo json_encode($response);
?>