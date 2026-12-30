<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (isset($_SESSION['user_id']) && !empty($_POST['token'])) {
    $userId = (int)$_SESSION['user_id'];
    $token = trim($_POST['token']);

    try { $pdo->exec("ALTER TABLE users ADD COLUMN fcm_token TEXT NULL"); } catch (Throwable $e) {}

    $stmt = $pdo->prepare("UPDATE users SET fcm_token = ? WHERE id = ?");
    $stmt->execute([$token, $userId]);
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error']);
}
?>
