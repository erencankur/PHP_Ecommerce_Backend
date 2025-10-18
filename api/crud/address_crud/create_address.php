<?php
include('../../config.php');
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

// owner_type ve owner_id parametrelerini kontrol et
if (!isset($_GET['owner_type']) || !isset($_GET['owner_id'])) {
    $response = [
        "status" => "error",
        "message" => "Gerekli parametreler eksik: owner_type ve owner_id gereklidir.",
        "redirect" => "../../authentication/select.php"
    ];
    echo json_encode($response);
    exit();
}

$owner_type = $_GET['owner_type'];
$owner_id = $_GET['owner_id'];

// IP üzerinden konum verilerini alma
include('get_location.php');
$latitude = isset($json['lat']) ? $json['lat'] : NULL;
$longitude = isset($json['lon']) ? $json['lon'] : NULL;

// JSON verisini al
$json_data = file_get_contents("php://input");
$data = json_decode($json_data, true);

// JSON verisi geçerli mi kontrol et
if (!$data) {
    $response = [
        "status" => "error",
        "message" => "Geçersiz JSON verisi.",
        "location_info" => [
            "latitude" => $latitude,
            "longitude" => $longitude
        ]
    ];
    echo json_encode($response);
    exit();
}

// Gerekli alanları kontrol et
$required_fields = ['province', 'district', 'neighborhood', 'street', 'building_number'];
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

// Kullanıcının gönderdiği konum verilerini kontrol et (varsa onları kullan)
if (isset($data['latitude']) && isset($data['longitude'])) {
    $latitude = $data['latitude'];
    $longitude = $data['longitude'];
}

// Adresi ekle
$sql = "INSERT INTO ADDRESSES (owner_type, owner_id, province, district, street, neighborhood, building_number, latitude, longitude) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("ssssssss", 
    $owner_type, 
    $owner_id, 
    $data['province'], 
    $data['district'], 
    $data['street'], 
    $data['neighborhood'], 
    $data['building_number'], 
    $latitude, 
    $longitude
);

if ($stmt->execute()) {
    $new_address_id = $mysqli->insert_id;
    
    $response = [
        "status" => "success",
        "message" => "Adres başarıyla eklendi",
        "data" => [
            "address_id" => $new_address_id,
            "owner_type" => $owner_type,
            "owner_id" => $owner_id,
            "redirect" => "read_address.php?owner_type=$owner_type&owner_id=$owner_id"
        ]
    ];
} else {
    $response = [
        "status" => "error",
        "message" => "Adres eklenirken bir hata oluştu: " . $mysqli->error
    ];
}

$stmt->close();
echo json_encode($response);
?>