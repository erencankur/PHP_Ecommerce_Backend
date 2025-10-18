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

// Ürün ID parametresini kontrol et
if (!isset($_GET['product_id'])) {
    $response = [
        "status" => "error",
        "message" => "Ürün ID parametresi gereklidir."
    ];
    echo json_encode($response);
    exit();
}

$product_id = (int)$_GET['product_id'];

// Ürün bilgilerini getir
$query = "SELECT p.*, c.name as category_name, s.store_name, s.seller_id, s.description as seller_description, 
                 s.rating as seller_rating, s.support_line
          FROM PRODUCTS p
          JOIN SELLERS s ON p.seller_id = s.seller_id
          LEFT JOIN CATEGORIES c ON p.category_id = c.category_id
          WHERE p.product_id = ? AND p.deleted_at IS NULL";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if (!$product) {
    $response = [
        "status" => "error",
        "message" => "Ürün bulunamadı."
    ];
    echo json_encode($response);
    exit();
}

// Ürün resimlerini getir
$query = "SELECT image_id, url, alt_text FROM PRODUCT_IMAGES WHERE product_id = ? AND deleted_at IS NULL";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$images = [];
while ($image = $result->fetch_assoc()) {
    $images[] = [
        'image_id' => (int)$image['image_id'],
        'url' => $image['url'],
        'alt_text' => $image['alt_text']
    ];
}
$stmt->close();

// Ürün özniteliklerini getir
$query = "SELECT pav.pav_id, ca.attribute_id, ca.attribute_name, pav.value 
          FROM PRODUCT_ATTRIBUTE_VALUES pav 
          JOIN CATEGORY_ATTRIBUTES ca ON pav.attribute_id = ca.attribute_id 
          WHERE pav.product_id = ? AND pav.deleted_at IS NULL";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$attributes = [];
while ($attr = $result->fetch_assoc()) {
    $attributes[] = [
        'pav_id' => (int)$attr['pav_id'],
        'attribute_id' => (int)$attr['attribute_id'],
        'attribute_name' => $attr['attribute_name'],
        'value' => $attr['value']
    ];
}
$stmt->close();

// Ürün değerlendirmelerini getir
$query = "SELECT r.review_id, r.rating, r.comment, r.created_at, 
                 u.user_id, u.first_name, u.last_name
          FROM REVIEWS r
          JOIN USERS u ON r.user_id = u.user_id
          WHERE r.product_id = ? AND r.deleted_at IS NULL
          ORDER BY r.created_at DESC";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$reviews = [];
while ($review = $result->fetch_assoc()) {
    $reviews[] = [
        'review_id' => (int)$review['review_id'],
        'rating' => (int)$review['rating'],
        'comment' => $review['comment'],
        'created_at' => $review['created_at'],
        'user' => [
            'user_id' => $review['user_id'],
            'name' => $review['first_name'] . ' ' . $review['last_name']
        ],
        'is_own_review' => ($review['user_id'] === $user_id)
    ];
}
$stmt->close();

// Kullanıcının bu ürün için değerlendirme yapıp yapmadığını kontrol et
$query = "SELECT review_id FROM REVIEWS 
          WHERE product_id = ? AND user_id = ? AND deleted_at IS NULL";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("is", $product_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_has_reviewed = $result->num_rows > 0;
$user_review_id = $result->num_rows > 0 ? (int)$result->fetch_assoc()['review_id'] : null;
$stmt->close();

// Satıcının konumunu al
$query = "SELECT address_id, province, district, neighborhood, street, building_number, 
                 full_address, latitude, longitude
          FROM ADDRESSES 
          WHERE owner_id = ? AND owner_type = 'SELLER' AND deleted_at IS NULL
          LIMIT 1";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $product['seller_id']);
$stmt->execute();
$result = $stmt->get_result();
$seller_address = $result->fetch_assoc();
$stmt->close();

// Kullanıcının konumunu al
$query = "SELECT latitude, longitude 
          FROM ADDRESSES 
          WHERE owner_id = ? AND owner_type = 'USER' AND deleted_at IS NULL 
          LIMIT 1";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_location = $result->fetch_assoc();
$has_location = ($user_location && $user_location['latitude'] && $user_location['longitude']);
$stmt->close();

