<?php
include('../../../config.php');
session_start();

// API yanıtı için gerekli başlıkları ayarla
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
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

// GET isteği ile öznitelik bilgilerini getir
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!isset($_GET['pav_id'])) {
        $response = [
            "status" => "error",
            "message" => "Öznitelik değeri ID (pav_id) parametresi gerekli."
        ];
        echo json_encode($response);
        exit();
    }
    
    $pav_id = (int)$_GET['pav_id'];
    
    // Özniteliğin satıcıya ait olduğunu kontrol et
    $check_query = "SELECT pav.*, ca.attribute_name, p.name as product_name, p.product_id 
                   FROM PRODUCT_ATTRIBUTE_VALUES pav
                   JOIN PRODUCTS p ON pav.product_id = p.product_id
                   JOIN CATEGORY_ATTRIBUTES ca ON pav.attribute_id = ca.attribute_id
                   WHERE pav.pav_id = ? AND p.seller_id = ? AND pav.deleted_at IS NULL";
    $check_stmt = $mysqli->prepare($check_query);
    $check_stmt->bind_param("is", $pav_id, $seller_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        $response = [
            "status" => "error",
            "message" => "Öznitelik değeri bulunamadı veya bu değere erişim yetkiniz yok."
        ];
        echo json_encode($response);
        $check_stmt->close();
        exit();
    }
    
    $attribute_value = $check_result->fetch_assoc();
    $check_stmt->close();
    
    $response = [
        "status" => "success",
        "message" => "Öznitelik değeri başarıyla getirildi",
        "data" => [
            "pav_id" => $attribute_value['pav_id'],
            "product_id" => $attribute_value['product_id'],
            "product_name" => $attribute_value['product_name'],
            "attribute_id" => $attribute_value['attribute_id'],
            "attribute_name" => $attribute_value['attribute_name'],
            "value" => $attribute_value['value'],
            "actions" => [
                "update" => "update_product_attributes.php",
                "delete" => "update_product_attributes.php", // DELETE metodu ile silme
                "back_to_attributes" => "read_product_attributes.php?product_id=" . $attribute_value['product_id']
            ]
        ]
    ];
    
    echo json_encode($response);
    exit();
}

// POST veya PUT isteği ile öznitelik güncelleme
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
    
    // Gerekli alanları kontrol et
    if (!isset($data['pav_id']) || !isset($data['value'])) {
        $response = [
            "status" => "error",
            "message" => "Gerekli alanlar eksik: pav_id veya value."
        ];
        echo json_encode($response);
        exit();
    }
    
    $pav_id = (int)$data['pav_id'];
    $value = $data['value'];
    
    // Özniteliğin satıcıya ait olduğunu kontrol et
    $check_query = "SELECT pav.*, p.product_id, p.name as product_name 
                   FROM PRODUCT_ATTRIBUTE_VALUES pav
                   JOIN PRODUCTS p ON pav.product_id = p.product_id
                   WHERE pav.pav_id = ? AND p.seller_id = ? AND pav.deleted_at IS NULL";
    $check_stmt = $mysqli->prepare($check_query);
    $check_stmt->bind_param("is", $pav_id, $seller_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        $response = [
            "status" => "error",
            "message" => "Öznitelik değeri bulunamadı veya bu değere erişim yetkiniz yok."
        ];
        echo json_encode($response);
        $check_stmt->close();
        exit();
    }
    
    $attribute_value = $check_result->fetch_assoc();
    $product_id = $attribute_value['product_id'];
    $check_stmt->close();
    
    // Özniteliği güncelle
    $update_query = "UPDATE PRODUCT_ATTRIBUTE_VALUES SET value = ?, updated_at = NOW() WHERE pav_id = ?";
    $update_stmt = $mysqli->prepare($update_query);
    $update_stmt->bind_param("si", $value, $pav_id);
    
    if ($update_stmt->execute()) {
        $response = [
            "status" => "success",
            "message" => "Öznitelik değeri başarıyla güncellendi",
            "data" => [
                "pav_id" => $pav_id,
                "product_id" => $product_id,
                "value" => $value,
                "redirect" => "read_product_attributes.php?product_id=" . $product_id
            ]
        ];
    } else {
        $response = [
            "status" => "error",
            "message" => "Öznitelik değeri güncellenirken bir hata oluştu: " . $mysqli->error
        ];
    }
    
    $update_stmt->close();
    echo json_encode($response);
    exit();
}

// DELETE isteği ile öznitelik silme
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    // JSON verisini al
    $json_data = file_get_contents("php://input");
    $data = json_decode($json_data, true);
    
    // JSON verisi yoksa URL parametresini kontrol et
    if (!$data) {
        if (isset($_GET['pav_id'])) {
            $pav_id = (int)$_GET['pav_id'];
        } else {
            $response = [
                "status" => "error",
                "message" => "Öznitelik değeri ID (pav_id) parametresi gerekli."
            ];
            echo json_encode($response);
            exit();
        }
    } else {
        if (!isset($data['pav_id'])) {
            $response = [
                "status" => "error",
                "message" => "pav_id alanı gerekli."
            ];
            echo json_encode($response);
            exit();
        }
        $pav_id = (int)$data['pav_id'];
    }
    
    // Özniteliğin satıcıya ait olduğunu kontrol et
    $check_query = "SELECT pav.*, p.product_id 
                   FROM PRODUCT_ATTRIBUTE_VALUES pav
                   JOIN PRODUCTS p ON pav.product_id = p.product_id
                   WHERE pav.pav_id = ? AND p.seller_id = ? AND pav.deleted_at IS NULL";
    $check_stmt = $mysqli->prepare($check_query);
    $check_stmt->bind_param("is", $pav_id, $seller_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        $response = [
            "status" => "error",
            "message" => "Öznitelik değeri bulunamadı veya bu değere erişim yetkiniz yok."
        ];
        echo json_encode($response);
        $check_stmt->close();
        exit();
    }
    
    $attribute_value = $check_result->fetch_assoc();
    $product_id = $attribute_value['product_id'];
    $check_stmt->close();
    
    // Özniteliği mantıksal olarak sil (deleted_at alanını güncelle)
    $delete_query = "UPDATE PRODUCT_ATTRIBUTE_VALUES SET deleted_at = NOW() WHERE pav_id = ?";
    $delete_stmt = $mysqli->prepare($delete_query);
    $delete_stmt->bind_param("i", $pav_id);
    
    if ($delete_stmt->execute()) {
        $response = [
            "status" => "success",
            "message" => "Öznitelik değeri başarıyla silindi",
            "data" => [
                "pav_id" => $pav_id,
                "product_id" => $product_id,
                "redirect" => "read_product_attributes.php?product_id=" . $product_id
            ]
        ];
    } else {
        $response = [
            "status" => "error",
            "message" => "Öznitelik değeri silinirken bir hata oluştu: " . $mysqli->error
        ];
    }
    
    $delete_stmt->close();
    echo json_encode($response);
    exit();
}

// Desteklenmeyen metotlar için yanıt
$response = [
    "status" => "error",
    "message" => "Desteklenmeyen HTTP metodu. GET, POST, PUT veya DELETE kullanın."
];
echo json_encode($response);
?>