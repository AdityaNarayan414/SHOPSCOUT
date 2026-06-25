<?php
define('BASE_URL', '/NEWSHOPSCOUT/');
ini_set('display_errors', 1);
error_reporting(E_ALL);

$host = 'localhost';
$dbname = 'shopscout_v2_db';
$user = 'root';
$pass = ''; // Try 'root' if MAMP

try {
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
    $pdo->exec("USE `$dbname`");
} catch(PDOException $e) {
    die("Database Connection failed: " . $e->getMessage());
}
?>
