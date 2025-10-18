<?php
include('../../config.php');
session_start();

// API yanıtı için gerekli başlıkları ayarla
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: DELETE, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// OPTIONS isteği için yanıt ver ve çık (CORS için gerekli)
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// DELETE veya POST isteklerini kabul et
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response = [
        "status" => "error",
        "message" => "Sadece DELETE veya POST istekleri kabul edilir."
    ];
    echo json_encode($response);
    exit();
}

// Parametreleri al (URL'den veya JSON'dan)
$address_id = null;
$owner_type = null;
$owner_id = null;

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    // URL parametrelerini al
    if (isset($_GET['address_id']) && isset($_GET['owner_type']) && isset($_GET['owner_id'])) {
        $address_id = $_GET['address_id'];
        $owner_type = $_GET['owner_type'];
        $owner_id = $_GET['owner_id'];
    }
} else { // POST
    // JSON verisini al
    $json_data = file_get_contents("php://input");
    $data = json_decode($json_data, true);
    
    if ($data && isset($data['address_id']) && isset($data['owner_type']) && isset($data['owner_id'])) {
        $address_id = $data['address_id'];
        $owner_type = $data['owner_type'];
        $owner_id = $data['owner_id'];
    }
}

// Parametreleri kontrol et
if (!$address_id || !$owner_type || !$owner_id) {
    $response = [
        "status" => "error",
        "message" => "Gerekli parametreler eksik: address_id, owner_type ve owner_id gereklidir."
    ];
    echo json_encode($response);
    exit();
}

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

$check_stmt->close();

// Adresi mantıksal olarak sil (deleted_at alanını güncelle)
$sql = "UPDATE ADDRESSES SET deleted_at = NOW() WHERE address_id = ? AND owner_id = ? AND owner_type = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("sss", $address_id, $owner_id, $owner_type);

if ($stmt->execute()) {
    $response = [
        "status" => "success",
        "message" => "Adres başarıyla silindi",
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
        "message" => "Adres silinirken bir hata oluştu: " . $mysqli->error
    ];
}

$stmt->close();
echo json_encode($response);
?>