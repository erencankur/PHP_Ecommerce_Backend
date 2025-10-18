<?php
include('../../config.php');
session_start();

$response = [];

session_destroy();

$response['status'] = 'success';
$response['message'] = 'Çıkış yapıldı.';

header('Content-Type: application/json');
echo json_encode($response);
exit();
?>