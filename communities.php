<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int)$_SESSION['user_id'];

try { $pdo->exec("ALTER TABLE communities ADD COLUMN invite_code VARCHAR(32) DEFAULT NULL"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE community_members ADD COLUMN last_read_at TIMESTAMP NULL DEFAULT NULL"); } catch (Throwable $e) {}
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS community_members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        community_id INT NOT NULL,
        user_id INT NOT NULL,
        role ENUM('admin', 'member') DEFAULT 'member',
        joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        last_read_at TIMESTAMP NULL DEFAULT NULL,
        UNIQUE KEY unique_comm_member (community_id, user_id)
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS community_groups (
        id INT AUTO_INCREMENT PRIMARY KEY,
        community_id INT NOT NULL,
        name VARCHAR(150) NOT NULL,
        icon VARCHAR(20) DEFAULT '💬',
        is_announcement TINYINT(1) DEFAULT 0,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS community_group_members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_id INT NOT NULL,
        user_id INT NOT NULL,
        joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_cg_member (group_id, user_id)
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS community_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_id INT NOT NULL,
        sender_id INT NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Throwable $e) {}

$comm_msg = '';
$selected_comm_id = isset($_GET['comm_id']) ? (int)$_GET['comm_id'] : 0;
$active_cg_id = isset($_GET['cg_id']) ? (int)$_GET['cg_id'] : 0;

// Step 4: Jab 2nd user community ya group khole to Red Unread Badge hatane ke liye last_read_at update karein
if ($selected_comm_id > 0) {
    try {
        $pdo->prepare("UPDATE community_members SET last_read_at = NOW() WHERE community_id = ? AND user_id = ?")
            ->execute([$selected_comm_id, $current_user_id]);
    } catch (Throwable $e) {}
}

// Automatically add all community members into all groups of that community
try {
    $pdo->exec("INSERT IGNORE INTO community_group_members (group_id, user_id)
                SELECT cg.id, cm.user_id
                FROM community_groups cg
                JOIN community_members cm ON cg.community_id = cm.community_id");
} catch (Throwable $e) {}

function isUserCommAdmin($pdo, $cid, $uid) {
    $st1 = $pdo->prepare("SELECT role FROM community_members WHERE community_id = ? AND user_id = ?");
    $st1->execute([$cid, $uid]);
    if ($st1->fetchColumn() === 'admin') return true;
    $st2 = $pdo->prepare("SELECT created_by FROM communities WHERE id = ?");
    $st2->execute([$cid]);
    return ((int)$st2->fetchColumn() === (int)$uid);
}

if (!empty($_GET['join_code'])) {
    $st = $pdo->prepare("SELECT id FROM communities WHERE invite_code = ? LIMIT 1");
    $st->execute([trim($_GET['join_code'])]);
    if ($fc = $st->fetch(PDO::FETCH_ASSOC)) {
        $cid = (int)$fc['id'];
        $pdo->prepare("INSERT IGNORE INTO community_members (community_id, user_id, role, joined_at) VALUES (?, ?, 'member', NOW())")->execute([$cid, $current_user_id]);
        $ann = $pdo->prepare("SELECT id FROM community_groups WHERE community_id = ? AND is_announcement = 1 LIMIT 1");
        $ann->execute([$cid]);
        if ($ar = $ann->fetch(PDO::FETCH_ASSOC)) {
            $pdo->prepare("INSERT IGNORE INTO community_group_members (group_id, user_id) VALUES (?, ?)")->execute([$ar['id'], $current_user_id]);
        }
        $selected_comm_id = $cid;
        $comm_msg = "You joined the community!";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_community']) && !empty($_POST['comm_name'])) {
    $name = trim($_POST['comm_name']);
    $desc = trim($_POST['comm_desc'] ?? '');
    $inv_code = bin2hex(random_bytes(6));
    $stmt = $pdo->prepare("INSERT INTO communities (name, description, created_by, invite_code) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $desc, $current_user_id, $inv_code]);
    $new_cid = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT IGNORE INTO community_members (community_id, user_id, role, last_read_at) VALUES (?, ?, 'admin', NOW())")->execute([$new_cid, $current_user_id]);
    $pdo->prepare("INSERT INTO community_groups (community_id, name, icon, is_announcement, created_by) VALUES (?, 'Announcements', '📢', 1, ?)")->execute([$new_cid, $current_user_id]);
    $ann_id = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT IGNORE INTO community_group_members (group_id, user_id) VALUES (?, ?)")->execute([$ann_id, $current_user_id]);

    $pdo->prepare("INSERT INTO community_groups (community_id, name, icon, is_announcement, created_by) VALUES (?, 'General', '💬', 0, ?)")->execute([$new_cid, $current_user_id]);
    $gen_id = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT IGNORE INTO community_group_members (group_id, user_id) VALUES (?, ?)")->execute([$gen_id, $current_user_id]);

    header("Location: communities.php?comm_id=" . $new_cid);
    exit();
}
// Edit Community Name & Description (Admin Only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_community'])) {
    $cid = (int)$_POST['community_id'];
    $new_name = trim($_POST['edit_comm_name'] ?? '');
    $new_desc = trim($_POST['edit_comm_desc'] ?? '');
    if ($cid > 0 && !empty($new_name) && isUserCommAdmin($pdo, $cid, $current_user_id)) {
        $pdo->prepare("UPDATE communities SET name = ?, description = ? WHERE id = ?")->execute([$new_name, $new_desc, $cid]);
        header("Location: communities.php?comm_id=" . $cid . "&msg=updated");
        exit();
    }
}

// Remove Individual from Entire Community & All Its Groups (Admin Only)
if (isset($_GET['remove_comm_member']) && $selected_comm_id > 0) {
    $rem_uid = (int)$_GET['remove_comm_member'];
    if ($rem_uid !== $current_user_id && isUserCommAdmin($pdo, $selected_comm_id, $current_user_id)) {
        $pdo->prepare("DELETE FROM community_members WHERE community_id = ? AND user_id = ?")->execute([$selected_comm_id, $rem_uid]);
        $pdo->prepare("DELETE cgm FROM community_group_members cgm JOIN community_groups cg ON cgm.group_id = cg.id WHERE cg.community_id = ? AND cgm.user_id = ?")->execute([$selected_comm_id, $rem_uid]);
        header("Location: communities.php?comm_id=" . $selected_comm_id . "&msg=member_removed");
        exit();
    }
}

// Delete Entire Community (Admin Only)
if (isset($_GET['delete_community']) && $selected_comm_id > 0) {
    if (isUserCommAdmin($pdo, $selected_comm_id, $current_user_id)) {
        $pdo->prepare("DELETE cm FROM community_messages cm JOIN community_groups cg ON cm.group_id = cg.id WHERE cg.community_id = ?")->execute([$selected_comm_id]);
        $pdo->prepare("DELETE cgm FROM community_group_members cgm JOIN community_groups cg ON cgm.group_id = cg.id WHERE cg.community_id = ?")->execute([$selected_comm_id]);
        $pdo->prepare("DELETE FROM community_groups WHERE community_id = ?")->execute([$selected_comm_id]);
        $pdo->prepare("DELETE FROM community_members WHERE community_id = ?")->execute([$selected_comm_id]);
        $pdo->prepare("DELETE FROM communities WHERE id = ?")->execute([$selected_comm_id]);
        header("Location: communities.php?msg=comm_deleted");
        exit();
    }
}

// Add Sub-Group to Community
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_sub_group'])) {
    $cid = (int)$_POST['community_id'];
    $g_name = trim($_POST['sub_group_name'] ?? '');
    $g_icon = trim($_POST['sub_group_icon'] ?? '💬');
    if ($cid > 0 && !empty($g_name)) {
        $pdo->prepare("INSERT INTO community_groups (community_id, name, icon, is_announcement, created_by) VALUES (?, ?, ?, 0, ?)")->execute([$cid, $g_name, $g_icon, $current_user_id]);
        $new_gid = (int)$pdo->lastInsertId();
        $pdo->prepare("INSERT IGNORE INTO community_group_members (group_id, user_id) VALUES (?, ?)")->execute([$new_gid, $current_user_id]);
        header("Location: communities.php?comm_id=" . $cid);
        exit();
    }
}

// Join Available Sub-Group
if (isset($_GET['join_cg']) && $selected_comm_id > 0) {
    $join_gid = (int)$_GET['join_cg'];
    $pdo->prepare("INSERT IGNORE INTO community_group_members (group_id, user_id) VALUES (?, ?)")->execute([$join_gid, $current_user_id]);
    header("Location: communities.php?comm_id=" . $selected_comm_id . "&cg_id=" . $join_gid);
    exit();
}

// Admin Adds Contact Directly to Community (Shows immediately on 2nd User's Main Window with Red Unread Badge)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['invite_user_id'])) {
    $cid = (int)$_POST['community_id'];
    $inv_uid = (int)$_POST['invite_user_id'];
    if ($cid > 0 && $inv_uid > 0 && $inv_uid !== $current_user_id) {
        $chkM = $pdo->prepare("SELECT id FROM community_members WHERE community_id = ? AND user_id = ?");
        $chkM->execute([$cid, $inv_uid]);
        if ($chkM->fetch()) {
            $comm_msg = "User is already in this community.";
        } else {
            // Direct insert into community_members with last_read_at = NULL (triggers Red Badge '1' on main window)
            $pdo->prepare("INSERT INTO community_members (community_id, user_id, role, joined_at, last_read_at) VALUES (?, ?, 'member', NOW(), NULL)")
                ->execute([$cid, $inv_uid]);

            // Add user to all existing groups of this community
            $pdo->prepare("INSERT IGNORE INTO community_group_members (group_id, user_id) SELECT id, ? FROM community_groups WHERE community_id = ?")
                ->execute([$inv_uid, $cid]);

            $comm_msg = "Member added! Community now appears on their main chat window.";
        }
    }
}

// Remove Member from Specific Sub-Group (Admin Only)
if (isset($_GET['remove_cg_member']) && $selected_comm_id > 0 && $active_cg_id > 0) {
    $rem_uid = (int)$_GET['remove_cg_member'];
    if ($rem_uid !== $current_user_id && isUserCommAdmin($pdo, $selected_comm_id, $current_user_id)) {
        $pdo->prepare("DELETE FROM community_group_members WHERE group_id = ? AND user_id = ?")->execute([$active_cg_id, $rem_uid]);
        $comm_msg = "Member removed from group.";
    }
}

// Delete Specific Sub-Group (Admin Only)
if (isset($_GET['delete_cg']) && $selected_comm_id > 0) {
    $del_gid = (int)$_GET['delete_cg'];
    if (isUserCommAdmin($pdo, $selected_comm_id, $current_user_id)) {
        $pdo->prepare("DELETE FROM community_messages WHERE group_id = ?")->execute([$del_gid]);
        $pdo->prepare("DELETE FROM community_group_members WHERE group_id = ?")->execute([$del_gid]);
        $pdo->prepare("DELETE FROM community_groups WHERE id = ? AND community_id = ? AND is_announcement = 0")->execute([$del_gid, $selected_comm_id]);
        header("Location: communities.php?comm_id=" . $selected_comm_id);
        exit();
    }
}

// Send Message in Sub-Group
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_cg_msg'])) {
    $gid = (int)$_POST['cg_id'];
    $cid = (int)$_POST['community_id'];
    $txt = trim($_POST['cg_message'] ?? '');
    if ($gid > 0 && !empty($txt)) {
        $pdo->prepare("INSERT INTO community_messages (group_id, sender_id, message) VALUES (?, ?, ?)")->execute([$gid, $current_user_id, $txt]);
        $pdo->prepare("UPDATE community_members SET last_read_at = NOW() WHERE community_id = ? AND user_id = ?")->execute([$cid, $current_user_id]);
        header("Location: communities.php?comm_id=" . $cid . "&cg_id=" . $gid);
        exit();
    }
}
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'updated') $comm_msg = "Community details updated!";
    if ($_GET['msg'] === 'member_removed') $comm_msg = "Member removed from community.";
    if ($_GET['msg'] === 'comm_deleted') $comm_msg = "Community deleted permanently.";
}

