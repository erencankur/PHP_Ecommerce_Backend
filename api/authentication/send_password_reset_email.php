<?php
include('../config.php');
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require '../libraries/PHPMailer-master/src/PHPMailer.php';
require '../libraries/PHPMailer-master/src/Exception.php';
require '../libraries/PHPMailer-master/src/SMTP.php';

function sendPasswordResetEmail($email, $role) {
    global $mysqli;
    $reset_token = md5(uniqid(rand(), true)); 

    if ($role == 'user') {
        $stmt = $mysqli->prepare("UPDATE USERS SET password_reset_token = ? WHERE email = ?");
        $stmt->bind_param("ss", $reset_token, $email);
        $stmt->execute();
        $verification_link = "db_folder_structure/authentication/reset_password.php?email=$email&token=$reset_token";
    } elseif ($role == 'seller') {
        $stmt = $mysqli->prepare("UPDATE SELLERS SET password_reset_token = ? WHERE email = ?");
        $stmt->bind_param("ss", $reset_token, $email);
        $stmt->execute();
        $verification_link = "db_folder_structure/authentication/reset_password.php?email=$email&token=$reset_token";
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'DB_MAIL';
        $mail->Password   = 'DB_MAIL_PASSWORD';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('DB_MAIL', 'DB_MAIL_NAME');
        $mail->addAddress($email);
        
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = 'Şifre Sıfırlama Bağlantısı';
        $mail->Body    = "Merhaba,<br><br>"
                       . "Şifrenizi sıfırlamak için aşağıdaki bağlantıya tıklayın:<br>"
                       . "<a href='$verification_link'>$verification_link</a><br><br>"
                       . "Teşekkürler";

        if ($mail->send()) {
            return true;
        }
        return false;
    } catch (Exception $e) {
        error_log('Mailer Error: ' . $mail->ErrorInfo);
        return false;
    }
}

$response = sendPasswordResetEmail($_SESSION['email'], $_SESSION['role']) ? 
    ["status" => "success", "message" => "E-posta gönderildi."] : 
    ["status" => "error", "message" => "E-posta gönderilemedi."];

echo json_encode($response);
?>