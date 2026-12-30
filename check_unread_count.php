<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['unread' => 0]);
    exit();
}

$me = (int)$_SESSION['user_id'];
$st = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
$st->execute([$me]);
$unread = (int)$st->fetchColumn();

$last = $pdo->prepare("SELECT m.sender_id, u.name FROM messages m JOIN users u ON u.id = m.sender_id WHERE m.receiver_id = ? AND m.is_read = 0 ORDER BY m.id DESC LIMIT 1");
$last->execute([$me]);
$row = $last->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'unread' => $unread,
    'last_sender_id' => $row ? (int)$row['sender_id'] : 0,
    'last_sender' => $row ? $row['name'] : ''
]);
