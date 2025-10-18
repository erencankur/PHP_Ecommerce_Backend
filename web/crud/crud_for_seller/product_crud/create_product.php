<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['seller_id'])) {
    header("Location: ../../../authentication/seller_auth/login_seller.php");
    exit();
}

$seller_id = $_SESSION['seller_id'];

// Form gönderildi mi kontrol et
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $original_price = $_POST['original_price'];
    $discount_price = !empty($_POST['discount_price']) ? $_POST['discount_price'] : NULL;
    $stock_quantity = $_POST['stock_quantity'];
    $category_id = $_POST['category_id'];

    // Ürünü veritabanına ekle
    $sql = "INSERT INTO PRODUCTS (name, description, original_price, discount_price, stock_quantity, category_id, seller_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("ssddiis", $name, $description, $original_price, $discount_price, $stock_quantity, $category_id, $seller_id);
    $stmt->execute();
    $product_id = $stmt->insert_id;
    $stmt->close();

    // Resim URL'sini al
    $image_url = !empty($_POST['image_url']) ? $_POST['image_url'] : NULL;

    // Eğer bir URL varsa, resim bilgisi ekle
    if ($image_url) {
        $sql = "INSERT INTO PRODUCT_IMAGES (product_id, url, alt_text) VALUES (?, ?, ?)";
        $stmt = $mysqli->prepare($sql);
        $alt_text = $name;
        $stmt->bind_param("iss", $product_id, $image_url, $alt_text);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: create_product_attributes.php?product_id=$product_id&category_id=$category_id");
    exit();
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yeni Ürün Ekle</title>
</head>
<body>
    <h1>Yeni Ürün Ekle</h1>
    <form action="" method="post" enctype="multipart/form-data">
        <label for="name">Ürün Adı:</label>
        <input type="text" name="name" required><br>
        
        <label for="description">Açıklama:</label>
        <textarea name="description" required></textarea><br>
        
        <label for="original_price">Orijinal Fiyat:</label>
        <input type="number" name="original_price" step="0.01" required><br>
        
        <label for="discount_price">İndirimli Fiyat (Opsiyonel):</label>
        <input type="number" name="discount_price" step="0.01"><br>
        
        <label for="stock_quantity">Stok Miktarı:</label>
        <input type="number" name="stock_quantity" required><br>

        <label for="category_id">Kategori ID:</label>
        <input type="number" name="category_id" required><br>
        
        <label for="image_url">Ürün Resmi URL:</label>
        <input type="text" name="image_url" placeholder="Resmin URL'sini girin" required><br>
        
        <button type="submit">Ürünü Ekle</button>
    </form>

    <br>
    <button onclick="window.location.href='read_product.php'">Geri Dön</button>
</body>
</html>