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

// URL parametrelerini işle
$seller_id = isset($_GET['seller_id']) ? $_GET['seller_id'] : null;
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : null;
$search_term = isset($_GET['search']) ? $_GET['search'] : null;
$sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'distance'; // distance, price, newest
$sort_order = isset($_GET['sort_order']) ? $_GET['sort_order'] : 'asc'; // asc, desc
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50; // Varsayılan 50
$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;

// Kullanıcının konum bilgilerini al
$user_location_sql = "SELECT latitude, longitude FROM ADDRESSES WHERE owner_id = ? AND owner_type = 'USER' AND deleted_at IS NULL LIMIT 1";
$user_location_stmt = $mysqli->prepare($user_location_sql);
$user_location_stmt->bind_param("s", $user_id);
$user_location_stmt->execute();
$user_location_result = $user_location_stmt->get_result();
$user_location = $user_location_result->fetch_assoc();
$user_location_stmt->close();

$has_location = ($user_location && $user_location['latitude'] && $user_location['longitude']);

// Temel SQL sorgusu
$sql = "SELECT p.product_id, p.name, p.description, p.original_price, p.discount_price, 
               p.stock_quantity, p.category_id, p.created_at, s.store_name, s.seller_id, 
               s.rating as seller_rating, MAX(pi.url) AS image_url";

// Konum bilgisi varsa mesafe hesapla
if ($has_location) {
    $sql .= ", a.latitude AS seller_lat, a.longitude AS seller_lng,
             (6371 * acos(cos(radians(?)) * cos(radians(a.latitude)) * cos(radians(a.longitude) - radians(?)) 
             + sin(radians(?)) * sin(radians(a.latitude)))) AS distance";
}

$sql .= " FROM PRODUCTS p 
          JOIN SELLERS s ON p.seller_id = s.seller_id
          LEFT JOIN PRODUCT_IMAGES pi ON p.product_id = pi.product_id AND pi.deleted_at IS NULL
          LEFT JOIN ADDRESSES a ON s.seller_id = a.owner_id AND a.owner_type = 'SELLER' AND a.deleted_at IS NULL
          WHERE p.deleted_at IS NULL";

// Belirli bir satıcının ürünleri için filtre
if ($seller_id) {
    $sql .= " AND p.seller_id = ?";
}

// Belirli bir kategorinin ürünleri için filtre
if ($category_id) {
    $sql .= " AND p.category_id = ?";
}

// Arama terimi için filtre
if ($search_term) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
}

$sql .= " GROUP BY p.product_id";

// Sıralama seçenekleri
if ($sort_by == 'price') {
    // İndirimli fiyatı varsa onu, yoksa normal fiyatı kullan
    $sql .= " ORDER BY COALESCE(p.discount_price, p.original_price) " . ($sort_order == 'desc' ? 'DESC' : 'ASC');
} else if ($sort_by == 'newest') {
    $sql .= " ORDER BY p.created_at " . ($sort_order == 'desc' ? 'DESC' : 'ASC');
} else if ($sort_by == 'distance' && $has_location) {
    $sql .= " ORDER BY distance " . ($sort_order == 'desc' ? 'DESC' : 'ASC');
} else {
    // Varsayılan sıralama
    $sql .= " ORDER BY p.created_at DESC";
}

// Limit ve offset
$sql .= " LIMIT ? OFFSET ?";

// Parametreleri hazırla
$types = "";
$params = [];

if ($has_location) {
    $types .= "ddd"; // latitude, longitude, latitude parametreleri için
    array_push($params, $user_location['latitude'], $user_location['longitude'], $user_location['latitude']);
}

if ($seller_id) {
    $types .= "s";
    $params[] = $seller_id;
}

if ($category_id) {
    $types .= "i";
    $params[] = $category_id;
}

if ($search_term) {
    $search_param = '%' . $search_term . '%';
    $types .= "ss";
    array_push($params, $search_param, $search_param);
}

$types .= "ii"; // LIMIT ve OFFSET parametreleri için
array_push($params, $limit, $offset);

