<?php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);
// Database Configuration
$host = 'localhost';
$dbname = 'u312355846_w900514whatsup';
$username = 'u312355846_w900514whatsup';
$password = 'Khan@10578';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $active_tz = $_SESSION['user_timezone'] ?? 'Asia/Qatar';
    date_default_timezone_set($active_tz);
    $now_dt = new DateTime('now', new DateTimeZone($active_tz));
    $offset = $now_dt->format('P');
    $pdo->exec("SET time_zone = '$offset'");
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

