<?php
include('../../config.php');
session_start();

// API yanıtı için gerekli başlıkları ayarla
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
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
    $receiver_type = 'SELLER';
} elseif (isset($_SESSION['seller_id'])) {
    $sender_type = 'SELLER';
    $sender_id = $_SESSION['seller_id'];
    $receiver_type = 'USER';
} else {
    $response = [
        "status" => "error",
        "message" => "Oturum açık değil.",
        "redirect" => "../../authentication/select.php"
    ];
    echo json_encode($response);
    exit();
}

// Yeni sohbet başlatma modu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'start') {
    // JSON verisini al
    $json_data = file_get_contents("php://input");
    $data = json_decode($json_data, true);
    
    // Gerekli parametreleri kontrol et
    if (!isset($data['receiver_id']) || empty($data['receiver_id']) || 
        !isset($data['receiver_type']) || empty($data['receiver_type']) ||
        !isset($data['message_content']) || empty($data['message_content'])) {
        
        $response = [
            "status" => "error",
            "message" => "Eksik parametreler: receiver_id, receiver_type ve message_content gereklidir."
        ];
        echo json_encode($response);
        exit();
    }
    
    $receiver_id = $data['receiver_id'];
    $receiver_type = $data['receiver_type'];
    $message_content = $data['message_content'];
    
    // Alıcı türünü doğrula
    if ($receiver_type !== 'USER' && $receiver_type !== 'SELLER') {
        $response = [
            "status" => "error",
            "message" => "Geçersiz alıcı türü. USER veya SELLER olmalıdır."
        ];
        echo json_encode($response);
        exit();
    }
    
    // Alıcının varlığını kontrol et
    if ($receiver_type === 'USER') {
        $query = "SELECT user_id FROM USERS WHERE user_id = ?";
    } else {
        $query = "SELECT seller_id FROM SELLERS WHERE seller_id = ?";
    }
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("s", $receiver_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $receiver_exists = $result->num_rows > 0;
    $stmt->close();
    
    if (!$receiver_exists) {
        $response = [
            "status" => "error",
            "message" => "Alıcı bulunamadı."
        ];
        echo json_encode($response);
        exit();
    }
    
    // Yeni mesaj oluştur
    $insert_query = "INSERT INTO MESSAGES (sender_type, sender_id, receiver_type, receiver_id, message_content) 
                    VALUES (?, ?, ?, ?, ?)";
    $insert_stmt = $mysqli->prepare($insert_query);
    
    if ($insert_stmt === false) {
        $response = [
            "status" => "error",
            "message" => "Veritabanı hatası: " . $mysqli->error
        ];
        echo json_encode($response);
        exit();
    }
    
    $insert_stmt->bind_param("sssss", $sender_type, $sender_id, $receiver_type, $receiver_id, $message_content);
    $result = $insert_stmt->execute();
    
    if (!$result) {
        $response = [
            "status" => "error",
            "message" => "Mesaj gönderilirken bir hata oluştu: " . $insert_stmt->error
        ];
    } else {
        $message_id = $mysqli->insert_id;
        
        $response = [
            "status" => "success",
            "message" => "Yeni sohbet başarıyla başlatıldı",
            "data" => [
                "message_id" => $message_id,
                "sender_id" => $sender_id,
                "sender_type" => $sender_type,
                "receiver_id" => $receiver_id,
                "receiver_type" => $receiver_type,
                "message_content" => $message_content,
                "created_at" => date('Y-m-d H:i:s'),
                "redirect" => "chat.php?receiver_id=" . $receiver_id
            ]
        ];
    }
    
    $insert_stmt->close();
    echo json_encode($response);
    exit();
}

// Alıcı ID'sini kontrol et (normal mesaj gönderme ve mesaj geçmişini görüntüleme için)
$receiver_id = $_GET['receiver_id'] ?? '';

if (empty($receiver_id)) {
    $response = [
        "status" => "error",
        "message" => "Alıcı ID (receiver_id) parametresi gereklidir."
    ];
    echo json_encode($response);
    exit();
}

