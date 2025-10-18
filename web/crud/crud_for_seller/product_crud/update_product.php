<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['seller_id'])) {
    header("Location: ../../../authentication/seller_auth/login_seller.php");
    exit();
}

$seller_id = $_SESSION['seller_id'];

// Güncellenmek istenen ürünün ID'si alınıyor
if (!isset($_GET['product_id'])) {
    die("Ürün ID belirtilmedi.");
}

$product_id = intval($_GET['product_id']);

// Ürünü veritabanından çek
$sql = "SELECT * FROM PRODUCTS WHERE product_id = ? AND seller_id = ? AND deleted_at IS NULL";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("is", $product_id, $seller_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

// Ürün bulunamazsa hata mesajı göster
if (!$product) {
    die("Ürün bulunamadı veya size ait değil.");
}

// Form gönderildiyse güncelleme işlemini yap
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $original_price = $_POST['original_price'];
    $discount_price = empty($_POST['discount_price']) ? NULL : $_POST['discount_price'];
    $stock_quantity = $_POST['stock_quantity'];
    $category_id = $_POST['category_id'];

    // Ürünü güncelle
    $sql = "UPDATE PRODUCTS SET name=?, description=?, original_price=?, discount_price=?, stock_quantity=?, category_id=?, updated_at=NOW() WHERE product_id=? AND seller_id=?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("ssddiiis", $name, $description, $original_price, $discount_price, $stock_quantity, $category_id, $product_id, $seller_id);

    if ($stmt->execute()) {
        echo "<p style='color:green;'>Ürün başarıyla güncellendi!</p>";
    } else {
        echo "<p style='color:red;'>Güncelleme sırasında hata oluştu!</p>";
    }
    $stmt->close();

    // Resim yükleme işlemi
    if (!empty($_FILES['image']['name'])) {
        $target_dir = "../../../uploads/";
        $image_name = time() . "_" . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $image_name;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Sadece belirli formatlara izin ver
        $allowed_types = ["jpg", "jpeg", "png", "gif"];
        if (!in_array($imageFileType, $allowed_types)) {
            die("Sadece JPG, JPEG, PNG ve GIF formatları desteklenmektedir.");
        }

        // Resmi yükle
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            // Yeni resmi veritabanına ekle
            $image_url = "uploads/" . $image_name;
            $alt_text = "Ürün resmi";

            // Yeni resim, ürünle ilişkilendirilecek
            $sql = "INSERT INTO PRODUCT_IMAGES (product_id, url, alt_text) VALUES (?, ?, ?)";
            $stmt = $mysqli->prepare($sql);
            $stmt->bind_param("iss", $product_id, $image_url, $alt_text);
            $stmt->execute();
            $stmt->close();

            echo "<p style='color:green;'>Resim başarıyla yüklendi!</p>";
        } else {
            echo "<p style='color:red;'>Resim yüklenirken hata oluştu.</p>";
        }
    }
    // Güncelleme tamamlandıktan sonra özellik güncelleme sayfasına yönlendir
    header("Location: update_product_attributes.php?product_id=$product_id");
    exit();
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ürünü Güncelle</title>
</head>
<body>
    <h1>Ürünü Güncelle</h1>

    <form action="update_product.php?product_id=<?php echo $product_id; ?>" method="post" enctype="multipart/form-data">
        <label for="name">Ürün Adı:</label>
        <input type="text" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required><br>

        <label for="description">Açıklama:</label>
        <textarea name="description" required><?php echo htmlspecialchars($product['description']); ?></textarea><br>

        <label for="original_price">Fiyat:</label>
        <input type="number" name="original_price" step="0.01" value="<?php echo $product['original_price']; ?>" required><br>

        <label for="discount_price">İndirimli Fiyat (Opsiyonel):</label>
        <input type="number" name="discount_price" step="0.01" value="<?php echo $product['discount_price']; ?>"><br>

        <label for="stock_quantity">Stok Adedi:</label>
        <input type="number" name="stock_quantity" value="<?php echo $product['stock_quantity']; ?>" required><br>

        <label for="category_id">Kategori ID:</label>
        <input type="number" name="category_id" value="<?php echo $product['category_id']; ?>" required><br>

        <label for="image">Yeni Resim Yükle (Opsiyonel):</label>
        <input type="file" name="image" accept="image/*"><br>

        <button type="submit">Ürünü Güncelle</button>
    </form>

    <button onclick="window.location.href='read_product.php'">Geri Dön</button>
</body>
</html>