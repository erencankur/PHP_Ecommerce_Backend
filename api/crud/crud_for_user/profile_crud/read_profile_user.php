<?php
include('../../../config.php');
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

// Kullanıcı bilgilerini getir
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

// Kullanıcının adreslerini getir
$query = "SELECT * FROM ADDRESSES WHERE owner_id = ? AND owner_type = 'USER' AND deleted_at IS NULL";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$addresses = [];

while ($address = $result->fetch_assoc()) {
    $addresses[] = [
        'address_id' => (int)$address['address_id'],
        'province' => $address['province'],
        'district' => $address['district'],
        'neighborhood' => $address['neighborhood'],
        'street' => $address['street'],
        'building_number' => $address['building_number'],
        'full_address' => $address['full_address'],
        'location' => [
            'latitude' => (float)$address['latitude'],
            'longitude' => (float)$address['longitude']
        ],
        'created_at' => $address['created_at'],
        'updated_at' => $address['updated_at']
    ];
}
$stmt->close();

// Kullanıcının sipariş istatistiklerini getir
$order_stats_query = "SELECT 
                        COUNT(*) as total_orders,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
                        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
                        SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as returned_orders
                      FROM ORDERS 
                      WHERE user_id = ? AND deleted_at IS NULL";
$order_stats_stmt = $mysqli->prepare($order_stats_query);
$order_stats_stmt->bind_param("s", $user_id);
$order_stats_stmt->execute();
$order_stats_result = $order_stats_stmt->get_result();
$order_stats = $order_stats_result->fetch_assoc();
$order_stats_stmt->close();

// Yanıtı hazırla
$userData = [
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
];

$response = [
    "status" => "success",
    "message" => "Kullanıcı profil bilgileri başarıyla getirildi",
    "data" => [
        "user" => $userData,
        "addresses" => $addresses,
        "order_stats" => [
            "total" => (int)$order_stats['total_orders'],
            "pending" => (int)$order_stats['pending_orders'],
            "delivered" => (int)$order_stats['delivered_orders'],
            "cancelled" => (int)$order_stats['cancelled_orders'],
            "returned" => (int)$order_stats['returned_orders']
        ],
        "actions" => [
            "update_profile" => "update_profile_user.php",
            "manage_addresses" => "../../address_crud/read_address.php?owner_type=USER&owner_id=" . $user_id,
            "view_orders" => "../../order_crud/view_user_orders.php",
            "view_wishlist" => "../../wishlist_crud/view_wishlist.php",
            "view_cart" => "../../cart_crud/view_cart.php",
            "back_to_dashboard" => "../../../../authentication/user_auth/dashboard_user.php"
        ]
    ]
];

echo json_encode($response);
?>