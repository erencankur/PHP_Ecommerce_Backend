<?php
include('../../config.php');
session_start();

// JSON yanıtı döndürme için gerekli başlıkları ayarla
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Satıcı oturumunun kontrolü
if (!isset($_SESSION['seller_id'])) {
    $response = [
        "status" => "error",
        "message" => "Oturum açık değil.",
        "redirect" => "login_seller.php"
    ];
    echo json_encode($response);
    exit();
}

$seller_id = $_SESSION['seller_id'];

// Satıcı bilgilerini veritabanından çekme
$sql = "SELECT store_name, email, description, rating, tax_number, official_name, support_line FROM SELLERS WHERE seller_id = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("s", $seller_id);
$stmt->execute();
$result = $stmt->get_result();
$seller = $result->fetch_assoc();
$stmt->close();

// Okunmamış mesaj sayısını kontrol et
$unread_count = 0;
// MESSAGES tablosunda is_read sütunu olup olmadığını kontrol et
$check_column = "SHOW COLUMNS FROM MESSAGES LIKE 'is_read'";
$result = $mysqli->query($check_column);

if ($result && $result->num_rows > 0) {
    // is_read sütunu varsa okunmamış mesajları say
    $query = "SELECT COUNT(*) as count FROM MESSAGES WHERE receiver_id = ? AND is_read = 0";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("s", $seller_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $unread_count = $row['count'];
    $stmt->close();
} else {
    // is_read sütunu yoksa, tüm mesajları say (geçici çözüm)
    $query = "SELECT COUNT(*) as count FROM MESSAGES WHERE receiver_id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("s", $seller_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $unread_count = $row['count'];
    $stmt->close();
}

// Dashboard menü seçeneklerini hazırla
$menu_items = [
    [
        "id" => "profile",
        "title" => "Profilim",
        "description" => "Mağaza bilgilerinizi görüntüleyin ve düzenleyin.",
        "link" => "../../crud/crud_for_seller/profile_crud/read_profile_seller.php"
    ],
    [
        "id" => "products",
        "title" => "Ürünlerim",
        "description" => "Ürünlerinizi görüntüleyin, ekleyin ve düzenleyin.",
        "link" => "../../crud/crud_for_seller/product_crud/read_product.php"
    ],
    [
        "id" => "messages",
        "title" => "Mesaj Kutusu",
        "description" => "Müşterilerle olan mesajlaşmalarınızı görüntüleyin.",
        "link" => "../../crud/message_crud/inbox.php",
        "unread_count" => $unread_count
    ],
    [
        "id" => "customers",
        "title" => "Sipariş Verenler",
        "description" => "Ürünlerinizi sipariş eden müşterileri görüntüleyin.",
        "link" => "../../crud/crud_for_seller/view_customers.php"
    ]
];

// Satıcı bilgilerini ve menü öğelerini içeren JSON yanıtı
$response = [
    "status" => "success",
    "message" => "Satıcı dashboard bilgileri",
    "data" => [
        "seller" => [
            "store_name" => $seller['store_name'] ?: "Bilinmiyor",
            "email" => $seller['email'] ?: "Bilinmiyor",
            "description" => $seller['description'] ?: "Henüz eklenmedi",
            "rating" => $seller['rating'] !== null ? $seller['rating'] : "Henüz değerlendirilmedi",
            "tax_number" => $seller['tax_number'] ?: "Henüz eklenmedi",
            "official_name" => $seller['official_name'] ?: "Henüz eklenmedi",
            "support_line" => $seller['support_line'] ?: "Henüz eklenmedi",
        ],
        "menu_items" => $menu_items,
        "actions" => [
            "logout" => "logout_seller.php"
        ],
        "unread_messages" => $unread_count
    ]
];

echo json_encode($response);
?>