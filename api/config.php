<?php
require_once __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

$host = $_ENV['DB_HOST'];
$username = $_ENV['DB_USERNAME'];
$password = $_ENV['DB_PASSWORD'];
$databasename = $_ENV['DB_NAME'];

$mysqli = new mysqli($host, $username, $password, $databasename);

if ($mysqli->connect_error) {
    header('Content-Type: application/json');
    echo json_encode(["success" => false, "message" => "Veritabanı bağlantısı başarısız: " . $mysqli->connect_error]);
    exit;
}

// JWT Ayarları
define('JWT_SECRET_KEY', getenv('JWT_SECRET_KEY') ?: 'S3cr3tK3yForJWT!@#');
define('JWT_EXPIRE_TIME', getenv('JWT_EXPIRE_TIME') ?: 3600);
?>