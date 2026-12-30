<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['has_gcall' => false]);
    exit();
}

$uid = (int)$_SESSION['user_id'];

try {
    // Find any active group call started in the last 45 seconds in a group the user belongs to
    $stmt = $pdo->prepare("
        SELECT gc.id AS gcall_id, gc.group_id, gc.call_type, cg.group_name, u.name AS starter_name
        FROM group_calls gc
        JOIN chat_groups cg ON gc.group_id = cg.id
        JOIN users u ON gc.started_by = u.id
        WHERE gc.status = 'active'
          AND gc.started_by != ?
          AND gc.created_at >= NOW() - INTERVAL 45 SECOND
          AND (
              cg.created_by = ?
              OR EXISTS (SELECT 1 FROM group_members gm WHERE gm.group_id = gc.group_id AND gm.user_id = ?)
          )
        ORDER BY gc.id DESC
        LIMIT 1
    ");
    $stmt->execute([$uid, $uid, $uid]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        echo json_encode([
            'has_gcall' => true,
            'gcall_id' => (int)$row['gcall_id'],
            'group_id' => (int)$row['group_id'],
            'call_type' => $row['call_type'],
            'group_name' => $row['group_name'],
            'starter_name' => $row['starter_name']
        ]);
    } else {
        echo json_encode(['has_gcall' => false]);
    }
} catch (Throwable $e) {
    echo json_encode(['has_gcall' => false]);
}
