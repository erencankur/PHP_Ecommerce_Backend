<?php
include('../../config.php');
session_start();

$response = [];

if (!isset($_SESSION['user_id'])) {
    $response['status'] = 'error';
    $response['message'] = 'Kullanıcı girişi yapılmamış.';
} else {
    $response['status'] = 'success';
    $response['message'] = 'Kullanıcı girişi başarılı.';
    $response['user_id'] = $_SESSION['user_id'];
}

header('Content-Type: application/json');
echo json_encode($response);
?>