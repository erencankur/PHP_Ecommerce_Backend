<?php
include('../../config.php');
session_start();

$seller_id = $_SESSION['seller_id'];

// Satıcının verilerini sil
$sql = "UPDATE SELLERS SET deleted_at = NOW() WHERE seller_id = ?";
$stmt = $mysqli->prepare($sql);

if (!$stmt) {
    die("Hazırlama hatası: " . $mysqli->error);
}

$stmt->bind_param("s", $seller_id);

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