<?php
echo "Testing database connection...<br>";

$host = 'db5018782646.hosting-data.io';
$dbname = 'dbs14845109';
$username = 'dbu2605511';
$password = 'udcY7rUeCb';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "Database connection successful!<br>";
    
    // Probar una consulta simple
    $stmt = $pdo->query("SELECT 1");
    $result = $stmt->fetch();
    echo "Query test successful!<br>";
    
} catch (PDOException $e) {
    echo "Database connection failed: " . $e->getMessage() . "<br>";
}

echo "PHP Version: " . PHP_VERSION . "<br>";
echo "SAPI: " . php_sapi_name() . "<br>";
?>
