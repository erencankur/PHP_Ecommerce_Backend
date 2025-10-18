<?php
include('../../../config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../authentication/user_auth/login_user.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Kullanıcının istek listesini getir
$query = "SELECT P.* FROM WISHLIST_ITEMS WI 
          JOIN PRODUCTS P ON WI.product_id = P.product_id 
          JOIN WISHLISTS W ON WI.wishlist_id = W.wishlist_id 
          WHERE W.user_id = ? 
          ORDER BY WI.added_at DESC";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>İstek Listesi</title>
</head>
<body>
    <h2>İstek Listesi</h2>
    <?php
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            echo "<div>
                    <h3>" . htmlspecialchars($row['name']) . "</h3>
                    <p>" . htmlspecialchars($row['description']) . "</p>
                    <p><strong>Fiyat: </strong>" . number_format($row['original_price'], 2) . " TL</p>
                    <form method='POST' action='../cart_crud/add_to_cart.php' style='display:inline;'>
                        <input type='hidden' name='product_id' value='" . $row['product_id'] . "'>
                        <button type='submit'>Sepete Ekle</button>
                    </form>
                    <form method='POST' action='remove_from_wishlist.php'>
                        <input type='hidden' name='product_id' value='" . $row['product_id'] . "'>
                        <button type='submit'>Kaldır</button>
                    </form>
                    
                  </div><hr>";
        }
    } else {
        echo "<p>İstek listenizde ürün bulunmamaktadır.</p>";
    }
    ?>

    <br>
    <button onclick="window.location.href='../../../authentication/user_auth/dashboard_user.php'">Geri Dön</button>
</body>
</html>