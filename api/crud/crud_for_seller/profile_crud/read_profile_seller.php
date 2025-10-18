<?php
include('../../../config.php');
session_start();

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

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

// Satıcının adreslerini getir
$query = "SELECT * FROM ADDRESSES WHERE owner_id = ? AND owner_type = 'SELLER' AND deleted_at IS NULL";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $seller_id);
$stmt->execute();
$result = $stmt->get_result();
$addresses = [];

while ($address = $result->fetch_assoc()) {
    $addresses[] = [
        "address_id" => $address['address_id'],
        "province" => $address['province'],
        "district" => $address['district'],
        "neighborhood" => $address['neighborhood'],
        "street" => $address['street'],
        "building_number" => $address['building_number'],
        "full_address" => $address['full_address'],
        "latitude" => $address['latitude'] ? (float)$address['latitude'] : null,
        "longitude" => $address['longitude'] ? (float)$address['longitude'] : null,
        "created_at" => $address['created_at']
    ];
}
$stmt->close();

// Yıldız sayısına göre bir dizi oluştur (UI için yardımcı)
$rating = $seller['rating'] ? (float)$seller['rating'] : 0;
$stars = [];
for ($i = 1; $i <= 5; $i++) {
    $stars[] = $i <= $rating ? true : false;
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
            "official_name" => $seller['official_name'] ?: null,
            "tax_number" => $seller['tax_number'] ?: null,
            "support_line" => $seller['support_line'] ?: null,
            "description" => $seller['description'] ?: null,
            "rating" => $rating,
            "rating_stars" => $stars,
            "rating_display" => number_format($rating, 1),
            "email_verified" => (bool)$seller['email_verified'],
            "created_at" => $seller['created_at'],
            "created_at_formatted" => date('d.m.Y', strtotime($seller['created_at'])),
            "updated_at" => $seller['updated_at']
        ],
        "addresses" => $addresses,
        "address_count" => count($addresses),
        "actions" => [
            "update_profile" => "update_profile_seller.php",
            "view_addresses" => "../../address_crud/read_address.php?owner_type=SELLER&owner_id=" . $seller_id,
            "back_to_dashboard" => "../../../authentication/seller_auth/dashboard_seller.php"
        ]
    ]
];

echo json_encode($response);
?>