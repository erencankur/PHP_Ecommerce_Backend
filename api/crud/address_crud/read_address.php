<?php
include('../../config.php');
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

// Adresleri getir
$sql = "SELECT * FROM ADDRESSES WHERE owner_id = ? AND owner_type = ? AND deleted_at IS NULL";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("ss", $owner_id, $owner_type);
$stmt->execute();
$result = $stmt->get_result();

$addresses = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $addresses[] = [
            "address_id" => $row['address_id'],
            "province" => $row['province'],
            "district" => $row['district'],
            "neighborhood" => $row['neighborhood'],
            "street" => $row['street'],
            "building_number" => $row['building_number'],
            "full_address" => $row['full_address'] ?? "",
            "latitude" => $row['latitude'],
            "longitude" => $row['longitude'],
            "owner_type" => $row['owner_type'],
            "owner_id" => $row['owner_id'],
            "created_at" => $row['created_at']
        ];
    }
    
    $response = [
        "status" => "success",
        "message" => "Adresler başarıyla getirildi",
        "data" => [
            "addresses" => $addresses,
            "count" => count($addresses),
            "owner_type" => $owner_type,
            "owner_id" => $owner_id,
            "actions" => [
                "create" => "create_address.php?owner_type=$owner_type&owner_id=$owner_id",
                "update" => "update_address.php",
                "delete" => "delete_address.php",
                "dashboard" => ($owner_type == "USER") ? 
                    "../../authentication/user_auth/dashboard_user.php" : 
                    "../../authentication/seller_auth/dashboard_seller.php"
            ]
        ]
    ];
} else {
    $response = [
        "status" => "error",
        "message" => "Adresler getirilirken bir hata oluştu: " . $mysqli->error
    ];
}

$stmt->close();
echo json_encode($response);
?>