<?php
include('../../config.php');
include('../send_verification_email.php');
session_start();

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Formdan gelen verileri güvenli bir şekilde al
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    // E-posta doğrulama
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Geçersiz e-posta adresi.";
    } elseif (strlen($password) < 8) { // Minimum 8 karakter kontrolü
        $message = "Şifre en az 8 karakter olmalıdır.";
    } else {
        // Benzersiz bir user_id oluştur (16 karakter uzunluğunda)
        $user_id = bin2hex(random_bytes(8)); 
        
        // Şifreyi güvenli bir şekilde hashle
        $hashed_password = password_hash($password, PASSWORD_DEFAULT); 

        // E-posta adresinin daha önce kaydedilip kaydedilmediğini kontrol et
        $stmt = $mysqli->prepare("SELECT 1 FROM USERS WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = "Bu e-posta adresi zaten kullanılıyor.";
        } else {
            $verification_code = bin2hex(random_bytes(16)); // Daha güvenli doğrulama kodu oluştur

            // Satıcıyı veritabanına ekle
            $stmt = $mysqli->prepare("INSERT INTO USERS (user_id, first_name, last_name, email, password, verification_code) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $user_id, $first_name, $first_name, $email, $hashed_password, $verification_code);

            if ($stmt->execute()) {
                $verification_link = "http://147.93.123.203/db_folder_structure/authentication/verify_email.php?user_id=$user_id&code=$verification_code";

                // Satıcıya doğrulama e-postası gönder
                if (sendVerificationEmail($email, $first_name, $verification_link)) {
                    $message = "Kayıt başarılı! Lütfen e-posta adresinizi doğrulamak için gelen kutunuzu kontrol edin.";
                } else {
                    $message = "Kayıt başarılı, ancak doğrulama e-postası gönderilemedi.";
                }
            } else {
                $message = "Veritabanı hatası: " . $mysqli->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kullanıcı Kaydı</title>
</head>
<body>

    <h2>Kullanıcı Kaydı</h2>

    <?php if (!empty($message)): ?>
        <p style="color: red;"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <form method="POST" action="register_user.php">
        <label for="first_name">Ad:</label>
        <input type="text" name="first_name" required><br>

        <label for="last_name">Soyad:</label>
        <input type="text" name="last_name" required><br>

        <label for="email">E-posta:</label>
        <input type="email" name="email" required><br>

        <label for="password">Şifre:</label>
        <input type="password" name="password" required><br>

        <button type="submit">Kayıt Ol</button><br><br>
        
        <a href="check_user.php"><button type="button">Geri Dön</button></a>
    </form>

</body>
</html>