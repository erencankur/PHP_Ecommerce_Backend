<?php
if (!isset($_SESSION['seller_id'])) {
    header("Location: ../../../authentication/seller_auth/login_seller.php");
    exit();
}

$seller_id = $_SESSION['seller_id'];

if (!isset($_GET['product_id'])) {
    die("Ürün ID belirtilmedi.");
}

$product_id = intval($_GET['product_id']);

// Ürünün gerçekten satıcıya ait olup olmadığını kontrol et
$sql = "SELECT * FROM PRODUCTS WHERE product_id = ? AND seller_id = ? AND deleted_at IS NULL";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("is", $product_id, $seller_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if (!$product) {
    die("Ürün bulunamadı veya zaten silinmiş.");
}

// Eğer form gönderildiyse silme işlemini yap
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Veritabanı işlemleri için bir transaction başlat
    $mysqli->begin_transaction();

    // PRODUCTS tablosunda yumuşak silme işlemi
    $sql = "UPDATE PRODUCTS SET deleted_at = NOW() WHERE product_id = ? AND seller_id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("is", $product_id, $seller_id);
    $stmt->execute();
    $stmt->close();

    // PRODUCT_IMAGES tablosunda yumuşak silme işlemi
    $sql = "UPDATE PRODUCT_IMAGES SET deleted_at = NOW() WHERE product_id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $stmt->close();

    // PRODUCT_ATTRIBUTE_VALUES tablosunda yumuşak silme işlemi
    $sql = "UPDATE PRODUCT_ATTRIBUTE_VALUES SET deleted_at = NOW() WHERE product_id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $stmt->close();

    // İşlemleri başarılı şekilde tamamla
    $mysqli->commit();

    // Başarı mesajı
    echo "<p style='color:green;'>Ürün başarıyla silindi!</p>";

    // 1 saniye sonra yönlendirme
    header("refresh:1;url=read_product.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ürünü Sil</title>
</head>
<body>
    <h1>Ürünü Sil</h1>
    <p><?php echo htmlspecialchars($product['name']); ?> adlı ürünü silmek üzeresiniz.</p>
    <p>Bu işlem geri alınamaz!</p>

    <form action="delete_product.php?product_id=<?php echo $product_id; ?>" method="post">
        <button type="submit">Sil</button>
    </form>

    <button onclick="window.location.href='read_product.php'">Geri Dön</button>
</body>
</html>