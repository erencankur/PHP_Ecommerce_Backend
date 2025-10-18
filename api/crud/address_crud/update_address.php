<?php
include('../../config.php');
session_start();

// API yanıtı için gerekli başlıkları ayarla
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: PUT, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// OPTIONS isteği için yanıt ver ve çık (CORS için gerekli)
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// POST veya PUT isteklerini kabul et
if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response = [
        "status" => "error",
        "message" => "Sadece PUT veya POST istekleri kabul edilir."
    ];
    echo json_encode($response);
    exit();
}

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

// Gerekli parametreleri kontrol et
if (!isset($data['address_id']) || !isset($data['owner_type']) || !isset($data['owner_id'])) {
    $response = [
        "status" => "error",
        "message" => "Gerekli parametreler eksik: address_id, owner_type ve owner_id gereklidir."
    ];
    echo json_encode($response);
    exit();
}

$address_id = $data['address_id'];
$owner_type = $data['owner_type'];
$owner_id = $data['owner_id'];

// Adresin varlığını ve kullanıcının erişim yetkisini kontrol et
$check_sql = "SELECT * FROM ADDRESSES WHERE address_id = ? AND owner_id = ? AND owner_type = ? AND deleted_at IS NULL";
$check_stmt = $mysqli->prepare($check_sql);
$check_stmt->bind_param("sss", $address_id, $owner_id, $owner_type);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows === 0) {
    $response = [
        "status" => "error",
        "message" => "Adres bulunamadı veya bu adrese erişim yetkiniz yok."
    ];
    echo json_encode($response);
    $check_stmt->close();
    exit();
}

$address = $check_result->fetch_assoc();
$check_stmt->close();

// Konum verilerini alma
include('get_location.php');
$latitude = isset($json['lat']) ? $json['lat'] : $address['latitude'];
$longitude = isset($json['lon']) ? $json['lon'] : $address['longitude'];

// Kullanıcının gönderdiği konum verilerini kontrol et (varsa onları kullan)
if (isset($data['latitude']) && isset($data['longitude'])) {
    $latitude = $data['latitude'];
    $longitude = $data['longitude'];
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

// Adresi güncelle
$sql = "UPDATE ADDRESSES SET 
        province = ?,
        district = ?,
        street = ?,
        neighborhood = ?,
        building_number = ?,
        latitude = ?,
        longitude = ? 
        WHERE address_id = ? AND owner_id = ? AND owner_type = ?";

$stmt = $mysqli->prepare($sql);
$stmt->bind_param("ssssssssss", 
    $data['province'],
    $data['district'],
    $data['street'],
    $data['neighborhood'],
    $data['building_number'],
    $latitude,
    $longitude,
    $address_id,
    $owner_id,
    $owner_type
);

if ($stmt->execute()) {
    $response = [
        "status" => "success",
        "message" => "Adres başarıyla güncellendi",
        "data" => [
            "address_id" => $address_id,
            "owner_type" => $owner_type,
            "owner_id" => $owner_id,
            "redirect" => "read_address.php?owner_type=$owner_type&owner_id=$owner_id"
        ]
    ];
} else {
    $response = [
        "status" => "error",
        "message" => "Adres güncellenirken bir hata oluştu: " . $mysqli->error
    ];
}

$stmt->close();
echo json_encode($response);
?>