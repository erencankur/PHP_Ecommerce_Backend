<?php
include('../../../config.php');
session_start();

// API yanıtı için gerekli başlıkları ayarla
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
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

// GET isteği ile kategori özniteliklerini getir
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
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
    
    // Mevcut ürün özniteliklerini getir
    $existing_attr_query = "SELECT pav.attribute_id 
                           FROM PRODUCT_ATTRIBUTE_VALUES pav
                           WHERE pav.product_id = ? AND pav.deleted_at IS NULL";
    $existing_attr_stmt = $mysqli->prepare($existing_attr_query);
    $existing_attr_stmt->bind_param("i", $product_id);
    $existing_attr_stmt->execute();
    $existing_attr_result = $existing_attr_stmt->get_result();
    
    $existing_attrs = [];
    while ($row = $existing_attr_result->fetch_assoc()) {
        $existing_attrs[] = $row['attribute_id'];
    }
    $existing_attr_stmt->close();
    
    // Kategoriye ait tüm öznitelikleri getir
    $cat_attr_query = "SELECT * FROM CATEGORY_ATTRIBUTES WHERE category_id = ? AND deleted_at IS NULL";
    $cat_attr_stmt = $mysqli->prepare($cat_attr_query);
    $cat_attr_stmt->bind_param("i", $category_id);
    $cat_attr_stmt->execute();
    $cat_attr_result = $cat_attr_stmt->get_result();
    
    $available_attributes = [];
    while ($cat_attr = $cat_attr_result->fetch_assoc()) {
        // Eğer öznitelik zaten ürüne eklenmemişse listeye dahil et
        if (!in_array($cat_attr['attribute_id'], $existing_attrs)) {
            $available_attributes[] = [
                'attribute_id' => $cat_attr['attribute_id'],
                'attribute_name' => $cat_attr['attribute_name'],
                'attribute_description' => $cat_attr['attribute_description']
            ];
        }
    }
    $cat_attr_stmt->close();
    
    $response = [
        "status" => "success",
        "message" => "Kategori öznitelikleri başarıyla getirildi",
        "data" => [
            "product" => [
                "product_id" => $product['product_id'],
                "name" => $product['name'],
                "category_id" => $product['category_id'],
                "category_name" => $product['category_name']
            ],
            "available_attributes" => $available_attributes,
            "actions" => [
                "submit" => "create_product_attributes.php",
                "back_to_attributes" => "read_product_attributes.php?product_id=" . $product_id,
                "back_to_product" => "update_product.php?product_id=" . $product_id
            ]
        ]
    ];
    
    echo json_encode($response);
    exit();
}

// POST isteği ile öznitelik ekleme
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
    if (!isset($data['product_id']) || !isset($data['attributes']) || !is_array($data['attributes'])) {
        $response = [
            "status" => "error",
            "message" => "Gerekli alanlar eksik: product_id veya attributes."
        ];
        echo json_encode($response);
        exit();
    }
    
    $product_id = (int)$data['product_id'];
    $attributes = $data['attributes'];
    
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
    
    // Öznitelikleri ekle
    $success_count = 0;
    $errors = [];
    $added_attributes = [];
    
    foreach ($attributes as $attribute) {
        if (!isset($attribute['attribute_id']) || !isset($attribute['value']) || empty($attribute['value'])) {
            $errors[] = "Geçersiz öznitelik verisi: attribute_id ve value alanları gerekli.";
            continue;
        }
        
        $attribute_id = (int)$attribute['attribute_id'];
        $value = $attribute['value'];
        
        // Özniteliğin kategoriye ait olduğunu kontrol et
        $cat_attr_query = "SELECT ca.* FROM CATEGORY_ATTRIBUTES ca 
                          JOIN PRODUCTS p ON ca.category_id = p.category_id
                          WHERE ca.attribute_id = ? AND p.product_id = ? AND ca.deleted_at IS NULL";
        $cat_attr_stmt = $mysqli->prepare($cat_attr_query);
        $cat_attr_stmt->bind_param("ii", $attribute_id, $product_id);
        $cat_attr_stmt->execute();
        
        if ($cat_attr_stmt->get_result()->num_rows === 0) {
            $errors[] = "Öznitelik ID " . $attribute_id . " ürünün kategorisine ait değil.";
            $cat_attr_stmt->close();
            continue;
        }
        $cat_attr_stmt->close();
        
        // Özniteliğin zaten eklenip eklenmediğini kontrol et
        $existing_attr_query = "SELECT * FROM PRODUCT_ATTRIBUTE_VALUES 
                               WHERE product_id = ? AND attribute_id = ? AND deleted_at IS NULL";
        $existing_attr_stmt = $mysqli->prepare($existing_attr_query);
        $existing_attr_stmt->bind_param("ii", $product_id, $attribute_id);
        $existing_attr_stmt->execute();
        
        if ($existing_attr_stmt->get_result()->num_rows > 0) {
            $errors[] = "Öznitelik ID " . $attribute_id . " zaten ürüne eklenmiş.";
            $existing_attr_stmt->close();
            continue;
        }
        $existing_attr_stmt->close();
        
        // Özniteliği ekle
        $insert_query = "INSERT INTO PRODUCT_ATTRIBUTE_VALUES (product_id, attribute_id, value) VALUES (?, ?, ?)";
        $insert_stmt = $mysqli->prepare($insert_query);
        $insert_stmt->bind_param("iis", $product_id, $attribute_id, $value);
        
        if ($insert_stmt->execute()) {
            $success_count++;
            $added_attributes[] = [
                'pav_id' => $mysqli->insert_id,
                'attribute_id' => $attribute_id,
                'value' => $value
            ];
        } else {
            $errors[] = "Öznitelik ID " . $attribute_id . " eklenirken hata: " . $mysqli->error;
        }
        $insert_stmt->close();
    }
    
    if ($success_count > 0) {
        $response = [
            "status" => "success",
            "message" => $success_count . " öznitelik başarıyla eklendi",
            "data" => [
                "product_id" => $product_id,
                "added_attributes" => $added_attributes,
                "redirect" => "read_product_attributes.php?product_id=" . $product_id
            ]
        ];
        
        if (!empty($errors)) {
            $response['warnings'] = $errors;
        }
    } else {
        $response = [
            "status" => "error",
            "message" => "Öznitelik eklenirken hatalar oluştu",
            "errors" => $errors
        ];
    }
    
    echo json_encode($response);
    exit();
}

// Desteklenmeyen metotlar için yanıt
$response = [
    "status" => "error",
    "message" => "Desteklenmeyen HTTP metodu. GET veya POST kullanın."
];
echo json_encode($response);
?>