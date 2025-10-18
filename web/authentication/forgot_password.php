<?php
include('../config.php');
session_start();
$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $email = $_POST['email'];
    
    $stmt_user = $mysqli->prepare("SELECT * FROM USERS WHERE email = ?");
    $stmt_user->bind_param("s", $email);
    $stmt_user->execute();
    $result_user = $stmt_user->get_result();
    
    $stmt_seller = $mysqli->prepare("SELECT * FROM SELLERS WHERE email = ?");
    $stmt_seller->bind_param("s", $email);
    $stmt_seller->execute();
    $result_seller = $stmt_seller->get_result();

    if ($result_user->num_rows > 0) {
        $user = $result_user->fetch_assoc();
        $_SESSION['email'] = $email;
        $_SESSION['role'] = 'user';
        $message = "Şifre sıfırlama bağlantısı gönderildi. Lütfen gelen kutunuzu kontrol edin.";
        include('send_password_reset_email.php');
    } elseif ($result_seller->num_rows > 0) {
        $seller = $result_seller->fetch_assoc();
        $_SESSION['email'] = $email;
        $_SESSION['role'] = 'seller';
        $message = "Şifre sıfırlama bağlantısı gönderildi. Lütfen gelen kutunuzu kontrol edin.";
        include('send_password_reset_email.php');
    } else {
        $message = "Bu e-posta adresi kayıtlı değil.";
    }
}

$role = $_SESSION['role'];
$loginPage = "./{$role}_auth/login_{$role}.php";
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Şifremi Unuttum</title>
</head>
<body>
    <h2>Şifremi Unuttum</h2>

    <?php if ($message): ?>
        <p style="color: red;"><?php echo $message; ?></p>
    <?php endif; ?>

    <form method="POST" action="forgot_password.php">
        <label for="email">E-posta:</label>
        <input type="email" name="email" required><br>
        <button type="submit">Şifre Sıfırlama Bağlantısı Gönder</button>
    </form>
    
    <button onclick="window.location.href='<?php echo $loginPage; ?>'">Geri Dön</button>
</body>
</html>