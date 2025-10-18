<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

include('../../config.php');
session_start();

$response = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['email']) || !isset($_POST['password'])) {
        $response['status'] = 'error';
        $response['message'] = 'Email veya şifre gönderilmedi.';
        echo json_encode($response);
        exit;
    }
    
    $email = $mysqli->real_escape_string($_POST['email']);
    $password = $_POST['password'];

    $query = "SELECT * FROM USERS WHERE email = '$email' AND deleted_at IS NULL AND email_verified IS TRUE";
    $result = $mysqli->query($query);
    
    if (!$result) {
        $response['status'] = 'error';
        $response['message'] = 'Sorgu hatası: ' . $mysqli->error;
        echo json_encode($response);
        exit;
    }
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['user_email'] = $user['email'];

            $issuedAt = time();
            $expire = $issuedAt + JWT_EXPIRE_TIME; // config.php'de tanımlı (örneğin 3600 saniye)

            $payload = [
                "iat" => $issuedAt,        // Token'ın oluşturulma zamanı
                "exp" => $expire,          // Token'ın geçerlilik süresi
                "user_id" => $user['user_id']
            ];

            $jwt = JWT::encode($payload, JWT_SECRET_KEY, 'HS256');

            $response['status'] = 'success';
            $response['message'] = 'Giriş başarılı.';
            $response['token'] = $jwt;
            $response['user'] = [
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name']
            ];
        } else {
            $response['status'] = 'error';
            $response['message'] = 'Yanlış şifre.';
        }
    } else {
        $response['status'] = 'error';
        $response['message'] = 'Kullanıcı bulunamadı.';
    }
} else {
    $response['status'] = 'error';
    $response['message'] = 'Geçersiz istek yöntemi.';
}

echo json_encode($response);
?>
