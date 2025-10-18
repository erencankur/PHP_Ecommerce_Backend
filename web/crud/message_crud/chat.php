<?php
include('../../config.php');
session_start();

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
    header('Location: ../../authentication/select.php');
    exit();
}

$receiver_id = $_GET['receiver_id'] ?? '';

if (empty($receiver_id)) {
    header('Location: ../../authentication/select.php');
    exit();
}

// Mesaj gönderme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message_content']) && !empty($_POST['message_content'])) {
    $message_content = $_POST['message_content'];
    
    // Mesajı veritabanına ekle
    $insert_query = "INSERT INTO MESSAGES (sender_type, sender_id, receiver_type, receiver_id, message_content) 
                    VALUES (?, ?, ?, ?, ?)";
    $insert_stmt = $mysqli->prepare($insert_query);
    
    if ($insert_stmt === false) {
        $error_message = "Veritabanı hatası: " . $mysqli->error;
    } else {
        $insert_stmt->bind_param("sssss", $sender_type, $sender_id, $receiver_type, $receiver_id, $message_content);
        $result = $insert_stmt->execute();
        $insert_stmt->close();
        
        if (!$result) {
            $error_message = "Mesaj gönderilirken bir hata oluştu. Lütfen tekrar deneyin.";
        }
    }
    
    // POST verilerini temizlemek için sayfayı yeniden yükle
    header("Location: chat.php?receiver_id=" . $receiver_id);
    exit();
}

// İletişim kurulan kişinin bilgilerini getir
if ($receiver_type == 'USER') {
    $query = "SELECT CONCAT(first_name, ' ', last_name) as name, email FROM USERS WHERE user_id = ?";
} else {
    $query = "SELECT store_name as name, email FROM SELLERS WHERE seller_id = ?";
}

$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $receiver_id);
$stmt->execute();
$result = $stmt->get_result();
$chat_partner = $result->fetch_assoc();
$stmt->close();

if (!$chat_partner) {
    header('Location: ../../authentication/select.php');
    exit();
}

// Mesajları getir
$query = "
    SELECT *
    FROM MESSAGES
    WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
    ORDER BY created_at ASC
";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("ssss", $sender_id, $receiver_id, $receiver_id, $sender_id);
$stmt->execute();
$result = $stmt->get_result();
$messages = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sohbet - <?php echo htmlspecialchars($chat_partner['name']); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            height: calc(100vh - 40px);
        }
        .chat-header {
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .receiver-info {
            flex: 1;
        }
        .receiver-name {
            font-size: 20px;
            font-weight: bold;
            margin: 0;
        }
        .receiver-email {
            color: #666;
            margin: 5px 0 0 0;
        }
        .back-link {
            color: #3498db;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #eee;
            border-radius: 5px;
            background-color: #f9f9f9;
        }
        .mmessage_content {
            margin-bottom: 15px;
            max-width: 70%;
            padding: 10px 15px;
            border-radius: 18px;
            position: relative;
            clear: both;
        }
        .message-sent {
            background-color: #dcf8c6;
            float: right;
            border-bottom-right-radius: 5px;
        }
        .message-received {
            background-color: #f1f0f0;
            float: left;
            border-bottom-left-radius: 5px;
        }
        .message-time {
            font-size: 11px;
            color: #999;
            margin-top: 5px;
            display: block;
            text-align: right;
        }
        .message-form {
            display: flex;
            margin-top: auto;
        }
        .message-input {
            flex: 1;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
            margin-right: 10px;
        }
        .send-button {
            padding: 12px 20px;
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        .send-button:hover {
            background-color: #2980b9;
        }
        .no-messages {
            text-align: center;
            color: #999;
            padding: 20px;
        }
        .clearfix::after {
            content: "";
            clear: both;
            display: table;
        }
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="chat-header">
            <div class="receiver-info">
                <h1 class="receiver-name"><?php echo htmlspecialchars($chat_partner['name']); ?></h1>
                <p class="receiver-email"><?php echo htmlspecialchars($chat_partner['email']); ?></p>
            </div>
            <a href="inbox.php" class="back-link">← Mesaj Kutusuna Dön</a>
        </div>
        
        <?php if (isset($error_message)): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <div class="chat-messages" id="chat-messages">
            <?php if (empty($messages)): ?>
                <div class="no-messages">
                    <p>Henüz mesaj yok. Bir mesaj göndererek sohbete başlayın.</p>
                </div>
            <?php else: ?>
                <?php foreach ($messages as $message_content): ?>
                    <div class="message clearfix">
                        <div class="<?php echo ($message_content['sender_id'] == $sender_id) ? 'message-sent' : 'message-received'; ?>">
                            <?php echo nl2br(htmlspecialchars($message_content['message_content'])); ?>
                            <span class="message-time">
                                <?php echo date('d.m.Y H:i', strtotime($message_content['created_at'])); ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <form class="message-form" action="chat.php?receiver_id=<?php echo $receiver_id; ?>" method="post">
            <textarea class="message-input" name="message_content" placeholder="Mesajınızı yazın..." required></textarea>
            <button type="submit" class="send-button">Gönder</button>
        </form>
    </div>
    
    <script>
        // Sayfa yüklendiğinde sohbet alanını en alta kaydırıyo
        document.addEventListener('DOMContentLoaded', function() {
            var chatMessages = document.getElementById('chat-messages');
            chatMessages.scrollTop = chatMessages.scrollHeight;
        });
    </script>
</body>
</html>