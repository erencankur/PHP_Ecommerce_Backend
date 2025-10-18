<?php
include('../../../config.php');
session_start();

// API yanıtı için gerekli başlıkları ayarla
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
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

// Satıcının ürünlerini getir
$query = "SELECT p.*, c.name as category_name
          FROM PRODUCTS p
          LEFT JOIN CATEGORIES c ON p.category_id = c.category_id
          WHERE p.seller_id = ? AND p.deleted_at IS NULL
          ORDER BY p.created_at DESC";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $seller_id);
$stmt->execute();
$result = $stmt->get_result();

$products = [];
while ($row = $result->fetch_assoc()) {
    // Ürün resimlerini getir
    $images_query = "SELECT * FROM PRODUCT_IMAGES WHERE product_id = ? AND deleted_at IS NULL";
    $images_stmt = $mysqli->prepare($images_query);
    $images_stmt->bind_param("i", $row['product_id']);
    $images_stmt->execute();
    $images_result = $images_stmt->get_result();
    
    $images = [];
    while ($image = $images_result->fetch_assoc()) {
        $images[] = [
            'image_id' => $image['image_id'],
            'url' => $image['url'],
            'alt_text' => $image['alt_text']
        ];
    }
    $images_stmt->close();
    
    // Ürün özniteliklerini getir
    $attrs_query = "SELECT pav.*, ca.attribute_name 
                   FROM PRODUCT_ATTRIBUTE_VALUES pav
                   JOIN CATEGORY_ATTRIBUTES ca ON pav.attribute_id = ca.attribute_id
                   WHERE pav.product_id = ? AND pav.deleted_at IS NULL";
    $attrs_stmt = $mysqli->prepare($attrs_query);
    $attrs_stmt->bind_param("i", $row['product_id']);
    $attrs_stmt->execute();
    $attrs_result = $attrs_stmt->get_result();
    
    $attributes = [];
    while ($attr = $attrs_result->fetch_assoc()) {
        $attributes[] = [
            'pav_id' => $attr['pav_id'],
            'attribute_id' => $attr['attribute_id'],
            'attribute_name' => $attr['attribute_name'],
            'value' => $attr['value']
        ];
    }
    $attrs_stmt->close();
    
    // Ürün ve ilgili verileri ekle
    $products[] = [
        'product_id' => $row['product_id'],
        'name' => $row['name'],
        'description' => $row['description'],
        'original_price' => (float)$row['original_price'],
        'discount_price' => isset($row['discount_price']) ? (float)$row['discount_price'] : null,
        'stock_quantity' => (int)$row['stock_quantity'],
        'category_id' => (int)$row['category_id'],
        'category_name' => $row['category_name'],
        'created_at' => $row['created_at'],
        'updated_at' => $row['updated_at'],
        'images' => $images,
        'attributes' => $attributes
    ];
}
$stmt->close();

// Kategori listesini getir (yeni ürün ekleme için)
$categories_query = "SELECT category_id, name FROM CATEGORIES WHERE deleted_at IS NULL";
$categories_result = $mysqli->query($categories_query);
$categories = [];

while ($category = $categories_result->fetch_assoc()) {
    $categories[] = [
        'category_id' => (int)$category['category_id'],
        'name' => $category['name']
    ];
}

$response = [
    "status" => "success",
    "message" => "Ürünler başarıyla getirildi",
    "data" => [
        "products" => $products,
        "categories" => $categories,
        "count" => count($products),
        "actions" => [
            "create_product" => "create_product.php",
            "update_product" => "update_product.php",
            "delete_product" => "delete_product.php",
            "create_attributes" => "create_product_attributes.php",
            "back_to_dashboard" => "../../../authentication/seller_auth/dashboard_seller.php"
        ]
    ]
];

echo json_encode($response);
?>