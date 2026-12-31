<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int)$_SESSION['user_id'];
$group_id = isset($_GET['group_id']) ? (int)$_GET['group_id'] : 0;

if ($group_id <= 0) {
    header("Location: groups.php");
    exit();
}

// 1. Force Real File Download (Android DownloadManager + Browser)
if (isset($_GET['download_file']) && !empty($_GET['file'])) {
    $rel = str_replace(['..', '\\'], '', $_GET['file']);
    $fullPath = __DIR__ . '/' . ltrim($rel, '/');
    if (file_exists($fullPath) && is_file($fullPath)) {
        while (ob_get_level()) { ob_end_clean(); }
        $fname = basename($fullPath);
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        exit();
    }
    http_response_code(404);
    exit('File not found');
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS group_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_id INT NOT NULL,
        sender_id INT NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS group_invites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_id INT NOT NULL,
        user_id INT NOT NULL,
        invited_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS group_msg_hidden (
        id INT AUTO_INCREMENT PRIMARY KEY,
        msg_id INT NOT NULL,
        user_id INT NOT NULL,
        UNIQUE KEY uniq_gmh (msg_id, user_id)
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS group_vo_opened (
        id INT AUTO_INCREMENT PRIMARY KEY,
        msg_id INT NOT NULL,
        user_id INT NOT NULL,
        UNIQUE KEY uniq_gvo (msg_id, user_id)
    )");
} catch (Throwable $e) {}

try { $pdo->exec("ALTER TABLE group_messages ADD COLUMN media_url VARCHAR(255) DEFAULT NULL"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE group_messages ADD COLUMN is_view_once TINYINT(1) DEFAULT 0"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE group_messages ADD COLUMN is_forwarded TINYINT(1) DEFAULT 0"); } catch (Throwable $e) {}

$g_stmt = $pdo->prepare("SELECT * FROM chat_groups WHERE id = ?");
$g_stmt->execute([$group_id]);
$group = $g_stmt->fetch(PDO::FETCH_ASSOC);

if (!$group) {
    header("Location: groups.php");
    exit();
}

$is_creator = ((int)$group['created_by'] === $current_user_id);

$mem_check = $pdo->prepare("SELECT id FROM group_members WHERE group_id = ? AND user_id = ?");
$mem_check->execute([$group_id, $current_user_id]);
if (!$is_creator && !$mem_check->fetch()) {
    header("Location: groups.php");
    exit();
}

// Current User Name for Dynamic Watermark
$me_stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
$me_stmt->execute([$current_user_id]);
$my_name = $me_stmt->fetchColumn() ?: 'Member';

// Auto-Erase Group Chat on Close / Back (Vanish Mode Handler)
if (isset($_POST['auto_erase_group_now'])) {
    if ($is_creator) {
        $stFiles = $pdo->prepare("SELECT media_url FROM group_messages WHERE group_id = ? AND media_url IS NOT NULL");
        $stFiles->execute([$group_id]);
        foreach ($stFiles->fetchAll(PDO::FETCH_COLUMN) as $fPath) {
            if ($fPath && file_exists(__DIR__ . '/' . ltrim($fPath, '/'))) {
                @unlink(__DIR__ . '/' . ltrim($fPath, '/'));
            }
        }
        $pdo->prepare("DELETE FROM group_messages WHERE group_id = ?")->execute([$group_id]);
    } else {
        $pdo->prepare("INSERT IGNORE INTO group_msg_hidden (msg_id, user_id) SELECT id, ? FROM group_messages WHERE group_id = ?")
            ->execute([$current_user_id, $group_id]);
    }
    exit('erased');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['invite_members']) && $is_creator) {
    $selected = array();
    if (isset($_POST['new_members']) && is_array($_POST['new_members'])) {
        $selected = array_unique(array_map('intval', $_POST['new_members']));
    }
    $chk_mem = $pdo->prepare("SELECT id FROM group_members WHERE group_id = ? AND user_id = ?");
    $chk_inv = $pdo->prepare("SELECT id FROM group_invites WHERE group_id = ? AND user_id = ?");
    $ins_inv = $pdo->prepare("INSERT INTO group_invites (group_id, user_id, invited_by) VALUES (?, ?, ?)");

    foreach ($selected as $uid) {
        if ($uid > 0 && $uid !== $current_user_id) {
            $chk_mem->execute([$group_id, $uid]);
            $chk_inv->execute([$group_id, $uid]);
            if (!$chk_mem->fetch() && !$chk_inv->fetch()) {
                $ins_inv->execute([$group_id, $uid, $current_user_id]);
            }
        }
    }
    header("Location: group_chat.php?group_id=" . $group_id . "&open_invite=1");
    exit();
}

if (isset($_GET['cancel_invite']) && $is_creator) {
    $inv_uid = (int)$_GET['cancel_invite'];
    $pdo->prepare("DELETE FROM group_invites WHERE group_id = ? AND user_id = ?")->execute([$group_id, $inv_uid]);
    header("Location: group_chat.php?group_id=" . $group_id . "&open_invite=1");
    exit();
}

if (isset($_GET['remove_user']) && $is_creator) {
    $rem_id = (int)$_GET['remove_user'];
    if ($rem_id !== $current_user_id) {
        $pdo->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?")->execute([$group_id, $rem_id]);
    }
    header("Location: group_chat.php?group_id=" . $group_id . "&open_invite=1");
    exit();
}

