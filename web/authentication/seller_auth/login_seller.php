<?php
include('../../config.php');
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Satıcının e-posta adresini veritabanında ara
    $result = $mysqli->query("SELECT * FROM SELLERS WHERE email = '$email' AND deleted_at IS NULL AND email_verified IS TRUE");
    if ($result->num_rows > 0) {
        $seller = $result->fetch_assoc();
        
        // Şifreyi doğrula
        if (password_verify($password, $seller['password'])) {
            // Giriş başarılı, oturuma satıcı bilgilerini ekle
            $_SESSION['seller_id'] = $seller['seller_id'];
            $_SESSION['store_name'] = $seller['store_name'];    // Mağaza adını oturuma ekle
            $_SESSION['seller_email'] = $seller['email'];       // E-posta adresini oturuma ekle
            
            // Satıcıyı dashboard'a yönlendir
            header("Location: dashboard_seller.php");
            exit();
        } else {
            echo "Yanlış şifre.";
        }
    } else {
        echo "Satıcı bulunamadı.";
    }
}
?>

<form method="POST" action="login_seller.php">
    <label for="email">E-posta:</label>
    <input type="email" name="email" required><br>
    
    <label for="password">Şifre:</label>
    <input type="password" name="password" required><br>
    
    <button type="submit">Giriş Yap</button><br><br>

    <a href="../forgot_password.php">Şifremi Unuttum</a>
    
    <a href="check_seller.php"><button type="button">Geri Dön</button></a>
</form>