<?php
include('../../config.php');
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $result = $mysqli->query("SELECT * FROM USERS WHERE email = '$email' AND deleted_at IS NULL AND email_verified IS TRUE");
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Şifreyi doğrula
        if (password_verify($password, $user['password'])) {
            // Giriş başarılı, oturuma kullanıcı bilgilerini ekle
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['first_name'] = $user['first_name'];  // Adı oturuma ekle
            $_SESSION['last_name'] = $user['last_name'];    // Soyadı oturuma ekle
            $_SESSION['user_email'] = $user['email'];       // E-posta adresini oturuma ekle
            
            // Kullanıcıyı dashboard'a yönlendir
            header("Location: dashboard_user.php");
            exit();
        } else {
            echo "Yanlış şifre.";
        }
    } else {
        echo "Kullanıcı bulunamadı.";
    }
}
?>

<form method="POST" action="login_user.php">
    <label for="email">E-posta:</label>
    <input type="email" name="email" required><br>

    <label for="password">Şifre:</label>
    <input type="password" name="password" required><br>

    <button type="submit">Giriş Yap</button><br><br>

    <a href="../forgot_password.php">Şifremi Unuttum</a>

    <a href="check_user.php"><button type="button">Geri Dön</button></a>
</form>