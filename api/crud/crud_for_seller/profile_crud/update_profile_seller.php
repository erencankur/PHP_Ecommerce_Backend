<?php
include('../../../config.php');
session_start();

// API yanıtı için gerekli başlıkları ayarla
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, PUT, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// OPTIONS isteği için yanıt ver ve çık (CORS için gerekli)
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Kullanıcı oturumunu kontrol et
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

// POST metodu ile profil güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'PUT') {
    // JSON verisini al
    $json_data = file_get_contents("php://input");
    $data = json_decode($json_data, true);
    
    // Veri doğrulama
    if (!$data) {
        $response = [
            "status" => "error",
            "message" => "Geçersiz JSON verisi"
        ];
        echo json_encode($response);
        exit();
    }
    
    // Gerekli alanları kontrol et
    if (!isset($data['store_name']) || empty($data['store_name'])) {
        $response = [
            "status" => "error",
            "message" => "Mağaza adı zorunludur."
        ];
        echo json_encode($response);
        exit();
    }
    
    // Verileri hazırla
    $store_name = $data['store_name'];
    $official_name = isset($data['official_name']) && !empty($data['official_name']) ? $data['official_name'] : null;
    $tax_number = isset($data['tax_number']) && !empty($data['tax_number']) ? $data['tax_number'] : null;
    $support_line = isset($data['support_line']) && !empty($data['support_line']) ? $data['support_line'] : null;
    $description = isset($data['description']) && !empty($data['description']) ? $data['description'] : null;
    
    // Profil bilgilerini güncelle
    $query = "UPDATE SELLERS SET 
              store_name = ?, 
              official_name = ?, 
              tax_number = ?, 
              support_line = ?, 
              description = ?, 
              updated_at = NOW()
              WHERE seller_id = ?";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("ssssss", $store_name, $official_name, $tax_number, $support_line, $description, $seller_id);
    
    if ($stmt->execute()) {
        // Güncellenmiş satıcı bilgilerini getir
        $query = "SELECT * FROM SELLERS WHERE seller_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("s", $seller_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $seller = $result->fetch_assoc();
        $stmt->close();
        
        // Yanıt hazırla
        $response = [
            "status" => "success",
            "message" => "Profil bilgileriniz başarıyla güncellendi.",
            "data" => [
                "seller" => [
                    "seller_id" => $seller['seller_id'],
                    "store_name" => $seller['store_name'],
                    "email" => $seller['email'],
                    "official_name" => $seller['official_name'] ?: null,
                    "tax_number" => $seller['tax_number'] ?: null,
                    "support_line" => $seller['support_line'] ?: null,
                    "description" => $seller['description'] ?: null,
                    "rating" => $seller['rating'] ? (float)$seller['rating'] : 0,
                    "email_verified" => (bool)$seller['email_verified'],
                    "created_at" => $seller['created_at'],
                    "updated_at" => $seller['updated_at']
                ],
                "redirect" => "read_profile_seller.php"
            ]
        ];
    } else {
        $response = [
            "status" => "error",
            "message" => "Profil bilgileriniz güncellenirken bir hata oluştu: " . $mysqli->error
        ];
    }
    
    echo json_encode($response);
    exit();
}

// GET metodu ile mevcut profil bilgilerini getir
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Satıcı bilgilerini getir
    $query = "SELECT * FROM SELLERS WHERE seller_id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("s", $seller_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $seller = $result->fetch_assoc();
    $stmt->close();
    
    if (!$seller) {
        $response = [
            "status" => "error",
            "message" => "Satıcı bilgileri bulunamadı."
        ];
        echo json_encode($response);
        exit();
    }
    
    // Yanıt hazırla
    $response = [
        "status" => "success",
        "message" => "Satıcı profil bilgileri başarıyla alındı",
        "data" => [
            "seller" => [
                "seller_id" => $seller['seller_id'],
                "store_name" => $seller['store_name'],
                "email" => $seller['email'],
                "official_name" => $seller['official_name'] ?: "",
                "tax_number" => $seller['tax_number'] ?: "",
                "support_line" => $seller['support_line'] ?: "",
                "description" => $seller['description'] ?: "",
                "rating" => $seller['rating'] ? (float)$seller['rating'] : 0,
                "email_verified" => (bool)$seller['email_verified'],
                "created_at" => $seller['created_at'],
                "updated_at" => $seller['updated_at']
            ],
            "form_fields" => [
                "store_name" => [
                    "label" => "Mağaza Adı *",
                    "type" => "text",
                    "required" => true,
                    "value" => $seller['store_name']
                ],
                "official_name" => [
                    "label" => "Resmi İsim",
                    "type" => "text",
                    "required" => false,
                    "value" => $seller['official_name'] ?: ""
                ],
                "tax_number" => [
                    "label" => "Vergi Numarası",
                    "type" => "text",
                    "required" => false,
                    "value" => $seller['tax_number'] ?: ""
                ],
                "support_line" => [
                    "label" => "Destek Hattı",
                    "type" => "tel",
                    "required" => false,
                    "value" => $seller['support_line'] ?: ""
                ],
                "description" => [
                    "label" => "Mağaza Açıklaması",
                    "type" => "textarea",
                    "required" => false,
                    "value" => $seller['description'] ?: ""
                ]
            ],
            "actions" => [
                "submit" => "update_profile_seller.php",
                "back" => "read_profile_seller.php"
            ]
        ]
    ];
    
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