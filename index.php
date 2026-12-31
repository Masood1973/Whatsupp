<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int)$_SESSION['user_id'];
try { $pdo->exec("ALTER TABLE users ADD COLUMN last_seen TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE community_members ADD COLUMN last_read_at TIMESTAMP NULL DEFAULT NULL"); } catch (Throwable $e) {}
$pdo->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?")->execute([$current_user_id]);
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_contacts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        owner_id INT NOT NULL,
        contact_user_id INT NOT NULL,
        custom_name VARCHAR(150) NOT NULL,
        is_favorite TINYINT(1) DEFAULT 0,
        is_pinned TINYINT(1) DEFAULT 0,
        is_muted TINYINT(1) DEFAULT 0,
        is_archived TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_owner_contact (owner_id, contact_user_id)
    )");
} catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE user_contacts ADD COLUMN is_pinned TINYINT(1) DEFAULT 0"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE user_contacts ADD COLUMN is_muted TINYINT(1) DEFAULT 0"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE user_contacts ADD COLUMN is_archived TINYINT(1) DEFAULT 0"); } catch (Throwable $e) {}

if (isset($_GET['chat_action']) && isset($_GET['target_id'])) {
    $act = $_GET['chat_action'];
    $tid = (int)$_GET['target_id'];

    if ($tid > 0 && $tid !== $current_user_id) {
        $u_chk = $pdo->prepare("SELECT name FROM users WHERE id = ?");
        $u_chk->execute([$tid]);
        $t_name = $u_chk->fetchColumn() ?: 'Contact';
        $pdo->prepare("INSERT IGNORE INTO user_contacts (owner_id, contact_user_id, custom_name) VALUES (?, ?, ?)")->execute([$current_user_id, $tid, $t_name]);

        if ($act === 'pin') {
            $pdo->prepare("UPDATE user_contacts SET is_pinned = IF(is_pinned=1, 0, 1) WHERE owner_id = ? AND contact_user_id = ?")->execute([$current_user_id, $tid]);
        } elseif ($act === 'mute') {
            $pdo->prepare("UPDATE user_contacts SET is_muted = IF(is_muted=1, 0, 1) WHERE owner_id = ? AND contact_user_id = ?")->execute([$current_user_id, $tid]);
        } elseif ($act === 'archive') {
            $pdo->prepare("UPDATE user_contacts SET is_archived = IF(is_archived=1, 0, 1), is_pinned = 0 WHERE owner_id = ? AND contact_user_id = ?")->execute([$current_user_id, $tid]);
        } elseif ($act === 'delete') {
            $pdo->prepare("DELETE FROM messages WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)")->execute([$current_user_id, $tid, $tid, $current_user_id]);
            $pdo->prepare("DELETE FROM user_contacts WHERE owner_id = ? AND contact_user_id = ?")->execute([$current_user_id, $tid]);
        }
    }
    header("Location: index.php" . ($filter !== 'all' ? '?filter=' . urlencode($filter) : ''));
    exit();
}

if (isset($_GET['delete_contact'])) {
    $del_uid = (int)$_GET['delete_contact'];
    $pdo->prepare("DELETE FROM user_contacts WHERE owner_id = ? AND contact_user_id = ?")->execute([$current_user_id, $del_uid]);
    header("Location: index.php?msg=contact_deleted");
    exit();
}

