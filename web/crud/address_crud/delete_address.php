<?php
include('../../config.php');
session_start();

if (!isset($_GET['owner_type']) || !isset($_GET['owner_id'])) {
    header('Location: ../../authentication/select.php');
    exit();
}

$owner_type = $_GET['owner_type'];
$owner_id = $_GET['owner_id'];

if (isset($_GET['address_id'])) {
    $address_id = $_GET['address_id'];
    
    $sql = "UPDATE ADDRESSES SET deleted_at = NOW() WHERE address_id = ? AND owner_id = ? AND owner_type = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param('sss', $address_id, $owner_id, $owner_type);
    
    if ($stmt->execute()) {
        echo "Adres başarıyla silindi.";
    } else {
        echo "Adres silinirken hata oluştu.";
    }
    $stmt->close();
}

header("Location: read_address.php?owner_type=$owner_type&owner_id=$owner_id");
exit();
?>