// Parametreleri sorguya bağla
$stmt = $mysqli->prepare($sql);
if ($types) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Ürünleri al
$products = [];
while ($row = $result->fetch_assoc()) {
    $price = $row['discount_price'] ? $row['discount_price'] : $row['original_price'];
    $discount_percentage = $row['discount_price'] ? round((($row['original_price'] - $row['discount_price']) / $row['original_price']) * 100) : 0;
    
    $product = [
        'product_id' => (int)$row['product_id'],
        'name' => $row['name'],
        'description' => $row['description'],
        'price' => [
            'original' => (float)$row['original_price'],
            'discount' => $row['discount_price'] ? (float)$row['discount_price'] : null,
            'current' => (float)$price,
            'discount_percentage' => $discount_percentage
        ],
        'stock_quantity' => (int)$row['stock_quantity'],
        'category_id' => (int)$row['category_id'],
        'seller' => [
            'seller_id' => $row['seller_id'],
            'store_name' => $row['store_name'],
            'rating' => (float)$row['seller_rating']
        ],
        'image_url' => $row['image_url'],
        'created_at' => $row['created_at']
    ];
    
    if ($has_location && isset($row['distance'])) {
        $product['distance'] = [
            'value' => (float)$row['distance'],
            'unit' => 'km'
        ];
        $product['seller']['location'] = [
            'latitude' => (float)$row['seller_lat'],
            'longitude' => (float)$row['seller_lng']
        ];
    }
    
    $products[] = $product;
}
$stmt->close();

// Toplam ürün sayısını hesapla (pagination için)
$count_sql = "SELECT COUNT(DISTINCT p.product_id) as total FROM PRODUCTS p WHERE p.deleted_at IS NULL";
if ($seller_id) {
    $count_sql .= " AND p.seller_id = '$seller_id'";
}
if ($category_id) {
    $count_sql .= " AND p.category_id = $category_id";
}
if ($search_term) {
    $search_param = '%' . $search_term . '%';
    $count_sql .= " AND (p.name LIKE '$search_param' OR p.description LIKE '$search_param')";
}

$count_result = $mysqli->query($count_sql);
$total_products = $count_result->fetch_assoc()['total'];

// Kategori listesini getir (filtre için)
$categories_sql = "SELECT c.category_id, c.name, c.parent_category_id,
                  (SELECT COUNT(*) FROM PRODUCTS p WHERE p.category_id = c.category_id AND p.deleted_at IS NULL) as product_count
                  FROM CATEGORIES c 
                  WHERE c.deleted_at IS NULL
                  ORDER BY c.name";
$categories_result = $mysqli->query($categories_sql);
$categories = [];

while ($category = $categories_result->fetch_assoc()) {
    $categories[] = [
        'category_id' => (int)$category['category_id'],
        'name' => $category['name'],
        'parent_category_id' => $category['parent_category_id'] ? (int)$category['parent_category_id'] : null,
        'product_count' => (int)$category['product_count']
    ];
}

// Yanıt oluştur
$response = [
    "status" => "success",
    "message" => "Ürünler başarıyla getirildi",
    "data" => [
        "products" => $products,
        "pagination" => [
            "total" => (int)$total_products,
            "limit" => $limit,
            "offset" => $offset,
            "has_more" => ($offset + $limit < $total_products)
        ],
        "filters" => [
            "categories" => $categories,
            "has_location" => $has_location,
            "sort_options" => [
                "distance" => "Mesafeye Göre",
                "price" => "Fiyata Göre",
                "newest" => "Yeniden Eskiye"
            ],
            "active_filters" => [
                "seller_id" => $seller_id,
                "category_id" => $category_id,
                "search" => $search_term,
                "sort_by" => $sort_by,
                "sort_order" => $sort_order
            ]
        ],
        "user_location" => $has_location ? [
            "latitude" => (float)$user_location['latitude'],
            "longitude" => (float)$user_location['longitude']
        ] : null
    ]
];

echo json_encode($response);
?>