<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['has_msg' => false]);
    exit();
}

$uid = (int)$_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("
        SELECT m.id AS msg_id, m.sender_id, m.message, m.media_url,
               COALESCE(NULLIF(uc.custom_name, ''), u.name) AS sender_name,
               COALESCE(uc.is_muted, 0) AS is_muted
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        LEFT JOIN user_contacts uc ON uc.contact_user_id = u.id AND uc.owner_id = ?
        WHERE m.receiver_id = ? AND m.is_read = 0
        ORDER BY m.id DESC
        LIMIT 1
    ");
    $stmt->execute([$uid, $uid]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $preview = trim($row['message'] ?? '');
        if ($preview === '' && !empty($row['media_url'])) {
            $preview = '📎 Media attachment';
        }
        echo json_encode([
            'has_msg' => true,
            'msg_id' => (int)$row['msg_id'],
            'sender_id' => (int)$row['sender_id'],
            'sender_name' => $row['sender_name'],
            'message' => $preview,
            'is_muted' => (int)$row['is_muted']
        ]);
    } else {
        echo json_encode(['has_msg' => false]);
    }
} catch (Throwable $e) {
    echo json_encode(['has_msg' => false]);
}
