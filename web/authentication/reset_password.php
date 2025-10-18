<?php
include('../config.php');
session_start();
$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $email = $_POST['email'];
    $new_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
    $token = $_POST['token'];

    if ($_SESSION['role'] == 'user') {
        // Kullanıcı için token kontrol et
        $stmt = $mysqli->prepare("SELECT * FROM USERS WHERE email = ? AND password_reset_token = ?");
        $stmt->bind_param("ss", $email, $token);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Kullanıcıyı al ve ID'yi al
            $user = $result->fetch_assoc();
            $user_id = $user['user_id'];  // User ID'sini al

            // Şifreyi güncelle
            $stmt = $mysqli->prepare("UPDATE USERS SET password = ?, password_reset_token = NULL WHERE email = ?");
            $stmt->bind_param("ss", $new_password, $email);
            $stmt->execute();

            // Kullanıcıyı giriş yapmış gibi yönlendir
            $_SESSION['user_email'] = $email;
            $_SESSION['user_id'] = $user_id;  // Kullanıcı ID'sini de session'a ekle
            header("Location: ./user_auth/dashboard_user.php");
            exit;
        } else {
            $message = "Geçersiz token.";
        }
    } elseif ($_SESSION['role'] == 'seller') {
        // Satıcı için token kontrol et
        $stmt = $mysqli->prepare("SELECT * FROM SELLERS WHERE email = ? AND password_reset_token = ?");
        $stmt->bind_param("ss", $email, $token);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Satıcıyı al ve ID'yi al
            $seller = $result->fetch_assoc();
            $seller_id = $seller['seller_id'];  // Seller ID'sini al

            // Şifreyi güncelle
            $stmt = $mysqli->prepare("UPDATE SELLERS SET password = ?, password_reset_token = NULL WHERE email = ?");
            $stmt->bind_param("ss", $new_password, $email);
            $stmt->execute();

            // Satıcıyı giriş yapmış gibi yönlendir
            $_SESSION['seller_email'] = $email;
            $_SESSION['seller_id'] = $seller_id;  // Satıcı ID'sini de session'a ekle
            header("Location: ./seller_auth/dashboard_seller.php");
            exit;
        } else {
            $message = "Geçersiz token.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Şifreyi Yenile</title>
</head>
<body>
    <h2>Şifrenizi Yenileyin</h2>

    <?php if ($message): ?>
        <p style="color: red;"><?php echo $message; ?></p>
    <?php endif; ?>

    <form method="POST" action="reset_password.php">
        <label for="email">E-posta:</label>
        <input type="email" name="email" required><br>
        
        <label for="new_password">Yeni Şifre:</label>
        <input type="password" name="new_password" required><br>

        <input type="hidden" name="token" value="<?php echo $_GET['token']; ?>"><br>

        <button type="submit">Şifreyi Yenile</button>
    </form>

</body>
</html>