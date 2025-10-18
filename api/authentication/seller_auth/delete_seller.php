<?php
include('../../config.php');
session_start();

// JSON yanıtı döndürme
header('Content-Type: application/json');

// Satıcı oturumu kontrolü
if (!isset($_SESSION['seller_id'])) {
    $response = [
        "status" => "error",
        "message" => "Oturum açık değil."
    ];
    echo json_encode($response);
    exit();
}

$seller_id = $_SESSION['seller_id'];

// Satıcının verilerini silme işlemi
$sql = "UPDATE SELLERS SET deleted_at = NOW() WHERE seller_id = ?";
$stmt = $mysqli->prepare($sql);

if (!$stmt) {
    $response = [
        "status" => "error",
        "message" => "Hazırlama hatası: " . $mysqli->error
    ];
    echo json_encode($response);
    exit();
}

$stmt->bind_param("i", $seller_id);

if ($stmt->execute()) {
    session_unset();
    session_destroy();
    $response = [
        "status" => "success",
        "message" => "Hesabınız silindi. Yönlendiriliyorsunuz.",
        "redirect" => "../select.php"
    ];
} else {
    $response = [
        "status" => "error",
        "message" => "Silme hatası: " . $stmt->error
    ];
}

$stmt->close();
$mysqli->close();
echo json_encode($response);
?>