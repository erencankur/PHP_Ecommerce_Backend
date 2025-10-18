<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include('../../config.php');
session_start();

$response = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Formdan gelen verileri al ve temizle
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : null;
    $address = isset($_POST['address']) ? trim($_POST['address']) : null;
    $gender = isset($_POST['gender']) ? trim($_POST['gender']) : null;
    
    // Veri doğrulama
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['status'] = 'error';
        $response['message'] = 'Geçersiz e-posta adresi.';
        echo json_encode($response);
        exit;
    } elseif (strlen($password) < 8) {
        $response['status'] = 'error';
        $response['message'] = 'Şifre en az 8 karakter olmalıdır.';
        echo json_encode($response);
        exit;
    }
    
    // Benzersiz bir user_id oluştur (16 karakter uzunluğunda)
    $user_id = bin2hex(random_bytes(8));
    
    // Şifreyi hashle
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // E-posta kontrolü: Eğer e-posta zaten varsa hata döndürülür.
    $stmt = $mysqli->prepare("SELECT 1 FROM USERS WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $response['status'] = 'error';
        $response['message'] = 'Bu e-posta adresi zaten kullanılıyor.';
    } else {
        // API için doğrulama işlemi yapmadan, email_verified true olarak ayarlanıyor.
        $email_verified = 1; // true
        $verification_code = null; // Doğrulama kodu kullanılmayacak.

        // Kayıt işlemi
        $stmt = $mysqli->prepare("INSERT INTO USERS (user_id, first_name, last_name, email, password, phone, address, gender, verification_code, email_verified) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if(!$stmt){
           $response['status'] = 'error';
           $response['message'] = 'Prepare hatası: ' . $mysqli->error;
           echo json_encode($response);
           exit;
        }
        $stmt->bind_param("sssssssssi", $user_id, $first_name, $last_name, $email, $hashed_password, $phone, $address, $gender, $verification_code, $email_verified);

        if ($stmt->execute()) {
            // Kullanıcı doğrudan doğrulanmış olarak kabul ediliyor, oturum başlatılıyor.
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_email'] = $email;
            $response['status'] = 'success';
            $response['message'] = 'Kayıt başarılı! Hesabınız doğrulandı.';
            $response['user'] = [
                'user_id' => $user_id,
                'first_name' => $first_name,
                'last_name' => $last_name,
                'email' => $email
            ];
        } else {
            $response['status'] = 'error';
            $response['message'] = 'Hata: ' . $stmt->error;
        }
    }
    
    echo json_encode($response);
}
?>
