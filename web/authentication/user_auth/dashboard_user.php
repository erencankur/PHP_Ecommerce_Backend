<?php
include('../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login_user.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Kullanıcının bilgilerini getir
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
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kullanıcı Paneli</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background-color: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
        }
        .welcome-message {
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        .dashboard-menu {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .menu-item {
            background-color: #f9f9f9;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        .menu-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .menu-item a {
            color: #333;
            text-decoration: none;
            font-weight: bold;
            font-size: 18px;
            display: block;
            margin-bottom: 10px;
        }
        .menu-item p {
            color: #666;
            margin: 0;
        }
        .logout-button {
            display: inline-block;
            margin-top: 30px;
            padding: 10px 15px;
            background-color: #e74c3c;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .badge {
            display: inline-block;
            background-color: #ff4757;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            text-align: center;
            line-height: 20px;
            font-size: 12px;
            margin-left: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="welcome-message">
            <h1>Hoş Geldiniz, <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>!</h1>
            <p>Kullanıcı panelinizden hesabınızı yönetebilir ve alışveriş işlemlerinizi takip edebilirsiniz.</p>
        </div>
        
        <div class="dashboard-menu">
            <div class="menu-item">
                <a href="../../crud/crud_for_user/profile_crud/read_profile_user.php">Profilim</a>
                <p>Kişisel bilgilerinizi görüntüleyin ve düzenleyin.</p>
            </div>
            
            <div class="menu-item">
                <a href="../../crud/crud_for_user/order_crud/view_order.php">Siparişlerim</a>
                <p>Siparişlerinizi görüntüleyin ve takip edin.</p>
            </div>
            
            <div class="menu-item">
                <a href="../../crud/crud_for_user/cart_crud/view_cart.php">Sepetim</a>
                <p>Sepetinizdeki ürünleri görüntüleyin ve düzenleyin.</p>
            </div>
            
            <div class="menu-item">
                <a href="../../crud/crud_for_user/view_all_products.php">Ürünleri Keşfet</a>
                <p>Tüm ürünleri görüntüleyin ve alışveriş yapın.</p>
            </div>
            
            <div class="menu-item">
                <a href="../../crud/message_crud/inbox.php">Mesaj Kutusu</a>
                <p>Satıcılarla olan mesajlaşmalarınızı görüntüleyin.</p>
            </div>
            
            <div class="menu-item">
                <a href="../../crud/crud_for_user/wishlist_crud/view_wishlist.php">İstek Listem</a>
                <p>İstek listenize eklediğiniz ürünleri görüntüleyin.</p>
            </div>
        </div>
        
        <a href="logout_user.php" class="logout-button">Çıkış Yap</a>
    </div>
</body>
</html>