<?php
include('../../config.php');
session_start();

// JSON yanıtı döndürme
header('Content-Type: application/json');

// Satıcı oturum kontrolü
if (!isset($_SESSION['seller_id'])) {
    $response = [
        "status" => "error",
        "message" => "Oturum açık değil."
    ];
    echo json_encode($response);
    exit();
}

$seller_id = $_SESSION['seller_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $updates = [];
    $params = [];
    $types = "";

    // Güncellenmesi gereken alanları belirle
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
        $types .= "i";

        $stmt->bind_param($types, ...$params);

        if ($stmt->execute()) {
            $response = [
                "status" => "success",
                "message" => "Bilgiler başarıyla güncellendi.",
                "redirect" => "dashboard_seller.php"
            ];
        } else {
            $response = [
                "status" => "error",
                "message" => "Güncelleme başarısız: " . $stmt->error
            ];
        }
        $stmt->close();
    }
}

echo json_encode($response);
?>