<?php
include('../../config.php');
include('../send_verification_email.php');
session_start();

$message = "";

// JSON yanıtı döndürme
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $store_name = $_POST['store_name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // E-posta kontrolü
    $stmt = $mysqli->prepare("SELECT * FROM SELLERS WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $response = [
            "status" => "error",
            "message" => "Bu e-posta adresi zaten kullanılıyor."
        ];
    } else {
        $verification_code = md5(uniqid(rand(), true));

        // Satıcıyı veritabanına ekleme
        $stmt = $mysqli->prepare("INSERT INTO SELLERS (store_name, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $store_name, $email, $password);

        if ($stmt->execute()) {
            $seller_id = $stmt->insert_id;
            $verification_link = "http://example.com/verify_email.php?seller_id=$seller_id&code=$verification_code";

            // Doğrulama e-postası gönderme
            if (sendVerificationEmail($email, $store_name, $verification_link)) {
                $response = [
                    "status" => "success",
                    "message" => "Kayıt başarılı! Lütfen e-posta adresinizi doğrulamak için gelen kutunuzu kontrol edin."
                ];
            } else {
                $response = [
                    "status" => "error",
                    "message" => "Kayıt başarılı, ancak doğrulama e-postası gönderilemedi."
                ];
            }
        } else {
            $response = [
                "status" => "error",
                "message" => "Hata: " . $mysqli->error
            ];
        }
    }

    echo json_encode($response);
}
?>