// Satıcının diğer benzer ürünlerini getir
$query = "SELECT p.product_id, p.name, p.original_price, p.discount_price, 
                 MAX(pi.url) as image_url
          FROM PRODUCTS p
          LEFT JOIN PRODUCT_IMAGES pi ON p.product_id = pi.product_id AND pi.deleted_at IS NULL
          WHERE p.seller_id = ? AND p.product_id != ? AND p.deleted_at IS NULL
          GROUP BY p.product_id, p.name, p.original_price, p.discount_price
          ORDER BY p.created_at DESC
          LIMIT 5";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("si", $product['seller_id'], $product_id);
$stmt->execute();
$result = $stmt->get_result();
$related_products = [];
while ($related = $result->fetch_assoc()) {
    $price = $related['discount_price'] ? $related['discount_price'] : $related['original_price'];
    $related_products[] = [
        'product_id' => (int)$related['product_id'],
        'name' => $related['name'],
        'price' => [
            'original' => (float)$related['original_price'],
            'discount' => $related['discount_price'] ? (float)$related['discount_price'] : null,
            'current' => (float)$price
        ],
        'image_url' => $related['image_url']
    ];
}
$stmt->close();

// Mesafe hesapla
$distance = null;
if ($has_location && $seller_address && $seller_address['latitude'] && $seller_address['longitude']) {
    // Haversine formülü ile mesafe hesaplama
    $earth_radius = 6371; // km
    $lat1 = deg2rad($user_location['latitude']);
    $lon1 = deg2rad($user_location['longitude']);
    $lat2 = deg2rad($seller_address['latitude']);
    $lon2 = deg2rad($seller_address['longitude']);
    
    $dlat = $lat2 - $lat1;
    $dlon = $lon2 - $lon1;
    
    $a = sin($dlat/2) * sin($dlat/2) + cos($lat1) * cos($lat2) * sin($dlon/2) * sin($dlon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    $distance = $earth_radius * $c;
}

// Yanıt hazırla
$response = [
    "status" => "success",
    "message" => "Ürün detayları başarıyla getirildi",
    "data" => [
        "product" => [
            "product_id" => (int)$product['product_id'],
            "name" => $product['name'],
            "description" => $product['description'],
            "price" => [
                "original" => (float)$product['original_price'],
                "discount" => $product['discount_price'] ? (float)$product['discount_price'] : null,
                "current" => $product['discount_price'] ? (float)$product['discount_price'] : (float)$product['original_price'],
                "discount_percentage" => $product['discount_price'] ? 
                    round((($product['original_price'] - $product['discount_price']) / $product['original_price']) * 100) : 0
            ],
            "stock_quantity" => (int)$product['stock_quantity'],
            "category" => [
                "category_id" => (int)$product['category_id'],
                "name" => $product['category_name']
            ],
            "created_at" => $product['created_at'],
            "updated_at" => $product['updated_at'],
            "images" => $images,
            "attributes" => $attributes
        ],
        "seller" => [
            "seller_id" => $product['seller_id'],
            "store_name" => $product['store_name'],
            "description" => $product['seller_description'],
            "rating" => (float)$product['seller_rating'],
            "support_line" => $product['support_line'],
            "address" => $seller_address ? [
                "address_id" => (int)$seller_address['address_id'],
                "full_address" => $seller_address['full_address'],
                "province" => $seller_address['province'],
                "district" => $seller_address['district'],
                "location" => [
                    "latitude" => (float)$seller_address['latitude'],
                    "longitude" => (float)$seller_address['longitude']
                ]
            ] : null,
            "distance" => $distance ? [
                "value" => (float)$distance,
                "unit" => "km"
            ] : null
        ],
        "reviews" => [
            "items" => $reviews,
            "total" => count($reviews),
            "average_rating" => count($reviews) > 0 ? 
                array_reduce($reviews, function($carry, $item) { 
                    return $carry + $item['rating']; 
                }, 0) / count($reviews) : 0
        ],
        "user" => [
            "has_reviewed" => $user_has_reviewed,
            "review_id" => $user_review_id,
            "has_location" => $has_location
        ],
        "related_products" => $related_products,
        "actions" => [
            "add_to_cart" => "../crud_for_user/cart_crud/add_to_cart.php",
            "add_to_wishlist" => "../crud_for_user/wishlist_crud/add_to_wishlist.php",
            "send_message" => "../message_crud/chat.php?receiver_id=" . $product['seller_id'],
            "add_review" => "../crud_for_user/review_crud/add_review.php",
            "update_review" => "../crud_for_user/review_crud/update_review.php",
            "delete_review" => "../crud_for_user/review_crud/delete_review.php",
            "view_seller" => "view_seller_details.php?seller_id=" . $product['seller_id']
        ]
    ]
];

echo json_encode($response);
?>