// Fetch Data
$communities = $pdo->query("SELECT * FROM communities ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$active_comm = null;
$ann_group = null;
$joined_groups = [];
$available_groups = [];
$is_comm_admin = false;
$comm_member_count = 1;

if ($selected_comm_id > 0) {
    $c_st = $pdo->prepare("SELECT * FROM communities WHERE id = ?");
    $c_st->execute([$selected_comm_id]);
    $active_comm = $c_st->fetch(PDO::FETCH_ASSOC);

    if ($active_comm) {
        if (empty($active_comm['invite_code'])) {
            $new_code = bin2hex(random_bytes(6));
            $pdo->prepare("UPDATE communities SET invite_code = ? WHERE id = ?")->execute([$new_code, $selected_comm_id]);
            $active_comm['invite_code'] = $new_code;
        }
        $is_owner = ((int)$active_comm['created_by'] === $current_user_id);
        $pdo->prepare("INSERT IGNORE INTO community_members (community_id, user_id, role, last_read_at) VALUES (?, ?, ?, NOW())")->execute([$selected_comm_id, $current_user_id, ($is_owner ? 'admin' : 'member')]);

        $chk_ann = $pdo->prepare("SELECT id FROM community_groups WHERE community_id = ? AND is_announcement = 1 LIMIT 1");
        $chk_ann->execute([$selected_comm_id]);
        if (!$chk_ann->fetch()) {
            $pdo->prepare("INSERT INTO community_groups (community_id, name, icon, is_announcement, created_by) VALUES (?, 'Announcements', '📢', 1, ?)")->execute([$selected_comm_id, $active_comm['created_by']]);
            $aid = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT IGNORE INTO community_group_members (group_id, user_id) VALUES (?, ?)")->execute([$aid, $current_user_id]);
        }
        $pdo->exec("UPDATE community_members cm JOIN communities c ON cm.community_id = c.id SET cm.role = 'member' WHERE cm.user_id != c.created_by");
        $is_comm_admin = isUserCommAdmin($pdo, $selected_comm_id, $current_user_id);
        $cnt_st = $pdo->prepare("SELECT COUNT(*) FROM community_members WHERE community_id = ?");
        $cnt_st->execute([$selected_comm_id]);
        $comm_member_count = max(1, (int)$cnt_st->fetchColumn());

        $cg_stmt = $pdo->prepare("SELECT cg.*,
            (SELECT COUNT(*) FROM community_group_members WHERE group_id = cg.id AND user_id = ?) AS is_joined,
            (SELECT message FROM community_messages WHERE group_id = cg.id ORDER BY created_at DESC LIMIT 1) AS last_msg
            FROM community_groups cg WHERE cg.community_id = ? ORDER BY cg.is_announcement DESC, cg.created_at ASC");
        $cg_stmt->execute([$current_user_id, $selected_comm_id]);
        foreach ($cg_stmt->fetchAll(PDO::FETCH_ASSOC) as $g) {
            if ((int)$g['is_announcement'] === 1) {
                $ann_group = $g;
            } elseif ((int)$g['is_joined'] > 0) {
                $joined_groups[] = $g;
            } else {
                $available_groups[] = $g;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CalyxChat - Communities</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body { background-color: #ffffff; color: #111b21; padding-bottom: 70px; }
        .wa-header, .wa-top-bar { background-color: var(--lc-accent, #008069) !important; color: #ffffff !important; padding: 14px 16px; position: sticky; top: 0; z-index: 999; border-bottom: 1px solid rgba(255,255,255,0.15) !important; display: flex; align-items: center; justify-content: space-between; }
        .wa-header h1, .wa-top-bar h1 { font-size: 22px !important; font-weight: 700 !important; color: #ffffff !important; margin: 0 !important; }
        .wa-header a, .wa-header button, .wa-header span, .wa-header div, .wa-top-bar a, .wa-top-bar button { color: #ffffff !important; }
        .wa-header small, .wa-top-bar small { color: #d9fdd3 !important; }
        .comm-hero { display: flex; flex-direction: column; align-items: center; text-align: center; padding: 24px 20px 28px; background-color: #ffffff; }
        .comm-hero h2 { font-size: 21px; font-weight: 700; color: #111b21; margin: 14px 0 8px; }
        .comm-hero p { font-size: 13.5px; color: #667781; line-height: 1.45; max-width: 330px; margin-bottom: 20px; }
        .start-comm-btn {width: 100%;padding: 13px 20px;border: none;border-radius: 25px;font-size: 15px;font-weight: 700;cursor: pointer;display: block;text-align: center;background-color: var(--lc-accent, #008069) !important;background: var(--lc-accent, #008069) !important;color: #ffffff !important;}
        .comm-create-box { display: none; flex-direction: column; gap: 10px; width: 100%; max-width: 320px; margin-top: 15px; padding: 15px; background-color: #f0f2f5; border-radius: 12px; }
        .comm-create-box.open { display: flex; }
        .comm-create-box input { padding: 10px 14px; border: 1px solid #ccc; border-radius: 10px; outline: none; font-size: 14px; }
        .comm-list-card { background: #fff; border-top: 6px solid #f0f2f5; padding: 14px 16px; display: flex; align-items: center; text-decoration: none; color: inherit; }
        .comm-small-sq { width: 48px; height: 48px; border-radius: 14px; background-color: #113b32; color: #55e688; display: flex; align-items: center; justify-content: center; margin-right: 14px; flex-shrink: 0; font-size: 22px; }
        .sec-divider { background: #f7f8fa; color: #667781; font-size: 12.5px; font-weight: 600; padding: 10px 16px; border-top: 1px solid #e9edef; border-bottom: 1px solid #f0f2f5; }
        .tree-row { display: flex; align-items: center; padding: 13px 16px; border-bottom: 1px solid #f5f6f6; text-decoration: none; color: inherit; }
        .tree-icon { width: 44px; height: 44px; border-radius: 50%; background: #e7fce3; color: #008069; display: flex; align-items: center; justify-content: center; font-size: 20px; margin-right: 14px; flex-shrink: 0; }
        .join-badge { background: #f0f2f5; color: #008069; font-size: 12px; font-weight: 700; padding: 6px 14px; border-radius: 16px; text-decoration: none; }
        .sticky-add-bar { position: fixed; bottom: 62px; left: 0; right: 0; background: #ffffff; padding: 10px 16px; border-top: 1px solid #e9edef; z-index: 990; }
        .mob-modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center; padding: 16px; }
        .mob-modal.open { display: flex; }
        .mob-modal-box { background: #fff; border-radius: 16px; width: 100%; max-width: 360px; padding: 20px; max-height: 85vh; overflow-y: auto; }
        .mob-input { width: 100%; padding: 11px 12px; border: 1px solid #ccc; border-radius: 10px; font-size: 14px; margin-bottom: 12px; }
        .icon-btn { background: none; border: none; font-size: 19px; cursor: pointer; padding: 4px 6px; }
        .del-link-sm { color: #d93025; font-size: 12px; font-weight: 700; text-decoration: none; background: #fdecea; padding: 5px 10px; border-radius: 12px; }
   </style>
</head>
<body>
<?php if (!empty($comm_msg)): ?>
    <div style="background:#d9fdd3; color:#008069; padding:10px 16px; font-size:13px; font-weight:600;">✅ <?= htmlspecialchars($comm_msg) ?></div>
<?php endif; ?>

<?php if (!$active_comm): ?>
    <div class="wa-top-bar">
        <h1>Communities</h1>
    </div>

    <div class="comm-hero">
        <div style="width:90px; height:90px; border-radius:24px; background:#113b32; color:#55e688; display:flex; align-items:center; justify-content:center; font-size:42px;">👥</div>
        <h2>Connect, share, and grow with your community.</h2>
        <p>A community is not just the name of a place, but a collection of hearts that share equally in each other's joys and sorrows.</p>
        <button class="start-comm-btn" onclick="document.getElementById('commForm').classList.toggle('open')">Lets build your community</button>

        <form method="POST" id="commForm" class="comm-create-box">
            <input type="hidden" name="create_community" value="1">
            <input type="text" name="comm_name" placeholder="Community name" required>
            <input type="text" name="comm_desc" placeholder="Community description (optional)">
            <button type="submit" class="start-comm-btn" style="padding:10px;">Create</button>
        </form>
    </div>

    <?php foreach ($communities as $row): ?>
        <a href="communities.php?comm_id=<?= $row['id'] ?>" class="comm-list-card">
            <div class="comm-small-sq">👥</div>
            <div style="flex:1; min-width:0;">
                <div style="font-weight:700; font-size:16px; color:#111b21;"><?= htmlspecialchars($row['name']) ?></div>
                <div style="font-size:13px; color:#667781; margin-top:2px;"><?= htmlspecialchars($row['description'] ?: 'Announcements & Groups') ?></div>
            </div>
            <span style="color:#8696a0; font-size:20px;">›</span>
        </a>
    <?php endforeach; ?>

<?php elseif ($active_cg_id === 0): ?>
    <div class="wa-header">
        <div style="display:flex; align-items:center; gap:12px;">
            <a href="communities.php" style="text-decoration:none; color:#111b21; font-size:22px; font-weight:bold;">✕</a>
            <span style="font-size:16px; font-weight:600;">Community</span>
        </div>
        <div style="display:flex; align-items:center; gap:4px;">
            <button type="button" class="icon-btn" onclick="document.getElementById('mobInviteModal').classList.add('open')" title="Invite">🔗</button>
            <?php if ($is_comm_admin): ?>
                <button type="button" class="icon-btn" onclick="document.getElementById('mobEditCommModal').classList.add('open')" title="Edit Community">✏️</button>
                <button type="button" class="icon-btn" onclick="document.getElementById('mobCommMembersModal').classList.add('open')" title="Manage Members & Delete">⚙️</button>
            <?php endif; ?>
        </div>
    </div>

    <div style="padding:16px; display:flex; align-items:center; gap:14px;">
        <div class="comm-small-sq" style="margin-right:0;">🏘️</div>
        <div style="flex:1; min-width:0;">
            <div style="font-size:18px; font-weight:700;"><?= htmlspecialchars($active_comm['name']) ?></div>
            <div style="font-size:13px; color:#667781;">Community · <?= $comm_member_count ?> members</div>
            <?php if (!empty($active_comm['description'])): ?>
                <div style="font-size:12.5px; color:#54656f; margin-top:3px;"><?= htmlspecialchars($active_comm['description']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($ann_group): ?>
        <a href="communities.php?comm_id=<?= $selected_comm_id ?>&cg_id=<?= $ann_group['id'] ?>" class="tree-row">
            <div class="tree-icon" style="border-radius:12px;">📢</div>
            <div style="flex:1; min-width:0;">
                <strong style="font-size:15.5px; display:block;">Announcements</strong>
                <span style="font-size:13px; color:#667781; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                    <?= $ann_group['last_msg'] ? htmlspecialchars($ann_group['last_msg']) : 'Admins can send announcements to everyone' ?>
                </span>
            </div>
        </a>
    <?php endif; ?>

    <div class="sec-divider">Groups you're in</div>
    <?php foreach ($joined_groups as $jg): ?>
        <div class="tree-row" style="justify-content:space-between;">
            <a href="communities.php?comm_id=<?= $selected_comm_id ?>&cg_id=<?= $jg['id'] ?>" style="display:flex; align-items:center; flex:1; min-width:0; text-decoration:none; color:inherit;">
                <div class="tree-icon"><?= htmlspecialchars($jg['icon']) ?></div>
                <div style="flex:1; min-width:0;">
                    <strong style="font-size:15.5px; display:block;"><?= htmlspecialchars($jg['name']) ?></strong>
                    <span style="font-size:13px; color:#667781; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                        <?= $jg['last_msg'] ? htmlspecialchars($jg['last_msg']) : 'Tap to open group chat' ?>
                    </span>
                </div>
            </a>
            <?php if ($is_comm_admin): ?>
                <a href="communities.php?comm_id=<?= $selected_comm_id ?>&delete_cg=<?= $jg['id'] ?>" onclick="return confirm('Delete group <?= htmlspecialchars($jg['name']) ?>?');" style="text-decoration:none; font-size:16px; padding:6px;" title="Delete Group">🗑️</a>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <?php if (count($available_groups) > 0): ?>
        <div class="sec-divider">Groups you can join</div>
        <?php foreach ($available_groups as $ag): ?>
            <div class="tree-row" style="justify-content:space-between;">
                <div style="display:flex; align-items:center; flex:1; min-width:0;">
                    <div class="tree-icon" style="background:#f0f2f5;"><?= htmlspecialchars($ag['icon']) ?></div>
                    <div>
                        <strong style="font-size:15.5px; display:block;"><?= htmlspecialchars($ag['name']) ?></strong>
                        <span style="font-size:12px; color:#10B981; font-weight:600;">New</span>
                    </div>
                </div>
                <div style="display:flex; align-items:center; gap:8px;">
                    <a href="communities.php?comm_id=<?= $selected_comm_id ?>&join_cg=<?= $ag['id'] ?>" class="join-badge">Join</a>
                    <?php if ($is_comm_admin): ?>
                        <a href="communities.php?comm_id=<?= $selected_comm_id ?>&delete_cg=<?= $ag['id'] ?>" onclick="return confirm('Delete group <?= htmlspecialchars($ag['name']) ?>?');" style="text-decoration:none; font-size:16px;" title="Delete Group">🗑️</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="sticky-add-bar">
        <button type="button" class="start-comm-btn" style="max-width:100%;" onclick="document.getElementById('mobAddGroupModal').classList.add('open')">+ Add group</button>
    </div>
<?php else:
    $cg_st = $pdo->prepare("SELECT * FROM community_groups WHERE id = ? AND community_id = ?");
    $cg_st->execute([$active_cg_id, $selected_comm_id]);
    $curr_cg = $cg_st->fetch(PDO::FETCH_ASSOC);

    $msg_st = $pdo->prepare("SELECT cm.*, u.name AS sender_name FROM community_messages cm JOIN users u ON cm.sender_id = u.id WHERE cm.group_id = ? ORDER BY cm.created_at ASC");
    $msg_st->execute([$active_cg_id]);
    $cg_msgs = $msg_st->fetchAll(PDO::FETCH_ASSOC);
    $can_post = ((int)$curr_cg['is_announcement'] === 0) || $is_comm_admin;
?>
    <div style="display:flex; flex-direction:column; height:calc(100vh - 60px); background:#EDF7F1;">
        <div class="wa-header" style="background:#f0f2f5;">
            <div style="display:flex; align-items:center; gap:10px;">
                <a href="communities.php?comm_id=<?= $selected_comm_id ?>" style="text-decoration:none; color:#111b21; font-size:20px; font-weight:bold;">←</a>
                <div class="tree-icon" style="width:38px; height:38px; margin-right:2px;"><?= htmlspecialchars($curr_cg['icon']) ?></div>
                <div>
                    <strong style="font-size:15px; display:block;"><?= htmlspecialchars($curr_cg['name']) ?></strong>
                    <span style="font-size:11.5px; color:#667781;"><?= htmlspecialchars($active_comm['name']) ?></span>
                </div>
            </div>
            <?php if ($is_comm_admin): ?>
                <button type="button" class="icon-btn" onclick="document.getElementById('cgManageModal').classList.add('open')" title="Group Settings">ℹ️</button>
            <?php endif; ?>
        </div>

        <div style="flex:1; overflow-y:auto; padding:14px; display:flex; flex-direction:column; gap:8px;">
            <?php if (count($cg_msgs) === 0): ?>
                <div style="margin:auto; background:#fff; padding:12px 16px; border-radius:12px; font-size:13px; color:#667781; text-align:center;">
                    <?= (int)$curr_cg['is_announcement'] === 1 ? '📢 Admins can send announcements to everyone here.' : '💬 No messages yet. Say hello!' ?>
                </div>
            <?php endif; ?>

            <?php foreach ($cg_msgs as $m): $is_me = ((int)$m['sender_id'] === $current_user_id); ?>
                <div style="align-self:<?= $is_me ? 'flex-end' : 'flex-start' ?>; background:<?= $is_me ? '#d9fdd3' : '#ffffff' ?>; padding:8px 12px; border-radius:10px; max-width:78%; box-shadow:0 1px 2px rgba(0,0,0,0.08);">
                    <?php if (!$is_me): ?>
                        <div style="font-size:11px; font-weight:700; color:#008069; margin-bottom:2px;"><?= htmlspecialchars($m['sender_name']) ?></div>
                    <?php endif; ?>
                    <div style="font-size:14px; color:#111b21;"><?= nl2br(htmlspecialchars($m['message'])) ?></div>
                    <div style="font-size:10px; color:#667781; text-align:right; margin-top:2px;"><?= date('h:i A', strtotime($m['created_at'])) ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($can_post): ?>
            <form method="POST" style="background:#f0f2f5; padding:8px 12px; display:flex; gap:8px;">
                <input type="hidden" name="send_cg_msg" value="1">
                <input type="hidden" name="cg_id" value="<?= $active_cg_id ?>">
                <input type="hidden" name="community_id" value="<?= $selected_comm_id ?>">
                <input type="text" name="cg_message" placeholder="Type a message..." required style="flex:1; border:none; border-radius:20px; padding:10px 14px; outline:none; font-size:14px;">
                <button type="submit" style="background:#10B981; color:#fff; border:none; border-radius:50%; width:40px; height:40px; font-size:16px; cursor:pointer;">➤</button>
            </form>
        <?php else: ?>
            <div style="background:#f0f2f5; padding:12px; text-align:center; font-size:12.5px; color:#667781;">
                Only community <strong>admins</strong> can send messages in Announcements.
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php if ($active_comm): ?>
<!-- Add Group Modal -->
<div class="mob-modal" id="mobAddGroupModal">
    <div class="mob-modal-box">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <strong style="font-size:16px;">Add group</strong>
            <button type="button" onclick="document.getElementById('mobAddGroupModal').classList.remove('open')" style="border:none; background:none; font-size:18px;">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="add_sub_group" value="1">
            <input type="hidden" name="community_id" value="<?= $selected_comm_id ?>">
            <input type="text" name="sub_group_icon" value="💬" maxlength="10" class="mob-input" placeholder="Icon (Emoji)">
            <input type="text" name="sub_group_name" placeholder="Group name (e.g. Maintenance Requests)" required class="mob-input">
            <button type="submit" class="start-comm-btn" style="max-width:100%;">Create Group ✓</button>
        </form>
    </div>
</div>

<!-- Invite / Add Member Modal -->
<div class="mob-modal" id="mobInviteModal">
    <div class="mob-modal-box">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <strong style="font-size:16px;">Add / Invite to Community</strong>
            <button type="button" onclick="document.getElementById('mobInviteModal').classList.remove('open')" style="border:none; background:none; font-size:18px;">✕</button>
        </div>
        <?php $inv_link = "https://" . $_SERVER['HTTP_HOST'] . "/communities.php?join_code=" . urlencode($active_comm['invite_code']); ?>
        <label style="font-size:12px; color:#667781; font-weight:600;">Invite Link (Tap to copy)</label>
        <input type="text" value="<?= htmlspecialchars($inv_link) ?>" readonly class="mob-input" onclick="this.select(); document.execCommand('copy');">

        <?php $u_list = $pdo->query("SELECT id, name FROM users WHERE id != $current_user_id ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC); ?>
        <form method="POST">
            <input type="hidden" name="community_id" value="<?= $selected_comm_id ?>">
            <label style="font-size:12px; color:#667781; font-weight:600;">Add Contact Directly (Shows on Main Chat Window)</label>
            <select name="invite_user_id" class="mob-input" required>
                <option value="">-- Select Contact --</option>
                <?php foreach ($u_list as $u): ?>
                    <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="start-comm-btn" style="max-width:100%;">Add Member</button>
        </form>
    </div>
</div>

<?php if ($is_comm_admin): ?>
<!-- Edit Community Name & Description Modal -->
<div class="mob-modal" id="mobEditCommModal">
    <div class="mob-modal-box">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <strong style="font-size:16px;">Edit Community</strong>
            <button type="button" onclick="document.getElementById('mobEditCommModal').classList.remove('open')" style="border:none; background:none; font-size:18px;">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="edit_community" value="1">
            <input type="hidden" name="community_id" value="<?= $selected_comm_id ?>">
            <label style="font-size:12px; color:#667781; font-weight:600;">Community Name</label>
            <input type="text" name="edit_comm_name" value="<?= htmlspecialchars($active_comm['name']) ?>" required class="mob-input">
            <label style="font-size:12px; color:#667781; font-weight:600;">Description</label>
            <input type="text" name="edit_comm_desc" value="<?= htmlspecialchars($active_comm['description'] ?? '') ?>" class="mob-input">
            <button type="submit" class="start-comm-btn" style="max-width:100%;">Save Changes ✓</button>
        </form>
    </div>
</div>

<!-- Manage Community Members & Delete Community Modal -->
<?php
    $cm_list_st = $pdo->prepare("SELECT u.id, u.name, cm.role FROM community_members cm JOIN users u ON cm.user_id = u.id WHERE cm.community_id = ? ORDER BY u.name ASC");
    $cm_list_st->execute([$selected_comm_id]);
    $comm_members_list = $cm_list_st->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="mob-modal" id="mobCommMembersModal">
    <div class="mob-modal-box">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <strong style="font-size:16px;">Community Settings</strong>
            <button type="button" onclick="document.getElementById('mobCommMembersModal').classList.remove('open')" style="border:none; background:none; font-size:18px;">✕</button>
        </div>

        <div style="font-size:12.5px; font-weight:600; color:#667781; margin-bottom:8px;">
            All Community Members (<?= count($comm_members_list) ?>)
        </div>
        <div style="max-height:200px; overflow-y:auto; border:1px solid #f0f2f5; border-radius:10px; margin-bottom:16px;">
            <?php foreach ($comm_members_list as $cm_item): ?>
                <div style="display:flex; align-items:center; justify-content:space-between; padding:10px 12px; border-bottom:1px solid #f5f6f6;">
                    <span style="font-size:14px; color:#111b21;"><?= htmlspecialchars($cm_item['name']) ?></span>
                    <?php if ((int)$cm_item['id'] !== $current_user_id): ?>
                        <a href="communities.php?comm_id=<?= $selected_comm_id ?>&remove_comm_member=<?= $cm_item['id'] ?>"
                           onclick="return confirm('Remove <?= htmlspecialchars($cm_item['name']) ?> from the entire community?');"
                           class="del-link-sm">Remove</a>
                    <?php else: ?>
                        <span style="font-size:11px; color:#008069; font-weight:600;">Admin (You)</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <a href="communities.php?comm_id=<?= $selected_comm_id ?>&delete_community=1"
           onclick="return confirm('Delete this ENTIRE community, all groups, and all messages permanently?');"
           style="display:block; text-align:center; background:#d93025; color:#fff; text-decoration:none; padding:11px; border-radius:22px; font-size:14px; font-weight:600;">
            🗑️ Delete Entire Community
        </a>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>
<?php if ($active_comm && $active_cg_id > 0 && $is_comm_admin):
    $gm_stmt = $pdo->prepare("SELECT u.id, u.name FROM community_group_members cgm JOIN users u ON cgm.user_id = u.id WHERE cgm.group_id = ? ORDER BY u.name ASC");
    $gm_stmt->execute([$active_cg_id]);
    $group_members = $gm_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="mob-modal" id="cgManageModal">
    <div class="mob-modal-box">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <strong style="font-size:16px;">Manage Group</strong>
            <button type="button" onclick="document.getElementById('cgManageModal').classList.remove('open')" style="border:none; background:none; font-size:18px;">✕</button>
        </div>

        <div style="font-size:12.5px; font-weight:600; color:#667781; margin-bottom:8px;">
            Group Members (<?= count($group_members) ?>)
        </div>
        <div style="max-height:200px; overflow-y:auto; border:1px solid #f0f2f5; border-radius:10px; margin-bottom:14px;">
            <?php foreach ($group_members as $gm): ?>
                <div style="display:flex; align-items:center; justify-content:space-between; padding:10px 12px; border-bottom:1px solid #f5f6f6;">
                    <span style="font-size:14px; color:#111b21;"><?= htmlspecialchars($gm['name']) ?></span>
                    <?php if ((int)$gm['id'] !== $current_user_id): ?>
                        <a href="communities.php?comm_id=<?= $selected_comm_id ?>&cg_id=<?= $active_cg_id ?>&remove_cg_member=<?= $gm['id'] ?>"
                           onclick="return confirm('Remove <?= htmlspecialchars($gm['name']) ?> from this group?');"
                           class="del-link-sm">Remove</a>
                    <?php else: ?>
                        <span style="font-size:11px; color:#008069; font-weight:600;">Admin (You)</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ((int)$curr_cg['is_announcement'] === 0): ?>
            <a href="communities.php?comm_id=<?= $selected_comm_id ?>&delete_cg=<?= $active_cg_id ?>"
               onclick="return confirm('Delete this group and all its messages permanently?');"
               style="display:block; text-align:center; background:#d93025; color:#fff; text-decoration:none; padding:11px; border-radius:22px; font-size:14px; font-weight:600; margin-top:12px;">
                🗑️ Delete Group
            </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if (file_exists('leafchat_app_lock.php')) include_once 'leafchat_app_lock.php'; ?>
<?php if (file_exists('leafchat_languages.php')) include_once 'leafchat_languages.php'; ?>

<script>
document.addEventListener('click', function(e) {
    const el = e.target.closest('button, a, span, div');
    if (el && el.textContent.trim() === '✕' && el.getBoundingClientRect().top < 80 && el.getBoundingClientRect().left < 80) {
        e.preventDefault();
        e.stopPropagation();
        window.location.href = 'communities.php';
    }
}, true);

setTimeout(function() {
    document.querySelectorAll('div, p, span').forEach(function(el) {
        if (el.children.length === 0 && el.textContent.toLowerCase().includes('community deleted permanently')) {
            const box = el.closest('div') || el;
            box.style.transition = 'opacity 0.4s';
            box.style.opacity = '0';
            setTimeout(() => box.remove(), 400);
        }
    });
    if (window.location.search.includes('deleted') || window.location.search.includes('msg') || window.location.search.includes('ok')) {
        window.history.replaceState({}, document.title, 'communities.php');
    }
}, 2500);
</script>

<?php if (file_exists('lc_comm_popup.php')) include_once 'lc_comm_popup.php'; ?>
<?php if (file_exists('bottom_nav.php')) include_once 'bottom_nav.php'; ?>
<?php if (file_exists('leafchat_appearance.php')) include_once 'leafchat_appearance.php'; ?>
<?php if (file_exists('leafchat_appearance.php')) include_once 'leafchat_appearance.php'; ?>
</body>
</html>
