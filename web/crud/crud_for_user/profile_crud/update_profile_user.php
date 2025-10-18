<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include('../../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../authentication/user_auth/login_user.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Kullanıcı bilgilerini getir
$query = "SELECT * FROM USERS WHERE user_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

$success_message = '';
$error_message = '';

// Form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $_POST['first_name'] ?? null;
    $last_name = $_POST['last_name'] ?? null;
    $phone = !empty($_POST['phone']) ? $_POST['phone'] : null;
    $gender = !empty($_POST['gender']) ? $_POST['gender'] : null;
    
    // Profil bilgilerini güncelle
    $query = "UPDATE USERS SET 
              first_name = ?, 
              last_name = ?, 
              phone = ?, 
              birth_date = ?, 
              gender = ?, 
              updated_at = NOW()
              WHERE user_id = ?";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("sssss", $first_name, $last_name, $phone, $gender, $user_id);
    
    if ($stmt->execute()) {
        $success_message = 'Profil bilgileriniz başarıyla güncellendi.';
        
        // Güncellenmiş kullanıcı bilgilerini getir
        $query = "SELECT * FROM USERS WHERE user_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("s", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
    } else {
        $error_message = 'Profil bilgileriniz güncellenirken bir hata oluştu: ' . $mysqli->error;
    }
    
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Bilgilerimi Düzenle</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="text"],
        input[type="tel"],
        input[type="date"],
        select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .profile-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 10px;
            background-color: #ddd;
        }
        .button {
            display: inline-block;
            padding: 10px 15px;
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 16px;
        }
        .button:hover {
            background-color: #2980b9;
        }
        .back-button {
            background-color: #95a5a6;
            margin-right: 10px;
        }
        .success-message {
            color: #2ecc71;
            margin-bottom: 15px;
        }
        .error-message {
            color: #e74c3c;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Profil Bilgilerimi Düzenle</h1>
        
        <?php if (!empty($success_message)): ?>
            <div class="success-message"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="error-message"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            
            <div class="form-group">
                <label for="first_name">Ad *</label>
                <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="last_name">Soyad *</label>
                <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="phone">Telefon</label>
                <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="gender">Cinsiyet</label>
                <select id="gender" name="gender">
                    <option value="">Seçiniz</option>
                    <option value="M" <?php echo ($user['gender'] ?? '') === 'M' ? 'selected' : ''; ?>>Erkek</option>
                    <option value="F" <?php echo ($user['gender'] ?? '') === 'F' ? 'selected' : ''; ?>>Kadın</option>
                </select>
            </div>
            
            <div class="form-group">
                <a href="read_profile_user.php" class="button back-button">Geri Dön</a>
                <button type="submit" class="button">Kaydet</button>
            </div>
        </form>
    </div>
    
    <script>
        function previewImage(input) {
            var preview = document.getElementById('profile-preview');
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>
