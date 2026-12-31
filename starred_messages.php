<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];
$starred = [];

try {
    $stmt = $pdo->prepare("SELECT m.*, u.name AS sender_name FROM messages m JOIN users u ON m.sender_id = u.id WHERE (m.sender_id = :me OR m.receiver_id = :me) AND m.is_starred = 1 ORDER BY m.created_at DESC");
    $stmt->execute(['me' => $current_user_id]);
    $starred = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $starred = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Starred Messages - CalyxChat</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f0f2f5; color: #111b21; }
        .header { background: #ffffff; padding: 15px 16px; display: flex; align-items: center; gap: 15px; border-bottom: 1px solid #e9edef; position: sticky; top: 0; }
        .back-btn { text-decoration: none; color: #111b21; font-size: 20px; font-weight: bold; }
        .header-title { font-size: 18px; font-weight: 600; }
        .empty-state { text-align: center; padding: 80px 24px; color: #667781; }
        .msg-card { background: #ffffff; margin: 12px 16px; padding: 14px; border-radius: 10px; box-shadow: 0 1px 2px rgba(0,0,0,0.08); }
        .msg-meta { display: flex; justify-content: space-between; font-size: 12px; color: #667781; margin-bottom: 6px; }
        .msg-text { font-size: 15px; color: #111b21; }
    </style>
</head>
<body>
    <div class="header">
        <a href="index.php" class="back-btn">←</a>
        <div class="header-title">Starred messages</div>
    </div>

    <?php if (count($starred) > 0): ?>
        <?php foreach ($starred as $m): ?>
            <div class="msg-card">
                <div class="msg-meta">
                    <strong><?= htmlspecialchars($m['sender_name']) ?></strong>
                    <span>⭐ <?= date('d M, h:i A', strtotime($m['created_at'])) ?></span>
                </div>
                <div class="msg-text"><?= htmlspecialchars($m['message']) ?></div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-state">
            <div style="font-size: 50px; margin-bottom: 15px;">⭐</div>
            <h3 style="margin: 0 0 8px; color: #111b21;">No starred messages</h3>
            <p style="font-size: 14px; margin: 0;">Tap and hold on any message in a chat to star it, so you can easily find it later.</p>
        </div>
    <?php endif; ?>
</body>
</html>
