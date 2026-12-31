<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int)$_SESSION['user_id'];
$groups = [];
$invites = [];

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS chat_groups (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_name VARCHAR(255) NOT NULL,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS group_members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_id INT NOT NULL,
        user_id INT NOT NULL
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS group_invites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_id INT NOT NULL,
        user_id INT NOT NULL,
        invited_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 1. ACCEPT INVITATION
    if (isset($_GET['accept_invite'])) {
        $inv_id = (int)$_GET['accept_invite'];
        $inv_stmt = $pdo->prepare("SELECT group_id FROM group_invites WHERE id = ? AND user_id = ?");
        $inv_stmt->execute([$inv_id, $current_user_id]);
        $inv = $inv_stmt->fetch(PDO::FETCH_ASSOC);

        if ($inv) {
            $gid = (int)$inv['group_id'];
            $chk = $pdo->prepare("SELECT id FROM group_members WHERE group_id = ? AND user_id = ?");
            $chk->execute([$gid, $current_user_id]);
            if (!$chk->fetch()) {
                $pdo->prepare("INSERT INTO group_members (group_id, user_id) VALUES (?, ?)")->execute([$gid, $current_user_id]);
            }
            $pdo->prepare("DELETE FROM group_invites WHERE id = ?")->execute([$inv_id]);
            header("Location: group_chat.php?group_id=" . $gid);
            exit();
        }
    }

    // 2. DECLINE INVITATION
    if (isset($_GET['decline_invite'])) {
        $inv_id = (int)$_GET['decline_invite'];
        $pdo->prepare("DELETE FROM group_invites WHERE id = ? AND user_id = ?")->execute([$inv_id, $current_user_id]);
        header("Location: groups.php");
        exit();
    }

    // 3. UPDATE GROUP NAME (Creator only)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_group'])) {
        $group_id = (int)$_POST['group_id'];
        $new_name = trim($_POST['group_name']);
        if ($new_name !== '') {
            $stmt = $pdo->prepare("UPDATE chat_groups SET group_name = ? WHERE id = ? AND created_by = ?");
            $stmt->execute([$new_name, $group_id, $current_user_id]);
        }
        header("Location: groups.php");
        exit();
    }

    // 4. DELETE GROUP (Creator only)
    if (isset($_GET['delete_id'])) {
        $group_id = (int)$_GET['delete_id'];
        $check = $pdo->prepare("SELECT id FROM chat_groups WHERE id = ? AND created_by = ?");
        $check->execute([$group_id, $current_user_id]);

        if ($check->fetch()) {
            try { $pdo->prepare("DELETE FROM group_messages WHERE group_id = ?")->execute([$group_id]); } catch (Exception $e) {}
            $pdo->prepare("DELETE FROM group_invites WHERE group_id = ?")->execute([$group_id]);
            $pdo->prepare("DELETE FROM group_members WHERE group_id = ?")->execute([$group_id]);
            $pdo->prepare("DELETE FROM chat_groups WHERE id = ?")->execute([$group_id]);
        }
        header("Location: groups.php");
        exit();
    }

    // FETCH PENDING INVITES ONLY FOR THIS USER
    $inv_q = $pdo->prepare("SELECT gi.id AS invite_id, gi.group_id, g.group_name, COALESCE(u.name, 'A user') AS inviter_name 
                            FROM group_invites gi
                            JOIN chat_groups g ON gi.group_id = g.id
                            LEFT JOIN users u ON gi.invited_by = u.id
                            WHERE gi.user_id = ?
                            ORDER BY gi.created_at DESC");
    $inv_q->execute([$current_user_id]);
    $invites = $inv_q->fetchAll(PDO::FETCH_ASSOC);

    // FETCH ONLY GROUPS WHERE THIS USER IS CREATOR OR ACCEPTED MEMBER
    $stmt = $pdo->prepare("SELECT DISTINCT g.id, g.group_name, g.created_by, g.created_at,
                           (SELECT COUNT(*) FROM group_members WHERE group_id = g.id) AS member_count
                           FROM chat_groups g
                           LEFT JOIN group_members gm ON g.id = gm.group_id
                           WHERE g.created_by = ? OR gm.user_id = ?
                           ORDER BY g.created_at DESC");
    $stmt->execute([$current_user_id, $current_user_id]);
    $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Groups - CalyxChat</title>
   <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #ffffff; color: #111b21; padding-bottom: 75px; }
        .header { background: var(--lc-accent, #008069) !important; color: #ffffff !important; padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid rgba(0,0,0,0.12); position: sticky; top: 0; z-index: 10; }
        .header-left { display: flex; align-items: center; gap: 14px; }
        .back-btn { text-decoration: none; color: #ffffff !important; display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; flex-shrink: 0; }
        .back-btn svg { width: 24px !important; height: 24px !important; fill: none !important; stroke: #ffffff !important; stroke-width: 2.2px !important; stroke-linecap: round !important; stroke-linejoin: round !important; display: block; }
        .new-btn { background: #ffffff !important; color: var(--lc-accent, #008069) !important; text-decoration: none; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: bold; }

        .header-badge { background: #10B981; color: #fff; font-size: 12px; font-weight: 700; padding: 2px 8px; border-radius: 12px; }
        .section-label { padding: 8px 16px; font-size: 12px; color: #667781; font-weight: 600; background: #f0f2f5; }
        .invite-banner { background: #f0fdf4; border-bottom: 1px solid #bbf7d0; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; gap: 10px; }

        .group-row { display: flex; align-items: center; justify-content: space-between; padding: 14px 16px; border-bottom: 1px solid #f0f2f5; gap: 10px; }
        .group-row:hover { background: #f5f6f6; }
        .group-link { display: flex; align-items: center; gap: 14px; text-decoration: none; color: #111b21; flex: 1; }
        .group-avatar { width: 46px; height: 46px; border-radius: 50%; background: var(--lc-accent, #10B981); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }

        .group-actions { display: flex; gap: 6px; flex-wrap: wrap; }
        .btn-invite { background: #d9fdd3; color: #008069; text-decoration: none; padding: 6px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; }
        .btn-edit { background: #e9edef; color: #111b21; border: none; padding: 6px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; }
        .btn-delete { background: #fee2e2; color: #dc2626; text-decoration: none; padding: 6px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; }
        .btn-accept { background: var(--lc-accent, #10B981); color: #fff; text-decoration: none; padding: 7px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; }

        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 100; }
        .modal-box { background: #fff; padding: 20px; border-radius: 12px; width: 90%; max-width: 340px; }
        .modal-input { width: 100%; padding: 10px; border: 1px solid #d1d7db; border-radius: 8px; font-size: 15px; margin: 12px 0 16px; box-sizing: border-box; }
        .modal-btns { display: flex; justify-content: flex-end; gap: 10px; }

@media (min-width: 768px) {
    /* Desktop iframe ke andar extra green sidebar aur back arrow chhupane ke liye */
    .wa-bottom-nav, nav, .back-btn {
        display: none !important;
    }
    body {
        padding-left: 0 !important;
        padding-bottom: 20px !important;
    }
    .header {
        height: 56px !important;
        min-height: 56px !important;
        padding: 0 18px !important;
    }
}
</style>

</head>
<body>
    <div class="header">
        <div class="header-left">
          <a href="index.php" class="back-btn">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
</a>
<div style="font-size: 20px; font-weight: 600;">Groups</div>
<?php if (count($invites) > 0): ?>
    <span class="header-badge"><?= count($invites) ?> Invite<?= count($invites) > 1 ? 's' : '' ?></span>
<?php endif; ?>
</div>

        <a href="new_chat.php?mode=group" class="new-btn">+ New Group</a>
    </div>

    <?php if (count($invites) > 0): ?>
        <div class="section-label" style="background: #dcfce7; color: #166534;">
            GROUP INVITATIONS FOR YOU (<?= count($invites) ?>)
        </div>
        <?php foreach ($invites as $inv): ?>
            <div class="invite-banner">
                <div>
                    <div style="font-weight: 600; font-size: 15px;">📩 <?= htmlspecialchars($inv['group_name']) ?></div>
                    <div style="font-size: 12px; color: #15803d;">Invited by <strong><?= htmlspecialchars($inv['inviter_name']) ?></strong></div>
                </div>
                <div class="group-actions">
                    <a href="groups.php?accept_invite=<?= $inv['invite_id'] ?>" class="btn-accept">Accept</a>
                    <a href="groups.php?decline_invite=<?= $inv['invite_id'] ?>" class="btn-delete">Decline</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="section-label">YOUR GROUPS (<?= count($groups) ?>)</div>

    <?php if (count($groups) > 0): ?>
        <?php foreach ($groups as $g): 
            $is_creator = ((int)$g['created_by'] === $current_user_id);
        ?>
            <div class="group-row">
                <a href="group_chat.php?group_id=<?= $g['id'] ?>" class="group-link">
                    <div class="group-avatar">👥</div>
                    <div>
                        <div style="font-weight: 600; font-size: 16px;"><?= htmlspecialchars($g['group_name']) ?></div>
                        <div style="font-size: 12px; color: #667781;"><?= $g['member_count'] ?> members • Tap to open chat</div>
                    </div>
                </a>

                <?php if ($is_creator): ?>
                    <div class="group-actions">
                        <a href="group_chat.php?group_id=<?= $g['id'] ?>&open_invite=1" class="btn-invite">+ Invite</a>
                        <button type="button" class="btn-edit" onclick="openEditModal(<?= $g['id'] ?>, '<?= htmlspecialchars(addslashes($g['group_name']), ENT_QUOTES) ?>')">Edit</button>
                        <a href="groups.php?delete_id=<?= $g['id'] ?>" class="btn-delete" onclick="return confirm('Delete this group permanently?');">Delete</a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div style="text-align: center; padding: 60px 20px; color: #667781;">
            <div style="font-size: 48px; margin-bottom: 10px;">👥</div>
            <h3 style="margin: 0 0 8px; color: #111b21;">No groups yet</h3>
            <p style="font-size: 14px; margin-bottom: 20px;">Create a group or wait for someone to invite you.</p>
            <a href="new_chat.php?mode=group" class="new-btn" style="padding: 10px 20px; font-size: 14px;">Create New Group</a>
        </div>
    <?php endif; ?>

    <!-- Rename Group Modal -->
    <div id="editModal" class="modal-overlay">
        <form method="POST" class="modal-box">
            <h3 style="margin: 0; font-size: 17px;">Rename Group</h3>
            <input type="hidden" name="group_id" id="edit_group_id">
            <input type="text" name="group_name" id="edit_group_name" class="modal-input" required>
            <div class="modal-btns">
                <button type="button" class="btn-edit" onclick="closeEditModal()">Cancel</button>
                <button type="submit" name="update_group" class="new-btn" style="border:none; cursor:pointer; padding: 8px 16px;">Save</button>
            </div>
        </form>
    </div>

    <script>
        function openEditModal(id, name) {
            document.getElementById('edit_group_id').value = id;
            document.getElementById('edit_group_name').value = name;
            document.getElementById('editModal').style.display = 'flex';
        }
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }
    </script>

    <?php if (file_exists('bottom_nav.php')) include 'bottom_nav.php'; ?>
<?php if (file_exists('leafchat_modern_ui.php')) include_once 'leafchat_modern_ui.php'; ?>
<?php if (file_exists('leafchat_app_lock.php')) include_once 'leafchat_app_lock.php'; ?>
<?php if (file_exists('leafchat_appearance.php')) include_once 'leafchat_appearance.php'; ?>
</body>
</html>
