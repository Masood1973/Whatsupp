<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int)$_SESSION['user_id'];
$chat_with_id = isset($_GET['chat_with']) ? (int)$_GET['chat_with'] : (isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0);

if ($chat_with_id <= 0) {
    header("Location: index.php");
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

try { $pdo->exec("ALTER TABLE messages ADD COLUMN is_starred TINYINT(1) DEFAULT 0"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE messages ADD COLUMN media_url VARCHAR(255) DEFAULT NULL"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE messages ADD COLUMN is_view_once TINYINT(1) DEFAULT 0"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE messages ADD COLUMN view_once_opened TINYINT(1) DEFAULT 0"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE messages ADD COLUMN hidden_for_sender TINYINT(1) DEFAULT 0"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE messages ADD COLUMN hidden_for_receiver TINYINT(1) DEFAULT 0"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE messages ADD COLUMN is_forwarded TINYINT(1) DEFAULT 0"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE users ADD COLUMN profile_pic VARCHAR(255) DEFAULT NULL"); } catch (Throwable $e) {}

$user_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->execute([$chat_with_id]);
$chat_user = $user_stmt->fetch(PDO::FETCH_ASSOC);

// Current user ka naam dynamic watermark ke liye nikalein
$me_stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
$me_stmt->execute([$current_user_id]);
$my_name = $me_stmt->fetchColumn() ?: 'User';

// Auto-Erase Chat on Close / Back (Vanish Mode Handler)
if (isset($_POST['auto_erase_now'])) {
    $stFiles = $pdo->prepare("SELECT media_url FROM messages WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)) AND media_url IS NOT NULL");
    $stFiles->execute([$current_user_id, $chat_with_id, $chat_with_id, $current_user_id]);
    foreach ($stFiles->fetchAll(PDO::FETCH_COLUMN) as $fPath) {
        if ($fPath && file_exists(__DIR__ . '/' . ltrim($fPath, '/'))) {
            @unlink(__DIR__ . '/' . ltrim($fPath, '/'));
        }
    }
    $pdo->prepare("DELETE FROM messages WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)")
        ->execute([$current_user_id, $chat_with_id, $chat_with_id, $current_user_id]);
    exit('erased');
}

$pdo->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?")->execute([$current_user_id]);

$st_stmt = $pdo->prepare("SELECT last_seen, (last_seen >= NOW() - INTERVAL 15 SECOND) AS is_online FROM users WHERE id = ?");
$st_stmt->execute([$chat_with_id]);
$st_row = $st_stmt->fetch(PDO::FETCH_ASSOC);

if (!empty($st_row['is_online'])) {
    $status_text = 'online';
} elseif (!empty($st_row['last_seen'])) {
    $status_text = 'last seen ' . date('h:i A', strtotime($st_row['last_seen']));
} else {
    $status_text = 'offline';
}

// 2. Open View-Once Media (Base64 Photo Data URL so it never breaks)
if (isset($_GET['open_view_once'])) {
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: application/json');
    $mid = (int)$_GET['open_view_once'];
    $st = $pdo->prepare("SELECT * FROM messages WHERE id = ? AND is_view_once = 1 AND (sender_id = ? OR receiver_id = ?)");
    $st->execute([$mid, $current_user_id, $current_user_id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    if (!$row || (int)$row['view_once_opened'] === 1 || empty($row['media_url'])) {
        echo json_encode(['ok' => false]);
        exit();
    }

    $fullPath = __DIR__ . '/' . ltrim($row['media_url'], '/');
    if (!file_exists($fullPath) || !is_file($fullPath)) {
        echo json_encode(['ok' => false]);
        exit();
    }

    if ((int)$row['receiver_id'] === $current_user_id) {
        $pdo->prepare("UPDATE messages SET view_once_opened = 1 WHERE id = ?")->execute([$mid]);
    }

    $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
    $isVid = in_array($ext, ['mp4', 'webm', 'mov', 'mkv', '3gp']);
    $mime = mime_content_type($fullPath) ?: ($isVid ? 'video/mp4' : 'image/jpeg');

    if (!$isVid && filesize($fullPath) <= 8 * 1024 * 1024) {
        $dataUrl = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($fullPath));
    } else {
        $dataUrl = $row['media_url'] . '?v=' . time();
    }

    echo json_encode([
        'ok' => true,
        'url' => $dataUrl,
        'type' => $isVid ? 'video' : 'image',
        'caption' => $row['message'] ?? '',
        'is_receiver' => ((int)$row['receiver_id'] === $current_user_id)
    ]);
    exit();
}

// 3. Purge View-Once File After Receiver Releases Finger
if (isset($_GET['purge_view_once'])) {
    $mid = (int)$_GET['purge_view_once'];
    $st = $pdo->prepare("SELECT media_url FROM messages WHERE id = ? AND receiver_id = ? AND is_view_once = 1 AND view_once_opened = 1");
    $st->execute([$mid, $current_user_id]);
    $path = $st->fetchColumn();
    if ($path && file_exists($path)) { @unlink($path); }
    $pdo->prepare("UPDATE messages SET media_url = NULL WHERE id = ?")->execute([$mid]);
    exit('purged');
}
// 4. Delete Message (For Everyone / For Me)
if (isset($_GET['delete_msg'])) {
    $del_id = (int)$_GET['delete_msg'];
    $mode = $_GET['mode'] ?? 'everyone';

    $st = $pdo->prepare("SELECT sender_id, receiver_id, media_url FROM messages WHERE id = ?");
    $st->execute([$del_id]);
    $mRow = $st->fetch(PDO::FETCH_ASSOC);

    if ($mRow) {
        if ($mode === 'everyone' && (int)$mRow['sender_id'] === $current_user_id) {
            if (!empty($mRow['media_url']) && file_exists($mRow['media_url'])) { @unlink($mRow['media_url']); }
            $pdo->prepare("DELETE FROM messages WHERE id = ?")->execute([$del_id]);
        } elseif ((int)$mRow['sender_id'] === $current_user_id) {
            $pdo->prepare("UPDATE messages SET hidden_for_sender = 1 WHERE id = ?")->execute([$del_id]);
        } elseif ((int)$mRow['receiver_id'] === $current_user_id) {
            $pdo->prepare("UPDATE messages SET hidden_for_receiver = 1 WHERE id = ?")->execute([$del_id]);
        }
    }
    if (isset($_GET['ajax'])) { exit('deleted'); }
    header("Location: chat.php?chat_with=" . $chat_with_id);
    exit();
}

// 5. Forward Message / Media to Contacts & Groups
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['forward_msg_id'])) {
    header('Content-Type: application/json');
    $fwd_id = (int)$_POST['forward_msg_id'];
    $user_targets = $_POST['user_targets'] ?? [];
    $group_targets = $_POST['group_targets'] ?? [];

    $st = $pdo->prepare("SELECT message, media_url, is_view_once FROM messages WHERE id = ? AND (sender_id = ? OR receiver_id = ?)");
    $st->execute([$fwd_id, $current_user_id, $current_user_id]);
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
            try {
                $pdo->prepare("INSERT INTO group_messages (group_id, sender_id, message, media_url) VALUES (?, ?, ?, ?)")
                    ->execute([$gid, $current_user_id, $orig['message'], $newMedia]);
            } catch (Throwable $e) {}
        }
    }
    echo json_encode(['ok' => true]);
    exit();
}

