<?php
include('../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    die("Oturum açık değil.");
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Telefon ve rol güncellenmek isteniyorsa
    if (!empty($_POST['phone']) || !empty($_POST['role'])) {
        $updates = [];
        $params = [];
        $types = "";

        if (!empty($_POST['phone'])) {
            $updates[] = "phone = ?";
            $params[] = $_POST['phone'];
            $types .= "s";
        }

        if (!empty($_POST['role'])) {
            $updates[] = "role = ?";
            $params[] = $_POST['role'];
            $types .= "s";
        }

        if (!empty($updates)) {
            $sql = "UPDATE USERS SET " . implode(", ", $updates) . " WHERE user_id = ?";
            $stmt = $mysqli->prepare($sql);
            $params[] = $user_id;
            $types .= "s";
            $stmt->bind_param($types, ...$params);

            if ($stmt->execute()) {
                echo "Bilgiler başarıyla güncellendi.";
                header("Location: dashboard_user.php");
                exit();
            } else {
                echo "Güncelleme başarısız: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}
?>