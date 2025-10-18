<?php
if (!defined('HEADER_SET')) {
    header('Content-Type: application/json');
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: GET, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    define('HEADER_SET', true);
}

// OPTIONS isteği için yanıt ver ve çık (CORS için gerekli)
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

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
        $ip = '8.8.8.8'; // Localhost için varsayılan IP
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

$json = [];
if ($content === false) {
    $json = [
        "status" => "error",
        "message" => "API isteği başarısız."
    ];
} else {
    $locationData = json_decode($content, true);
    if (!$locationData || $locationData['status'] !== 'success') {
        $json = [
            "status" => "error",
            "message" => "Konum bilgisi alınamadı: " . ($locationData['message'] ?? 'Bilinmeyen hata.')
        ];
    } else {
        $json = $locationData;
    }
}

// Bu dosya doğrudan çağrıldığında JSON yanıtı ver
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    echo json_encode($json);
    exit();
}
?>