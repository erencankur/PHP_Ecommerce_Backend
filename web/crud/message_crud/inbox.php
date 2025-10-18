<?php
include('../../config.php');
session_start();

$sender_type = '';
$sender_id = '';

if (isset($_SESSION['user_id'])) {
    $sender_type = 'USER';
    $sender_id = $_SESSION['user_id'];
} elseif (isset($_SESSION['seller_id'])) {
    $sender_type = 'SELLER';
    $sender_id = $_SESSION['seller_id'];
} else {
    header('Location: ../../authentication/select.php');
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

// Kişilerin bilgilerini getir
foreach ($receivers as $key => $receiver) {
    $receiver_id = $receiver['receiver_id'];
    
    // Kullanıcı bilgilerini getir (user veya seller)
    if ($sender_type == 'USER') {
        $receiver_type = 'SELLER';
        $query = "SELECT store_name as name, email FROM SELLERS WHERE seller_id = ?";
    } else {
        $receiver_type = 'USER';
        $query = "SELECT CONCAT(first_name, ' ', last_name) as name, email FROM USERS WHERE user_id = ?";
    }
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("s", $receiver_id);
    $stmt->execute();
    $receiver_result = $stmt->get_result();
    $receiver_info = $receiver_result->fetch_assoc();
    $stmt->close();
    
    if ($receiver_info) {
        $receivers[$key]['name'] = $receiver_info['name'];
        $receivers[$key]['email'] = $receiver_info['email'];
        $receivers[$key]['type'] = $receiver_type;
    } else {
        $receivers[$key]['name'] = 'Bilinmeyen Kişi';
        $receivers[$key]['email'] = '';
        $receivers[$key]['type'] = 'unknown';
    }
    
    // Son mesajı getir
    $query = "
        SELECT message_content, created_at, sender_id
        FROM MESSAGES
        WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
        ORDER BY created_at DESC
        LIMIT 1
    ";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("ssss", $sender_id, $receiver_id, $receiver_id, $sender_id);
    $stmt->execute();
    $message_result = $stmt->get_result();
    $last_message = $message_result->fetch_assoc();
    $stmt->close();
    
    if ($last_message) {
        $receivers[$key]['last_message'] = $last_message['message_content'];
        $receivers[$key]['last_message_time'] = $last_message['created_at'];
        $receivers[$key]['is_sent_by_me'] = ($last_message['sender_id'] == $sender_id);
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mesaj Kutusu</title>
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
        }
        h1 {
            color: #333;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        .receiver-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .receiver-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background-color 0.2s;
            position: relative;
        }
        .receiver-item:hover {
            background-color: #f9f9f9;
        }
        .receiver-item:last-child {
            border-bottom: none;
        }
        .receiver-name {
            font-weight: bold;
            margin-bottom: 5px;
            font-size: 16px;
        }
        .receiver-email {
            color: #666;
            font-size: 14px;
            margin-bottom: 5px;
        }
        .last-message {
            color: #666;
            font-size: 14px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 600px;
        }
        .message-time {
            position: absolute;
            top: 15px;
            right: 15px;
            color: #999;
            font-size: 12px;
        }
        .unread-badge {
            position: absolute;
            top: 40px;
            right: 15px;
            background-color: #ff4757;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            text-align: center;
            line-height: 20px;
            font-size: 12px;
        }
        .no-messages {
            text-align: center;
            padding: 30px;
            color: #666;
        }
        .back-button {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 15px;
            background-color: #95a5a6;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .sent-by-me {
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Mesaj Kutusu</h1>
        
        <?php if (empty($receivers)): ?>
            <div class="no-messages">
                <p>Henüz hiç mesajınız bulunmamaktadır.</p>
            </div>
        <?php else: ?>
            <ul class="receiver-list">
                <?php foreach ($receivers as $receiver): ?>
                    <li class="receiver-item" onclick="window.location.href='chat.php?receiver_id=<?php echo $receiver['receiver_id']; ?>'">
                        <div class="receiver-name"><?php echo htmlspecialchars($receiver['name']); ?></div>
                        <div class="receiver-email"><?php echo htmlspecialchars($receiver['email']); ?></div>
                        <div class="last-message <?php echo $receiver['is_sent_by_me'] ? 'sent-by-me' : ''; ?>">
                            <?php if ($receiver['is_sent_by_me']): ?>
                                <span>Ben: </span>
                            <?php endif; ?>
                            <?php echo htmlspecialchars(substr($receiver['last_message'], 0, 100)); ?>
                            <?php if (strlen($receiver['last_message']) > 100): ?>...<?php endif; ?>
                        </div>
                        <div class="message-time">
                            <?php 
                                $message_time = strtotime($receiver['last_message_time']);
                                $now = time();
                                $diff = $now - $message_time;
                                
                                if ($diff < 60) {
                                    echo 'Az önce';
                                } elseif ($diff < 3600) {
                                    echo floor($diff / 60) . ' dk önce';
                                } elseif ($diff < 86400) {
                                    echo floor($diff / 3600) . ' saat önce';
                                } elseif ($diff < 604800) {
                                    echo floor($diff / 86400) . ' gün önce';
                                } else {
                                    echo date('d.m.Y', $message_time);
                                }
                            ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        
        <?php if ($sender_type == 'USER'): ?>
            <a href="../../authentication/user_auth/dashboard_user.php" class="back-button">Panele Dön</a>
        <?php else: ?>
            <a href="../../authentication/seller_auth/dashboard_seller.php" class="back-button">Panele Dön</a>
        <?php endif; ?>
    </div>
</body>
</html>