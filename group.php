<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Create a new group
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_group'])) {
    $group_name = trim($_POST['group_name']);
    $members = $_POST['members'] ?? [];

    if (!empty($group_name)) {
        $stmt = $pdo->prepare("INSERT INTO `groups` (group_name, created_by) VALUES (?, ?)");
        $stmt->execute([$group_name, $user_id]);
        $group_id = $pdo->lastInsertId();

        // Add creator to group
        $stmt_mem = $pdo->prepare("INSERT INTO group_members (group_id, user_id) VALUES (?, ?)");
        $stmt_mem->execute([$group_id, $user_id]);

        // Add selected members
        foreach ($members as $member_id) {
            if ($member_id != $user_id) {
                $stmt_mem->execute([$group_id, (int)$member_id]);
            }
        }
        header("Location: groups.php?group_id=" . $group_id);
        exit;
    }
}

// Send group message
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_group_msg'])) {
    $group_id = (int)$_POST['group_id'];
    $message = trim($_POST['message']);

    if (!empty($message)) {
        $stmt = $pdo->prepare("INSERT INTO group_messages (group_id, sender_id, message) VALUES (?, ?, ?)");
        $stmt->execute([$group_id, $user_id, $message]);
    }
    header("Location: groups.php?group_id=" . $group_id);
    exit;
}

// Fetch user's groups
$stmt_groups = $pdo->prepare("
    SELECT g.* FROM `groups` g 
    JOIN group_members gm ON g.id = gm.group_id 
    WHERE gm.user_id = ?
");
$stmt_groups->execute([$user_id]);
$my_groups = $stmt_groups->fetchAll(PDO::FETCH_ASSOC);

// Fetch all users for group creation
$stmt_users = $pdo->prepare("SELECT id, name FROM users WHERE id != ?");
$stmt_users->execute([$user_id]);
$all_users = $stmt_users->fetchAll(PDO::FETCH_ASSOC);

$selected_group = isset($_GET['group_id']) ? (int)$_GET['group_id'] : null;
?>
<!DOCTYPE html>
<html>
<head>
    <title>CalyxChat Groups</title>
    <style>
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; display: flex; height: 100vh; background: #dadbd3; }
        .sidebar { width: 32%; background: #fff; border-right: 1px solid #ddd; display: flex; flex-direction: column; overflow-y: auto; }
        .header { background: var(--lc-accent, #008069) !important; color: #ffffff !important; padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; }
        .back-btn { text-decoration: none; color: #ffffff !important; display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; flex-shrink: 0; }
        .back-btn svg { width: 24px !important; height: 24px !important; fill: none !important; stroke: #ffffff !important; stroke-width: 2.2px !important; stroke-linecap: round !important; stroke-linejoin: round !important; display: block; }
        .create-box { padding: 15px; background: #f9f9f9; border-bottom: 1px solid #ddd; }
        .create-box input[type="text"] { width: 100%; padding: 8px; margin-bottom: 8px; box-sizing: border-box; }
        .create-box button { width: 100%; padding: 8px; background: var(--lc-accent, #10B981) !important; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .group-item { padding: 15px; border-bottom: 1px solid #f0f0f0; text-decoration: none; color: #000; display: block; }
        .group-item:hover { background: #f5f5f5; }
        .chat-area { width: 68%; display: flex; flex-direction: column; background: #e5ddd5; }
        .messages { flex: 1; padding: 20px; overflow-y: auto; }
        .msg { padding: 10px 15px; border-radius: 8px; margin-bottom: 10px; max-width: 60%; clear: both; }
        .sent { background: #dcf8c6; float: right; }
        .received { background: #fff; float: left; }
        .sender-name { font-size: 11px; font-weight: bold; color: var(--lc-accent, #0B3D2E); display: block; margin-bottom: 3px; }
        .input-box { display: flex; padding: 10px; background: #f0f0f0; }
        .input-box input { flex: 1; padding: 10px; border: none; border-radius: 20px; outline: none; }
        .input-box button { background: var(--lc-accent, #0B3D2E) !important; color: white; border: none; padding: 10px 20px; margin-left: 10px; border-radius: 20px; cursor: pointer; }
    </style>

</head>
<body>
    <div class="sidebar">
<div class="header" style="justify-content: flex-start; gap: 14px;">
    <a href="index.php" class="back-btn">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
    </a>
    <strong style="font-size: 20px; font-weight: 600;">CalyxChat Groups</strong>
</div>


        <div class="create-box">
            <form method="POST">
                <input type="text" name="group_name" placeholder="New Group Name" required>
                <div style="max-height: 80px; overflow-y: auto; margin-bottom: 8px; font-size: 13px;">
                    <strong>Select Members:</strong><br>
                    <?php foreach ($all_users as $u): ?>
                        <label><input type="checkbox" name="members[]" value="<?php echo $u['id']; ?>"> <?php echo htmlspecialchars($u['name']); ?></label><br>
                    <?php endforeach; ?>
                </div>
                <button type="submit" name="create_group">+ Create Group</button>
            </form>
        </div>

        <div>
            <?php foreach ($my_groups as $grp): ?>
                <a class="group-item" href="?group_id=<?php echo $grp['id']; ?>">
                    <strong><?php echo htmlspecialchars($grp['group_name']); ?></strong>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="chat-area">
        <?php if ($selected_group): ?>
<div class="header" style="justify-content: flex-start; gap: 14px;">
    <a href="groups.php" class="back-btn">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
    </a>
    <span style="font-size: 20px; font-weight: 600;">Group Chat #<?php echo $selected_group; ?></span>
</div>

            <div class="messages">
                <?php
                $msg_stmt = $pdo->prepare("
                    SELECT gm.*, u.name 
                    FROM group_messages gm 
                    JOIN users u ON gm.sender_id = u.id 
                    WHERE gm.group_id = ? 
                    ORDER BY gm.created_at ASC
                ");
                $msg_stmt->execute([$selected_group]);
                while ($row = $msg_stmt->fetch(PDO::FETCH_ASSOC)) {
                    $is_me = ($row['sender_id'] == $user_id);
                    $class = $is_me ? 'sent' : 'received';
                    echo "<div class='msg $class'>";
                    if (!$is_me) {
                        echo "<span class='sender-name'>" . htmlspecialchars($row['name']) . "</span>";
                    }
                    echo htmlspecialchars($row['message']) . "</div>";
                }
                ?>
            </div>
            <form class="input-box" method="POST">
                <input type="hidden" name="group_id" value="<?php echo $selected_group; ?>">
                <input type="text" name="message" placeholder="Type a group message..." required autocomplete="off">
                <button type="submit" name="send_group_msg">Send</button>
            </form>
        <?php else: ?>
            <div style="margin:auto; color:#555;">Select or create a group to start messaging</div>
        <?php endif; ?>
    </div>
</body>
</html>
