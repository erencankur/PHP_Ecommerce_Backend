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

// Kullanıcı oturumunu kontrol et
if (!isset($_SESSION['seller_id'])) {
    $response = [
        "status" => "error",
        "message" => "Oturum açık değil.",
        "redirect" => "../../authentication/seller_auth/login_seller.php"
    ];
    echo json_encode($response);
    exit();
}

$seller_id = $_SESSION['seller_id'];

// Satıcının konum bilgilerini al
$seller_location_sql = "SELECT latitude, longitude FROM ADDRESSES WHERE owner_id = ? AND owner_type = 'SELLER' AND deleted_at IS NULL LIMIT 1";
$seller_location_stmt = $mysqli->prepare($seller_location_sql);
$seller_location_stmt->bind_param("s", $seller_id);
$seller_location_stmt->execute();
$seller_location_result = $seller_location_stmt->get_result();
$seller_location = $seller_location_result->fetch_assoc();
$seller_location_stmt->close();

$seller_lat = $seller_location['latitude'] ?? 0;
$seller_lng = $seller_location['longitude'] ?? 0;

// Satıcının ürünlerini sipariş eden müşterileri getir
$query = "SELECT DISTINCT 
            u.user_id, 
            u.first_name, 
            u.last_name, 
            u.email,
            u.phone,
            a.latitude, 
            a.longitude,
            a.province,
            a.district,
            a.neighborhood,
            a.street,
            a.building_number,
            a.full_address,
            p.product_id, 
            p.name AS product_name, 
            p.original_price,
            p.discount_price,
            o.order_id, 
            o.created_at AS order_date, 
            o.status,
            o.total_price,
            oi.quantity,
            oi.price AS item_price
          FROM ORDERS o
          JOIN ORDER_ITEMS oi ON o.order_id = oi.order_id
          JOIN PRODUCTS p ON oi.product_id = p.product_id
          JOIN USERS u ON o.user_id = u.user_id
          LEFT JOIN ADDRESSES a ON u.user_id = a.owner_id AND a.owner_type = 'USER' AND a.deleted_at IS NULL
          WHERE p.seller_id = ?
          ORDER BY o.created_at DESC";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $seller_id);
$stmt->execute();
$result = $stmt->get_result();
$customers_raw = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Haversine formülü ile iki nokta arasındaki mesafeyi hesaplama (km cinsinden)
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    if ($lat1 == 0 || $lon1 == 0 || $lat2 == 0 || $lon2 == 0) {
        return null; // Konum bilgisi eksikse null döndür
    }
    
    $earthRadius = 6371;
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    $distance = $earthRadius * $c;
    
    return round($distance, 1); // Bir ondalık basamağa yuvarla
}

// Müşterileri ve siparişleri düzenlenmiş bir yapıda oluştur
$customers = [];
$customer_map = []; // Tekrarlanan müşterileri önlemek için

foreach ($customers_raw as $item) {
    $user_id = $item['user_id'];
    
    // Müşteri mesafesini hesapla
    $distance = calculateDistance(
        $seller_lat, 
        $seller_lng, 
        $item['latitude'] ?? 0, 
        $item['longitude'] ?? 0
    );
    
    // Sipariş durumunu Türkçeleştir
    $status_tr = '';
    switch ($item['status']) {
        case 'pending':
            $status_tr = 'Beklemede';
            break;
        case 'processing':
            $status_tr = 'İşleniyor';
            break;
        case 'shipped':
            $status_tr = 'Kargoda';
            break;
        case 'delivered':
            $status_tr = 'Teslim Edildi';
            break;
        case 'cancelled':
            $status_tr = 'İptal Edildi';
            break;
        case 'returned':
            $status_tr = 'İade Edildi';
            break;
        default:
            $status_tr = $item['status'];
    }
    
    // Sipariş öğesini oluştur
    $order_item = [
        "order_id" => $item['order_id'],
        "product_id" => $item['product_id'],
        "product_name" => $item['product_name'],
        "quantity" => $item['quantity'],
        "item_price" => (float)$item['item_price'],
        "original_price" => (float)$item['original_price'],
        "discount_price" => isset($item['discount_price']) ? (float)$item['discount_price'] : null,
        "order_date" => $item['order_date'],
        "formatted_date" => date('d.m.Y H:i', strtotime($item['order_date'])),
        "status" => $item['status'],
        "status_tr" => $status_tr,
        "total_price" => (float)$item['total_price']
    ];
    
    // Eğer bu müşteri daha önce listeye eklenmişse, sadece siparişini ekle
    if (isset($customer_map[$user_id])) {
        $customers[$customer_map[$user_id]]['orders'][] = $order_item;
    } else {
        // Yeni müşteri oluştur
        $customer = [
            "user_id" => $user_id,
            "first_name" => $item['first_name'],
            "last_name" => $item['last_name'],
            "full_name" => $item['first_name'] . ' ' . $item['last_name'],
            "email" => $item['email'],
            "phone" => $item['phone'],
            "location" => [
                "latitude" => isset($item['latitude']) ? (float)$item['latitude'] : null,
                "longitude" => isset($item['longitude']) ? (float)$item['longitude'] : null,
                "province" => $item['province'] ?? null,
                "district" => $item['district'] ?? null,
                "neighborhood" => $item['neighborhood'] ?? null,
                "street" => $item['street'] ?? null,
                "building_number" => $item['building_number'] ?? null,
                "full_address" => $item['full_address'] ?? null,
            ],
            "distance" => $distance,
            "orders" => [$order_item],
            "actions" => [
                "message" => "../message_crud/chat.php?receiver_id=" . $user_id
            ]
        ];
        
        $customers[] = $customer;
        $customer_map[$user_id] = count($customers) - 1;
    }
}

// Satıcının genel bilgilerini ekle
$seller_info_query = "SELECT store_name, email, description, rating, support_line FROM SELLERS WHERE seller_id = ?";
$seller_info_stmt = $mysqli->prepare($seller_info_query);
$seller_info_stmt->bind_param("s", $seller_id);
$seller_info_stmt->execute();
$seller_info_result = $seller_info_stmt->get_result();
$seller_info = $seller_info_result->fetch_assoc();
$seller_info_stmt->close();

// Yanıt hazırla
$response = [
    "status" => "success",
    "message" => "Müşteri listesi başarıyla alındı",
    "data" => [
        "seller" => [
            "seller_id" => $seller_id,
            "store_name" => $seller_info['store_name'] ?? null,
            "email" => $seller_info['email'] ?? null,
            "description" => $seller_info['description'] ?? null,
            "rating" => isset($seller_info['rating']) ? (float)$seller_info['rating'] : null,
            "support_line" => $seller_info['support_line'] ?? null,
            "location" => [
                "latitude" => isset($seller_lat) ? (float)$seller_lat : null,
                "longitude" => isset($seller_lng) ? (float)$seller_lng : null
            ]
        ],
        "customers" => $customers,
        "count" => count($customers)
    ]
];

echo json_encode($response);
?>