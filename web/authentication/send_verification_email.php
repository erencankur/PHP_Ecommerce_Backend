<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require '../../libraries/PHPMailer-master/src/PHPMailer.php';
require '../../libraries/PHPMailer-master/src/Exception.php';
require '../../libraries/PHPMailer-master/src/SMTP.php';

function sendVerificationEmail($email, $name, $verification_link) {
    $mail = new PHPMailer(true);
    try {
        // Sunucu ayarları
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'DB_MAIL';
        $mail->Password   = 'DB_MAIL_PASSWORD';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // Alıcılar
        $mail->setFrom('DB_MAIL', 'DB_MAIL_NAME');
        $mail->addAddress($email, $name);
        
        // İçerik
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = 'E-posta Adresinizi Doğrulayın';
        $mail->Body    = "Merhaba $name,<br><br>"
                       . "Hesabınızı doğrulamak için aşağıdaki bağlantıya tıklayın:<br>"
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
?>