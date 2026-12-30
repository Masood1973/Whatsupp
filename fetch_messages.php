<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['chat_with'])) {
    exit;
}

$current_user_id = $_SESSION['user_id'];
$selected_user = (int)$_GET['chat_with'];

$msg_stmt = $pdo->prepare("SELECT * FROM messages WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) ORDER BY created_at ASC");
$msg_stmt->execute([$current_user_id, $selected_user, $selected_user, $current_user_id]);

while ($row = $msg_stmt->fetch(PDO::FETCH_ASSOC)) {
    $class = ($row['sender_id'] == $current_user_id) ? 'sent' : 'received';
    echo "<div class='msg $class'>";
    
    if (!empty($row['media_path'])) {
        $path = htmlspecialchars($row['media_path']);
        if ($row['media_type'] === 'image') {
            echo "<img src='$path' style='max-width:220px; border-radius:6px; display:block; margin-bottom:5px;'>";
        } else {
            echo "<a href='$path' target='_blank' style='color:#075E54; font-weight:bold; display:block; margin-bottom:5px;'>[Download File] " . htmlspecialchars($row['message']) . "</a>";
        }
    }
    
    if ($row['media_type'] !== 'document') {
        echo htmlspecialchars($row['message']);
    }
    echo "</div>";
}
?>