if (isset($_GET['action']) && $_GET['action'] === 'read_all') {
    $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = :me AND is_read = 0")->execute(['me' => $current_user_id]);
    $pdo->prepare("UPDATE community_members SET last_read_at = NOW() WHERE user_id = ?")->execute([$current_user_id]);
    header("Location: index.php");
    exit();
}
if (isset($_GET['check_new_msgs'])) {
    header('Content-Type: application/json');
    $pdo->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?")->execute([$current_user_id]);

    $cnt_st = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    $cnt_st->execute([$current_user_id]);
    $total_unread = (int)$cnt_st->fetchColumn();

    $comm_unread = 0;
    try {
        $cu_st = $pdo->prepare("SELECT COALESCE(SUM(
            CASE 
                WHEN cm.last_read_at IS NULL THEN 
                    1 + (SELECT COUNT(*) FROM community_messages m JOIN community_groups g ON m.group_id = g.id WHERE g.community_id = c.id AND m.sender_id != ?)
                ELSE 
                    (SELECT COUNT(*) FROM community_messages m JOIN community_groups g ON m.group_id = g.id WHERE g.community_id = c.id AND m.sender_id != ? AND m.created_at > cm.last_read_at)
            END
        ), 0)
        FROM communities c
        JOIN community_members cm ON c.id = cm.community_id
        WHERE cm.user_id = ? AND c.created_by != ?");
        $cu_st->execute([$current_user_id, $current_user_id, $current_user_id, $current_user_id]);
        $comm_unread = (int)$cu_st->fetchColumn();
    } catch (Throwable $e) {}

    $total_unread += $comm_unread;

    $last_st = $pdo->prepare("SELECT m.id, m.sender_id, m.message, m.media_url, COALESCE(NULLIF(uc.custom_name, ''), u.name) AS sender_name
                              FROM messages m
                              JOIN users u ON m.sender_id = u.id
                              LEFT JOIN user_contacts uc ON uc.contact_user_id = u.id AND uc.owner_id = ?
                              WHERE m.receiver_id = ? AND m.is_read = 0
                              ORDER BY m.id DESC LIMIT 1");
    $last_st->execute([$current_user_id, $current_user_id]);
    $latest = $last_st->fetch(PDO::FETCH_ASSOC);

    $latest_comm = null;
    try {
        $lc_st = $pdo->prepare("SELECT c.id AS comm_id, c.name AS comm_name,
            (SELECT id FROM community_groups WHERE community_id = c.id ORDER BY is_announcement DESC, id ASC LIMIT 1) AS group_id,
            (SELECT m.id FROM community_messages m JOIN community_groups g ON m.group_id = g.id WHERE g.community_id = c.id AND m.sender_id != ? ORDER BY m.id DESC LIMIT 1) AS msg_id,
            (SELECT m.message FROM community_messages m JOIN community_groups g ON m.group_id = g.id WHERE g.community_id = c.id AND m.sender_id != ? ORDER BY m.id DESC LIMIT 1) AS msg_text,
            (SELECT u.name FROM community_messages m JOIN community_groups g ON m.group_id = g.id JOIN users u ON m.sender_id = u.id WHERE g.community_id = c.id AND m.sender_id != ? ORDER BY m.id DESC LIMIT 1) AS sender_name
            FROM communities c
            JOIN community_members cm ON c.id = cm.community_id
            WHERE cm.user_id = ? AND c.created_by != ?
              AND (cm.last_read_at IS NULL OR EXISTS (
                  SELECT 1 FROM community_messages m JOIN community_groups g ON m.group_id = g.id 
                  WHERE g.community_id = c.id AND m.sender_id != ? AND m.created_at > cm.last_read_at
              ))
            ORDER BY cm.id DESC LIMIT 1");
        $lc_st->execute([$current_user_id, $current_user_id, $current_user_id, $current_user_id, $current_user_id, $current_user_id]);
        $latest_comm = $lc_st->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $e) {}

    $grp_invites_count = 0;
    $latest_group = null;
    try {
        $gi_st = $pdo->prepare("SELECT gi.id AS invite_id, gi.group_id, g.group_name, COALESCE(u.name, 'A user') AS inviter_name
                                FROM group_invites gi
                                JOIN chat_groups g ON gi.group_id = g.id
                                LEFT JOIN users u ON gi.invited_by = u.id
                                WHERE gi.user_id = ?
                                ORDER BY gi.id DESC");
        $gi_st->execute([$current_user_id]);
        $all_gi = $gi_st->fetchAll(PDO::FETCH_ASSOC);
        $grp_invites_count = count($all_gi);

        if ($grp_invites_count > 0) {
            $gi_row = $all_gi[0];
            $latest_group = [
                'count' => $grp_invites_count,
                'invite_id' => (int)$gi_row['invite_id'],
                'group_id' => (int)$gi_row['group_id'],
                'group_name' => $gi_row['group_name'] ?: 'New Group',
                'inviter_name' => $gi_row['inviter_name'] ?: 'A user'
            ];
        }
    } catch (Throwable $e) {}

    echo json_encode([
        'total_unread' => $total_unread,
        'grp_invites_count' => $grp_invites_count,
        'latest' => $latest ?: null,
        'latest_comm' => $latest_comm,
        'latest_group' => $latest_group
    ]);
    exit();
}

$pending_grp_invites = 0;
$my_group_invites = [];
try {
    $inv_q = $pdo->prepare("SELECT gi.id AS invite_id, gi.group_id, g.group_name, COALESCE(u.name, 'A user') AS inviter_name 
                            FROM group_invites gi
                            JOIN chat_groups g ON gi.group_id = g.id
                            LEFT JOIN users u ON gi.invited_by = u.id
                            WHERE gi.user_id = ?
                            ORDER BY gi.created_at DESC");
    $inv_q->execute([$current_user_id]);
    $my_group_invites = $inv_q->fetchAll(PDO::FETCH_ASSOC);
    $pending_grp_invites = count($my_group_invites);
} catch (Exception $e) {}
$archived_count = 0;
try {
    $arc_st = $pdo->prepare("SELECT COUNT(*) FROM user_contacts WHERE owner_id = ? AND is_archived = 1");
    $arc_st->execute([$current_user_id]);
    $archived_count = (int)$arc_st->fetchColumn();
} catch (Exception $e) {}

$sql = "SELECT u.id, COALESCE(NULLIF(uc.custom_name, ''), u.name) AS name, u.profile_pic,
        u.last_seen, (u.last_seen >= NOW() - INTERVAL 15 SECOND) AS is_online,
        COALESCE(uc.is_pinned, 0) AS is_pinned,
        COALESCE(uc.is_muted, 0) AS is_muted,
        COALESCE(uc.is_archived, 0) AS is_archived,
        (SELECT message FROM messages WHERE (sender_id = u.id AND receiver_id = :me) OR (sender_id = :me AND receiver_id = u.id) ORDER BY created_at DESC LIMIT 1) AS last_msg,
        (SELECT media_url FROM messages WHERE (sender_id = u.id AND receiver_id = :me) OR (sender_id = :me AND receiver_id = u.id) ORDER BY created_at DESC LIMIT 1) AS last_media,
        (SELECT created_at FROM messages WHERE (sender_id = u.id AND receiver_id = :me) OR (sender_id = :me AND receiver_id = u.id) ORDER BY created_at DESC LIMIT 1) AS last_time,
        (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = :me AND is_read = 0) AS unread_count
        FROM users u 
        LEFT JOIN user_contacts uc ON uc.contact_user_id = u.id AND uc.owner_id = :me
        WHERE u.id != :me 
          AND (uc.id IS NOT NULL OR EXISTS (
              SELECT 1 FROM messages m WHERE (m.sender_id = u.id AND m.receiver_id = :me) OR (m.sender_id = :me AND m.receiver_id = u.id)
          ))";

$sql .= ($filter === 'archived') ? " AND COALESCE(uc.is_archived, 0) = 1" : " AND COALESCE(uc.is_archived, 0) = 0";
if ($filter === 'unread') $sql .= " HAVING unread_count > 0";
elseif ($filter === 'favorites') $sql .= " AND COALESCE(uc.is_favorite, 0) = 1";
$sql .= " ORDER BY is_pinned DESC, last_time DESC, name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute(['me' => $current_user_id]);
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$my_comm_groups = [];
try {
    $cg_list_sql = "SELECT c.id AS community_id, c.name AS comm_name, c.icon AS comm_icon,
                    cm.joined_at, cm.last_read_at,
                    (SELECT id FROM community_groups WHERE community_id = c.id ORDER BY is_announcement DESC, id ASC LIMIT 1) AS group_id,
                    (SELECT name FROM community_groups WHERE community_id = c.id ORDER BY is_announcement DESC, id ASC LIMIT 1) AS group_name,
                    (SELECT message FROM community_messages m JOIN community_groups g ON m.group_id = g.id WHERE g.community_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_msg,
                    (SELECT m.created_at FROM community_messages m JOIN community_groups g ON m.group_id = g.id WHERE g.community_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_time,
                    (SELECT u.name FROM community_messages m JOIN community_groups g ON m.group_id = g.id JOIN users u ON m.sender_id = u.id WHERE g.community_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_sender,
                    CASE 
                        WHEN cm.last_read_at IS NULL THEN 
                            1 + (SELECT COUNT(*) FROM community_messages m JOIN community_groups g ON m.group_id = g.id WHERE g.community_id = c.id AND m.sender_id != ?)
                        ELSE 
                            (SELECT COUNT(*) FROM community_messages m JOIN community_groups g ON m.group_id = g.id WHERE g.community_id = c.id AND m.sender_id != ? AND m.created_at > cm.last_read_at)
                    END AS unread_count
                    FROM communities c
                    JOIN community_members cm ON c.id = cm.community_id
                    WHERE cm.user_id = ? AND c.created_by != ?
                    ORDER BY COALESCE(last_time, cm.joined_at) DESC";
    $cg_list_st = $pdo->prepare($cg_list_sql);
    $cg_list_st->execute([$current_user_id, $current_user_id, $current_user_id, $current_user_id]);
    $my_comm_groups = $cg_list_st->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$unread_chats_count = 0;
foreach ($contacts as $c) {
    if ($c['unread_count'] > 0) $unread_chats_count++;
}
foreach ($my_comm_groups as $cg) {
    if ((int)$cg['unread_count'] > 0) $unread_chats_count++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<script>
if (!/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) && window.innerWidth >= 900) {
    window.location.replace('desktop.php');
}
</script>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CalyxChat</title>
    <link rel="manifest" href="/manifest.json">
    <link rel="manifest" href="manifest.json?v=4">
    <link rel="icon" type="image/png" sizes="192x192" href="icon-192.png?v=2">
    <link rel="apple-touch-icon" href="icon-192.png?v=2">
    <meta name="theme-color" content="#0B3D2E">
<?php
$php_accent = isset($_COOKIE['lc_accent']) ? htmlspecialchars($_COOKIE['lc_accent'], ENT_QUOTES, 'UTF-8') : '#008069';
$php_dark = (isset($_COOKIE['lc_dark']) && $_COOKIE['lc_dark'] === 'dark');
?>
<style>
    :root { --lc-accent: <?= $php_accent ?>; }
    .top-sticky-area, .wa-top-bar, .selection-bar {
        background: <?= $php_accent ?> !important;
        background-color: <?= $php_accent ?> !important;
    }
    <?php if ($php_dark): ?>
    html, body {
        background-color: #111b21 !important;
        color: #e9edef !important;
    }
    <?php endif; ?>
</style>

<style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body { background-color: #ffffff; color: #111b21; padding-bottom: 80px; overflow-x: hidden; -webkit-user-select: none; user-select: none; }
        input { -webkit-user-select: text; user-select: text; }

        .selection-bar { display: none; position: fixed; top: 0; left: 0; right: 0; height: 58px; background-color: #008069; color: #ffffff; padding: 0 14px; align-items: center; justify-content: space-between; z-index: 99999; box-shadow: 0 2px 8px rgba(0,0,0,0.18); }
        .selection-bar.active { display: flex; }
        .sel-left { display: flex; align-items: center; gap: 14px; }
        .sel-actions { display: flex; align-items: center; gap: 16px; }
        .sel-btn { background: none; border: none; color: #ffffff; font-size: 20px; cursor: pointer; padding: 6px; text-decoration: none; display: inline-flex; align-items: center; }

        .top-sticky-area { position: sticky; top: 0; background-color: var(--lc-accent) !important; z-index: 900; padding-top: 10px; width: 100%; }
        .wa-top-bar { display: flex; justify-content: space-between; align-items: center; padding: 4px 16px 10px; width: 100%; background-color: var(--lc-accent) !important; }
        .wa-logo-text { font-size: 24px; font-weight: 700; color: #ffffff !important; letter-spacing: -0.5px; }
        .top-icons { display: flex; align-items: center; gap: 14px; }
        .top-icons > a { color: #ffffff !important; text-decoration: none; display: flex; align-items: center; }
        .top-icons svg { width: 22px; height: 22px; fill: currentColor; }
        .menu-container { position: relative; display: inline-block; z-index: 9999; }
        .dots-btn { background: none; border: none; font-size: 22px; cursor: pointer; padding: 5px 10px; color: #ffffff !important; }
        .dropdown-menu { display: none; position: absolute; right: 0; top: 40px; background-color: #ffffff !important; min-width: 195px; box-shadow: 0 6px 18px rgba(0, 0, 0, 0.2); border-radius: 10px; z-index: 10000; overflow: hidden; border: 1px solid #e9edef; }
        .dropdown-menu.show { display: block !important; }
        .dropdown-menu a { display: block; padding: 12px 16px; text-decoration: none; color: #111b21 !important; font-size: 14.5px; cursor: pointer; background: transparent !important; }
        .dropdown-menu a:hover { background-color: #f5f6f6 !important; }

        .search-wrap { padding: 10px 16px; background-color: #ffffff; }
        .search-box { display: flex; align-items: center; background-color: #f0f2f5; border-radius: 24px; padding: 9px 16px; gap: 10px; }
        .search-box input { border: none; background: transparent; outline: none; width: 100%; font-size: 15px; color: #111b21; }
        .tabs-scroll-container { display: flex; align-items: center; gap: 8px; padding: 4px 16px 12px; overflow-x: auto; white-space: nowrap; -webkit-overflow-scrolling: touch; scrollbar-width: none; border-bottom: 1px solid #f0f2f5; background-color: #ffffff; }
        .tabs-scroll-container::-webkit-scrollbar { display: none; }
        .filter-chip { text-decoration: none; background-color: #f0f2f5; color: #54656f; font-size: 13.5px; font-weight: 600; padding: 7px 15px; border-radius: 20px; flex-shrink: 0; display: inline-flex; align-items: center; gap: 6px; }
        .filter-chip.active { background-color: #d8fdd2; color: #111b21; }
        .chip-badge { background-color: #10B981; color: #ffffff; font-size: 11px; font-weight: 700; padding: 1px 6px; border-radius: 10px; }
        .archived-row { display: flex; align-items: center; justify-content: space-between; padding: 13px 20px; text-decoration: none; color: #111b21; font-weight: 600; font-size: 15px; border-bottom: 1px solid #f5f6f6; }
        .chats-vertical-list { display: flex; flex-direction: column; background-color: #ffffff; }
        .chat-row { display: flex; align-items: center; padding: 12px 16px; text-decoration: none; color: inherit; transition: background 0.15s; position: relative; }
        .chat-row.selected-row { background-color: #e7fce3 !important; }
        .chat-avatar-wrap { position: relative; margin-right: 14px; flex-shrink: 0; }
        .chat-avatar { width: 50px; height: 50px; border-radius: 50%; background-color: #dfe5e7; color: #54656f; display: flex; align-items: center; justify-content: center; font-size: 19px; font-weight: 700; object-fit: cover; }
        .online-dot { position: absolute; bottom: 1px; right: 1px; width: 13px; height: 13px; background: #10B981; border: 2px solid #ffffff; border-radius: 50%; }
        .sel-check-badge { display: none; position: absolute; bottom: -2px; right: -2px; width: 22px; height: 22px; border-radius: 50%; background: #10B981; color: #fff; border: 2px solid #fff; font-size: 12px; font-weight: bold; align-items: center; justify-content: center; }
        .chat-row.selected-row .sel-check-badge { display: flex; }

        .chat-details { flex: 1; min-width: 0; }
        .chat-row-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 3px; }
        .chat-title { font-size: 16.5px; font-weight: 600; color: #111b21; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .chat-time { font-size: 12px; color: #667781; flex-shrink: 0; margin-left: 8px; }
        .chat-time.unread { color: #e53935; font-weight: 600; }
        .chat-row-bottom { display: flex; justify-content: space-between; align-items: center; }
        .chat-preview { font-size: 14px; color: #667781; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: flex; align-items: center; gap: 5px; }
        .row-badges { display: flex; align-items: center; gap: 6px; margin-left: 8px; flex-shrink: 0; }
        .status-mini-icon { font-size: 13px; color: #8696a0; }
        .unread-badge { background-color: #10B981; color: #ffffff; font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 12px; }
        .unread-badge-red { background-color: #e53935; color: #ffffff; font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 12px; }
        .comm-tag { background: #e8f5e9; color: #008069; font-size: 10.5px; padding: 2px 6px; border-radius: 6px; font-weight: 700; margin-left: 5px; }
        .fab-new-chat { position: fixed; right: 20px; bottom: 76px; width: 56px; height: 56px; background-color: #10B981; color: #ffffff; border-radius: 16px; display: flex; align-items: center; justify-content: center; text-decoration: none; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.22); z-index: 940; }
        .fab-new-chat svg { width: 24px; height: 24px; fill: currentColor; }
    </style>
<script>
(function() {
    var c = localStorage.getItem('lc_accent_color');
    if (c) {
        document.write('<style>.top-sticky-area, .wa-top-bar, .selection-bar { background: ' + c + ' !important; background-color: ' + c + ' !important; }</style>');
    }
})();
</script>
</head>
<body>
    <div class="selection-bar" id="selectionBar">
        <div class="sel-left">
            <button type="button" class="sel-btn" onclick="clearSelection()" title="Cancel">←</button>
            <span id="selCountText" style="font-size: 18px; font-weight: 600;">1</span>
        </div>
        <div class="sel-actions">
            <a id="actPinBtn" href="#" class="sel-btn" title="Pin / Unpin">📌</a>
            <a id="actDeleteBtn" href="#" class="sel-btn" onclick="return confirm('Delete this chat and remove contact?');" title="Delete">🗑️</a>
            <a id="actMuteBtn" href="#" class="sel-btn" title="Mute / Unmute">🔇</a>
            <a id="actArchiveBtn" href="#" class="sel-btn" title="Archive / Unarchive">📥</a>
        </div>
    </div>

    
    <div class="top-sticky-area">
        <div class="wa-top-bar">
            <div class="wa-logo-text" style="display: flex; align-items: center; gap: 8px;">
                <img src="leafchat_logo.png" alt="CalyxChat" style="width: 30px; height: 30px; border-radius: 6px; object-fit: contain;">
                <span>CalyxChat</span>
            </div>
           <div class="top-icons">
              <label for="quickCameraInput" title="Camera" style="cursor: pointer; display: inline-flex; align-items: center; margin: 0;">
                 <svg viewBox="0 0 24 24"><path d="M9 2L7.17 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2h-3.17L15 2H9zm3 15c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5z"/></svg>
           </label>
                <div class="menu-container">
                    <button class="dots-btn" onclick="toggleMenu(event)" aria-label="More options">⋮</button>
                    <div class="dropdown-menu" id="dropdownMenu">
                        <a href="new_chat.php?mode=group">👥 <span data-i18n="new_group">New group</span></a>
                        <a href="new_chat.php?mode=broadcast">📢 <span data-i18n="new_broadcast">New broadcast</span></a>
                        <a href="linked_devices.php">💻 <span data-i18n="linked_devices">Linked devices</span></a>
                        <a href="starred_messages.php">⭐ <span data-i18n="starred_messages">Starred messages</span></a>
                        <a href="index.php?action=read_all">✅ <span data-i18n="read_all">Read all</span></a>
                        <a href="#" onclick="if(typeof renderTonePickerUI==='function') renderTonePickerUI(); document.getElementById('tonePickerModal').style.display='flex'; return false;">🔔 <span data-i18n="notification_tone">Notification tone</span></a>
                        <a href="settings.php">⚙️ <span data-i18n="settings">Settings</span></a>
                    </div>
                </div>
            </div>
        </div>
                <div class="search-wrap">
            <div class="search-box">
                <span style="color:#54656f;">🔍</span>
                <input type="text" id="contactSearch" onkeyup="filterContacts()" data-i18n-placeholder="search_placeholder" placeholder="Ask Meta AI or Search">
            </div>
        </div>

        <div class="tabs-scroll-container">
            <a href="index.php?filter=all" class="filter-chip <?php echo $filter == 'all' ? 'active' : ''; ?>" data-i18n="tab_all">All</a>
            <a href="index.php?filter=unread" class="filter-chip <?php echo $filter == 'unread' ? 'active' : ''; ?>"><span data-i18n="tab_unread">Unread</span> <?php echo $unread_chats_count > 0 ? $unread_chats_count : ''; ?></a>
            <a href="index.php?filter=favorites" class="filter-chip <?php echo $filter == 'favorites' ? 'active' : ''; ?>" data-i18n="tab_favorites">Favorites</a>
            <a href="groups.php" class="filter-chip">
                <span data-i18n="tab_groups">Groups</span>
                <?php if ($pending_grp_invites > 0): ?>
                    <span class="chip-badge"><?php echo $pending_grp_invites; ?></span>
                <?php endif; ?>
            </a>
            <a href="new_chat.php" class="filter-chip">+</a>
        </div>

    </div>

     <?php if ($filter === 'archived'): ?>
        <a href="index.php?filter=all" class="archived-row" style="background:#f7f8fa; color:#008069;">
            <span data-i18n="back_to_chats">← Back to All Chats</span>
            <span style="font-size:12px; color:#667781;"><span data-i18n="archived">Archived</span> (<?php echo $archived_count; ?>)</span>
        </a>
    <?php elseif ($archived_count > 0): ?>
        <a href="index.php?filter=archived" class="archived-row">
            <div style="display:flex; align-items:center; gap:16px;">
                <span style="font-size:18px; color:#008069;">📥</span>
                <span data-i18n="archived">Archived</span>
            </div>
            <span style="font-size:12.5px; color:#10B981; font-weight:700;"><?php echo $archived_count; ?></span>
        </a>
    <?php endif; ?>


    <div class="chats-vertical-list">
        <?php if (count($my_group_invites) > 0 && ($filter === 'all' || $filter === 'unread')): ?>
            <?php foreach ($my_group_invites as $ginv): ?>
                <div class="chat-row" style="background:#f0fdf4; border-bottom:1px solid #dcfce7;">
                    <div class="chat-avatar-wrap">
                        <div class="chat-avatar" style="background-color:#10B981; color:#ffffff;">👥</div>
                    </div>
                    <div class="chat-details">
                        <div class="chat-row-top">
                            <span class="chat-title">
                                <?php echo htmlspecialchars($ginv['group_name']); ?>
                                <span class="comm-tag" style="background:#dcfce7; color:#008069;">Group Invite</span>
                            </span>
                            <span class="chat-time unread">New</span>
                        </div>
                        <div class="chat-row-bottom">
                            <span class="chat-preview" style="color:#15803d; font-weight:600;">
                                Invited by <?php echo htmlspecialchars($ginv['inviter_name']); ?>
                            </span>
                            <div class="row-badges">
                                <a href="groups.php?accept_invite=<?php echo (int)$ginv['invite_id']; ?>" style="background:#10B981; color:#ffffff; font-size:11.5px; font-weight:700; padding:5px 12px; border-radius:14px; text-decoration:none;">Accept</a>
                                <a href="groups.php?decline_invite=<?php echo (int)$ginv['invite_id']; ?>" style="background:#fee2e2; color:#dc2626; font-size:11.5px; font-weight:700; padding:5px 10px; border-radius:14px; text-decoration:none;">Decline</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <?php if (count($contacts) > 0): ?>
            <?php foreach ($contacts as $c): 
                $has_unread = ((int)$c['unread_count'] > 0);
                $is_pinned = ((int)$c['is_pinned'] === 1);
                $is_muted = ((int)$c['is_muted'] === 1);
                $is_online = !empty($c['is_online']);

                $time_label = '';
                if (!empty($c['last_time'])) {
                    $msg_ts = strtotime($c['last_time']);
                    $msg_day = date('Y-m-d', $msg_ts);
                    $today_day = date('Y-m-d');
                    $yesterday_day = date('Y-m-d', strtotime('-1 day'));

                    if ($msg_day === $today_day) $time_label = date('h:i A', $msg_ts);
                    elseif ($msg_day === $yesterday_day) $time_label = 'Yesterday';
                    else $time_label = date('d/m/Y', $msg_ts);
                }

                $media = $c['last_media'] ?? '';
                $raw_msg = $c['last_msg'] ?? '';
                $ext = strtolower(pathinfo($media, PATHINFO_EXTENSION));
                $is_img = (!empty($media) && in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']));
                $is_voice = (!empty($media) && in_array($ext, ['webm', 'ogg', 'mp3', 'wav', 'm4a', 'mp4'])) || stripos($raw_msg, 'voice') !== false || stripos($raw_msg, '🎤') !== false;
            ?>
                <a href="chat.php?chat_with=<?php echo $c['id']; ?>" class="chat-row"
                   data-uid="<?php echo $c['id']; ?>"
                   data-pinned="<?php echo $is_pinned ? '1' : '0'; ?>"
                   data-muted="<?php echo $is_muted ? '1' : '0'; ?>">
                    <div class="chat-avatar-wrap">
                        <?php if (!empty($c['profile_pic']) && file_exists($c['profile_pic'])): ?>
                            <img src="<?php echo htmlspecialchars($c['profile_pic']); ?>" class="chat-avatar" alt="DP">
                        <?php else: ?>
                            <div class="chat-avatar"><?php echo strtoupper(substr($c['name'], 0, 1)); ?></div>
                        <?php endif; ?>
                        <?php if ($is_online): ?>
                            <span class="online-dot" title="Online"></span>
                        <?php endif; ?>
                        <span class="sel-check-badge">✓</span>
                    </div>

                    <div class="chat-details">
                        <div class="chat-row-top">
                            <span class="chat-title">
                                <?php echo htmlspecialchars($c['name']); ?>
                                <?php if ($is_online): ?>
                                    <span style="font-size:11px; color:#10B981; font-weight:600; margin-left:5px;">● online</span>
                                <?php endif; ?>
                            </span>
                            <span class="chat-time <?php echo $has_unread ? 'unread' : ''; ?>"><?php echo $time_label; ?></span>
                        </div>
                        <div class="chat-row-bottom">
                            <span class="chat-preview" style="<?php echo $has_unread ? 'color:#111b21; font-weight:600;' : ''; ?>">
                                <?php if ($is_img): ?>
                                    <?php if (file_exists($media)): ?>
                                        <img src="<?php echo htmlspecialchars($media); ?>" style="width:18px; height:18px; border-radius:3px; object-fit:cover; flex-shrink:0;" alt="img">
                                    <?php else: ?>
                                        <span>📷</span>
                                    <?php endif; ?>
                                    <span><?php echo !empty($raw_msg) ? htmlspecialchars($raw_msg) : 'Photo'; ?></span>
                                <?php elseif ($is_voice): ?>
                                    <span style="color:#10B981;">🎤</span>
                                    <span><?php echo !empty($raw_msg) ? htmlspecialchars($raw_msg) : 'Voice message'; ?></span>
                                <?php elseif (!empty($raw_msg)): ?>
                                    <span><?php echo htmlspecialchars($raw_msg); ?></span>
                                <?php else: ?>
                                    <span data-i18n="tap_to_chat">Tap to start chatting</span>
                                <?php endif; ?>
                            </span>
                            <div class="row-badges">
                                <?php if ($is_muted): ?><span class="status-mini-icon" title="Muted">🔇</span><?php endif; ?>
                                <?php if ($is_pinned): ?><span class="status-mini-icon" title="Pinned">📌</span><?php endif; ?>
                                <?php if ($has_unread): ?><span class="unread-badge"><?php echo $c['unread_count']; ?></span><?php endif; ?>
                            </div>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php elseif (count($my_comm_groups) === 0 && count($my_group_invites) === 0): ?>
            <p data-i18n="no_chats" style="padding:40px 20px; text-align:center; color:#667781; font-size:14px;">No chats found in this tab.</p>
        <?php endif; ?>


        <?php if (count($my_comm_groups) > 0 && ($filter === 'all' || $filter === 'unread')): ?>
            <?php foreach ($my_comm_groups as $cg): 
                $cg_unread = (int)$cg['unread_count'];
                if ($filter === 'unread' && $cg_unread === 0) continue;

                $raw_ts = !empty($cg['last_time']) ? $cg['last_time'] : $cg['joined_at'];
                $cg_time = '';
                if (!empty($raw_ts)) {
                    $ts = strtotime($raw_ts);
                    $day = date('Y-m-d', $ts);
                    if ($day === date('Y-m-d')) $cg_time = date('h:i A', $ts);
                    elseif ($day === date('Y-m-d', strtotime('-1 day'))) $cg_time = 'Yesterday';
                    else $cg_time = date('d/m/Y', $ts);
                }
                $cg_url = !empty($cg['group_id'])
                    ? "communities.php?comm_id=" . (int)$cg['community_id'] . "&cg_id=" . (int)$cg['group_id']
                    : "communities.php?comm_id=" . (int)$cg['community_id'];
            ?>
                <a href="<?php echo $cg_url; ?>" class="chat-row">
                    <div class="chat-avatar-wrap">
                        <div class="chat-avatar" style="background-color:#e7fce3; color:#008069;">
                            <?php echo htmlspecialchars($cg['comm_icon'] ?: '🏘️'); ?>
                        </div>
                    </div>

                    <div class="chat-details">
                        <div class="chat-row-top">
                            <span class="chat-title">
                                <?php echo htmlspecialchars($cg['comm_name']); ?>
                                <span class="comm-tag">Community</span>
                            </span>
                            <span class="chat-time <?php echo $cg_unread > 0 ? 'unread' : ''; ?>"><?php echo $cg_time; ?></span>
                        </div>
                        <div class="chat-row-bottom">
                            <span class="chat-preview" style="<?php echo $cg_unread > 0 ? 'color:#111b21; font-weight:600;' : ''; ?>">
                                <?php if (!empty($cg['last_msg'])): ?>
                                    <span><strong><?php echo htmlspecialchars($cg['last_sender']); ?>:</strong> <?php echo htmlspecialchars($cg['last_msg']); ?></span>
                                <?php else: ?>
                                    <span style="color:#008069;">Admin added you to this community</span>
                                <?php endif; ?>
                            </span>
                            <div class="row-badges">
                                <?php if ($cg_unread > 0): ?>
                                    <span class="unread-badge-red"><?php echo $cg_unread; ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <a href="new_chat.php" class="fab-new-chat" title="New chat" aria-label="New chat">
        <svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-3 10h-4v4h-2v-4H7v-2h4V6h2v4h4v2z"/></svg>
    </a>
    <script>
    var pressTimer = null;
    var selectedRow = null;
    var longPressTriggered = false;
    var currentFilter = "<?php echo htmlspecialchars($filter); ?>";

    function selectChatRow(row) {
        if (selectedRow) selectedRow.classList.remove('selected-row');
        selectedRow = row;
        row.classList.add('selected-row');

        var uid = row.getAttribute('data-uid');
        if (!uid) return;
        var isPinned = row.getAttribute('data-pinned') === '1';
        var isMuted = row.getAttribute('data-muted') === '1';

        document.getElementById('actPinBtn').href = 'index.php?chat_action=pin&target_id=' + uid + '&filter=' + currentFilter;
        document.getElementById('actPinBtn').title = isPinned ? 'Unpin chat' : 'Pin chat';
        document.getElementById('actDeleteBtn').href = 'index.php?chat_action=delete&target_id=' + uid + '&filter=' + currentFilter;
        document.getElementById('actMuteBtn').href = 'index.php?chat_action=mute&target_id=' + uid + '&filter=' + currentFilter;
        document.getElementById('actMuteBtn').innerText = isMuted ? '🔊' : '🔇';
        document.getElementById('actArchiveBtn').href = 'index.php?chat_action=archive&target_id=' + uid + '&filter=' + currentFilter;
        document.getElementById('actArchiveBtn').innerText = (currentFilter === 'archived') ? '📤' : '📥';

        document.getElementById('selectionBar').classList.add('active');
        if (navigator.vibrate) navigator.vibrate(35);
    }

    function clearSelection() {
        if (selectedRow) {
            selectedRow.classList.remove('selected-row');
            selectedRow = null;
        }
        document.getElementById('selectionBar').classList.remove('active');
    }

    document.querySelectorAll('.chat-row[data-uid]').forEach(function(row) {
        row.addEventListener('touchstart', function() {
            longPressTriggered = false;
            pressTimer = setTimeout(function() { longPressTriggered = true; selectChatRow(row); }, 500);
        }, { passive: true });
        row.addEventListener('touchend', function() { clearTimeout(pressTimer); });
        row.addEventListener('touchmove', function() { clearTimeout(pressTimer); }, { passive: true });
        row.addEventListener('mousedown', function(e) {
            if (e.button !== 0) return;
            longPressTriggered = false;
            pressTimer = setTimeout(function() { longPressTriggered = true; selectChatRow(row); }, 500);
        });
        row.addEventListener('mouseup', function() { clearTimeout(pressTimer); });
        row.addEventListener('mouseleave', function() { clearTimeout(pressTimer); });
        row.addEventListener('contextmenu', function(e) { e.preventDefault(); selectChatRow(row); });
        row.addEventListener('click', function(e) {
            if (longPressTriggered) { e.preventDefault(); longPressTriggered = false; return; }
            if (selectedRow) {
                e.preventDefault();
                if (selectedRow === row) clearSelection();
                else selectChatRow(row);
            }
        });
    });

    function toggleMenu(event) {
        event.stopPropagation();
        document.getElementById("dropdownMenu").classList.toggle("show");
    }

    window.addEventListener("click", function() {
        var menu = document.getElementById("dropdownMenu");
        if (menu && menu.classList.contains("show")) menu.classList.remove("show");
    });

    function filterContacts() {
        var input = document.getElementById('contactSearch').value.toLowerCase();
        var rows = document.getElementsByClassName('chat-row');
        for (var i = 0; i < rows.length; i++) {
            var titleEl = rows[i].querySelector('.chat-title');
            if (titleEl) {
                var name = titleEl.innerText.toLowerCase();
                rows[i].style.display = name.includes(input) ? 'flex' : 'none';
            }
        }
    }

    function enableBidirectionalScroll(el) {
        if (!el) return;
        var isDown = false, startX = 0, scrollLeft = 0, moved = false;
        el.addEventListener('mousedown', function(e) { isDown = true; moved = false; startX = e.pageX - el.offsetLeft; scrollLeft = el.scrollLeft; });
        el.addEventListener('mouseleave', function() { isDown = false; });
        el.addEventListener('mouseup', function() { isDown = false; });
        el.addEventListener('mousemove', function(e) {
            if (!isDown) return;
            e.preventDefault();
            var walk = ((e.pageX - el.offsetLeft) - startX) * 1.5;
            if (Math.abs(walk) > 5) moved = true;
            el.scrollLeft = scrollLeft - walk;
        });
        el.addEventListener('click', function(e) { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
        el.addEventListener('wheel', function(e) { if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) { el.scrollLeft += e.deltaY; } }, { passive: true });
    }
    enableBidirectionalScroll(document.querySelector('.tabs-scroll-container'));
    </script>

    <?php include 'bottom_nav.php'; ?>

    <div id="incomingCallModal" style="display:none; position:fixed; top:16px; left:50%; transform:translateX(-50%); background:#111b21; color:#fff; padding:14px 20px; border-radius:16px; box-shadow:0 6px 20px rgba(0,0,0,0.45); z-index:99999; width:92%; max-width:380px; align-items:center; justify-content:space-between;">
        <div>
            <div id="incCallerName" style="font-weight:bold; font-size:15px;">Incoming Call</div>
            <div id="incCallType" style="font-size:12px; color:#10B981;">CalyxChat Call...</div>
        </div>
        <div style="display:flex; gap:10px;">
            <a id="incAcceptBtn" href="#" style="background:#10B981; color:#fff; padding:8px 14px; border-radius:20px; text-decoration:none; font-weight:bold; font-size:13px;">Accept</a>
            <button onclick="document.getElementById('incomingCallModal').style.display='none'; if(typeof stopLcRingtone==='function') stopLcRingtone();" style="background:#ea4335; color:#fff; border:none; padding:8px 12px; border-radius:20px; font-weight:bold; font-size:13px; cursor:pointer;">Ignore</button>
        </div>
    </div>

    <script>
    setInterval(function() {
        fetch('check_incoming_call.php')
            .then(function(r) { return r.json(); })
            .then(function(data) {
                var modal = document.getElementById('incomingCallModal');
                if (data && data.has_call) {
                    document.getElementById('incCallerName').innerText = data.caller_name;
                    document.getElementById('incCallType').innerText = 'Incoming ' + data.call_type + ' call...';
                    document.getElementById('incAcceptBtn').href = 'call_screen.php?user_id=' + data.caller_id + '&type=' + data.call_type + '&call_id=' + data.call_id + '&answer=1';
                    modal.style.display = 'flex';
                    if (typeof playLcCallRingtone === 'function') playLcCallRingtone();
                    else if (typeof playLcRingtone === 'function') playLcRingtone();
                } else {
                    modal.style.display = 'none';
                    if (typeof stopLcRingtone === 'function') stopLcRingtone();
                }
            }).catch(function() {});
    }, 2000);
    </script>
    <a href="leafchat_ai.php" title="Ask CalyxChat AI" style="position:fixed; bottom:148px; right:20px; width:48px; height:48px; border-radius:50%; background:conic-gradient(from 45deg,#3b82f6,#10b981,#ec4899,#8b5cf6,#3b82f6); padding:3.5px; box-shadow:0 4px 14px rgba(59,130,246,0.35); z-index:95; display:flex; align-items:center; justify-content:center; text-decoration:none;">
        <span style="width:100%; height:100%; border-radius:50%; background:#ffffff; display:flex; align-items:center; justify-content:center; font-size:20px;">✨</span>
    </a>

    <!-- Group Invitation Center Pop-up Modal -->
    <div id="lcGroupInviteModal" onclick="if(event.target===this) this.style.display='none'" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.62); backdrop-filter:blur(3px); z-index:9999999; align-items:center; justify-content:center; padding:18px;">
        <div style="background:#ffffff; color:#111b21; width:100%; max-width:350px; border-radius:22px; padding:24px 20px; text-align:center; box-shadow:0 14px 36px rgba(0,0,0,0.32);">
            <div style="width:64px; height:64px; border-radius:50%; background:#d8fdd2; color:#008069; font-size:30px; display:flex; align-items:center; justify-content:center; margin:0 auto 14px;">👥</div>
            <div style="font-size:12px; font-weight:700; color:#008069; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:4px;">New Group Invitation</div>
            <h3 id="lcGrpPopTitle" style="font-size:20px; font-weight:700; color:#111b21; margin-bottom:4px;">Group Name</h3>
            <div id="lcGrpPopInviter" style="font-size:13px; color:#059669; font-weight:600; margin-bottom:10px;">Invited by a user</div>
            <p style="font-size:13.5px; color:#667781; line-height:1.45; margin-bottom:20px;">Would you like to join this group conversation?</p>
            <div style="display:flex; gap:10px;">
                <a id="lcGrpDeclineBtn" href="#" style="flex:1; padding:11px; border-radius:22px; background:#fee2e2; color:#dc2626; text-decoration:none; font-weight:700; font-size:14px;">Decline</a>
                <a id="lcGrpAcceptBtn" href="#" style="flex:1; padding:11px; border-radius:22px; background:#10B981; color:#ffffff; text-decoration:none; font-weight:700; font-size:14px;">Accept &amp; Join</a>
            </div>
        </div>
    </div>

    <div id="lcMsgBanner" onclick="window.location.href=this.getAttribute('data-url')" style="display:none; position:fixed; top:14px; left:50%; transform:translateX(-50%); background:#111b21; color:#ffffff; padding:12px 18px; border-radius:16px; box-shadow:0 8px 24px rgba(0,0,0,0.35); z-index:999999; width:92%; max-width:390px; align-items:center; justify-content:space-between; cursor:pointer; border-left:4px solid #10B981;">
        <div style="min-width:0; flex:1;">
            <div id="lcBannerSender" style="font-weight:700; font-size:14.5px; color:#10B981;">New Message</div>
            <div id="lcBannerText" style="font-size:13px; color:#e9edef; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-top:2px;">...</div>
        </div>
        <span style="background:#10B981; color:#fff; font-size:11px; font-weight:700; padding:5px 10px; border-radius:12px; margin-left:10px;">Open</span>
    </div>
    <script>
    var lastNotifiedMsgId = parseInt(localStorage.getItem('lc_last_msg_id') || '0', 10);
    var lastNotifiedCommKey = localStorage.getItem('lc_last_comm_key') || '';
    var lastNotifiedGrpInviteId = parseInt(localStorage.getItem('lc_last_grp_invite_id') || '0', 10);
    var bannerHideTimer = null;

    function playFallbackChime() {
        if (typeof playLcMessageTone === 'function') {
            playLcMessageTone();
            return;
        }
    }

    function refreshMainChatListLive() {
        fetch(window.location.href)
            .then(function(r) { return r.text(); })
            .then(function(html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var newList = doc.querySelector('.chats-vertical-list');
                var curList = document.querySelector('.chats-vertical-list');
                if (newList && curList && !document.querySelector('.selection-bar.active')) {
                    curList.innerHTML = newList.innerHTML;
                }
            }).catch(function() {});
    }

    function showLcBannerPopup(title, text, url) {
        var banner = document.getElementById('lcMsgBanner');
        if (!banner) return;
        document.getElementById('lcBannerSender').innerText = title;
        document.getElementById('lcBannerText').innerText = text;
        banner.setAttribute('data-url', url);
        banner.style.display = 'flex';
        playFallbackChime();
        clearTimeout(bannerHideTimer);
        bannerHideTimer = setTimeout(function() { banner.style.display = 'none'; }, 5500);
    }

    function showGroupInviteCenterModal(grp) {
        if (!grp) return;
        document.getElementById('lcGrpPopTitle').innerText = grp.group_name;
        document.getElementById('lcGrpPopInviter').innerText = 'Invited by ' + (grp.inviter_name || 'a user');
        document.getElementById('lcGrpAcceptBtn').href = 'groups.php?accept_invite=' + grp.invite_id;
        document.getElementById('lcGrpDeclineBtn').href = 'groups.php?decline_invite=' + grp.invite_id;
        document.getElementById('lcGroupInviteModal').style.display = 'flex';
        playFallbackChime();
    }

    function checkNewMessagesNow() {
        fetch('index.php?check_new_msgs=1&_t=' + Date.now())
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data) return;

                var unreadChip = document.querySelector('a[href="index.php?filter=unread"]');
                if (unreadChip) {
                    unreadChip.innerText = data.total_unread > 0 ? ('Unread ' + data.total_unread) : 'Unread';
                }

                // 1. Direct Contact Message Pop-up + Chime
                if (data.latest && parseInt(data.latest.id, 10) > lastNotifiedMsgId) {
                    lastNotifiedMsgId = parseInt(data.latest.id, 10);
                    localStorage.setItem('lc_last_msg_id', lastNotifiedMsgId);

                    showLcBannerPopup(
                        data.latest.sender_name,
                        data.latest.message ? data.latest.message : '📎 Media / Voice message',
                        'chat.php?chat_with=' + data.latest.sender_id
                    );
                    refreshMainChatListLive();
                }

                // 2. Community Invite / Community Message Pop-up + Chime
                if (data.latest_comm) {
                    var commKey = data.latest_comm.comm_id + '_' + (data.latest_comm.msg_id || 'invite');
                    if (commKey !== lastNotifiedCommKey) {
                        lastNotifiedCommKey = commKey;
                        localStorage.setItem('lc_last_comm_key', commKey);

                        var targetUrl = data.latest_comm.group_id
                            ? ('communities.php?comm_id=' + data.latest_comm.comm_id + '&cg_id=' + data.latest_comm.group_id)
                            : ('communities.php?comm_id=' + data.latest_comm.comm_id);

                        showLcBannerPopup(
                            '🏘️ ' + data.latest_comm.comm_name,
                            data.latest_comm.msg_text ? (data.latest_comm.sender_name + ': ' + data.latest_comm.msg_text) : 'Admin added you to this community',
                            targetUrl
                        );
                        refreshMainChatListLive();
                    }
                }

                // 3. Group Invite Center Pop-up + Chime + Live Main Screen List Update
                var curGrpCount = parseInt(data.grp_invites_count || '0', 10);
                var grpChip = document.querySelector('a[href="groups.php"]');
                if (grpChip) {
                    grpChip.innerHTML = curGrpCount > 0
                        ? ('Groups <span class="chip-badge">' + curGrpCount + '</span>')
                        : 'Groups';
                }

                if (data.latest_group && parseInt(data.latest_group.invite_id, 10) > lastNotifiedGrpInviteId) {
                    lastNotifiedGrpInviteId = parseInt(data.latest_group.invite_id, 10);
                    localStorage.setItem('lc_last_grp_invite_id', lastNotifiedGrpInviteId);
                    showGroupInviteCenterModal(data.latest_group);
                    refreshMainChatListLive();
                }
            }).catch(function() {});
    }

    setInterval(checkNewMessagesNow, 2500);

    // Page load par agar pending invite hai aur pehle pop-up nahi dikha to foran dikhayein
    (function() {
        var firstInv = <?php echo !empty($my_group_invites) ? json_encode($my_group_invites[0]) : 'null'; ?>;
        if (firstInv && parseInt(firstInv.invite_id, 10) > lastNotifiedGrpInviteId) {
            lastNotifiedGrpInviteId = parseInt(firstInv.invite_id, 10);
            localStorage.setItem('lc_last_grp_invite_id', lastNotifiedGrpInviteId);
            setTimeout(function() { showGroupInviteCenterModal(firstInv); }, 400);
        }
    })();
    </script>

    <?php if (file_exists('leafchat_app_lock.php')) include_once 'leafchat_app_lock.php'; ?>
    <?php if (file_exists('leafchat_tones.php')) include_once 'leafchat_tones.php'; ?>
    <?php if (file_exists('leafchat_languages.php')) include_once 'leafchat_languages.php'; ?>

<style id="lcForceGreenHeaderFinal">
    .wa-logo-text, .top-icons > a, .top-icons > svg, .dots-btn {
        color: #ffffff !important;
        fill: #ffffff !important;
    }
    .dropdown-menu, #dropdownMenu {
        background: #ffffff !important;
        background-color: #ffffff !important;
        border: 1px solid #e9edef !important;
        z-index: 999999 !important;
    }
    .dropdown-menu a, #dropdownMenu a,
    .dropdown-menu a span, #dropdownMenu a span {
        color: #111b21 !important;
        -webkit-text-fill-color: #111b21 !important;
        opacity: 1 !important;
        visibility: visible !important;
        background: transparent !important;
    }
    .dropdown-menu a:hover, #dropdownMenu a:hover {
        background-color: #f0f2f5 !important;
    }
</style>



<!-- Camera Photo Hold & Status Caption Box -->
<div id="cameraStatusModal" style="display: none; position: fixed; inset: 0; background: #000; z-index: 9999; flex-direction: column; justify-content: space-between;">
    
    <!-- Top Close Button -->
    <div style="padding: 15px; display: flex; justify-content: space-between; align-items: center; color: #fff;">
        <button type="button" onclick="closeCameraModal()" style="background: none; border: none; color: #fff; font-size: 30px; line-height: 1; cursor: pointer;">&times;</button>
        <span data-i18n="my_status" style="font-size: 16px; font-weight: 500;">My Status</span>
        <span style="width: 30px;"></span>
    </div>

    <!-- Held Photo Preview -->
    <div style="flex: 1; display: flex; align-items: center; justify-content: center; overflow: hidden; padding: 10px;">
        <img id="capturedPhotoPreview" src="" alt="Preview" style="max-width: 100%; max-height: 75vh; object-fit: contain; border-radius: 8px;">
    </div>

    <!-- Bottom Typing Box & Submit Form (Connected directly to updates.php) -->
    <form action="updates.php" method="POST" enctype="multipart/form-data" style="padding: 12px 15px; background: rgba(0,0,0,0.85); display: flex; align-items: center; gap: 10px;">
        <input type="file" name="camera_media" id="quickCameraInput" accept="image/*" capture="environment" style="display: none;" onchange="openCameraPreview(this)" required>
        
        <input type="text" name="status_text" data-i18n-placeholder="add_status" placeholder="Add a status..." autocomplete="off" style="flex: 1; padding: 12px 16px; border-radius: 25px; border: none; background: #2a3942; color: #fff; font-size: 15px; outline: none;">
        
        <button type="submit" name="post_status" style="width: 46px; height: 46px; border-radius: 50%; border: none; background: #10B981; color: #fff; display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 18px;">
            &#10148;
        </button>
    </form>
</div>


<script>
function openCameraPreview(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('capturedPhotoPreview').src = e.target.result;
            document.getElementById('cameraStatusModal').style.display = 'flex';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function closeCameraModal() {
    document.getElementById('cameraStatusModal').style.display = 'none';
    document.getElementById('quickCameraInput').value = '';
}
</script>
<?php if (file_exists('leafchat_appearance.php')) include_once 'leafchat_appearance.php'; ?>
</body>
</html>
