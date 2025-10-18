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
if (!isset($_SESSION['user_id'])) {
    $response = [
        "status" => "error",
        "message" => "Oturum açık değil.",
        "redirect" => "../../../authentication/user_auth/login_user.php"
    ];
    echo json_encode($response);
    exit();
}

$user_id = $_SESSION['user_id'];

// Satıcı ID parametresini kontrol et
if (!isset($_GET['seller_id'])) {
    $response = [
        "status" => "error",
        "message" => "Satıcı ID parametresi gereklidir."
    ];
    echo json_encode($response);
    exit();
}

$seller_id = $_GET['seller_id'];

// Satıcı bilgilerini getir
$query = "SELECT * FROM SELLERS WHERE seller_id = ? AND deleted_at IS NULL";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $seller_id);
$stmt->execute();
$result = $stmt->get_result();
$seller = $result->fetch_assoc();
$stmt->close();

if (!$seller) {
    $response = [
        "status" => "error",
        "message" => "Satıcı bulunamadı."
    ];
    echo json_encode($response);
    exit();
}

// Ürün limiti ve offset parametrelerini al
$product_limit = isset($_GET['product_limit']) ? (int)$_GET['product_limit'] : 10;
$product_offset = isset($_GET['product_offset']) ? (int)$_GET['product_offset'] : 0;

// Satıcının adres bilgilerini getir
$query = "SELECT * FROM ADDRESSES WHERE owner_id = ? AND owner_type = 'SELLER' AND deleted_at IS NULL";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $seller_id);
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
        ]
    ];
}
$stmt->close();

// Kullanıcının konum bilgilerini al
$user_location_sql = "SELECT latitude, longitude FROM ADDRESSES WHERE owner_id = ? AND owner_type = 'USER' AND deleted_at IS NULL LIMIT 1";
$user_location_stmt = $mysqli->prepare($user_location_sql);
$user_location_stmt->bind_param("s", $user_id);
$user_location_stmt->execute();
$user_location_result = $user_location_stmt->get_result();
$user_location = $user_location_result->fetch_assoc();
$user_location_stmt->close();

$has_location = ($user_location && $user_location['latitude'] && $user_location['longitude']);

// Mesafeleri hesapla
if ($has_location && !empty($addresses)) {
    foreach ($addresses as &$address) {
        if ($address['location']['latitude'] && $address['location']['longitude']) {
            // Haversine formülü ile mesafe hesaplama
            $earth_radius = 6371; // km
            $lat1 = deg2rad($user_location['latitude']);
            $lon1 = deg2rad($user_location['longitude']);
            $lat2 = deg2rad($address['location']['latitude']);
            $lon2 = deg2rad($address['location']['longitude']);
            
            $dlat = $lat2 - $lat1;
            $dlon = $lon2 - $lon1;
            
            $a = sin($dlat/2) * sin($dlat/2) + cos($lat1) * cos($lat2) * sin($dlon/2) * sin($dlon/2);
            $c = 2 * atan2(sqrt($a), sqrt(1-$a));
            $distance = $earth_radius * $c;
            
            $address['distance'] = [
                'value' => (float)$distance,
                'unit' => 'km'
            ];
        }
    }
}

// Satıcının ürünlerini getir
$query = "SELECT p.product_id, p.name, p.description, p.original_price, p.discount_price, 
                 p.stock_quantity, p.category_id, c.name as category_name, p.created_at, MAX(pi.url) AS image_url
          FROM PRODUCTS p
          LEFT JOIN PRODUCT_IMAGES pi ON p.product_id = pi.product_id AND pi.deleted_at IS NULL
          LEFT JOIN CATEGORIES c ON p.category_id = c.category_id
          WHERE p.seller_id = ? AND p.deleted_at IS NULL
          GROUP BY p.product_id, p.name, p.description, p.original_price, p.discount_price, 
                   p.stock_quantity, p.category_id, c.name, p.created_at
          ORDER BY p.created_at DESC
          LIMIT ? OFFSET ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("sii", $seller_id, $product_limit, $product_offset);
$stmt->execute();
$result = $stmt->get_result();
$products = [];
while ($product = $result->fetch_assoc()) {
    $price = $product['discount_price'] ? $product['discount_price'] : $product['original_price'];
    $discount_percentage = $product['discount_price'] ? round((($product['original_price'] - $product['discount_price']) / $product['original_price']) * 100) : 0;
    
    $products[] = [
        'product_id' => (int)$product['product_id'],
        'name' => $product['name'],
        'description' => $product['description'],
        'price' => [
            'original' => (float)$product['original_price'],
            'discount' => $product['discount_price'] ? (float)$product['discount_price'] : null,
            'current' => (float)$price,
            'discount_percentage' => $discount_percentage
        ],
        'stock_quantity' => (int)$product['stock_quantity'],
        'category' => [
            'category_id' => (int)$product['category_id'],
            'name' => $product['category_name']
        ],
        'image_url' => $product['image_url'],
        'created_at' => $product['created_at']
    ];
}
$stmt->close();

// Toplam ürün sayısını getir
$count_query = "SELECT COUNT(*) as total FROM PRODUCTS WHERE seller_id = ? AND deleted_at IS NULL";
$count_stmt = $mysqli->prepare($count_query);
$count_stmt->bind_param("s", $seller_id);
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_products = (int)$count_result->fetch_assoc()['total'];
$count_stmt->close();

// Satıcının ortalama puanını hesapla
$rating_query = "SELECT AVG(r.rating) as avg_rating, COUNT(r.review_id) as review_count
                 FROM REVIEWS r
                 JOIN PRODUCTS p ON r.product_id = p.product_id
                 WHERE p.seller_id = ? AND r.deleted_at IS NULL AND p.deleted_at IS NULL";
$rating_stmt = $mysqli->prepare($rating_query);
$rating_stmt->bind_param("s", $seller_id);
$rating_stmt->execute();
$rating_result = $rating_stmt->get_result();
$rating_data = $rating_result->fetch_assoc();
$rating_stmt->close();

$avg_rating = $rating_data['avg_rating'] ? (float)$rating_data['avg_rating'] : null;
$review_count = (int)$rating_data['review_count'];

// Yanıt oluştur
$response = [
    "status" => "success",
    "message" => "Satıcı bilgileri başarıyla getirildi",
    "data" => [
        "seller" => [
            "seller_id" => $seller['seller_id'],
            "store_name" => $seller['store_name'],
            "description" => $seller['description'],
            "rating" => [
                "value" => $avg_rating,
                "count" => $review_count
            ],
            "official_name" => $seller['official_name'],
            "support_line" => $seller['support_line'],
            "created_at" => $seller['created_at']
        ],
        "addresses" => $addresses,
        "products" => [
            "items" => $products,
            "pagination" => [
                "total" => $total_products,
                "limit" => $product_limit,
                "offset" => $product_offset,
                "has_more" => ($product_offset + $product_limit < $total_products)
            ]
        ],
        "user" => [
            "has_location" => $has_location,
            "location" => $has_location ? [
                "latitude" => (float)$user_location['latitude'],
                "longitude" => (float)$user_location['longitude']
            ] : null
        ],
        "actions" => [
            "view_all_products" => "view_all_products.php?seller_id=" . $seller_id,
            "send_message" => "../message_crud/chat.php?receiver_id=" . $seller_id,
            "ask_question" => "../crud_for_user/seller_question_crud/ask_question.php?seller_id=" . $seller_id
        ]
    ]
];

echo json_encode($response);
?>