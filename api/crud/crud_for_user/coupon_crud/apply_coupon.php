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

// Kuponu geçerli olup olmadığını kontrol et
$sql = "SELECT * FROM COUPONS WHERE coupon_code = ? AND expiration_date >= NOW()";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("s", $coupon_code);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $coupon = $result->fetch_assoc();
    
    // Kuponun zaten kullanılmadığını kontrol et
    $sql_check = "SELECT * FROM USER_COUPONS WHERE user_id = ? AND coupon_id = ?";
    $stmt_check = $mysqli->prepare($sql_check);
    $stmt_check->bind_param("ii", $user_id, $coupon['coupon_id']);
    $stmt_check->execute();
    $check_result = $stmt_check->get_result();

    if ($check_result->num_rows > 0) {
        $response['error'] = true;
        $response['message'] = 'Bu kuponu zaten kullanmışsınız.';
    } else {
        // Kuponu kullanıcının sepetine uygula
        $sql_apply = "INSERT INTO USER_COUPONS (user_id, coupon_id) VALUES (?, ?)";
        $stmt_apply = $mysqli->prepare($sql_apply);
        $stmt_apply->bind_param("ii", $user_id, $coupon['coupon_id']);
        $stmt_apply->execute();
        
        $response['error'] = false;
        $response['message'] = 'Kupon başarıyla uygulandı.';
    }
} else {
    $response['error'] = true;
    $response['message'] = 'Geçersiz veya süresi dolmuş kupon.';
}

$stmt->close();
echo json_encode($response);
?>