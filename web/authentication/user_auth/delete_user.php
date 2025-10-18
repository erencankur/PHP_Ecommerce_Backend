<?php
include('../../config.php');
session_start();

$user_id = $_SESSION['user_id'];

// Kullanıcının verilerini sil
$sql = "UPDATE USERS SET deleted_at = NOW() WHERE user_id = ?";
$stmt = $mysqli->prepare($sql);

if (!$stmt) {
    die("Hazırlama hatası: " . $mysqli->error);
}

$stmt->bind_param("s", $user_id);

if ($stmt->execute()) {
    session_unset();
    session_destroy();
    header("Location: ../select.php");
    exit();
} else {
    die("Silme hatası: " . $stmt->error);
}

$stmt->close();
$mysqli->close();
?>