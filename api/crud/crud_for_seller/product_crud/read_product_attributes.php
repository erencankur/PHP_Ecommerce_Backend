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

// Ürün ID parametresini kontrol et
if (!isset($_GET['product_id'])) {
    $response = [
        "status" => "error",
        "message" => "Ürün ID parametresi gerekli."
    ];
    echo json_encode($response);
    exit();
}

$product_id = (int)$_GET['product_id'];

// Ürünün satıcıya ait olduğunu kontrol et
$check_query = "SELECT p.*, c.name as category_name, c.category_id 
               FROM PRODUCTS p
               LEFT JOIN CATEGORIES c ON p.category_id = c.category_id
               WHERE p.product_id = ? AND p.seller_id = ? AND p.deleted_at IS NULL";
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

$product = $check_result->fetch_assoc();
$category_id = $product['category_id'];
$check_stmt->close();

// Ürün özniteliklerini getir
$attr_query = "SELECT pav.*, ca.attribute_name 
              FROM PRODUCT_ATTRIBUTE_VALUES pav
              JOIN CATEGORY_ATTRIBUTES ca ON pav.attribute_id = ca.attribute_id
              WHERE pav.product_id = ? AND pav.deleted_at IS NULL";
$attr_stmt = $mysqli->prepare($attr_query);
$attr_stmt->bind_param("i", $product_id);
$attr_stmt->execute();
$attr_result = $attr_stmt->get_result();

$product_attributes = [];
while ($attr = $attr_result->fetch_assoc()) {
    $product_attributes[] = [
        'pav_id' => $attr['pav_id'],
        'attribute_id' => $attr['attribute_id'],
        'attribute_name' => $attr['attribute_name'],
        'value' => $attr['value']
    ];
}
$attr_stmt->close();

// Kategoriye ait tüm öznitelikleri getir
$cat_attr_query = "SELECT * FROM CATEGORY_ATTRIBUTES WHERE category_id = ? AND deleted_at IS NULL";
$cat_attr_stmt = $mysqli->prepare($cat_attr_query);
$cat_attr_stmt->bind_param("i", $category_id);
$cat_attr_stmt->execute();
$cat_attr_result = $cat_attr_stmt->get_result();

$category_attributes = [];
while ($cat_attr = $cat_attr_result->fetch_assoc()) {
    // Bu öznitelik değeri zaten ürüne eklendi mi kontrol et
    $is_added = false;
    foreach ($product_attributes as $pa) {
        if ($pa['attribute_id'] == $cat_attr['attribute_id']) {
            $is_added = true;
            break;
        }
    }
    
    $category_attributes[] = [
        'attribute_id' => $cat_attr['attribute_id'],
        'attribute_name' => $cat_attr['attribute_name'],
        'attribute_description' => $cat_attr['attribute_description'],
        'is_added' => $is_added
    ];
}
$cat_attr_stmt->close();

$response = [
    "status" => "success",
    "message" => "Ürün öznitelikleri başarıyla getirildi",
    "data" => [
        "product" => [
            "product_id" => $product['product_id'],
            "name" => $product['name'],
            "category_id" => $product['category_id'],
            "category_name" => $product['category_name']
        ],
        "product_attributes" => $product_attributes,
        "category_attributes" => $category_attributes,
        "actions" => [
            "add_attribute" => "create_product_attributes.php?product_id=" . $product_id,
            "update_attribute" => "update_product_attributes.php",
            "back_to_product" => "update_product.php?product_id=" . $product_id,
            "back_to_products" => "read_product.php"
        ]
    ]
];

echo json_encode($response);
?>