if (isset($_GET['leave_group']) && !$is_creator) {
    $pdo->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?")->execute([$group_id, $current_user_id]);
    header("Location: groups.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_group']) && $is_creator) {
    $new_name = trim($_POST['group_name']);
    if ($new_name !== '') {
        $upd = $pdo->prepare("UPDATE chat_groups SET group_name = ? WHERE id = ? AND created_by = ?");
        $upd->execute([$new_name, $group_id, $current_user_id]);
    }
    header("Location: group_chat.php?group_id=" . $group_id);
    exit();
}

if (isset($_GET['clear_chat']) && $is_creator) {
    $pdo->prepare("DELETE FROM group_messages WHERE group_id = ?")->execute([$group_id]);
    header("Location: group_chat.php?group_id=" . $group_id);
    exit();
}

if (isset($_GET['delete_group']) && $is_creator) {
    $pdo->prepare("DELETE FROM group_messages WHERE group_id = ?")->execute([$group_id]);
    $pdo->prepare("DELETE FROM group_invites WHERE group_id = ?")->execute([$group_id]);
    $pdo->prepare("DELETE FROM group_members WHERE group_id = ?")->execute([$group_id]);
    $pdo->prepare("DELETE FROM chat_groups WHERE id = ?")->execute([$group_id]);
    header("Location: groups.php");
    exit();
}

// 2. Open View-Once Media in Group (Base64 Photo Data URL)
if (isset($_GET['open_view_once'])) {
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: application/json');
    $mid = (int)$_GET['open_view_once'];
    $st = $pdo->prepare("SELECT * FROM group_messages WHERE id = ? AND group_id = ? AND is_view_once = 1");
    $st->execute([$mid, $group_id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    $chkOp = $pdo->prepare("SELECT id FROM group_vo_opened WHERE msg_id = ? AND user_id = ?");
    $chkOp->execute([$mid, $current_user_id]);

    if (!$row || $chkOp->fetch() || empty($row['media_url'])) {
        echo json_encode(['ok' => false]);
        exit();
    }

    $fullPath = __DIR__ . '/' . ltrim($row['media_url'], '/');
    if (!file_exists($fullPath) || !is_file($fullPath)) {
        echo json_encode(['ok' => false]);
        exit();
    }

    if ((int)$row['sender_id'] !== $current_user_id) {
        $pdo->prepare("INSERT IGNORE INTO group_vo_opened (msg_id, user_id) VALUES (?, ?)")->execute([$mid, $current_user_id]);
    }

    $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
    $isVid = in_array($ext, ['mp4', 'webm', 'mov', 'mkv', '3gp']);
    $mimeMap = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'gif' => 'image/gif', 'webp' => 'image/webp', 'mp4' => 'video/mp4',
        'webm' => 'video/webm', 'mov' => 'video/quicktime'
    ];
    $mime = $mimeMap[$ext] ?? 'image/jpeg';

    if (!$isVid && filesize($fullPath) <= 8 * 1024 * 1024) {
        $rawBytes = @file_get_contents($fullPath);
        $dataUrl = ($rawBytes !== false) ? ('data:' . $mime . ';base64,' . base64_encode($rawBytes)) : ($row['media_url'] . '?v=' . time());
    } else {
        $dataUrl = $row['media_url'] . '?v=' . time();
    }

    echo json_encode([
        'ok' => true,
        'url' => $dataUrl,
        'type' => $isVid ? 'video' : 'image',
        'caption' => $row['message'] ?? ''
    ]);
    exit();
}

// 3. Delete Group Message (For Everyone / For Me)
if (isset($_GET['delete_msg'])) {
    $del_id = (int)$_GET['delete_msg'];
    $mode = $_GET['mode'] ?? 'everyone';

    $st = $pdo->prepare("SELECT sender_id, media_url FROM group_messages WHERE id = ? AND group_id = ?");
    $st->execute([$del_id, $group_id]);
    $mRow = $st->fetch(PDO::FETCH_ASSOC);

    if ($mRow) {
        if ($mode === 'everyone' && ((int)$mRow['sender_id'] === $current_user_id || $is_creator)) {
            if (!empty($mRow['media_url']) && file_exists($mRow['media_url'])) { @unlink($mRow['media_url']); }
            $pdo->prepare("DELETE FROM group_messages WHERE id = ?")->execute([$del_id]);
        } else {
            $pdo->prepare("INSERT IGNORE INTO group_msg_hidden (msg_id, user_id) VALUES (?, ?)")->execute([$del_id, $current_user_id]);
        }
    }
    if (isset($_GET['ajax'])) { exit('deleted'); }
    header("Location: group_chat.php?group_id=" . $group_id);
    exit();
}
// 4. Forward Group Message / Media to Contacts & Groups
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['forward_msg_id'])) {
    header('Content-Type: application/json');
    $fwd_id = (int)$_POST['forward_msg_id'];
    $user_targets = $_POST['user_targets'] ?? [];
    $group_targets = $_POST['group_targets'] ?? [];

    $st = $pdo->prepare("SELECT message, media_url, is_view_once FROM group_messages WHERE id = ? AND group_id = ?");
    $st->execute([$fwd_id, $group_id]);
    $orig = $st->fetch(PDO::FETCH_ASSOC);

    if ($orig && empty($orig['is_view_once'])) {
        foreach ((array)$user_targets as $tid) {
            $tid = (int)$tid;
            if ($tid <= 0 || $tid === $current_user_id) continue;
            $newMedia = null;
            if (!empty($orig['media_url']) && file_exists($orig['media_url'])) {
                $ext = pathinfo($orig['media_url'], PATHINFO_EXTENSION);
                $newMedia = 'uploads/fwd_' . time() . '_' . rand(100, 999) . '.' . $ext;
                @copy($orig['media_url'], $newMedia);
            }
            $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, media_url, is_forwarded) VALUES (?, ?, ?, ?, 1)")
                ->execute([$current_user_id, $tid, $orig['message'], $newMedia]);
        }

        foreach ((array)$group_targets as $gid) {
            $gid = (int)$gid;
            if ($gid <= 0) continue;
            $newMedia = null;
            if (!empty($orig['media_url']) && file_exists($orig['media_url'])) {
                $ext = pathinfo($orig['media_url'], PATHINFO_EXTENSION);
                $newMedia = 'uploads/fwd_' . time() . '_' . rand(100, 999) . '.' . $ext;
                @copy($orig['media_url'], $newMedia);
            }
            $pdo->prepare("INSERT INTO group_messages (group_id, sender_id, message, media_url, is_forwarded) VALUES (?, ?, ?, ?, 1)")
                ->execute([$gid, $current_user_id, $orig['message'], $newMedia]);
        }
    }
    echo json_encode(['ok' => true]);
    exit();
}

// 5. Send Text, Photo, Video, Document or Voice Note in Group
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['message']) || isset($_FILES['media']) || isset($_FILES['audio_data']))) {
    $msg = isset($_POST['message']) ? trim($_POST['message']) : '';
    $is_view_once = !empty($_POST['is_view_once']) ? 1 : 0;
    $media_path = null;

    if (!is_dir('uploads')) { @mkdir('uploads', 0755, true); }

    if (isset($_FILES['media']) && $_FILES['media']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['media']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'webm', 'mov', '3gp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'zip'];
        if (in_array($ext, $allowed)) {
            $prefix = in_array($ext, ['mp4', 'webm', 'mov', '3gp']) ? 'gvid_' : (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']) ? 'gimg_' : 'gdoc_');
            $new_name = 'uploads/' . $prefix . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES['media']['tmp_name'], $new_name)) { $media_path = $new_name; }
        }
    }

    if (isset($_FILES['audio_data']) && $_FILES['audio_data']['error'] === UPLOAD_ERR_OK && $_FILES['audio_data']['size'] > 0) {
        $orig_ext = strtolower(pathinfo($_FILES['audio_data']['name'], PATHINFO_EXTENSION));
        $ext = in_array($orig_ext, ['mp4', 'm4a', 'webm', 'ogg', 'mp3', 'wav']) ? $orig_ext : 'webm';
        $new_name = 'uploads/gvoice_' . time() . '_' . rand(100, 999) . '.' . $ext;
        if (move_uploaded_file($_FILES['audio_data']['tmp_name'], $new_name)) { $media_path = $new_name; }
    }

    if (!empty($msg) || !empty($media_path)) {
        if (empty($media_path)) $is_view_once = 0;
        $ins = $pdo->prepare("INSERT INTO group_messages (group_id, sender_id, message, media_url, is_view_once) VALUES (?, ?, ?, ?, ?)");
        $ins->execute([$group_id, $current_user_id, $msg, $media_path, $is_view_once]);
        if (isset($_POST['is_ajax'])) { exit('ok'); }
        header("Location: group_chat.php?group_id=" . $group_id);
        exit();
    }
}

