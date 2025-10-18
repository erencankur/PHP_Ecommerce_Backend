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

// GET isteği - mevcut profil bilgilerini getir
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $query = "SELECT * FROM USERS WHERE user_id = ? AND deleted_at IS NULL";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    if (!$user) {
        $response = [
            "status" => "error",
            "message" => "Kullanıcı bulunamadı."
        ];
        echo json_encode($response);
        exit();
    }
    
    $response = [
        "status" => "success",
        "message" => "Kullanıcı profil bilgileri başarıyla getirildi",
        "data" => [
            "user" => [
                'user_id' => $user['user_id'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'email' => $user['email'],
                'phone' => $user['phone'],
                'gender' => $user['gender'],
                'gender_text' => ($user['gender'] === 'M' ? 'Erkek' : ($user['gender'] === 'F' ? 'Kadın' : 'Belirtilmemiş')),
                'email_verified' => (bool)$user['email_verified'],
                'created_at' => $user['created_at'],
                'updated_at' => $user['updated_at']
            ],
            "form_schema" => [
                "first_name" => [
                    "type" => "text",
                    "label" => "Ad",
                    "required" => true
                ],
                "last_name" => [
                    "type" => "text",
                    "label" => "Soyad",
                    "required" => true
                ],
                "phone" => [
                    "type" => "tel",
                    "label" => "Telefon",
                    "required" => false
                ],
                "gender" => [
                    "type" => "select",
                    "label" => "Cinsiyet",
                    "required" => false,
                    "options" => [
                        ["value" => "", "label" => "Seçiniz"],
                        ["value" => "M", "label" => "Erkek"],
                        ["value" => "F", "label" => "Kadın"]
                    ]
                ]
            ],
            "actions" => [
                "submit" => "update_profile_user.php",
                "back" => "read_profile_user.php"
            ]
        ]
    ];
    
    echo json_encode($response);
    exit();
}

// POST veya PUT isteği - profil bilgilerini güncelle
if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'PUT') {
    // JSON verilerini al
    $input_data = json_decode(file_get_contents("php://input"), true);
    
    // Form verisi olarak gönderilmişse
    if (!$input_data && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input_data = $_POST;
    }
    
    // Verileri doğrula
    if (!isset($input_data['first_name']) || empty($input_data['first_name'])) {
        $response = [
            "status" => "error",
            "message" => "Ad alanı gereklidir.",
            "field" => "first_name"
        ];
        echo json_encode($response);
        exit();
    }
    
    if (!isset($input_data['last_name']) || empty($input_data['last_name'])) {
        $response = [
            "status" => "error",
            "message" => "Soyad alanı gereklidir.",
            "field" => "last_name"
        ];
        echo json_encode($response);
        exit();
    }
    
    // Verileri hazırla
    $first_name = $input_data['first_name'];
    $last_name = $input_data['last_name'];
    $phone = isset($input_data['phone']) && !empty($input_data['phone']) ? $input_data['phone'] : null;
    $gender = isset($input_data['gender']) && !empty($input_data['gender']) ? $input_data['gender'] : null;
    
    // Profil bilgilerini güncelle
    $query = "UPDATE USERS SET 
              first_name = ?, 
              last_name = ?, 
              phone = ?, 
              gender = ?, 
              updated_at = NOW()
              WHERE user_id = ?";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("sssss", $first_name, $last_name, $phone, $gender, $user_id);
    
    if ($stmt->execute()) {
        // Güncellenmiş kullanıcı bilgilerini getir
        $get_query = "SELECT * FROM USERS WHERE user_id = ? AND deleted_at IS NULL";
        $get_stmt = $mysqli->prepare($get_query);
        $get_stmt->bind_param("s", $user_id);
        $get_stmt->execute();
        $result = $get_stmt->get_result();
        $updated_user = $result->fetch_assoc();
        $get_stmt->close();
        
        $response = [
            "status" => "success",
            "message" => "Kullanıcı profil bilgileri başarıyla güncellendi",
            "data" => [
                "user" => [
                    'user_id' => $updated_user['user_id'],
                    'first_name' => $updated_user['first_name'],
                    'last_name' => $updated_user['last_name'],
                    'email' => $updated_user['email'],
                    'phone' => $updated_user['phone'],
                    'gender' => $updated_user['gender'],
                    'gender_text' => ($updated_user['gender'] === 'M' ? 'Erkek' : 
                                     ($updated_user['gender'] === 'F' ? 'Kadın' : 'Belirtilmemiş')),
                    'email_verified' => (bool)$updated_user['email_verified'],
                    'created_at' => $updated_user['created_at'],
                    'updated_at' => $updated_user['updated_at']
                ],
                "redirect" => "read_profile_user.php"
            ]
        ];
    } else {
        $response = [
            "status" => "error",
            "message" => "Profil bilgileri güncellenirken bir hata oluştu: " . $mysqli->error
        ];
    }
    
    $stmt->close();
    echo json_encode($response);
    exit();
}

// Desteklenmeyen metot için yanıt
$response = [
    "status" => "error",
    "message" => "Desteklenmeyen HTTP metodu. GET, POST veya PUT kullanın."
];
echo json_encode($response);
?>