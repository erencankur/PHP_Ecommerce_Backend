<?php
ini_set('display_errors', 1);
session_start();
require_once 'vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

include('../../config.php');
header("Content-Type: application/json");

$response = [];

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $response['status'] = 'error';
    $response['message'] = 'Geçersiz istek yöntemi.';
    echo json_encode($response);
    exit;
}

$user_id = null;
$headers = getallheaders();

if (isset($headers['Authorization'])) {
    $authHeader = $headers['Authorization'];
    if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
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


$user_id = $mysqli->real_escape_string($user_id);
$query = "SELECT user_id, first_name, last_name, email, phone, role, created_at, updated_at, address, gender 
          FROM USERS 
          WHERE user_id = '$user_id' AND deleted_at IS NULL";
$result = $mysqli->query($query);

if (!$result) {
    $response['status'] = 'error';
    $response['message'] = 'Sorgu hatası: ' . $mysqli->error;
    echo json_encode($response);
    exit;
}

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    $response['status'] = 'success';
    $response['user'] = $user;
} else {
    $response['status'] = 'error';
    $response['message'] = 'Kullanıcı bulunamadı.';
}

echo json_encode($response);
?>