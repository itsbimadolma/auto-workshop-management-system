<?php
$host = "localhost";
$db_name = "auto_workshop";
$username = "root";
$password = "";

// Define base URL for assets
$script_path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$base_url = (strpos($script_path, '/admin') !== false || strpos($script_path, '/customer') !== false) 
    ? dirname($script_path) 
    : $script_path;
if ($base_url == '/' || $base_url == '\\') $base_url = '';
define('BASE_URL', $base_url);

try {
    $conn = new PDO("mysql:host={$host}", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database if it doesn't exist
    $conn->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->exec("USE `$db_name`");
    
    // Set default fetch mode to associative array
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $exception) {
    echo "Connection error: " . $exception->getMessage();
}
?>
