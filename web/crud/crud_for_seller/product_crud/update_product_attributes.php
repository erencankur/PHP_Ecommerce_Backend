<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['seller_id'])) {
    header("Location: ../../../authentication/seller_auth/login_seller.php");
    exit();
}

$seller_id = $_SESSION['seller_id'];
$product_id = $_GET['product_id'] ?? null;

if (!$product_id || !is_numeric($product_id)) {
    echo "Geçersiz ürün ID!";
    exit();
}

$product_id = (int)$product_id;

// Ürünün satıcıya ait olup olmadığını kontrol et
$query = "SELECT product_id FROM PRODUCTS WHERE product_id = ? AND seller_id = ? AND deleted_at IS NULL";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("is", $product_id, $seller_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    echo "Ürün bulunamadı veya size ait değil!";
    exit();
}
$stmt->close();

// Ürünün mevcut kategori ID'sini al
$query = "SELECT category_id FROM PRODUCTS WHERE product_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$stmt->bind_result($category_id);
$stmt->fetch();
$stmt->close();

// Ürünün ait olduğu kategorileri bul
$category_ids = [$category_id];
while ($category_id) {
    $query = "SELECT parent_category_id FROM CATEGORIES WHERE category_id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $stmt->bind_result($parent_category_id);
    $stmt->fetch();
    $stmt->close();
    
    if ($parent_category_id) {
        $category_ids[] = $parent_category_id;
    }
    $category_id = $parent_category_id;
}

$placeholders = implode(',', array_fill(0, count($category_ids), '?'));
$query = "SELECT attribute_id, attribute_name FROM CATEGORY_ATTRIBUTES WHERE category_id IN ($placeholders)";
$stmt = $mysqli->prepare($query);
$stmt->bind_param(str_repeat("i", count($category_ids)), ...$category_ids);
$stmt->execute();
$result = $stmt->get_result();
$attributes = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Form gönderildiyse güncelleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST['attributes'] as $attribute_id => $value) {
        
        // NULL değerleri atla ve sonraki attribute'a geç
        $value = empty(trim($value)) ? null : $value;
        if ($value === null) {
            continue;
        }        

        // Özellik zaten var mı kontrol et
        $query = "SELECT value FROM PRODUCT_ATTRIBUTE_VALUES WHERE product_id = ? AND attribute_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("ii", $product_id, $attribute_id);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            // Mevcut özelliği güncelle
            $query = "UPDATE PRODUCT_ATTRIBUTE_VALUES SET value = ? WHERE product_id = ? AND attribute_id = ?";
        } else {
            // Yeni özellik ekle
            $query = "INSERT INTO PRODUCT_ATTRIBUTE_VALUES (product_id, attribute_id, value) VALUES (?, ?, ?)";
        }
        $stmt->close();

        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("iis", $product_id, $attribute_id, $value);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: read_product.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ürün Özelliklerini Güncelle</title>
</head>
<body>
    <h1>Ürün Özelliklerini Güncelle</h1>
    <form action="" method="post">
        <?php foreach ($attributes as $attribute): ?>
            <label for="attr_<?= $attribute['attribute_id'] ?>"><?= htmlspecialchars($attribute['attribute_name']) ?>:</label>
            <input type="text" name="attributes[<?= $attribute['attribute_id'] ?>]"><br>
        <?php endforeach; ?>
        <button type="submit">Özellikleri Güncelle</button>
    </form>
    <br>
    <button onclick="window.location.href='read_product.php'">Geri Dön</button>
</body>
</html>