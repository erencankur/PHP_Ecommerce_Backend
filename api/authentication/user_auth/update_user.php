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


function getRequestData() {
    $data = [];
    $contentType = '';
    if (isset($_SERVER["CONTENT_TYPE"])) {
        $contentType = trim($_SERVER["CONTENT_TYPE"]);
    }
    
    if (strpos($contentType, 'application/json') !== false) {
        $rawData = file_get_contents("php://input");
        $data = json_decode($rawData, true);
    } else {
        $data = $_POST;
    }
    return $data;
}

$data = getRequestData();

$user_id = null;
$headers = getallheaders();

if (isset($headers['Authorization'])) {
    if (preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches)) {
        $token = $matches[1];
    } else {
        $response['status'] = 'error';
        $response['message'] = 'Token format is invalid.';
        echo json_encode($response);
        exit;
    }
    try {
        $decoded = JWT::decode($token, new Key(JWT_SECRET_KEY, 'HS256'));
        $user_id = $decoded->user_id;
    } catch (Exception $e) {
        $response['status'] = 'error';
        $response['message'] = 'Invalid token: ' . $e->getMessage();
        echo json_encode($response);
        exit;
    }
} elseif (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
} else {
    $response['status'] = 'error';
    $response['message'] = 'Authorization header not found and no active session.';
    echo json_encode($response);
    exit;
}

$allowedFields = ['first_name', 'last_name', 'email', 'phone', 'address', 'gender'];
$updateFields = [];
$params = [];
$paramTypes = "";

foreach ($allowedFields as $field) {
    if (isset($data[$field])) {
        $updateFields[] = "$field = ?";
        $params[] = $data[$field];
        $paramTypes .= "s";
    }
}

if (empty($updateFields)) {
    $response['status'] = 'error';
    $response['message'] = 'Güncellenecek geçerli alan bulunamadı.';
    echo json_encode($response);
    exit;
}

$params[] = $user_id;
$paramTypes .= "s";

$query = "UPDATE USERS SET " . implode(", ", $updateFields) . ", updated_at = CURRENT_TIMESTAMP WHERE user_id = ?";

$stmt = $mysqli->prepare($query);
if (!$stmt) {
    $response['status'] = 'error';
    $response['message'] = 'Sorgu hazırlanamadı: ' . $mysqli->error;
    echo json_encode($response);
    exit;
}

$stmt->bind_param($paramTypes, ...$params);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        $response['status'] = 'success';
        $response['message'] = 'Kullanıcı bilgileri başarıyla güncellendi.';
    } else {
        $response['status'] = 'error';
        $response['message'] = 'Güncelleme başarısız veya değişiklik yapılacak bilgi bulunamadı.';
    }
} else {
    $response['status'] = 'error';
    $response['message'] = 'Sorgu hatası: ' . $stmt->error;
}

$stmt->close();
echo json_encode($response);
?>