if (isset($_GET['clear_chat'])) {
    $pdo->prepare("DELETE FROM messages WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)")->execute([$current_user_id, $chat_with_id, $chat_with_id, $current_user_id]);
    header("Location: chat.php?chat_with=" . $chat_with_id);
    exit();
}

if (isset($_GET['toggle_star'])) {
    $star_id = (int)$_GET['toggle_star'];
    $pdo->prepare("UPDATE messages SET is_starred = IF(is_starred = 1, 0, 1) WHERE id = ? AND (sender_id = ? OR receiver_id = ?)")->execute([$star_id, $current_user_id, $current_user_id]);
    if (isset($_GET['ajax'])) { exit('starred'); }
    header("Location: chat.php?chat_with=" . $chat_with_id);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $msg = isset($_POST['message']) ? trim($_POST['message']) : '';
    $is_view_once = !empty($_POST['is_view_once']) ? 1 : 0;
    $media_path = null;

    if (!is_dir('uploads')) { @mkdir('uploads', 0755, true); }

    if (isset($_FILES['media']) && $_FILES['media']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['media']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'webm', 'mov', '3gp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'zip'];
        if (in_array($ext, $allowed)) {
            $prefix = in_array($ext, ['mp4', 'webm', 'mov', '3gp']) ? 'vid_' : (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']) ? 'img_' : 'doc_');
            $new_name = 'uploads/' . $prefix . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES['media']['tmp_name'], $new_name)) { $media_path = $new_name; }
        }
    }

    if (isset($_FILES['audio_data']) && $_FILES['audio_data']['error'] === UPLOAD_ERR_OK && $_FILES['audio_data']['size'] > 0) {
        $orig_ext = strtolower(pathinfo($_FILES['audio_data']['name'], PATHINFO_EXTENSION));
        $ext = in_array($orig_ext, ['mp4', 'm4a', 'webm', 'ogg', 'mp3', 'wav']) ? $orig_ext : 'webm';
        $new_name = 'uploads/voice_' . time() . '_' . rand(100, 999) . '.' . $ext;
        if (move_uploaded_file($_FILES['audio_data']['tmp_name'], $new_name)) { $media_path = $new_name; }
    }

    if (!empty($msg) || !empty($media_path)) {
        if (empty($media_path)) $is_view_once = 0;
        $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, media_url, is_view_once) VALUES (?, ?, ?, ?, ?)")
            ->execute([$current_user_id, $chat_with_id, $msg, $media_path, $is_view_once]);
        $pdo->prepare("INSERT IGNORE INTO user_contacts (owner_id, contact_user_id, custom_name) SELECT ?, id, name FROM users WHERE id = ?")->execute([$current_user_id, $chat_with_id]);
        $pdo->prepare("INSERT IGNORE INTO user_contacts (owner_id, contact_user_id, custom_name) SELECT ?, id, name FROM users WHERE id = ?")->execute([$chat_with_id, $current_user_id]);
        if (isset($_POST['is_ajax'])) { exit('ok'); }
        header("Location: chat.php?chat_with=" . $chat_with_id);
        exit();
    }
}
$pdo->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?")->execute([$chat_with_id, $current_user_id]);

