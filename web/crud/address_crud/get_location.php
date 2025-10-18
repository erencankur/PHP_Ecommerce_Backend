<?php
include('../../config.php');

// IP adresini alan fonksiyon
function get_location() {
    $headers = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
    
    foreach ($headers as $header) {
        if (!empty($_SERVER[$header])) {
            $ipList = explode(',', $_SERVER[$header]);
            $ip = trim($ipList[0]); // İlk IP'yi al
            break;
        }
    }
    $ip = $ip ?? 'UNKNOWN';
    if ($ip == '127.0.0.1' || $ip == '::1') {
        $ip = '8.8.8.8';
    }
    return $ip;
}

// IP üzerinden konum verisi alan fonksiyon
function fetch_location_data($ip) {
    $url = "http://ip-api.com/json/{$ip}?fields=status,message,lat,lon";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    $response = curl_exec($ch);
    curl_close($ch);
    
    return $response;
}

$ip = get_location();
$content = fetch_location_data($ip);

if ($content === false) {
    die("API isteği başarısız.");
}

$json = json_decode($content, true);
if (!$json || $json['status'] !== 'success') {
    die("Konum bilgisi alınamadı: " . ($json['message'] ?? 'Bilinmeyen hata.'));
}

// Veritabanına konum bilgilerini ekleme
$latitude = $json["lat"];
$longitude = $json["lon"];

// Kullanıcı veya satıcı id'si
$owner_type = $_GET['owner_type'];
$owner_id = $_GET['owner_id'];
?>