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

// GET isteği ile ürün bilgilerini getir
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
    
    $product = $check_result->fetch_assoc();
    $check_stmt->close();
    
    // Ürün resimlerini getir
    $images_query = "SELECT * FROM PRODUCT_IMAGES WHERE product_id = ? AND deleted_at IS NULL";
    $images_stmt = $mysqli->prepare($images_query);
    $images_stmt->bind_param("i", $product_id);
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
    
    // Kategori listesini getir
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
        "message" => "Ürün bilgileri başarıyla getirildi",
        "data" => [
            "product" => [
                'product_id' => $product['product_id'],
                'name' => $product['name'],
                'description' => $product['description'],
                'original_price' => (float)$product['original_price'],
                'discount_price' => isset($product['discount_price']) ? (float)$product['discount_price'] : null,
                'stock_quantity' => (int)$product['stock_quantity'],
                'category_id' => (int)$product['category_id'],
                'created_at' => $product['created_at'],
                'updated_at' => $product['updated_at'],
                'images' => $images
            ],
            "categories" => $categories,
            "form_fields" => [
                "name" => [
                    "label" => "Ürün Adı",
                    "type" => "text",
                    "required" => true,
                    "value" => $product['name']
                ],
                "description" => [
                    "label" => "Açıklama",
                    "type" => "textarea",
                    "required" => false,
                    "value" => $product['description']
                ],
                "original_price" => [
                    "label" => "Orijinal Fiyat",
                    "type" => "number",
                    "required" => true,
                    "value" => $product['original_price']
                ],
                "discount_price" => [
                    "label" => "İndirimli Fiyat",
                    "type" => "number",
                    "required" => false,
                    "value" => $product['discount_price']
                ],
                "stock_quantity" => [
                    "label" => "Stok Miktarı",
                    "type" => "number",
                    "required" => false,
                    "value" => $product['stock_quantity']
                ],
                "category_id" => [
                    "label" => "Kategori",
                    "type" => "select",
                    "required" => true,
                    "value" => $product['category_id'],
                    "options" => $categories
                ]
            ],
            "actions" => [
                "update" => "update_product.php",
                "back" => "read_product.php"
            ]
        ]
    ];
    
    echo json_encode($response);
    exit();
}

// POST veya PUT isteği ile ürün güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'PUT') {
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
    
    // Product ID kontrol et
    if (!isset($data['product_id'])) {
        $response = [
            "status" => "error",
            "message" => "Ürün ID parametresi gerekli."
        ];
        echo json_encode($response);
        exit();
    }
    
    $product_id = (int)$data['product_id'];
    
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
    
    // Ürünü güncelle
    $update_sql = "UPDATE PRODUCTS SET 
                  name = ?, 
                  description = ?, 
                  original_price = ?, 
                  discount_price = ?, 
                  stock_quantity = ?, 
                  category_id = ?,
                  updated_at = NOW()
                  WHERE product_id = ? AND seller_id = ?";
                  
    $update_stmt = $mysqli->prepare($update_sql);
    $update_stmt->bind_param("ssddiiis", $name, $description, $original_price, $discount_price, $stock_quantity, $category_id, $product_id, $seller_id);
    
    if ($update_stmt->execute()) {
        // Resim güncellemeleri varsa
        if (isset($data['images']) && is_array($data['images'])) {
            foreach ($data['images'] as $image) {
                if (isset($image['action'])) {
                    // Yeni resim ekleme
                    if ($image['action'] === 'add' && isset($image['url']) && !empty($image['url'])) {
                        $img_url = $image['url'];
                        $img_alt = $image['alt_text'] ?? '';
                        
                        $img_sql = "INSERT INTO PRODUCT_IMAGES (product_id, url, alt_text) VALUES (?, ?, ?)";
                        $img_stmt = $mysqli->prepare($img_sql);
                        $img_stmt->bind_param("iss", $product_id, $img_url, $img_alt);
                        $img_stmt->execute();
                        $img_stmt->close();
                    }
                    // Mevcut resmi güncelleme
                    else if ($image['action'] === 'update' && isset($image['image_id']) && isset($image['url'])) {
                        $img_id = (int)$image['image_id'];
                        $img_url = $image['url'];
                        $img_alt = $image['alt_text'] ?? '';
                        
                        $img_sql = "UPDATE PRODUCT_IMAGES SET url = ?, alt_text = ? WHERE image_id = ? AND product_id = ?";
                        $img_stmt = $mysqli->prepare($img_sql);
                        $img_stmt->bind_param("ssii", $img_url, $img_alt, $img_id, $product_id);
                        $img_stmt->execute();
                        $img_stmt->close();
                    }
                    // Resmi silme
                    else if ($image['action'] === 'delete' && isset($image['image_id'])) {
                        $img_id = (int)$image['image_id'];
                        
                        $img_sql = "UPDATE PRODUCT_IMAGES SET deleted_at = NOW() WHERE image_id = ? AND product_id = ?";
                        $img_stmt = $mysqli->prepare($img_sql);
                        $img_stmt->bind_param("ii", $img_id, $product_id);
                        $img_stmt->execute();
                        $img_stmt->close();
                    }
                }
            }
        }
        
        // Güncel resimleri getir
        $images_query = "SELECT * FROM PRODUCT_IMAGES WHERE product_id = ? AND deleted_at IS NULL";
        $images_stmt = $mysqli->prepare($images_query);
        $images_stmt->bind_param("i", $product_id);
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
        
        $response = [
            "status" => "success",
            "message" => "Ürün başarıyla güncellendi",
            "data" => [
                "product_id" => $product_id,
                "name" => $name,
                "description" => $description,
                "original_price" => $original_price,
                "discount_price" => $discount_price,
                "stock_quantity" => $stock_quantity,
                "category_id" => $category_id,
                "images" => $images,
                "redirect" => "read_product.php",
                "edit_attributes" => "read_product_attributes.php?product_id=" . $product_id
            ]
        ];
    } else {
        $response = [
            "status" => "error",
            "message" => "Ürün güncellenirken bir hata oluştu: " . $mysqli->error
        ];
    }
    
    $update_stmt->close();
    echo json_encode($response);
    exit();
}

// Desteklenmeyen metotlar için yanıt
$response = [
    "status" => "error",
    "message" => "Desteklenmeyen HTTP metodu. GET, POST veya PUT kullanın."
];
echo json_encode($response);
?>