// POST isteği ile mesaj gönderme
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // JSON verisini al
    $json_data = file_get_contents("php://input");
    $data = json_decode($json_data, true);
    
    // Mesaj içeriğini kontrol et
    if (!isset($data['message_content']) || empty($data['message_content'])) {
        $response = [
            "status" => "error",
            "message" => "Mesaj içeriği gereklidir."
        ];
        echo json_encode($response);
        exit();
    }
    
    $message_content = $data['message_content'];
    
    // Mesajı veritabanına ekle
    $insert_query = "INSERT INTO MESSAGES (sender_type, sender_id, receiver_type, receiver_id, message_content) 
                    VALUES (?, ?, ?, ?, ?)";
    $insert_stmt = $mysqli->prepare($insert_query);
    
    if ($insert_stmt === false) {
        $response = [
            "status" => "error",
            "message" => "Veritabanı hatası: " . $mysqli->error
        ];
        echo json_encode($response);
        exit();
    }
    
    $insert_stmt->bind_param("sssss", $sender_type, $sender_id, $receiver_type, $receiver_id, $message_content);
    $result = $insert_stmt->execute();
    
    if (!$result) {
        $response = [
            "status" => "error",
            "message" => "Mesaj gönderilirken bir hata oluştu: " . $insert_stmt->error
        ];
    } else {
        $message_id = $mysqli->insert_id;
        
        $response = [
            "status" => "success",
            "message" => "Mesaj başarıyla gönderildi",
            "data" => [
                "message_id" => $message_id,
                "sender_id" => $sender_id,
                "sender_type" => $sender_type,
                "receiver_id" => $receiver_id,
                "receiver_type" => $receiver_type,
                "message_content" => $message_content,
                "created_at" => date('Y-m-d H:i:s')
            ]
        ];
    }
    
    $insert_stmt->close();
    echo json_encode($response);
    exit();
}

// GET isteği ile sohbet geçmişini getirme
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // İletişim kurulan kişinin bilgilerini getir
    if ($receiver_type == 'USER') {
        $query = "SELECT user_id, CONCAT(first_name, ' ', last_name) as name, email, phone FROM USERS WHERE user_id = ?";
    } else {
        $query = "SELECT seller_id, store_name as name, email, rating, support_line FROM SELLERS WHERE seller_id = ?";
    }
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("s", $receiver_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $chat_partner = $result->fetch_assoc();
    $stmt->close();
    
    if (!$chat_partner) {
        $response = [
            "status" => "error",
            "message" => "Alıcı bulunamadı."
        ];
        echo json_encode($response);
        exit();
    }
    
    // Mesajları getir
    $query = "
        SELECT message_id, sender_id, sender_type, receiver_id, receiver_type, message_content, created_at
        FROM MESSAGES
        WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)) AND deleted_at IS NULL
        ORDER BY created_at ASC
    ";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("ssss", $sender_id, $receiver_id, $receiver_id, $sender_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $messages_raw = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    // Mesajları formatla
    $messages = [];
    foreach ($messages_raw as $msg) {
        $messages[] = [
            "message_id" => $msg['message_id'],
            "sender_id" => $msg['sender_id'],
            "sender_type" => $msg['sender_type'],
            "receiver_id" => $msg['receiver_id'],
            "receiver_type" => $msg['receiver_type'],
            "content" => $msg['message_content'],
            "created_at" => $msg['created_at'],
            "timestamp" => strtotime($msg['created_at']),
            "is_sent_by_me" => ($msg['sender_id'] == $sender_id)
        ];
    }
    
    // Yanıtı hazırla
    $response = [
        "status" => "success",
        "message" => "Sohbet başarıyla yüklendi",
        "data" => [
            "chat_partner" => [
                "id" => $receiver_id,
                "type" => $receiver_type,
                "name" => $chat_partner['name'],
                "email" => $chat_partner['email'],
                "profile_image" => $chat_partner['profile_image'] ?? null
            ],
            "messages" => $messages,
            "count" => count($messages),
            "sender" => [
                "id" => $sender_id,
                "type" => $sender_type
            ]
        ]
    ];
    
    echo json_encode($response);
    exit();
}

// Desteklenmeyen HTTP metodu
$response = [
    "status" => "error",
    "message" => "Desteklenmeyen HTTP metodu."
];
echo json_encode($response);
?>