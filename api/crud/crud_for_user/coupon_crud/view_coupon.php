<?php
include('../../config.php');
header('Content-Type: application/json');
session_start();

$response = array();

if (!isset($_SESSION['user_id'])) {
    $response['error'] = true;
    $response['message'] = 'Oturum açık değil.';
    echo json_encode($response);
    exit();
}

$user_id = $_SESSION['user_id'];

// Kullanıcının uyguladığı kuponları getir
$sql = "SELECT c.coupon_code, c.discount, c.expiration_date 
        FROM USER_COUPONS uc 
        JOIN COUPONS c ON uc.coupon_id = c.coupon_id 
        WHERE uc.user_id = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $coupons = array();
    while ($coupon = $result->fetch_assoc()) {
        $coupons[] = array(
            'coupon_code' => $coupon['coupon_code'],
            'discount' => $coupon['discount'],
            'expiration_date' => $coupon['expiration_date']
        );
    }
    $response['error'] = false;
    $response['coupons'] = $coupons;
} else {
    $response['error'] = true;
    $response['message'] = 'Henüz herhangi bir kupon kullanmadınız.';
}

$stmt->close();
echo json_encode($response);
?>