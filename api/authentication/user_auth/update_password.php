<?php
ini_set('display_errors', 1);
session_start();
require_once 'vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

include('../../config.php');
header("Content-Type: application/json");

$response = [];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['status'] = 'error';
    $response['message'] = 'Geçersiz istek yöntemi.';
    echo json_encode($response);
    exit;
}

$old_password = $_POST['old_password'] ?? null;
$new_password = $_POST['new_password'] ?? null;
$new_password_confirmation = $_POST['new_password_confirmation'] ?? null;

if (!$old_password || !$new_password || !$new_password_confirmation) {
    $response['status'] = 'error';
    $response['message'] = 'Gerekli tüm alanlar gönderilmedi.';
    echo json_encode($response);
    exit;
}

if ($new_password !== $new_password_confirmation) {
    $response['status'] = 'error';
    $response['message'] = 'Yeni şifre ile şifre tekrarı eşleşmiyor.';
    echo json_encode($response);
    exit;
}

$user_id = null;
$headers = getallheaders();
if (isset($headers['Authorization'])) {
    if (preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches)) {
        $token = $matches[1];
    } else {
        $response['status'] = 'error';
        $response['message'] = 'Token formatı geçersiz.';
        echo json_encode($response);
        exit;
    }
    try {
        $decoded = JWT::decode($token, new Key(JWT_SECRET_KEY, 'HS256'));
        $user_id = $decoded->user_id;
    } catch (Exception $e) {
        $response['status'] = 'error';
        $response['message'] = 'Geçersiz token: ' . $e->getMessage();
        echo json_encode($response);
        exit;
    }
} elseif (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
} else {
    $response['status'] = 'error';
    $response['message'] = 'Yetkilendirme bilgisi bulunamadı.';
    echo json_encode($response);
    exit;
}

$user_id_safe = $mysqli->real_escape_string($user_id);
$query = "SELECT * FROM USERS WHERE user_id = '$user_id_safe' AND deleted_at IS NULL";
$result = $mysqli->query($query);
if (!$result) {
    $response['status'] = 'error';
    $response['message'] = 'Sorgu hatası: ' . $mysqli->error;
    echo json_encode($response);
    exit;
}
if ($result->num_rows == 0) {
    $response['status'] = 'error';
    $response['message'] = 'Kullanıcı bulunamadı.';
    echo json_encode($response);
    exit;
}

$user = $result->fetch_assoc();

if (!password_verify($old_password, $user['password'])) {
    $response['status'] = 'error';
    $response['message'] = 'Eski şifre hatalı.';
    echo json_encode($response);
    exit;
}

$new_password_hashed = password_hash($new_password, PASSWORD_DEFAULT);

$update_query = "UPDATE USERS SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ?";
$stmt = $mysqli->prepare($update_query);
if (!$stmt) {
    $response['status'] = 'error';
    $response['message'] = 'Sorgu hazırlanamadı: ' . $mysqli->error;
    echo json_encode($response);
    exit;
}
$stmt->bind_param("ss", $new_password_hashed, $user_id);
if ($stmt->execute()) {
    $response['status'] = 'success';
    $response['message'] = 'Şifre başarıyla güncellendi.';
} else {
    $response['status'] = 'error';
    $response['message'] = 'Şifre güncelleme hatası: ' . $stmt->error;
}
$stmt->close();
echo json_encode($response);
?>

