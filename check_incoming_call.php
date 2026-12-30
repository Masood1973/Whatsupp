<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['has_call' => false, 'msg' => 'not_logged_in']);
    exit();
}

$me = (int)$_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("SELECT c.id AS call_id, c.caller_id, c.call_type, u.name AS caller_name 
                           FROM calls c 
                           LEFT JOIN users u ON c.caller_id = u.id 
                           WHERE c.receiver_id = ? AND c.status = 'ringing' 
                           ORDER BY c.id DESC LIMIT 1");
    $stmt->execute([$me]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        echo json_encode([
            'has_call' => true,
            'call_id' => $row['call_id'],
            'caller_id' => $row['caller_id'],
            'caller_name' => $row['caller_name'] ?: 'User',
            'call_type' => $row['call_type'] ?: 'voice'
        ]);
        exit();
    }
} catch (Throwable $e) {
    echo json_encode(['has_call' => false, 'err' => $e->getMessage()]);
    exit();
}

echo json_encode(['has_call' => false]);
?>
