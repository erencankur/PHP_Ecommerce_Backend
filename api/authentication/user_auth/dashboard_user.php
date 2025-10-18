<?php
include('../../config.php');
session_start();

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Kullanıcı oturumunu kontrol et
if (!isset($_SESSION['user_id'])) {
    $response = [
        "status" => "error",
        "message" => "Oturum açık değil.",
        "redirect" => "login_user.php"
    ];
    echo json_encode($response);
    exit();
}

$user_id = $_SESSION['user_id'];

// Kullanıcı bilgilerini getir
$sql = "SELECT first_name, last_name, email, phone, role FROM USERS WHERE user_id = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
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
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $unread_count = $row['count'];
    $stmt->close();
} else {
    // is_read sütunu yoksa, tüm mesajları say (geçici çözüm)
    $query = "SELECT COUNT(*) as count FROM MESSAGES WHERE receiver_id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("s", $user_id);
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
        "description" => "Kişisel bilgilerinizi görüntüleyin ve düzenleyin.",
        "link" => "../../crud/crud_for_user/profile_crud/read_profile_user.php"
    ],
    [
        "id" => "orders",
        "title" => "Siparişlerim",
        "description" => "Siparişlerinizi görüntüleyin ve takip edin.",
        "link" => "../../crud/crud_for_user/order_crud/view_order.php"
    ],
    [
        "id" => "cart",
        "title" => "Sepetim",
        "description" => "Sepetinizdeki ürünleri görüntüleyin ve düzenleyin.",
        "link" => "../../crud/crud_for_user/cart_crud/view_cart.php"
    ],
    [
        "id" => "explore",
        "title" => "Ürünleri Keşfet",
        "description" => "Tüm ürünleri görüntüleyin ve alışveriş yapın.",
        "link" => "../../crud/crud_for_user/view_all_products.php"
    ],
    [
        "id" => "messages",
        "title" => "Mesaj Kutusu",
        "description" => "Satıcılarla olan mesajlaşmalarınızı görüntüleyin.",
        "link" => "../../crud/message_crud/inbox.php",
        "unread_count" => $unread_count
    ],
    [
        "id" => "wishlist",
        "title" => "İstek Listem",
        "description" => "İstek listenize eklediğiniz ürünleri görüntüleyin.",
        "link" => "../../crud/crud_for_user/wishlist_crud/view_wishlist.php"
    ]
];

// Kullanıcı bilgilerini ve menü öğelerini içeren JSON yanıtı
$response = [
    "status" => "success",
    "message" => "Kullanıcı dashboard bilgileri",
    "data" => [
        "user" => [
            "first_name" => $user['first_name'] ?: "Bilinmiyor",
            "last_name" => $user['last_name'] ?: "Bilinmiyor",
            "full_name" => ($user['first_name'] ?: "") . " " . ($user['last_name'] ?: ""),
            "email" => $user['email'] ?: "Bilinmiyor",
            "phone" => $user['phone'] ?: "Belirtilmemiş",
            "role" => $user['role'] ?: "kullanıcı"
        ],
        "menu_items" => $menu_items,
        "actions" => [
            "logout" => "logout_user.php"
        ],
        "unread_messages" => $unread_count
    ]
];

echo json_encode($response);
?>