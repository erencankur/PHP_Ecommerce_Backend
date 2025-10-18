<?php
include('../../config.php');
session_start();

$response = [];

if (!isset($_SESSION['user_id'])) {
    $response['status'] = 'error';
    $response['message'] = 'Oturum açık değil.';
    echo json_encode($response);
    exit();
}

$user_id = $_SESSION['user_id'];

$sql = "UPDATE USERS SET deleted_at = NOW() WHERE user_id = ?";
$stmt = $mysqli->prepare($sql);

if (!$stmt) {
    $response['status'] = 'error';
    $response['message'] = 'Hazırlama hatası: ' . $mysqli->error;
    echo json_encode($response);
    exit();
}

$stmt->bind_param("i", $user_id);

if ($stmt->execute()) {
    session_unset();
    session_destroy();
    $response['status'] = 'success';
    $response['message'] = 'Hesap başarıyla silindi.';
    echo json_encode($response);
} else {
    $response['status'] = 'error';
    $response['message'] = 'Silme hatası: ' . $stmt->error;
    echo json_encode($response);
}

$stmt->close();
$mysqli->close();
?>