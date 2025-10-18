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
$sender_type = '';
$sender_id = '';

if (isset($_SESSION['user_id'])) {
    $sender_type = 'USER';
    $sender_id = $_SESSION['user_id'];
} elseif (isset($_SESSION['seller_id'])) {
    $sender_type = 'SELLER';
    $sender_id = $_SESSION['seller_id'];
} else {
    $response = [
        "status" => "error",
        "message" => "Oturum açık değil.",
        "redirect" => "../../authentication/select.php"
    ];
    echo json_encode($response);
    exit();
}

// Mesajlaşılan kişileri getir
$query = "
    SELECT 
        other_id as receiver_id,
        MAX(created_at) as last_message_time
    FROM (
        SELECT 
            CASE 
                WHEN sender_id = ? THEN receiver_id 
                ELSE sender_id 
            END as other_id,
            created_at
        FROM MESSAGES 
        WHERE (sender_id = ? OR receiver_id = ?) AND deleted_at IS NULL
    ) as subquery
    GROUP BY other_id
";

// Sorguyu çalıştır
$stmt = $mysqli->prepare($query);
$stmt->bind_param("sss", $sender_id, $sender_id, $sender_id);
$stmt->execute();
$result = $stmt->get_result();
$receivers = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conversations = [];

// Kişilerin bilgilerini getir
foreach ($receivers as $key => $receiver) {
    $receiver_id = $receiver['receiver_id'];
    
    // Kullanıcı bilgilerini getir (user veya seller)
    if ($sender_type == 'USER') {
        $receiver_type = 'SELLER';
        $query = "SELECT seller_id, store_name as name, email, rating, support_line FROM SELLERS WHERE seller_id = ?";
    } else {
        $receiver_type = 'USER';
        $query = "SELECT user_id, CONCAT(first_name, ' ', last_name) as name, email, phone FROM USERS WHERE user_id = ?";
    }
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("s", $receiver_id);
    $stmt->execute();
    $receiver_result = $stmt->get_result();
    $receiver_info = $receiver_result->fetch_assoc();
    $stmt->close();
    
    if (!$receiver_info) {
        continue; // Kullanıcı/satıcı bulunamadıysa bu mesajı atla
    }
    
    // Son mesajı getir
    $query = "
        SELECT message_id, message_content, created_at, sender_id
        FROM MESSAGES
        WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)) AND deleted_at IS NULL
        ORDER BY created_at DESC
        LIMIT 1
    ";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("ssss", $sender_id, $receiver_id, $receiver_id, $sender_id);
    $stmt->execute();
    $message_result = $stmt->get_result();
    $last_message = $message_result->fetch_assoc();
    $stmt->close();
    
    if (!$last_message) {
        continue; // Son mesaj bulunamadıysa bu kişiyi atla
    }
    
    // Alınan mesaj sayısını hesapla (okundu/okunmadı bilgisi olmadığından tüm alınan mesajlar)
    $query = "
        SELECT COUNT(*) as message_count
        FROM MESSAGES
        WHERE sender_id = ? AND receiver_id = ? AND deleted_at IS NULL
    ";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("ss", $receiver_id, $sender_id);
    $stmt->execute();
    $message_count_result = $stmt->get_result();
    $message_count_data = $message_count_result->fetch_assoc();
    $message_count = $message_count_data['message_count'] ?? 0;
    $stmt->close();
    
    // Konuşma bilgisini hazırla
    $conversations[] = [
        "receiver_id" => $receiver_id,
        "receiver_type" => $receiver_type,
        "receiver_name" => $receiver_info['name'],
        "receiver_email" => $receiver_info['email'],
        "receiver_image" => $receiver_info['profile_image'] ?? null,
        "last_message" => [
            "message_id" => $last_message['message_id'],
            "content" => $last_message['message_content'],
            "time" => $last_message['created_at'],
            "timestamp" => strtotime($last_message['created_at']),
            "is_sent_by_me" => ($last_message['sender_id'] == $sender_id)
        ],
        "message_count" => $message_count
    ];
    
    // Zaman damgasına göre sırala (en son mesajdan en eskiye)
    usort($conversations, function($a, $b) {
        return $b['last_message']['timestamp'] - $a['last_message']['timestamp'];
    });
}

// Yanıt hazırla
$response = [
    "status" => "success",
    "message" => "Mesaj kutusu başarıyla yüklendi",
    "data" => [
        "sender_id" => $sender_id,
        "sender_type" => $sender_type,
        "conversations" => $conversations,
        "count" => count($conversations)
    ]
];

echo json_encode($response);
?>