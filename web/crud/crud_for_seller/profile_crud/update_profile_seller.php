<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['seller_id'])) {
    header('Location: ../../../authentication/seller_auth/login_seller.php');
    exit();
}

$seller_id = $_SESSION['seller_id'];

// Satıcı bilgilerini getir
$query = "SELECT * FROM SELLERS WHERE seller_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $seller_id);
$stmt->execute();
$result = $stmt->get_result();
$seller = $result->fetch_assoc();
$stmt->close();

$success_message = '';
$error_message = '';

// Form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $store_name = $_POST['store_name'] ?? null;
    $official_name = !empty($_POST['official_name']) ? $_POST['official_name'] : null;
    $tax_number = !empty($_POST['tax_number']) ? $_POST['tax_number'] : null;
    $support_line = !empty($_POST['support_line']) ? $_POST['support_line'] : null;
    $description = !empty($_POST['description']) ? $_POST['description'] : null;
    $latitude = !empty($_POST['latitude']) ? $_POST['latitude'] : null;
    $longitude = !empty($_POST['longitude']) ? $_POST['longitude'] : null;
    
    // Profil bilgilerini güncelle
    $query = "UPDATE SELLERS SET 
              store_name = ?, 
              official_name = ?, 
              tax_number = ?, 
              support_line = ?, 
              description = ?, 
              latitude = ?,
              longitude = ?,
              updated_at = NOW()
              WHERE seller_id = ?";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("sssssdds", $store_name, $official_name, $tax_number, $support_line, $description, $latitude, $longitude, $seller_id);
    
    if ($stmt->execute()) {
        $success_message = 'Profil bilgileriniz başarıyla güncellendi.';
        
        // Güncellenmiş satıcı bilgilerini getir
        $query = "SELECT * FROM SELLERS WHERE seller_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("s", $seller_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $seller = $result->fetch_assoc();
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
    <title>Mağaza Bilgilerimi Düzenle</title>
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
        input[type="number"],
        textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        textarea {
            height: 100px;
            resize: vertical;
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
        .location-fields {
            display: flex;
            gap: 10px;
        }
        .location-fields input {
            flex: 1;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Mağaza Bilgilerimi Düzenle</h1>
        
        <?php if (!empty($success_message)): ?>
            <div class="success-message"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="error-message"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            
            <div class="form-group">
                <label for="store_name">Mağaza Adı *</label>
                <input type="text" id="store_name" name="store_name" value="<?php echo htmlspecialchars($seller['store_name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="official_name">Resmi İsim</label>
                <input type="text" id="official_name" name="official_name" value="<?php echo htmlspecialchars($seller['official_name'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="tax_number">Vergi Numarası</label>
                <input type="text" id="tax_number" name="tax_number" value="<?php echo htmlspecialchars($seller['tax_number'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="support_line">Destek Hattı</label>
                <input type="tel" id="support_line" name="support_line" value="<?php echo htmlspecialchars($seller['support_line'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="description">Mağaza Açıklaması</label>
                <textarea id="description" name="description"><?php echo htmlspecialchars($seller['description'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-group">
                <a href="read_profile_seller.php" class="button back-button">Geri Dön</a>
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
