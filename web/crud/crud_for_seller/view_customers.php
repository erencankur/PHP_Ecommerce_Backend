<?php
include('../../config.php');
session_start();

if (!isset($_SESSION['seller_id'])) {
    header('Location: ../../authentication/seller_auth/login_seller.php');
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
$query = "SELECT DISTINCT u.user_id, u.first_name, u.last_name, u.email,
          a.latitude, a.longitude,
          p.product_id, p.name, o.order_id, o.created_at as order_date, o.status,
          (SELECT COUNT(*) FROM MESSAGES WHERE sender_id = u.user_id AND receiver_id = ?) as unread_count
          FROM ORDERS o
          JOIN ORDER_ITEMS oi ON o.order_id = oi.order_id
          JOIN PRODUCTS p ON oi.product_id = p.product_id
          JOIN USERS u ON o.user_id = u.user_id
          LEFT JOIN ADDRESSES a ON u.user_id = a.owner_id AND a.owner_type = 'USER' AND a.deleted_at IS NULL
          WHERE p.seller_id = ?
          ORDER BY o.created_at DESC";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("ss", $seller_id, $seller_id);
$stmt->execute();
$result = $stmt->get_result();
$customers = $result->fetch_all(MYSQLI_ASSOC);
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

// Müşterilerin mesafelerini hesapla
foreach ($customers as $key => $customer) {
    $customers[$key]['distance'] = calculateDistance(
        $seller_lat, 
        $seller_lng, 
        $customer['latitude'] ?? 0, 
        $customer['longitude'] ?? 0
    );
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sipariş Veren Müşteriler</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 1000px;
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
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #f8f8f8;
            font-weight: bold;
        }
        tr:hover {
            background-color: #f9f9f9;
        }
        .profile-pic {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            background-color: #ddd;
        }
        .message-button {
            display: inline-block;
            padding: 8px 12px;
            background-color: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-size: 14px;
        }
        .back-button {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 15px;
            background-color: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .pending {
            background-color: #ffecb3;
            color: #e6a700;
        }
        .processing {
            background-color: #b3e0ff;
            color: #0077cc;
        }
        .shipped {
            background-color: #c8e6c9;
            color: #388e3c;
        }
        .delivered {
            background-color: #c8e6c9;
            color: #388e3c;
        }
        .cancelled {
            background-color: #ffcdd2;
            color: #d32f2f;
        }
        .unread-badge {
            display: inline-block;
            background-color: #ff4757;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            text-align: center;
            font-size: 12px;
            line-height: 18px;
            margin-left: 5px;
        }
        .no-customers {
            text-align: center;
            padding: 30px;
            color: #666;
        }
        .distance {
            font-size: 12px;
            color: #666;
            display: block;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Sipariş Veren Müşteriler</h1>
        
        <?php if (empty($customers)): ?>
            <div class="no-customers">
                <p>Henüz hiç sipariş veren müşteri bulunmamaktadır.</p>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Müşteri</th>
                        <th>E-posta</th>
                        <th>Ürün</th>
                        <th>Sipariş Tarihi</th>
                        <th>Durum</th>
                        <th>İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td>
                                <img src="<?php echo !empty($customer['profile_picture']) ? '../../' . $customer['profile_picture'] : '../../assets/default_profile.png'; ?>" alt="Profil Resmi" class="profile-pic">
                                <?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>
                                <?php if ($customer['distance'] !== null): ?>
                                    <span class="distance"><?php echo $customer['distance']; ?> km uzaklıkta</span>
                                <?php else: ?>
                                    <span class="distance">Konum bilgisi yok</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($customer['email']); ?></td>
                            <td><?php echo htmlspecialchars($customer['name']); ?></td>
                            <td><?php echo date('d.m.Y H:i', strtotime($customer['order_date'])); ?></td>
                            <td>
                                <span class="status <?php echo strtolower($customer['status']); ?>">
                                    <?php 
                                        switch($customer['status']) {
                                            case 'pending':
                                                echo 'Beklemede';
                                                break;
                                            case 'processing':
                                                echo 'İşleniyor';
                                                break;
                                            case 'shipped':
                                                echo 'Kargoda';
                                                break;
                                            case 'delivered':
                                                echo 'Teslim Edildi';
                                                break;
                                            case 'cancelled':
                                                echo 'İptal Edildi';
                                                break;
                                            default:
                                                echo $customer['status'];
                                        }
                                    ?>
                                </span>
                            </td>
                            <td>
                                <a href="../message_crud/chat.php?receiver_id=<?php echo $customer['user_id']; ?>"class="message-button">Mesaj Gönder</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        
        <a href="../../authentication/seller_auth/dashboard_seller.php" class="back-button">Panele Dön</a>
    </div>
</body>
</html>