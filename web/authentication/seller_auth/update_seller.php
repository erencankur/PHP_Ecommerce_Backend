<?php
include('../../config.php');
session_start();

if (!isset($_SESSION['seller_id'])) {
    die("Oturum açık değil.");
}

$seller_id = $_SESSION['seller_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $updates = [];
    $params = [];
    $types = "";

    if (!empty($_POST['description'])) {
        $updates[] = "description = ?";
        $params[] = $_POST['description'];
        $types .= "s";
    }

    if (!empty($_POST['rating'])) {
        $updates[] = "rating = ?";
        $params[] = $_POST['rating'];
        $types .= "d";
    }

    if (!empty($_POST['tax_number'])) {
        $updates[] = "tax_number = ?";
        $params[] = $_POST['tax_number'];
        $types .= "s";
    }

    if (!empty($_POST['official_name'])) {
        $updates[] = "official_name = ?";
        $params[] = $_POST['official_name'];
        $types .= "s";
    }

    if (!empty($_POST['support_line'])) {
        $updates[] = "support_line = ?";
        $params[] = $_POST['support_line'];
        $types .= "s";
    }

    if (!empty($updates)) {
        $sql = "UPDATE SELLERS SET " . implode(", ", $updates) . " WHERE seller_id = ?";
        $stmt = $mysqli->prepare($sql);
        $params[] = $seller_id;
        $types .= "s";

        $stmt->bind_param($types, ...$params);

        if ($stmt->execute()) {
            echo "Bilgiler başarıyla güncellendi.";
            header("Location: dashboard_seller.php");
            exit();
        } else {
            echo "Güncelleme başarısız: " . $stmt->error;
        }
        $stmt->close();
    }
}
?>