$msgs_stmt = $pdo->prepare("SELECT * FROM messages 
    WHERE ((sender_id = ? AND receiver_id = ? AND COALESCE(hidden_for_sender, 0) = 0) 
       OR (sender_id = ? AND receiver_id = ? AND COALESCE(hidden_for_receiver, 0) = 0)) 
    ORDER BY created_at ASC");
$msgs_stmt->execute([$current_user_id, $chat_with_id, $chat_with_id, $current_user_id]);
$messages = $msgs_stmt->fetchAll(PDO::FETCH_ASSOC);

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

function renderChatMessageBubble($m, $current_user_id, $chat_with_id) {
    $is_mine = ((int)$m['sender_id'] === $current_user_id);
    $is_starred = !empty($m['is_starred']);
    $is_vo = !empty($m['is_view_once']);
    $vo_opened = !empty($m['view_once_opened']);
    $is_fwd = !empty($m['is_forwarded']);
    $media = $m['media_url'] ?? '';
    $ext = strtolower(pathinfo($media, PATHINFO_EXTENSION));

    $is_img = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
    $is_video = in_array($ext, ['mp4', 'webm', 'mov', '3gp']) && strpos(basename($media), 'voice_') !== 0;
    $is_audio = in_array($ext, ['ogg', 'mp3', 'wav', 'm4a']) || strpos(basename($media), 'voice_') === 0;
    $is_doc = (!empty($media) && !$is_img && !$is_video && !$is_audio);

    $kind = $is_vo ? 'view_once' : ($is_img ? 'image' : ($is_video ? 'video' : ($is_doc ? 'document' : ($is_audio ? 'audio' : 'text'))));
    $safeUrl = htmlspecialchars($media, ENT_QUOTES);
    $safeCap = htmlspecialchars($m['message'] ?? '', ENT_QUOTES);

    $html = '<div class="msg-bubble ' . ($is_mine ? 'msg-sent' : 'msg-received') . '" id="msgRow_' . (int)$m['id'] . '"'
          . ' data-mid="' . (int)$m['id'] . '"'
          . ' data-kind="' . $kind . '"'
          . ' data-url="' . $safeUrl . '"'
          . ' data-mine="' . ($is_mine ? '1' : '0') . '"'
          . ' data-caption="' . $safeCap . '"'
          . ' data-vo="' . ($is_vo ? '1' : '0') . '">';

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
            $html .= '<img src="' . $safeUrl . '" class="chat-img" alt="Photo">';
        } else {
            $docName = basename($media);
            $html .= '<div style="display:flex; align-items:center; gap:10px; padding:9px 12px; border-radius:10px; background:rgba(0,0,0,0.06); margin-bottom:4px;"><span style="font-size:24px;">📄</span><div style="min-width:0; flex:1;"><div style="font-weight:700; font-size:13.5px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' . htmlspecialchars($docName) . '</div><div style="font-size:11px; color:#667781;">Tap for options</div></div></div>';
        }
    }

    if (!empty($m['message']) && !$is_vo) {
        $html .= '<div>' . nl2br(htmlspecialchars($m['message'])) . '</div>';
    }

    $html .= '<div class="msg-time">';
    if ($is_starred) { $html .= '<span>⭐</span>'; }
    $html .= '<span>' . date('h:i A', strtotime($m['created_at'])) . '</span>';
    if ($is_mine) {
        $html .= '<span style="color: ' . ($m['is_read'] ? '#53bdeb' : '#667781') . ';">✓✓</span>';
    }
    $html .= '</div></div>';
    return $html;
}

