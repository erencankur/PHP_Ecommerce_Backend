<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['seller_id'])) {
    header("Location: ../../../authentication/seller_auth/login_seller.php");
    exit();
}

$seller_id = $_SESSION['seller_id'];
$product_id = $_GET['product_id'] ?? null;
$category_id = $_GET['category_id'] ?? null;

if (!$product_id || !$category_id) {
    echo "Geçersiz ürün veya kategori!";
    exit();
}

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST['attributes'] as $attribute_id => $value) {

        // NULL değerleri atla ve sonraki attribute'a geç
        $value = empty(trim($value)) ? null : $value;
        if ($value === null) {
            continue;
        } 

        $query = "INSERT INTO PRODUCT_ATTRIBUTE_VALUES (product_id, attribute_id, value) VALUES (?, ?, ?)";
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
    <title>Ürün Özelliklerini Gir</title>
</head>
<body>
    <h1>Ürün Özelliklerini Gir</h1>
    <form action="" method="post">
        <?php foreach ($attributes as $attribute): ?>
            <label for="attr_<?= $attribute['attribute_id'] ?>"><?= htmlspecialchars($attribute['attribute_name']) ?>:</label>
            <input type="text" name="attributes[<?= $attribute['attribute_id'] ?>]"><br>
        <?php endforeach; ?>
        <button type="submit">Özellikleri Kaydet</button>
    </form>
    <br>
    <button onclick="window.location.href='read_product.php'">Geri Dön</button>
</body>
</html>