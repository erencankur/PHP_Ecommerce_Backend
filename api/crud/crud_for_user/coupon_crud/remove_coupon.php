<?php
include('../../../config.php');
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
$coupon_code = $_POST['coupon_code'] ?? '';

// Kuponu bul ve kullanıcının sepetinden kaldır
$sql = "SELECT * FROM COUPONS WHERE coupon_code = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("s", $coupon_code);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $coupon = $result->fetch_assoc();

    // Kuponu kullanıcının sepetinden sil
    $sql_remove = "DELETE FROM USER_COUPONS WHERE user_id = ? AND coupon_id = ?";
    $stmt_remove = $mysqli->prepare($sql_remove);
    $stmt_remove->bind_param("ii", $user_id, $coupon['coupon_id']);
    $stmt_remove->execute();
    
    $response['error'] = false;
    $response['message'] = 'Kupon başarıyla kaldırıldı.';
} else {
    $response['error'] = true;
    $response['message'] = 'Geçersiz kupon kodu.';
}

$stmt->close();
echo json_encode($response);
?>