if (isset($_GET['ajax_load'])) {
    echo '<span id="liveStatusPayload" data-status="' . htmlspecialchars($status_text) . '" style="display:none;"></span>';
    foreach ($messages as $m) {
        echo renderChatMessageBubble($m, $current_user_id, $chat_with_id);
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat with <?= htmlspecialchars($chat_user['name']) ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        html, body {
            background-color: #efeae2;
            display: flex; flex-direction: column; height: 100vh; height: 100dvh;
            width: 100%; overflow: hidden; margin: 0; padding: 0;
        }
      .chat-header {
    background-color: var(--lc-accent, #008069) !important;
    background: var(--lc-accent, #008069) !important;
    color: #ffffff; padding: 10px 14px;
    display: flex; align-items: center; justify-content: space-between;
    border-bottom: 1px solid rgba(0,0,0,0.12); width: 100%; flex-shrink: 0; z-index: 100;
}

        .header-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .back-btn { color: #ffffff; text-decoration: none; font-size: 22px; font-weight: bold; padding-right: 2px; }
        .avatar { width: 40px; height: 40px; border-radius: 50%; background: #dfe5e7; color: #54656f; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 16px; object-fit: cover; flex-shrink: 0; }
        .user-name { font-size: 16px; font-weight: 600; color: #ffffff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .user-status { font-size: 12px; color: #d9fdd3; }
        .header-actions { display: flex; align-items: center; gap: 13px; flex-shrink: 0; }
        .action-icon { color: #ffffff; text-decoration: none; display: flex; align-items: center; font-size: 19px; background: none; border: none; cursor: pointer; }
        .action-icon svg { width: 22px; height: 22px; fill: currentColor; }

        .messages-box {
            flex: 1; width: 100%; overflow-y: auto; padding: 15px 12px 75px 12px;
            display: flex; flex-direction: column; gap: 8px; background: transparent;
            transition: background-color 0.25s ease;
        }
        .msg-bubble { max-width: 76%; padding: 8px 12px; border-radius: 10px; font-size: 14.5px; line-height: 1.4; position: relative; word-wrap: break-word; box-shadow: 0 1px 1px rgba(0,0,0,0.1); cursor: pointer; transition: transform 0.1s; }
        .msg-bubble:active { transform: scale(0.98); }
        .msg-sent { align-self: flex-end; background: #d9fdd3; color: #111b21; border-top-right-radius: 2px; }
        .msg-received { align-self: flex-start; background: #ffffff; color: #111b21; border-top-left-radius: 2px; }
        .chat-img { max-width: 100%; max-height: 240px; border-radius: 8px; display: block; margin-bottom: 5px; }
        .msg-time { font-size: 10px; color: #667781; display: flex; align-items: center; justify-content: flex-end; gap: 6px; margin-top: 4px; }

        .chat-footer {
            position: fixed; bottom: 0; left: 0; right: 0; width: 100%;
            background-color: #f0f2f5; padding: 8px 10px; display: flex;
            align-items: center; gap: 7px; z-index: 999; box-shadow: 0 -1px 4px rgba(0,0,0,0.08);
        }
        .media-btn { font-size: 21px; cursor: pointer; color: #54656f; display: flex; align-items: center; background: none; border: none; }
        .vo-toggle-btn {
            width: 32px; height: 32px; border-radius: 50%; border: 1.8px dashed #667781;
            background: transparent; color: #667781; font-size: 13px; font-weight: 800;
            display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0;
        }
        .vo-toggle-btn.active { background: #00a884; border: 1.8px solid #00a884; color: #ffffff; }
        .chat-footer input[type="text"] { flex: 1; padding: 11px 14px; border: none; border-radius: 24px; outline: none; font-size: 15px; background: #ffffff; min-width: 0; }
        .send-btn, .mic-btn { width: 42px; height: 42px; border-radius: 50%; background-color: #00a884; color: #ffffff; border: none; display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 18px; flex-shrink: 0; }
        .mic-btn.recording { background-color: #d93025; }
        .send-btn svg { width: 20px; height: 20px; fill: currentColor; }

        .touch-sheet-btn {
            width: 100%; padding: 13px 16px; border: none; background: transparent;
            color: #111b21; font-size: 15.5px; font-weight: 600; text-align: left;
            display: flex; align-items: center; gap: 14px; cursor: pointer; border-bottom: 1px solid #f0f2f5;
        }
        .touch-sheet-btn:active { background: #f0f2f5; }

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
<body>
    <div id="lcMovingWatermark" style="position:fixed; top:25%; left:15%; font-size:15px; font-weight:700; color:rgba(120,120,120,0.22); pointer-events:none; z-index:999999999; transform:rotate(-18deg); transition:top 3.5s linear, left 3.5s linear; user-select:none;">
        <?= htmlspecialchars($my_name . ' • ID:' . $current_user_id) ?>
    </div>

    <div class="chat-header">
        <div class="header-left">
            <a href="index.php" onclick="handleChatExit(event)" class="back-btn">←</a>
            <?php if (!empty($chat_user['profile_pic']) && file_exists($chat_user['profile_pic'])): ?>
                <img src="<?= htmlspecialchars($chat_user['profile_pic']) ?>" class="avatar" alt="DP">
            <?php else: ?>
                <div class="avatar"><?= strtoupper(substr($chat_user['name'], 0, 1)) ?></div>
            <?php endif; ?>
            <div style="min-width:0;">
                <div class="user-name"><?= htmlspecialchars($chat_user['name']) ?></div>
                <div class="user-status" id="userStatusText" style="color:inherit; opacity:0.85;"><?= htmlspecialchars($status_text) ?></div>
            </div>
        </div>
        <div class="header-actions">
            <button type="button" id="vanishModeBtn" onclick="toggleVanishMode()" class="action-icon" title="Auto-Erase Chat on Exit" style="font-size:18px; opacity:0.65;">👻</button>
            <a href="call_screen.php?user_id=<?php echo $chat_with_id; ?>&type=video" class="action-icon" title="Video Call">
                <svg viewBox="0 0 24 24"><path d="M17 10.5V7c0-.55-.45-1-1-1H4c-.55 0-1 .45-1 1v10c0 .55.45 1 1 1h12c.55 0 1-.45 1-1v-3.5l4 4v-11l-4 4z"/></svg>
            </a>
            <a href="call_screen.php?user_id=<?php echo $chat_with_id; ?>&type=voice" class="action-icon" title="Voice Call">
                <svg viewBox="0 0 24 24"><path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/></svg>
            </a>
            <a href="chat.php?chat_with=<?php echo $chat_with_id; ?>&clear_chat=1" onclick="return confirm('Clear all messages?')" class="action-icon" title="Clear Chat">🗑️</a>
            <button type="button" onclick="toggleLcChatDotsMenu(event)" class="action-icon" title="More options" style="font-size:20px; background:none; border:none; cursor:pointer; color:inherit;">⋮</button>
        </div>
    </div>

    <div class="messages-box" id="msgBox">
        <?php if (count($messages) > 0): ?>
            <?php foreach ($messages as $m): ?>
                <?= renderChatMessageBubble($m, $current_user_id, $chat_with_id) ?>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align:center; color:#111b21; background:rgba(255,255,255,0.85); padding:8px 14px; border-radius:14px; align-self:center; font-size:13px; margin-top:20px;">
                Messages are end-to-end encrypted. Say Salam to start chatting!
            </p>
        <?php endif; ?>
    </div>

    <form method="POST" enctype="multipart/form-data" class="chat-footer" id="chatForm">
        <input type="hidden" name="is_view_once" id="isViewOnceInput" value="0">
        <input type="file" name="media" id="directMediaInput" accept="image/*,video/*,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip" style="display:none;" onchange="handleDirectMediaSelected(this)">
        <button type="button" onclick="toggleLcAttachMenu()" class="media-btn" title="Attach">📎</button>
        <button type="button" onclick="document.getElementById('directMediaInput').click()" class="media-btn" title="Photo / Video / Doc">🖼️</button>
        <input type="text" name="message" id="msgInput" placeholder="Message" autocomplete="off">
        <button type="button" id="voToggleBtn" class="vo-toggle-btn" onclick="toggleViewOnceMode()" title="View Once (1)">1</button>
        <button type="button" id="micBtn" class="mic-btn" title="Record Voice">🎤</button>
        <button type="submit" class="send-btn" title="Send">
            <svg viewBox="0 0 24 24"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
        </button>
    </form>
    <div id="lcTouchActionSheet" onclick="if(event.target===this) this.style.display='none'" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999999; align-items:flex-end; justify-content:center;">
        <div style="background:#ffffff; color:#111b21; width:100%; max-width:460px; border-top-left-radius:22px; border-top-right-radius:22px; padding:12px 10px 24px; box-shadow:0 -8px 28px rgba(0,0,0,0.25);">
            <div style="width:40px; height:4px; border-radius:4px; background:#d1d7db; margin:0 auto 10px;"></div>
            <div id="tsPreviewHeader" style="padding:6px 16px 10px; font-size:13px; color:#667781; border-bottom:1px solid #f0f2f5; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">Message Options</div>

            <button type="button" id="tsBtnView" class="touch-sheet-btn" onclick="execTouchView()"><span>👁️</span> <span id="tsBtnViewLabel">View</span></button>
            <button type="button" id="tsBtnListen" class="touch-sheet-btn" onclick="execTouchListen()"><span>🎧</span> <span>Listen Voice Note</span></button>
            <a id="tsBtnSave" href="#" class="touch-sheet-btn" onclick="document.getElementById('lcTouchActionSheet').style.display='none'" style="text-decoration:none;"><span>⬇️</span> <span>Save / Download</span></a>
            <button type="button" id="tsBtnForward" class="touch-sheet-btn" onclick="execTouchForward()"><span>↪️</span> <span>Forward</span></button>
            <button type="button" id="tsBtnStar" class="touch-sheet-btn" onclick="execTouchStar()"><span>⭐</span> <span>Star / Unstar</span></button>
            <button type="button" id="tsBtnDelete" class="touch-sheet-btn" onclick="execTouchDelete()" style="color:#ea4335; border-bottom:none;"><span>🗑️</span> <span>Delete</span></button>
        </div>
    </div>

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
                        <input type="checkbox" class="fwd-user-cb" value="<?= (int)$fc['id'] ?>" style="width:18px; height:18px; accent-color:#00a884;">
                    </label>
                <?php endforeach; ?>

                <?php if (count($fwd_groups) > 0): ?>
                    <div style="font-size:12px; font-weight:700; color:#008069; margin:12px 0 4px;">GROUPS</div>
                    <?php foreach ($fwd_groups as $fg): ?>
                        <label style="display:flex; align-items:center; justify-content:space-between; padding:9px 4px; border-bottom:1px solid #f0f2f5; cursor:pointer;">
                            <span style="font-size:14.5px; font-weight:600;">👥 <?= htmlspecialchars($fg['group_name']) ?></span>
                            <input type="checkbox" class="fwd-group-cb" value="<?= (int)$fg['id'] ?>" style="width:18px; height:18px; accent-color:#00a884;">
                        </label>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <button type="button" onclick="submitForwardMsg()" style="padding:12px; border-radius:22px; border:none; background:#00a884; color:#ffffff; font-weight:700; font-size:14.5px; cursor:pointer;">Forward Now ➤</button>
        </div>
    </div>
    <script>
        const CHAT_WITH_ID = <?php echo (int)$chat_with_id; ?>;
        var msgBox = document.getElementById("msgBox");
        if (msgBox) msgBox.scrollTop = msgBox.scrollHeight;

        let selectedBubbleData = null;
        let activeViewerMsgId = 0;
        let activeViewerIsMine = false;
        let activeViewOncePurgeId = 0;
        let pendingDeleteMsgId = 0;
        let pendingForwardMsgId = 0;

        document.addEventListener('click', function(e) {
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
                btnSave.href = 'chat.php?chat_with=' + CHAT_WITH_ID + '&download_file=1&file=' + encodeURIComponent(url);
            } else {
                btnSave.style.display = 'none';
            }

            btnFwd.style.display = isVo ? 'none' : 'flex';
            document.getElementById('lcTouchActionSheet').style.display = 'flex';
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

        function execTouchStar() {
            document.getElementById('lcTouchActionSheet').style.display = 'none';
            if (!selectedBubbleData) return;
            fetch('chat.php?chat_with=' + CHAT_WITH_ID + '&toggle_star=' + selectedBubbleData.mid + '&ajax=1')
                .then(() => { lastHtmlCache = ''; });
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
            document.getElementById('msgInput').placeholder = nextVal === '1' ? 'View Once photo/video caption...' : 'Message';
        }

        function handleDirectMediaSelected(input) {
            if (!input.files || !input.files[0]) return;
            const fd = new FormData(document.getElementById('chatForm'));
            fd.append('is_ajax', '1');
            document.getElementById('msgInput').placeholder = 'Uploading...';
            fetch('chat.php?chat_with=' + CHAT_WITH_ID, { method: 'POST', body: fd })
                .then(() => {
                    document.getElementById('isViewOnceInput').value = '0';
                    document.getElementById('voToggleBtn').classList.remove('active');
                    location.reload();
                });
        }
        function openInChatViewer(url, type, msgId, isMine, caption) {
            activeViewerMsgId = msgId;
            activeViewerIsMine = isMine;
            activeViewOncePurgeId = 0;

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
                'chat.php?chat_with=' + CHAT_WITH_ID + '&download_file=1&file=' + encodeURIComponent(url);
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
            fetch('chat.php?chat_with=' + CHAT_WITH_ID + '&open_view_once=' + msgId)
                .then(r => r.json())
                .then(data => {
                    if (!data || !data.ok || !data.url) {
                        alert('This View Once media has already been opened.');
                        return;
                    }
                    activeViewerMsgId = msgId;
                    activeViewOncePurgeId = data.is_receiver ? msgId : 0;

                    const viewer = document.getElementById('inChatMediaViewer');
                    const imgEl = document.getElementById('viewerFullImg');
                    const vidEl = document.getElementById('viewerFullVid');
                    const docEl = document.getElementById('viewerDocFrame');

                    imgEl.style.display = 'none';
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
                        imgEl.src = data.url;
                        imgEl.style.display = 'block';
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

            if (activeViewOncePurgeId > 0) {
                const pid = activeViewOncePurgeId;
                activeViewOncePurgeId = 0;
                fetch('chat.php?chat_with=' + CHAT_WITH_ID + '&purge_view_once=' + pid)
                    .finally(() => location.reload());
            }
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
            fetch('chat.php?chat_with=' + CHAT_WITH_ID + '&delete_msg=' + pendingDeleteMsgId + '&mode=' + mode + '&ajax=1')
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

            fetch('chat.php?chat_with=' + CHAT_WITH_ID, { method: 'POST', body: fd })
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

            fetch('chat.php?chat_with=' + CHAT_WITH_ID + '&ajax_load=1')
                .then(res => res.text())
                .then(html => {
                    if (html.trim() !== '' && html !== lastHtmlCache) {
                        if (lastHtmlCache !== '' && typeof playLcMessageTone === 'function') { playLcMessageTone(); }
                        lastHtmlCache = html;
                        var isAtBottom = (msgBox.scrollHeight - msgBox.scrollTop <= msgBox.clientHeight + 60);
                        msgBox.innerHTML = html;
                        const stEl = document.getElementById('liveStatusPayload');
                        if (stEl) document.getElementById('userStatusText').innerText = stEl.getAttribute('data-status');
                        if (isAtBottom) { msgBox.scrollTop = msgBox.scrollHeight; }
                    }
                });
        }, 3000);

        let mediaRecorder;
        let audioChunks = [];
        let activeMicStream = null;
        const micBtn = document.getElementById('micBtn');
        const msgInput = document.getElementById('msgInput');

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
                            msgInput.placeholder = "Message";
                            return;
                        }
                        const formData = new FormData();
                        formData.append('audio_data', audioBlob, 'voice.' + fileExt);
                        formData.append('is_ajax', '1');
                        fetch('chat.php?chat_with=' + CHAT_WITH_ID, { method: 'POST', body: formData })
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

            const vanishKey = 'lc_vanish_' + CHAT_WITH_ID;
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
                    ? '👻 Vanish Mode ON: Chat band karte hi saare messages auto-erase ho jayenge.'
                    : 'Vanish Mode OFF: Messages normal save rahenge.');
            };

            function triggerAutoErase() {
                if (!isVanishOn) return;
                const fd = new FormData();
                fd.append('auto_erase_now', '1');
                navigator.sendBeacon('chat.php?chat_with=' + CHAT_WITH_ID, fd);
            }

            window.handleChatExit = function(e) {
                if (isVanishOn) {
                    e.preventDefault();
                    const fd = new FormData();
                    fd.append('auto_erase_now', '1');
                    fetch('chat.php?chat_with=' + CHAT_WITH_ID, { method: 'POST', body: fd })
                        .finally(() => { window.location.href = 'index.php'; });
                }
            };

            window.addEventListener('pagehide', triggerAutoErase);
        })();
    </script>
<?php
if (isset($_GET['lc_accept_ci']) && isset($pdo) && isset($current_user_id)) {
    $inv_id = (int)$_GET['lc_accept_ci'];
    $st = $pdo->prepare("SELECT community_id FROM community_invites WHERE id = ? AND user_id = ?");
    $st->execute([$inv_id, $current_user_id]);
    if ($cid = (int)$st->fetchColumn()) {
        $pdo->prepare("INSERT IGNORE INTO community_members (community_id, user_id, role) VALUES (?, ?, 'member')")->execute([$cid, $current_user_id]);
        $cgAll = $pdo->prepare("SELECT id FROM community_groups WHERE community_id = ?");
        $cgAll->execute([$cid]);
        foreach ($cgAll->fetchAll(PDO::FETCH_COLUMN) as $gid) {
            $pdo->prepare("INSERT IGNORE INTO community_group_members (group_id, user_id) VALUES (?, ?)")->execute([$gid, $current_user_id]);
        }
        $pdo->prepare("DELETE FROM community_invites WHERE id = ?")->execute([$inv_id]);
        echo "<script>window.location.href='communities.php?comm_id=" . $cid . "';</script>";
        exit();
    }
}
if (isset($_GET['lc_reject_ci']) && isset($pdo) && isset($current_user_id)) {
    $inv_id = (int)$_GET['lc_reject_ci'];
    $pdo->prepare("DELETE FROM community_invites WHERE id = ? AND user_id = ?")->execute([$inv_id, $current_user_id]);
    echo "<script>window.location.href='chat.php?chat_with=" . (int)$chat_with_id . "';</script>";
    exit();
}
?>
<script>
function formatCommInviteBubbles() {
    document.querySelectorAll('.msg-bubble').forEach(b => {
        if (b.dataset.ciFormatted) return;
        const txt = b.innerText || '';
        const m = txt.match(/\[LC_COMM_INVITE:(\d+):(\d+)\]\s*(.*)/);
        if (m) {
            b.dataset.ciFormatted = '1';
            const invId = m[1];
            const cleanText = m[3];
            const isReceived = b.classList.contains('msg-received');
            let btns = '';
            if (isReceived) {
                btns = `
                    <div style="display:flex; gap:8px; margin-top:10px;">
                        <a href="chat.php?chat_with=<?= (int)($chat_with_id ?? 0) ?>&lc_reject_ci=${invId}"
                           style="flex:1; text-align:center; padding:8px; border-radius:14px; background:#fee2e2; color:#dc2626; text-decoration:none; font-weight:700; font-size:13px;">✕ Reject</a>
                        <a href="chat.php?chat_with=<?= (int)($chat_with_id ?? 0) ?>&lc_accept_ci=${invId}"
                           style="flex:1; text-align:center; padding:8px; border-radius:14px; background:#00a884; color:#ffffff; text-decoration:none; font-weight:700; font-size:13px;">✓ Accept</a>
                    </div>`;
            }
            b.innerHTML = `<div style="font-weight:600; color:#111b21;">${cleanText}</div>${btns}`;
        }
    });
}
formatCommInviteBubbles();
setInterval(formatCommInviteBubbles, 600);
</script>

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

<style>
    html body .chat-header {
        background-color: #008069 !important;
        background: #008069 !important;
        color: #ffffff !important;
        border-bottom: 1px solid #006d59 !important;
    }
    html body .chat-header .back-btn,
    html body .chat-header .user-name,
    html body .chat-header .action-icon,
    html body .chat-header .action-icon svg {
        color: #ffffff !important;
        fill: #ffffff !important;
    }
    html body .chat-header .user-status {
        color: #d9fdd3 !important;
    }
</style>
<?php if (file_exists('leafchat_attach_menu.php')) include_once 'leafchat_attach_menu.php'; ?>
<?php if (file_exists('leafchat_app_lock.php')) include_once 'leafchat_app_lock.php'; ?>
<?php if (file_exists('leafchat_languages.php')) include_once 'leafchat_languages.php'; ?>
<?php if (file_exists('leafchat_tones.php')) include_once 'leafchat_tones.php'; ?>
<?php if (file_exists('leafchat_conf_listener.php')) include_once 'leafchat_conf_listener.php'; ?>
<?php include 'leafchat_chat_menu.php'; ?>
<?php include_once 'lc_comm_popup.php'; ?>
<?php if (file_exists('leafchat_appearance.php')) include_once 'leafchat_appearance.php'; ?>
</body>
</html>