$active_gcall = null;
try {
    $gc_chk = $pdo->prepare("SELECT id, call_type FROM group_calls WHERE group_id = ? AND status = 'active' AND created_at >= NOW() - INTERVAL 2 HOUR ORDER BY id DESC LIMIT 1");
    $gc_chk->execute([$group_id]);
    $active_gcall = $gc_chk->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$cur_members_stmt = $pdo->prepare("SELECT u.id, u.name FROM group_members gm JOIN users u ON gm.user_id = u.id WHERE gm.group_id = ? ORDER BY u.name ASC");
$cur_members_stmt->execute([$group_id]);
$current_members = $cur_members_stmt->fetchAll(PDO::FETCH_ASSOC);

$pending_stmt = $pdo->prepare("SELECT u.id, u.name FROM group_invites gi JOIN users u ON gi.user_id = u.id WHERE gi.group_id = ? ORDER BY u.name ASC");
$pending_stmt->execute([$group_id]);
$pending_users = $pending_stmt->fetchAll(PDO::FETCH_ASSOC);

$uninvited_stmt = $pdo->prepare("SELECT id, name FROM users 
                                 WHERE id NOT IN (SELECT user_id FROM group_members WHERE group_id = ?)
                                 AND id NOT IN (SELECT user_id FROM group_invites WHERE group_id = ?)
                                 ORDER BY name ASC");
$uninvited_stmt->execute([$group_id, $group_id]);
$uninvited_users = $uninvited_stmt->fetchAll(PDO::FETCH_ASSOC);
$m_stmt = $pdo->prepare("SELECT gm.*, u.name AS sender_name,
                         (SELECT COUNT(*) FROM group_vo_opened gvo WHERE gvo.msg_id = gm.id AND gvo.user_id = ?) AS is_vo_opened
                         FROM group_messages gm 
                         JOIN users u ON gm.sender_id = u.id 
                         WHERE gm.group_id = ? 
                           AND gm.id NOT IN (SELECT msg_id FROM group_msg_hidden WHERE user_id = ?)
                         ORDER BY gm.created_at ASC");
$m_stmt->execute([$current_user_id, $group_id, $current_user_id]);
$messages = $m_stmt->fetchAll(PDO::FETCH_ASSOC);

$fwd_contacts = [];
try {
    $fc_st = $pdo->prepare("SELECT u.id, COALESCE(NULLIF(uc.custom_name, ''), u.name) AS name FROM user_contacts uc JOIN users u ON uc.contact_user_id = u.id WHERE uc.owner_id = ? ORDER BY name ASC");
    $fc_st->execute([$current_user_id]);
    $fwd_contacts = $fc_st->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$fwd_groups = [];
try {
    $fg_st = $pdo->prepare("SELECT g.id, g.group_name FROM chat_groups g JOIN chat_group_members gm ON g.id = gm.group_id WHERE gm.user_id = ? ORDER BY g.group_name ASC");
    $fg_st->execute([$current_user_id]);
    $fwd_groups = $fg_st->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

function renderGroupMessageBubble($m, $current_user_id, $is_creator) {
    $is_mine = ((int)$m['sender_id'] === $current_user_id);
    $can_del_all = ($is_mine || $is_creator);
    $is_vo = !empty($m['is_view_once']);
    $vo_opened = !empty($m['is_vo_opened']);
    $is_fwd = !empty($m['is_forwarded']);
    $media = $m['media_url'] ?? '';
    $ext = strtolower(pathinfo($media, PATHINFO_EXTENSION));

    $is_img = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
    $is_video = in_array($ext, ['mp4', 'webm', 'mov', '3gp']) && strpos(basename($media), 'gvoice_') !== 0;
    $is_audio = in_array($ext, ['ogg', 'mp3', 'wav', 'm4a']) || strpos(basename($media), 'gvoice_') === 0;
    $is_doc = (!empty($media) && !$is_img && !$is_video && !$is_audio);

    $kind = $is_vo ? 'view_once' : ($is_img ? 'image' : ($is_video ? 'video' : ($is_doc ? 'document' : ($is_audio ? 'audio' : 'text'))));
    $safeUrl = htmlspecialchars($media, ENT_QUOTES);
    $safeCap = htmlspecialchars($m['message'] ?? '', ENT_QUOTES);

    $html = '<div class="msg-bubble ' . ($is_mine ? 'msg-sent' : 'msg-received') . '" id="msgRow_' . (int)$m['id'] . '"'
          . ' data-mid="' . (int)$m['id'] . '"'
          . ' data-kind="' . $kind . '"'
          . ' data-url="' . $safeUrl . '"'
          . ' data-mine="' . ($can_del_all ? '1' : '0') . '"'
          . ' data-caption="' . $safeCap . '"'
          . ' data-vo="' . ($is_vo ? '1' : '0') . '">';

    if (!$is_mine) {
        $html .= '<div class="sender-label">' . htmlspecialchars($m['sender_name']) . '</div>';
    }
    if ($is_fwd) {
        $html .= '<div style="font-size:11px; color:#667781; font-style:italic; margin-bottom:3px;">↪️ Forwarded</div>';
    }

    if ($is_vo) {
        if ($vo_opened) {
            $html .= '<div style="display:flex; align-items:center; gap:8px; padding:6px 10px; border-radius:8px; background:rgba(0,0,0,0.06); color:#667781; font-style:italic;"><span>⭕</span><span>Opened</span></div>';
        } else {
            $voLabel = $is_video ? 'Video (Hold to View)' : 'Photo (Hold to View)';
            $html .= '<div style="display:flex; align-items:center; gap:9px; padding:8px 12px; border-radius:10px; background:rgba(0,168,132,0.14); color:#008069; font-weight:700;"><span style="width:24px; height:24px; border-radius:50%; border:2px dashed #008069; display:inline-flex; align-items:center; justify-content:center; font-size:12px;">1</span><span>' . $voLabel . '</span></div>';
        }
    } elseif (!empty($media)) {
        if ($is_audio) {
            $html .= '<audio id="audMsg_' . (int)$m['id'] . '" controls playsinline preload="metadata" src="' . $safeUrl . '" style="max-width:230px; height:38px;"></audio>';
        } elseif ($is_video) {
            $html .= '<div style="position:relative; margin-bottom:5px;"><video src="' . $safeUrl . '" preload="metadata" style="max-width:100%; max-height:240px; border-radius:8px; display:block; background:#000;"></video><span style="position:absolute; inset:0; display:flex; align-items:center; justify-content:center; font-size:36px; color:#fff; text-shadow:0 2px 8px rgba(0,0,0,0.7);">▶</span></div>';
        } elseif ($is_img) {
            $html .= '<img src="' . $safeUrl . '" style="max-width:100%; max-height:240px; border-radius:8px; display:block; margin-bottom:5px;" alt="Photo">';
        } else {
            $docName = basename($media);
            $html .= '<div style="display:flex; align-items:center; gap:10px; padding:9px 12px; border-radius:10px; background:rgba(0,0,0,0.06); margin-bottom:4px;"><span style="font-size:24px;">📄</span><div style="min-width:0; flex:1;"><div style="font-weight:700; font-size:13.5px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' . htmlspecialchars($docName) . '</div><div style="font-size:11px; color:#667781;">Tap for options</div></div></div>';
        }
    }

    if (!empty($m['message']) && !$is_vo) {
        $html .= '<div>' . nl2br(htmlspecialchars($m['message'])) . '</div>';
    }

    $html .= '<div class="msg-time">' . date('h:i A', strtotime($m['created_at'])) . '</div></div>';
    return $html;
}

if (isset($_GET['ajax_load'])) {
    foreach ($messages as $m) {
        echo renderGroupMessageBubble($m, $current_user_id, $is_creator);
    }
    exit();
}

$open_invite = isset($_GET['open_invite']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($group['group_name']) ?></title>
 <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body { background-color: #EDF7F1; display: flex; flex-direction: column; height: 100vh; height: 100dvh; overflow: hidden; }
        .chat-header {
            background-color: var(--lc-accent, #008069) !important;
            background: var(--lc-accent, #008069) !important;
            color: #ffffff; padding: 10px 14px;
            display: flex; align-items: center; justify-content: space-between;
            border-bottom: 1px solid rgba(0,0,0,0.12); position: sticky; top: 0; z-index: 20;
            width: 100%; box-sizing: border-box;
        }
        .chat-header > div:first-child { display: flex; align-items: center; gap: 10px; }
        .chat-header .back-btn, .chat-header .group-name, .chat-header a, .chat-header button { color: #ffffff !important; }
        .chat-header .back-btn { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; text-decoration: none; flex-shrink: 0; }
        .chat-header .back-btn svg { width: 24px !important; height: 24px !important; fill: none !important; stroke: #ffffff !important; stroke-width: 2.2px !important; stroke-linecap: round !important; stroke-linejoin: round !important; }
        .avatar { width: 40px; height: 40px; border-radius: 50%; background: #10B981; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
        .header-right { display: flex; align-items: center; gap: 6px; }
        .call-icon-btn { width: 38px; height: 38px; border-radius: 50%; text-decoration: none; font-size: 19px; color: #111b21; display: flex; align-items: center; justify-content: center; border: none; background: transparent; cursor: pointer; }
        .call-icon-btn:hover { background: rgba(255,255,255,0.12); }
        .active-call-banner { background: #d9fdd3; color: #008069; padding: 10px 16px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #b8f2b0; text-decoration: none; font-size: 13.5px; font-weight: 600; }
        .join-call-pill { background: #10B981; color: #ffffff; padding: 5px 14px; border-radius: 16px; font-size: 12.5px; font-weight: 700; }
        .menu-wrap { position: relative; }
        .dots-btn { width: 38px; height: 38px; border-radius: 50%; border: none; background: transparent; font-size: 22px; color: #ffffff; cursor: pointer; display: flex; align-items: center; justify-content: center; }
        .dots-btn:hover { background: rgba(255,255,255,0.12); }
        .group-menu { display: none; position: absolute; right: 0; top: 44px; background: #ffffff; min-width: 220px; border-radius: 10px; box-shadow: 0 4px 16px rgba(0,0,0,0.16); border: 1px solid #f0f2f5; padding: 6px 0; z-index: 100; }
        .group-menu.show { display: block; }
        .group-menu button, .group-menu a { display: block; width: 100%; text-align: left; padding: 11px 16px; border: none; background: none; font-size: 14px; color: #111b21 !important; text-decoration: none; cursor: pointer; }
        .group-menu button:hover, .group-menu a:hover { background: #f5f6f6; }
        .group-menu .danger-item { color: #dc2626 !important; border-top: 1px solid #f0f2f5; }
        .messages-box { flex: 1; overflow-y: auto; padding: 15px 12px 76px; display: flex; flex-direction: column; gap: 8px; transition: background-color 0.25s ease; }
        .msg-bubble { max-width: 78%; padding: 8px 12px; border-radius: 10px; font-size: 14.5px; box-shadow: 0 1px 1px rgba(0,0,0,0.08); cursor: pointer; transition: transform 0.1s; word-wrap: break-word; }
        .msg-bubble:active { transform: scale(0.98); }
        .msg-sent { align-self: flex-end; background-color: #d9fdd3; }
        .msg-received { align-self: flex-start; background-color: #ffffff; }
        .sender-label { font-size: 11px; font-weight: bold; color: #008069; margin-bottom: 3px; }
        .msg-time { font-size: 10px; color: #667781; text-align: right; margin-top: 4px; }

        .chat-footer { position: fixed; bottom: 0; left: 0; right: 0; background-color: #f0f2f5; padding: 8px 10px; display: flex; align-items: center; gap: 7px; z-index: 90; box-shadow: 0 -1px 4px rgba(0,0,0,0.08); }
        .media-btn { font-size: 21px; cursor: pointer; color: #54656f; display: flex; align-items: center; background: none; border: none; }
        .vo-toggle-btn { width: 32px; height: 32px; border-radius: 50%; border: 1.8px dashed #667781; background: transparent; color: #667781; font-size: 13px; font-weight: 800; display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; }
        .vo-toggle-btn.active { background: #10B981; border: 1.8px solid #10B981; color: #ffffff; }
        .chat-footer input[type="text"] { flex: 1; padding: 11px 14px; border: none; border-radius: 24px; outline: none; font-size: 15px; background: #ffffff; min-width: 0; }
        .send-btn, .mic-btn { width: 42px; height: 42px; border-radius: 50%; background: var(--lc-accent, #10B981); color: #fff; border: none; font-size: 18px; cursor: pointer; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .mic-btn.recording { background: #d93025; }

        .touch-sheet-btn { width: 100%; padding: 13px 16px; border: none; background: transparent; color: #111b21; font-size: 15.5px; font-weight: 600; text-align: left; display: flex; align-items: center; gap: 14px; cursor: pointer; border-bottom: 1px solid #f0f2f5; }
        .touch-sheet-btn:active { background: #f0f2f5; }

        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 200; padding: 15px; }
        .modal-box { background: #fff; padding: 20px; border-radius: 12px; width: 100%; max-width: 380px; max-height: 85vh; overflow-y: auto; }
        .modal-input { width: 100%; padding: 10px; border: 1px solid #d1d7db; border-radius: 8px; font-size: 15px; margin: 12px 0 16px; }
        .modal-btns { display: flex; justify-content: flex-end; gap: 10px; margin-top: 15px; }
        .btn-cancel { background: #e9edef; color: #111b21; border: none; padding: 8px 14px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-save { background: #10B981; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: bold; cursor: pointer; }
        .member-row { display: flex; align-items: center; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f0f2f5; font-size: 14px; }
        .section-sub { font-size: 12px; font-weight: 700; color: #667781; margin: 14px 0 6px; text-transform: uppercase; }

        #inChatMediaViewer.vo-blur-mode #viewerFullImg,
        #inChatMediaViewer.vo-blur-mode #viewerFullVid {
            filter: blur(34px) brightness(0.55);
            transition: filter 0.12s ease;
            user-select: none;
            -webkit-user-select: none;
            pointer-events: none;
        }
        #inChatMediaViewer.vo-blur-mode.is-holding #viewerFullImg,
        #inChatMediaViewer.vo-blur-mode.is-holding #viewerFullVid {
            filter: blur(0px) brightness(1);
        }
        #voHoldInstruction {
            display: none;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(0, 168, 132, 0.94);
            color: #ffffff;
            padding: 13px 24px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 15px;
            pointer-events: none;
            z-index: 20;
            box-shadow: 0 4px 18px rgba(0,0,0,0.45);
        }
        #inChatMediaViewer.vo-blur-mode:not(.is-holding) #voHoldInstruction {
            display: block;
        }
    </style>

</head>
<style>
    #groupChatForm, .chat-footer {
        position: fixed !important;
        bottom: 0 !important;
        left: 0 !important;
        right: 0 !important;
        width: 100% !important;
        display: flex !important;
        align-items: center !important;
        gap: 7px !important;
        background-color: #f0f2f5 !important;
        padding: 8px 10px !important;
        z-index: 999999 !important;
        box-shadow: 0 -1px 4px rgba(0,0,0,0.08) !important;
    }
    #groupChatForm input[type="text"] {
        flex: 1 !important;
        padding: 11px 14px !important;
        border: none !important;
        border-radius: 24px !important;
        background: #ffffff !important;
        color: #111b21 !important;
        font-size: 15px !important;
        min-width: 0 !important;
    }
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (!document.getElementById('groupChatForm')) {
        const f = document.createElement('form');
        f.method = 'POST';
        f.enctype = 'multipart/form-data';
        f.className = 'chat-footer';
        f.id = 'groupChatForm';
        f.innerHTML = `
            <input type="hidden" name="is_view_once" id="isViewOnceInput" value="0">
            <input type="file" name="media" id="directMediaInput" accept="image/*,video/*,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip" style="display:none;" onchange="handleDirectMediaSelected(this)">
            <button type="button" onclick="toggleLcAttachMenu()" class="media-btn" title="Attach">📎</button>
            <button type="button" onclick="document.getElementById('directMediaInput').click()" class="media-btn" title="Photo / Video / Doc">🖼️</button>
            <input type="text" name="message" id="msgInput" placeholder="Message group..." autocomplete="off">
            <button type="button" id="voToggleBtn" class="vo-toggle-btn" onclick="toggleViewOnceMode()" title="View Once (1)">1</button>
            <button type="button" id="micBtn" class="mic-btn" title="Record Voice">🎤</button>
            <button type="submit" class="send-btn" title="Send">➤</button>
        `;
        document.body.appendChild(f);
    }
});
</script>
<body>
    <div id="lcMovingWatermark" style="position:fixed; top:25%; left:15%; font-size:15px; font-weight:700; color:rgba(120,120,120,0.22); pointer-events:none; z-index:999999999; transform:rotate(-18deg); transition:top 3.5s linear, left 3.5s linear; user-select:none;">
        <?= htmlspecialchars($my_name . ' • ID:' . $current_user_id) ?>
    </div>

    <div class="chat-header">
        <div class="header-left">
            <a href="groups.php" onclick="handleGroupExit(event)" class="back-btn" style="display:inline-flex; align-items:center; justify-content:center; color:#ffffff; text-decoration:none; padding:0; width:24px; height:24px; flex-shrink:0;">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="19" y1="12" x2="5" y2="12"></line>
        <polyline points="12 19 5 12 12 5"></polyline>
    </svg>
</a>

            <div class="avatar">👥</div>
            <div style="cursor: pointer; min-width: 0;" onclick="document.getElementById('<?= $is_creator ? 'inviteModal' : 'membersViewModal' ?>').style.display='flex'">
                <div style="font-size: 16px; font-weight: 600; color: #ffffff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($group['group_name']) ?></div>
                <div style="font-size: 12px; color: rgba(255, 255, 255, 0.85); font-weight: 500;"><?= count($current_members) ?> members</div>
            </div>
        </div>

        <div class="header-right">
            <button type="button" id="vanishModeBtn" onclick="toggleVanishMode()" class="call-icon-btn" title="Auto-Erase Group Chat on Exit" style="font-size:18px; opacity:0.65;">👻</button>
            <a href="group_call.php?group_id=<?= $group_id ?>&type=video" class="call-icon-btn" title="Group Video Call">📹</a>
            <a href="group_call.php?group_id=<?= $group_id ?>&type=voice" class="call-icon-btn" title="Group Voice Call">📞</a>
            <div class="menu-wrap">
                <button type="button" class="dots-btn" onclick="toggleGroupMenu(event)" aria-label="Group options">⋮</button>
                <div class="group-menu" id="groupMenu">
                    <?php if ($is_creator): ?>
                        <button type="button" onclick="openModal('inviteModal')">➕ Invite Members</button>
                        <button type="button" onclick="openModal('editModal')">✏️ Rename Group</button>
                        <a href="group_chat.php?group_id=<?= $group_id ?>&clear_chat=1" onclick="return confirm('Clear all chat messages in this group?');">🧹 Clear Chat</a>
                        <a href="group_chat.php?group_id=<?= $group_id ?>&delete_group=1" class="danger-item" onclick="return confirm('Delete this group permanently?');">🗑️ Delete Group</a>
                    <?php else: ?>
                        <button type="button" onclick="openModal('membersViewModal')">👥 Group Info &amp; Members</button>
                        <a href="group_chat.php?group_id=<?= $group_id ?>&leave_group=1" class="danger-item" onclick="return confirm('Leave this group?');">🚪 Leave Group</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($active_gcall): ?>
        <a href="group_call.php?group_id=<?= $group_id ?>&type=<?= htmlspecialchars($active_gcall['call_type']) ?>&gcall_id=<?= $active_gcall['id'] ?>" class="active-call-banner">
            <span><?= $active_gcall['call_type'] === 'video' ? '📹' : '📞' ?> Group <?= htmlspecialchars($active_gcall['call_type']) ?> call in progress</span>
            <span class="join-call-pill">Join</span>
        </a>
    <?php endif; ?>

    <div class="messages-box" id="msgBox">
        <?php if (count($messages) > 0): ?>
            <?php foreach ($messages as $m): ?>
                <?= renderGroupMessageBubble($m, $current_user_id, $is_creator) ?>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align:center; color:#667781; font-size:13px; margin-top:20px;">
                No messages yet. Tap <strong>⋮</strong> at the top right to invite members or manage this group.
            </p>
        <?php endif; ?>
    </div>
    <?php if ($is_creator): ?>
        <div id="editModal" class="modal-overlay">
            <form method="POST" class="modal-box">
                <h3 style="font-size: 17px;">Rename Group</h3>
                <input type="text" name="group_name" class="modal-input" value="<?= htmlspecialchars($group['group_name']) ?>" required>
                <div class="modal-btns">
                    <button type="button" class="btn-cancel" onclick="document.getElementById('editModal').style.display='none'">Cancel</button>
                    <button type="submit" name="update_group" class="btn-save">Save</button>
                </div>
            </form>
        </div>

        <div id="inviteModal" class="modal-overlay" style="<?= $open_invite ? 'display:flex;' : '' ?>">
            <form method="POST" class="modal-box">
                <h3 style="font-size: 17px;">Invite &amp; Manage Members</h3>

                <div class="section-sub">Send Invitation to Contacts</div>
                <?php if (count($uninvited_users) > 0): ?>
                    <?php foreach ($uninvited_users as $u): ?>
                        <label class="member-row" style="cursor: pointer;">
                            <span><?= htmlspecialchars($u['name']) ?></span>
                            <input type="checkbox" name="new_members[]" value="<?= $u['id'] ?>" style="width:17px; height:17px; accent-color:#10B981;">
                        </label>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="font-size: 13px; color: #667781; padding: 6px 0;">No more contacts available to invite.</p>
                <?php endif; ?>

                <?php if (count($pending_users) > 0): ?>
                    <div class="section-sub">Pending Invitations (<?= count($pending_users) ?>)</div>
                    <?php foreach ($pending_users as $pu): ?>
                        <div class="member-row">
                            <span style="color: #667781;">⏳ <?= htmlspecialchars($pu['name']) ?></span>
                            <a href="group_chat.php?group_id=<?= $group_id ?>&cancel_invite=<?= $pu['id'] ?>" style="color: #dc2626; font-size: 12px; text-decoration: none; font-weight: 600;">Cancel</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div class="section-sub">Current Members (<?= count($current_members) ?>)</div>
                <?php foreach ($current_members as $cm): ?>
                    <div class="member-row">
                        <span>
                            <?= htmlspecialchars($cm['name']) ?>
                            <?= ((int)$cm['id'] === $current_user_id) ? '<strong>(Admin)</strong>' : '' ?>
                        </span>
                        <?php if ((int)$cm['id'] !== $current_user_id): ?>
                            <a href="group_chat.php?group_id=<?= $group_id ?>&remove_user=<?= $cm['id'] ?>" style="color: #dc2626; font-size: 12px; text-decoration: none; font-weight: 600;" onclick="return confirm('Remove this member?');">Remove</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div class="modal-btns">
                    <button type="button" class="btn-cancel" onclick="document.getElementById('inviteModal').style.display='none'">Close</button>
                    <?php if (count($uninvited_users) > 0): ?>
                        <button type="submit" name="invite_members" class="btn-save">Send Invite</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    <?php else: ?>
        <div id="membersViewModal" class="modal-overlay">
            <div class="modal-box">
                <h3 style="font-size: 17px; margin-bottom: 10px;">Group Members (<?= count($current_members) ?>)</h3>
                <?php foreach ($current_members as $cm): ?>
                    <div class="member-row">
                        <span>
                            <?= htmlspecialchars($cm['name']) ?>
                            <?= ((int)$cm['id'] === (int)$group['created_by']) ? '<strong>(Admin)</strong>' : '' ?>
                            <?= ((int)$cm['id'] === $current_user_id) ? '<em>(You)</em>' : '' ?>
                        </span>
                    </div>
                <?php endforeach; ?>
                <div class="modal-btns">
                    <button type="button" class="btn-cancel" onclick="document.getElementById('membersViewModal').style.display='none'">Close</button>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <!-- Touch Action Sheet -->
    <div id="lcTouchActionSheet" onclick="if(event.target===this) this.style.display='none'" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999999; align-items:flex-end; justify-content:center;">
        <div style="background:#ffffff; color:#111b21; width:100%; max-width:460px; border-top-left-radius:22px; border-top-right-radius:22px; padding:12px 10px 24px; box-shadow:0 -8px 28px rgba(0,0,0,0.25);">
            <div style="width:40px; height:4px; border-radius:4px; background:#d1d7db; margin:0 auto 10px;"></div>
            <div id="tsPreviewHeader" style="padding:6px 16px 10px; font-size:13px; color:#667781; border-bottom:1px solid #f0f2f5; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">Message Options</div>

            <button type="button" id="tsBtnView" class="touch-sheet-btn" onclick="execTouchView()"><span>👁️</span> <span id="tsBtnViewLabel">View</span></button>
            <button type="button" id="tsBtnListen" class="touch-sheet-btn" onclick="execTouchListen()"><span>🎧</span> <span>Listen Voice Note</span></button>
            <a id="tsBtnSave" href="#" class="touch-sheet-btn" onclick="document.getElementById('lcTouchActionSheet').style.display='none'" style="text-decoration:none;"><span>⬇️</span> <span>Save / Download</span></a>
            <button type="button" id="tsBtnForward" class="touch-sheet-btn" onclick="execTouchForward()"><span>↪️</span> <span>Forward</span></button>
            <button type="button" id="tsBtnDelete" class="touch-sheet-btn" onclick="execTouchDelete()" style="color:#ea4335; border-bottom:none;"><span>🗑️</span> <span>Delete</span></button>
        </div>
    </div>

    <!-- Full-Screen Media & Document Viewer with Press & Hold Instruction -->
    <div id="inChatMediaViewer" style="display:none; position:fixed; inset:0; background:#000000; color:#ffffff; z-index:99999999; flex-direction:column; justify-content:space-between;">
        <div id="voHoldInstruction">👆 Press &amp; Hold to View</div>
        <div style="padding:14px 16px; display:flex; align-items:center; justify-content:space-between; background:rgba(0,0,0,0.75); z-index:30;">
            <button type="button" onclick="closeInChatViewer()" style="background:none; border:none; color:#ffffff; font-size:24px; cursor:pointer;">✕</button>
            <span id="viewerTitleText" style="font-size:14px; font-weight:600; color:#d9fdd3;">Media</span>
            <div id="viewerTopActions" style="display:flex; align-items:center; gap:16px;">
                <a id="viewerSaveBtn" href="#" style="color:#ffffff; text-decoration:none; font-size:20px;" title="Save / Download">⬇️</a>
                <button type="button" onclick="forwardFromViewer()" style="background:none; border:none; color:#ffffff; font-size:20px; cursor:pointer;" title="Forward">↪️</button>
                <button type="button" onclick="deleteFromViewer()" style="background:none; border:none; color:#ff6b6b; font-size:20px; cursor:pointer;" title="Delete">🗑️</button>
            </div>
        </div>
        <div style="flex:1; display:flex; align-items:center; justify-content:center; overflow:hidden; padding:10px;">
            <img id="viewerFullImg" src="" style="display:none; max-width:100%; max-height:100%; object-fit:contain;">
            <video id="viewerFullVid" src="" controls playsinline style="display:none; max-width:100%; max-height:100%;"></video>
            <iframe id="viewerDocFrame" src="" style="display:none; width:100%; height:100%; border:none; background:#ffffff; border-radius:10px;"></iframe>
        </div>
        <div id="viewerCaptionBox" style="padding:14px 18px 24px; text-align:center; font-size:15px; color:#e9edef; background:rgba(0,0,0,0.7);"></div>
    </div>

    <!-- Delete Options Modal -->
    <div id="lcDeleteModal" onclick="if(event.target===this) this.style.display='none'" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.55); z-index:99999999; align-items:center; justify-content:center; padding:16px;">
        <div style="background:#ffffff; color:#111b21; border-radius:18px; width:100%; max-width:320px; padding:20px; box-shadow:0 12px 32px rgba(0,0,0,0.3);">
            <strong style="font-size:16px; display:block; margin-bottom:14px;">Delete message?</strong>
            <div style="display:flex; flex-direction:column; gap:10px;">
                <button type="button" id="btnDelEveryone" onclick="confirmDeleteMsg('everyone')" style="padding:11px; border-radius:20px; border:none; background:#ea4335; color:#ffffff; font-weight:700; font-size:14px; cursor:pointer;">Delete for everyone</button>
                <button type="button" onclick="confirmDeleteMsg('me')" style="padding:11px; border-radius:20px; border:1px solid #d1d7db; background:#f8fafc; color:#111b21; font-weight:600; font-size:14px; cursor:pointer;">Delete for me</button>
                <button type="button" onclick="document.getElementById('lcDeleteModal').style.display='none'" style="padding:9px; border:none; background:none; color:#667781; font-size:13.5px; cursor:pointer;">Cancel</button>
            </div>
        </div>
    </div>

    <!-- Forward Modal (Contacts & Groups) -->
    <div id="lcForwardModal" onclick="if(event.target===this) this.style.display='none'" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.55); z-index:99999999; align-items:center; justify-content:center; padding:16px;">
        <div style="background:#ffffff; color:#111b21; border-radius:18px; width:100%; max-width:350px; padding:20px; max-height:80vh; display:flex; flex-direction:column; box-shadow:0 12px 32px rgba(0,0,0,0.3);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <strong style="font-size:16px;">↪️ Forward to Contacts &amp; Groups</strong>
                <button type="button" onclick="document.getElementById('lcForwardModal').style.display='none'" style="border:none; background:none; font-size:18px; cursor:pointer;">✕</button>
            </div>
            <div style="flex:1; overflow-y:auto; margin-bottom:12px;">
                <div style="font-size:12px; font-weight:700; color:#008069; margin:4px 0;">CONTACTS</div>
                <?php foreach ($fwd_contacts as $fc): ?>
                    <label style="display:flex; align-items:center; justify-content:space-between; padding:9px 4px; border-bottom:1px solid #f0f2f5; cursor:pointer;">
                        <span style="font-size:14.5px; font-weight:600;">👤 <?= htmlspecialchars($fc['name']) ?></span>
                        <input type="checkbox" class="fwd-user-cb" value="<?= (int)$fc['id'] ?>" style="width:18px; height:18px; accent-color:#10B981;">
                    </label>
                <?php endforeach; ?>

                <?php if (count($fwd_groups) > 0): ?>
                    <div style="font-size:12px; font-weight:700; color:#008069; margin:12px 0 4px;">GROUPS</div>
                    <?php foreach ($fwd_groups as $fg): ?>
                        <label style="display:flex; align-items:center; justify-content:space-between; padding:9px 4px; border-bottom:1px solid #f0f2f5; cursor:pointer;">
                            <span style="font-size:14.5px; font-weight:600;">👥 <?= htmlspecialchars($fg['group_name']) ?></span>
                            <input type="checkbox" class="fwd-group-cb" value="<?= (int)$fg['id'] ?>" style="width:18px; height:18px; accent-color:#10B981;">
                        </label>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <button type="button" onclick="submitForwardMsg()" style="padding:12px; border-radius:22px; border:none; background:#10B981; color:#ffffff; font-weight:700; font-size:14.5px; cursor:pointer;">Forward Now ➤</button>
        </div>
    </div>
    <script>
        const GROUP_ID = <?= (int)$group_id ?>;
        var msgBox = document.getElementById("msgBox");
        if (msgBox) msgBox.scrollTop = msgBox.scrollHeight;

        let selectedBubbleData = null;
        let activeViewerMsgId = 0;
        let activeViewerIsMine = false;
        let pendingDeleteMsgId = 0;
        let pendingForwardMsgId = 0;

        function toggleGroupMenu(e) {
            e.stopPropagation();
            const m = document.getElementById('groupMenu');
            if (m) m.classList.toggle('show');
        }

        function openModal(id) {
            const m = document.getElementById('groupMenu');
            if (m) m.classList.remove('show');
            const target = document.getElementById(id);
            if (target) target.style.display = 'flex';
        }

        document.addEventListener('click', function(e) {
            var m = document.getElementById('groupMenu');
            if (m && !e.target.closest('.menu-wrap')) m.classList.remove('show');

            if (e.target && e.target.tagName === 'AUDIO') return;
            const bubble = e.target.closest('.msg-bubble');
            if (bubble && bubble.hasAttribute('data-mid')) {
                e.preventDefault();
                e.stopPropagation();
                handleBubbleTouch(e, bubble);
            }
        }, true);

        document.addEventListener('submit', function(e) {
            const voVal = document.getElementById('isViewOnceInput')?.value || '0';
            if (voVal === '1' && e.target && e.target.tagName === 'FORM') {
                let hid = e.target.querySelector('input[name="is_view_once"]');
                if (!hid) {
                    hid = document.createElement('input');
                    hid.type = 'hidden';
                    hid.name = 'is_view_once';
                    e.target.appendChild(hid);
                }
                hid.value = '1';
            }
        }, true);

        function handleBubbleTouch(e, el) {
            const kind = el.getAttribute('data-kind');
            const mid = parseInt(el.getAttribute('data-mid'), 10);
            const url = el.getAttribute('data-url') || '';
            const isMine = el.getAttribute('data-mine') === '1';
            const caption = el.getAttribute('data-caption') || '';
            const isVo = el.getAttribute('data-vo') === '1';

            if (kind === 'view_once') {
                openViewOnceMedia(mid);
                return;
            }

            selectedBubbleData = { mid, kind, url, isMine, caption, isVo };

            let sheet = document.getElementById('lcTouchActionSheet');
            if (!sheet) return;

            document.getElementById('tsPreviewHeader').innerText =
                kind === 'image' ? '📷 Photo Options' :
                kind === 'video' ? '🎥 Video Options' :
                kind === 'document' ? '📄 Document Options' :
                kind === 'audio' ? '🎤 Voice Note Options' : '💬 Message Options';

            const btnView = document.getElementById('tsBtnView');
            const btnListen = document.getElementById('tsBtnListen');
            const btnSave = document.getElementById('tsBtnSave');
            const btnFwd = document.getElementById('tsBtnForward');

            btnView.style.display = (kind === 'image' || kind === 'video' || kind === 'document') ? 'flex' : 'none';
            document.getElementById('tsBtnViewLabel').innerText =
                kind === 'image' ? 'View Photo' : (kind === 'video' ? 'Play Video' : 'View Document');

            btnListen.style.display = (kind === 'audio') ? 'flex' : 'none';

            if (url && !isVo) {
                btnSave.style.display = 'flex';
                btnSave.href = 'group_chat.php?group_id=' + GROUP_ID + '&download_file=1&file=' + encodeURIComponent(url);
            } else {
                btnSave.style.display = 'none';
            }

            btnFwd.style.display = isVo ? 'none' : 'flex';
            sheet.style.display = 'flex';
        }

        function execTouchView() {
            document.getElementById('lcTouchActionSheet').style.display = 'none';
            if (!selectedBubbleData) return;
            const { url, kind, mid, isMine, caption } = selectedBubbleData;
            openInChatViewer(url, kind, mid, isMine, caption);
        }

        function execTouchListen() {
            document.getElementById('lcTouchActionSheet').style.display = 'none';
            if (!selectedBubbleData) return;
            const aud = document.getElementById('audMsg_' + selectedBubbleData.mid);
            if (aud) {
                aud.currentTime = 0;
                aud.play().catch(() => {});
            }
        }

        function execTouchForward() {
            document.getElementById('lcTouchActionSheet').style.display = 'none';
            if (selectedBubbleData) openForwardModal(selectedBubbleData.mid);
        }

        function execTouchDelete() {
            document.getElementById('lcTouchActionSheet').style.display = 'none';
            if (selectedBubbleData) openDeleteModal(selectedBubbleData.mid, selectedBubbleData.isMine);
        }

        function toggleViewOnceMode() {
            const inp = document.getElementById('isViewOnceInput');
            const btn = document.getElementById('voToggleBtn');
            const nextVal = inp.value === '1' ? '0' : '1';
            inp.value = nextVal;
            btn.classList.toggle('active', nextVal === '1');
            document.getElementById('msgInput').placeholder = nextVal === '1' ? 'View Once photo/video caption...' : 'Message group...';
        }

        function handleDirectMediaSelected(input) {
            if (!input.files || !input.files[0]) return;
            const fd = new FormData(document.getElementById('groupChatForm'));
            fd.append('is_ajax', '1');
            document.getElementById('msgInput').placeholder = 'Uploading...';
            fetch('group_chat.php?group_id=' + GROUP_ID, { method: 'POST', body: fd })
                .then(() => {
                    document.getElementById('isViewOnceInput').value = '0';
                    document.getElementById('voToggleBtn').classList.remove('active');
                    location.reload();
                });
        }
        function openInChatViewer(url, type, msgId, isMine, caption) {
            activeViewerMsgId = msgId;
            activeViewerIsMine = isMine;

            const viewer = document.getElementById('inChatMediaViewer');
            viewer.classList.remove('vo-blur-mode', 'is-holding');

            const imgEl = document.getElementById('viewerFullImg');
            const vidEl = document.getElementById('viewerFullVid');
            const docEl = document.getElementById('viewerDocFrame');

            imgEl.style.display = 'none';
            vidEl.style.display = 'none';
            vidEl.pause();
            docEl.style.display = 'none';

            document.getElementById('viewerTopActions').style.display = 'flex';
            document.getElementById('viewerTitleText').innerText =
                type === 'video' ? 'Video' : (type === 'document' ? 'Document' : 'Photo');
            document.getElementById('viewerSaveBtn').href =
                'group_chat.php?group_id=' + GROUP_ID + '&download_file=1&file=' + encodeURIComponent(url);
            document.getElementById('viewerCaptionBox').innerText = caption || '';

            if (type === 'video') {
                vidEl.src = url;
                vidEl.style.display = 'block';
                vidEl.play().catch(() => {});
            } else if (type === 'document') {
                const fullDocUrl = new URL(url, window.location.href).href;
                const gHost = 'docs.' + 'google.com';
                docEl.src = 'https://' + gHost + '/gview?embedded=true&url=' + encodeURIComponent(fullDocUrl);
                docEl.style.display = 'block';
            } else {
                imgEl.src = url;
                imgEl.style.display = 'block';
            }
            viewer.style.display = 'flex';
        }

        function openViewOnceMedia(msgId) {
            fetch('group_chat.php?group_id=' + GROUP_ID + '&open_view_once=' + msgId)
                .then(r => r.json())
                .then(data => {
                    if (!data || !data.ok || !data.url) {
                        alert('You have already viewed this View Once media.');
                        return;
                    }
                    activeViewerMsgId = msgId;

                    const viewer = document.getElementById('inChatMediaViewer');
                    const imgEl = document.getElementById('viewerFullImg');
                    const vidEl = document.getElementById('viewerFullVid');
                    const docEl = document.getElementById('viewerDocFrame');

                    imgEl.removeAttribute('src');
                    imgEl.style.display = 'none';
                    vidEl.pause();
                    vidEl.removeAttribute('src');
                    vidEl.style.display = 'none';
                    docEl.style.display = 'none';

                    viewer.classList.add('vo-blur-mode');
                    viewer.classList.remove('is-holding');

                    document.getElementById('viewerTopActions').style.display = 'none';
                    document.getElementById('viewerTitleText').innerText = '1️⃣ Hold to View ' + (data.type === 'video' ? 'Video' : 'Photo');
                    document.getElementById('viewerCaptionBox').innerText = data.caption || '';

                    viewer.style.display = 'flex';

                    if (data.type === 'video') {
                        vidEl.src = data.url;
                        vidEl.style.display = 'block';
                        vidEl.load();
                    } else {
                        imgEl.style.display = 'block';
                        imgEl.src = data.url;
                    }
                })
                .catch(() => {
                    alert('Unable to load View Once media.');
                });
        }

        function closeInChatViewer() {
            const viewer = document.getElementById('inChatMediaViewer');
            viewer.style.display = 'none';
            viewer.classList.remove('vo-blur-mode', 'is-holding');

            const vidEl = document.getElementById('viewerFullVid');
            vidEl.pause();
            vidEl.src = '';
            document.getElementById('viewerDocFrame').src = '';
            lastHtmlCache = '';
        }

        function forwardFromViewer() {
            const mid = activeViewerMsgId;
            closeInChatViewer();
            if (mid > 0) openForwardModal(mid);
        }

        function deleteFromViewer() {
            const mid = activeViewerMsgId;
            const mine = activeViewerIsMine;
            closeInChatViewer();
            if (mid > 0) openDeleteModal(mid, mine);
        }

        function openDeleteModal(msgId, isMine) {
            pendingDeleteMsgId = msgId;
            document.getElementById('btnDelEveryone').style.display = isMine ? 'block' : 'none';
            document.getElementById('lcDeleteModal').style.display = 'flex';
        }

        function confirmDeleteMsg(mode) {
            if (!pendingDeleteMsgId) return;
            fetch('group_chat.php?group_id=' + GROUP_ID + '&delete_msg=' + pendingDeleteMsgId + '&mode=' + mode + '&ajax=1')
                .then(() => {
                    document.getElementById('lcDeleteModal').style.display = 'none';
                    const row = document.getElementById('msgRow_' + pendingDeleteMsgId);
                    if (row) row.remove();
                    pendingDeleteMsgId = 0;
                });
        }

        function openForwardModal(msgId) {
            pendingForwardMsgId = msgId;
            document.querySelectorAll('.fwd-user-cb, .fwd-group-cb').forEach(cb => cb.checked = false);
            document.getElementById('lcForwardModal').style.display = 'flex';
        }

        function submitForwardMsg() {
            if (!pendingForwardMsgId) return;
            const users = Array.from(document.querySelectorAll('.fwd-user-cb:checked')).map(cb => cb.value);
            const groups = Array.from(document.querySelectorAll('.fwd-group-cb:checked')).map(cb => cb.value);
            if (users.length === 0 && groups.length === 0) {
                alert('Select at least one contact or group.');
                return;
            }
            const fd = new FormData();
            fd.append('forward_msg_id', pendingForwardMsgId);
            users.forEach(id => fd.append('user_targets[]', id));
            groups.forEach(id => fd.append('group_targets[]', id));

            fetch('group_chat.php?group_id=' + GROUP_ID, { method: 'POST', body: fd })
                .then(r => r.json())
                .then(() => {
                    document.getElementById('lcForwardModal').style.display = 'none';
                    alert('✅ Forwarded!');
                });
        }
        let lastHtmlCache = '';
        setInterval(function() {
            const isPlayingAudio = Array.from(document.querySelectorAll('audio')).some(a => !a.paused);
            const isViewerOpen = document.getElementById('inChatMediaViewer').style.display === 'flex';
            const isSheetOpen = document.getElementById('lcTouchActionSheet').style.display === 'flex';
            if (isPlayingAudio || isViewerOpen || isSheetOpen) return;

            fetch('group_chat.php?group_id=' + GROUP_ID + '&ajax_load=1')
                .then(res => res.text())
                .then(html => {
                    if (html.trim() !== '' && html !== lastHtmlCache) {
                        lastHtmlCache = html;
                        var isAtBottom = (msgBox.scrollHeight - msgBox.scrollTop <= msgBox.clientHeight + 60);
                        msgBox.innerHTML = html;
                        if (isAtBottom) { msgBox.scrollTop = msgBox.scrollHeight; }
                    }
                });
        }, 3000);

        let mediaRecorder;
        let audioChunks = [];
        let activeMicStream = null;
        const micBtn = document.getElementById('micBtn');
        const msgInput = document.getElementById('msgInput');

        if (micBtn) {
            micBtn.addEventListener('click', async () => {
                if (!mediaRecorder || mediaRecorder.state === 'inactive') {
                    try {
                        activeMicStream = await navigator.mediaDevices.getUserMedia({ audio: true });
                        let mimeType = '';
                        let fileExt = 'webm';
                        if (MediaRecorder.isTypeSupported('audio/mp4')) {
                            mimeType = 'audio/mp4';
                            fileExt = 'mp4';
                        } else if (MediaRecorder.isTypeSupported('audio/webm;codecs=opus')) {
                            mimeType = 'audio/webm;codecs=opus';
                            fileExt = 'webm';
                        }

                        mediaRecorder = mimeType ? new MediaRecorder(activeMicStream, { mimeType }) : new MediaRecorder(activeMicStream);
                        audioChunks = [];
                        mediaRecorder.ondataavailable = e => {
                            if (e.data && e.data.size > 0) audioChunks.push(e.data);
                        };
                        mediaRecorder.onstop = () => {
                            if (activeMicStream) {
                                activeMicStream.getTracks().forEach(track => track.stop());
                            }
                            const audioBlob = new Blob(audioChunks, { type: mimeType || 'audio/webm' });
                            if (audioBlob.size < 100) {
                                alert("Voice recording empty thi, dobara try karein.");
                                msgInput.placeholder = "Message group...";
                                return;
                            }
                            const formData = new FormData();
                            formData.append('audio_data', audioBlob, 'voice.' + fileExt);
                            formData.append('is_ajax', '1');
                            fetch('group_chat.php?group_id=' + GROUP_ID, { method: 'POST', body: formData })
                                .then(() => location.reload());
                        };
                        mediaRecorder.start(200);
                        micBtn.classList.add('recording');
                        msgInput.placeholder = "Recording... Click 🎤 again to send";
                    } catch (err) {
                        alert("Microphone access denied.");
                    }
                } else {
                    mediaRecorder.stop();
                    micBtn.classList.remove('recording');
                    msgInput.placeholder = "Sending voice note...";
                }
            });
        }
        (function() {
            const wm = document.getElementById('lcMovingWatermark');
            if (wm) {
                setInterval(() => {
                    const top = Math.floor(Math.random() * 72) + 12;
                    const left = Math.floor(Math.random() * 62) + 6;
                    wm.style.top = top + '%';
                    wm.style.left = left + '%';
                }, 3500);
            }

            const viewer = document.getElementById('inChatMediaViewer');
            if (viewer) {
                let wasHeld = false;
                const startHold = (e) => {
                    if (!viewer.classList.contains('vo-blur-mode')) return;
                    e.preventDefault();
                    wasHeld = true;
                    viewer.classList.add('is-holding');
                    const vid = document.getElementById('viewerFullVid');
                    if (vid && vid.style.display === 'block') vid.play().catch(() => {});
                };
                const endHold = (e) => {
                    if (!viewer.classList.contains('vo-blur-mode') || !wasHeld) return;
                    e.preventDefault();
                    wasHeld = false;
                    closeInChatViewer();
                };
                viewer.addEventListener('touchstart', startHold, { passive: false });
                viewer.addEventListener('touchend', endHold, { passive: false });
                viewer.addEventListener('mousedown', startHold);
                viewer.addEventListener('mouseup', endHold);
            }

            const vanishKey = 'lc_group_vanish_' + GROUP_ID;
            let isVanishOn = localStorage.getItem(vanishKey) === '1';

            function updateVanishUI() {
                const btn = document.getElementById('vanishModeBtn');
                const box = document.getElementById('msgBox');
                if (btn) {
                    btn.style.opacity = isVanishOn ? '1' : '0.65';
                    btn.style.transform = isVanishOn ? 'scale(1.15)' : 'scale(1)';
                }
                if (box) {
                    box.style.backgroundColor = isVanishOn ? '#1e1b2e' : 'transparent';
                }
            }
            updateVanishUI();

            window.toggleVanishMode = function() {
                isVanishOn = !isVanishOn;
                localStorage.setItem(vanishKey, isVanishOn ? '1' : '0');
                updateVanishUI();
                alert(isVanishOn
                    ? '👻 Group Vanish Mode ON: Group band karte hi messages auto-erase ho jayenge.'
                    : 'Group Vanish Mode OFF: Messages normal save rahenge.');
            };

            function triggerGroupAutoErase() {
                if (!isVanishOn) return;
                const fd = new FormData();
                fd.append('auto_erase_group_now', '1');
                navigator.sendBeacon('group_chat.php?group_id=' + GROUP_ID, fd);
            }

            window.handleGroupExit = function(e) {
                if (isVanishOn) {
                    e.preventDefault();
                    const fd = new FormData();
                    fd.append('auto_erase_group_now', '1');
                    fetch('group_chat.php?group_id=' + GROUP_ID, { method: 'POST', body: fd })
                        .finally(() => { window.location.href = 'groups.php'; });
                }
            };

            window.addEventListener('pagehide', triggerGroupAutoErase);
        })();
    </script>
<?php if (file_exists('leafchat_attach_menu.php')) include_once 'leafchat_attach_menu.php'; ?>
<?php if (file_exists('leafchat_app_lock.php')) include_once 'leafchat_app_lock.php'; ?>
<style id="lcChatPrefsCss">
    body.lc-font-small .msg-bubble,
    body.lc-font-small .message-text,
    body.lc-font-small .msg-text,
    body.lc-font-small .bubble { font-size: 13px !important; line-height: 1.38 !important; }

    body.lc-font-medium .msg-bubble,
    body.lc-font-medium .message-text,
    body.lc-font-medium .msg-text,
    body.lc-font-medium .bubble { font-size: 15px !important; line-height: 1.42 !important; }

    body.lc-font-large .msg-bubble,
    body.lc-font-large .message-text,
    body.lc-font-large .msg-text,
    body.lc-font-large .bubble { font-size: 18.5px !important; line-height: 1.48 !important; }

.msg-sent, .message.sent, .bubble-sent, .msg-out {
    border-radius: 2px 22px 2px 22px !important;
    box-shadow: 0 2px 5px rgba(0, 128, 105, 0.14) !important;
    padding: 9px 14px !important;
    position: relative;
}

.msg-received, .message.received, .bubble-received, .msg-in {
    border-radius: 22px 2px 22px 2px !important;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.08) !important;
    padding: 9px 14px !important;
    position: relative;
}
</style>

<script>
(function() {
    var savedFont = (localStorage.getItem('lc_chat_font_size') || 'Medium').toLowerCase();
    document.body.classList.remove('lc-font-small', 'lc-font-medium', 'lc-font-large');
    document.body.classList.add('lc-font-' + savedFont);

    var enterIsSend = localStorage.getItem('lc_chat_enter_is_send') === '1';
    if (enterIsSend) {
        document.addEventListener('keydown', function(e) {
            var target = e.target;
            if (!target) return;
            var isChatBox = (target.tagName === 'TEXTAREA' || (target.tagName === 'INPUT' && target.type === 'text'));
            if (isChatBox && e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                var sendBtn = document.querySelector('#sendBtn, .send-btn, button[type="submit"], button[onclick*="send"]');
                if (sendBtn) {
                    sendBtn.click();
                } else if (target.form) {
                    target.form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
                }
            }
        });
    }
})();
</script>
<?php if (file_exists('leafchat_appearance.php')) include_once 'leafchat_appearance.php'; ?>
</body>
</html>
