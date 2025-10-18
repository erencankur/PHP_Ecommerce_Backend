<?php
require_once __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

$host = $_ENV['DB_HOST'];
$username = $_ENV['DB_USERNAME'];
$password = $_ENV['DB_PASSWORD'];
$databasename = $_ENV['DB_NAME'];

$mysqli = new mysqli($host, $username, $password, $databasename);

if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

foreach (glob(__DIR__ . "/migrations/*.php") as $filename) {
    if (basename($filename) !== "00_migrate.php") {
        require_once $filename;

        if (isset($sql)) {
            if (!$mysqli->query($sql)) {
                die("Error executing migration in {$filename}: " . $mysqli->error);
            } else {
                echo "Migration from {$filename} executed successfully.\n";
            }
        } else {
            echo "No SQL found in {$filename}. Skipping.\n";
        }
    }
}

echo "All migrations executed successfully.\n";

$mysqli->close();
?>