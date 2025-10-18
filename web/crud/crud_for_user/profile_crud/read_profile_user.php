<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include('../../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../authentication/user_auth/login_user.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Kullanıcı bilgilerini getir
$query = "SELECT * FROM USERS WHERE user_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Kullanıcının adreslerini getir
$query = "SELECT * FROM ADDRESSES WHERE owner_id = ? AND deleted_at IS NULL";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $owner_id);
$stmt->execute();
$result = $stmt->get_result();
$addresses = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profilim</title>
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
        h1, h2 {
            color: #333;
        }
        .profile-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        .profile-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        .profile-picture {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 20px;
            background-color: #ddd;
        }
        .profile-info {
            flex: 1;
        }
        .profile-name {
            margin: 0 0 10px 0;
            font-size: 24px;
        }
        .profile-email {
            margin: 0;
            color: #666;
        }
        .info-row {
            margin-bottom: 10px;
        }
        .info-label {
            font-weight: bold;
            display: inline-block;
            width: 150px;
        }
        .address-card {
            background-color: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        .address-title {
            font-weight: bold;
            margin-bottom: 5px;
        }
        .button {
            display: inline-block;
            padding: 8px 15px;
            background-color: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-right: 10px;
        }
        .delete-button {
            background-color: #e74c3c;
        }
        .add-button {
            background-color: #2ecc71;
            margin-bottom: 20px;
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
    </style>
</head>
<body>
    <div class="container">
        <div class="profile-section">
            <div class="profile-header">
                <div class="profile-info">
                    <h1 class="profile-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h1>
                    <p class="profile-email"><?php echo htmlspecialchars($user['email']); ?></p>
                </div>
            </div>
            
            <div class="info-row">
                <span class="info-label">Telefon:</span>
                <span><?php echo htmlspecialchars($user['phone'] ?? 'Belirtilmemiş'); ?></span>
            </div>
            
            <div class="info-row">
                <span class="info-label">Cinsiyet:</span>
                <span>
                    <?php 
                        switch($user['gender']) {
                            case 'M':
                                echo 'Erkek';
                                break;
                            case 'F':
                                echo 'Kadın';
                                break;
                            default:
                                echo 'Belirtilmemiş';
                        }
                    ?>
                </span>
            </div>
            
            <div class="info-row">
                <span class="info-label">Kayıt Tarihi:</span>
                <span><?php echo date('d.m.Y', strtotime($user['created_at'])); ?></span>
            </div>
            
            <a href="update_profile_user.php" class="button">Profili Düzenle</a>
        </div>
        
        <div class="address-section">
            <h2>Adreslerim</h2>
            <a href="../../address_crud/read_address.php?owner_type=USER&owner_id=<?php echo $user_id; ?>" class="button">Adress Bilgileri</a>
        </div>
        
        <a href="../../../authentication/user_auth/dashboard_user.php" class="back-button">Panele Dön</a>
    </div>
</body>
</html>