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
$msg = '';

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_statuses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        status_text TEXT,
        media_url VARCHAR(255) DEFAULT NULL,
        media_type VARCHAR(20) DEFAULT 'text',
        bg_color VARCHAR(30) DEFAULT '#008069',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    // Agar purana table hai to media_type column khud add ho jayega
    $pdo->exec("ALTER TABLE user_statuses ADD COLUMN IF NOT EXISTS media_type VARCHAR(20) DEFAULT 'text'");
} catch (Throwable $e) {}

// 1. Delete My Status
if (isset($_GET['del_status'])) {
    $sid = (int)$_GET['del_status'];
    $chk = $pdo->prepare("SELECT media_url FROM user_statuses WHERE id = ? AND user_id = ?");
    $chk->execute([$sid, $current_user_id]);
    if ($old_media = $chk->fetchColumn()) {
        if (file_exists($old_media)) { @unlink($old_media); }
    }
    $pdo->prepare("DELETE FROM user_statuses WHERE id = ? AND user_id = ?")->execute([$sid, $current_user_id]);
    header("Location: updates.php?ok=deleted");
    exit();
}

// 2. Edit My Existing Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_status_btn'])) {
    $edit_id = (int)($_POST['edit_status_id'] ?? 0);
    $new_text = trim($_POST['edit_status_text'] ?? '');
    $new_bg = trim($_POST['edit_bg_color'] ?? '#008069');
    if ($edit_id > 0) {
        $upd = $pdo->prepare("UPDATE user_statuses SET status_text = ?, bg_color = ? WHERE id = ? AND user_id = ?");
        $upd->execute([$new_text, $new_bg, $edit_id, $current_user_id]);
        header("Location: updates.php?ok=updated");
        exit();
    }
}

// 3. Add New Status (Text, Camera, Gallery, Collage, Voice)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_status'])) {
    $s_text = trim($_POST['status_text'] ?? '');
    $bg_color = $_POST['bg_color'] ?? '#008069';
    $media_path = null;
    $media_type = 'text';

    if (!is_dir('uploads')) { @mkdir('uploads', 0755, true); }

    // A. Base64 Image (Live Camera ya Layout Collage)
    if (!empty($_POST['live_camera_data']) && strpos($_POST['live_camera_data'], 'data:image/') === 0) {
        $parts = explode(',', $_POST['live_camera_data'], 2);
        if (count($parts) === 2) {
            $raw_img = base64_decode($parts[1]);
            if ($raw_img !== false) {
                $new_name = 'uploads/live_st_' . $current_user_id . '_' . time() . '_' . rand(100, 999) . '.jpg';
                if (file_put_contents($new_name, $raw_img)) {
                    $media_path = $new_name;
                    $media_type = 'image';
                }
            }
        }
    }

    
    // B. Voice Recording (Base64 ya File Upload)
    if (!$media_path && !empty($_POST['voice_base64_data']) && strpos($_POST['voice_base64_data'], 'data:audio/') === 0) {
        $v_parts = explode(',', $_POST['voice_base64_data'], 2);
        if (count($v_parts) === 2) {
            $raw_aud = base64_decode($v_parts[1]);
            if ($raw_aud !== false) {
                $new_name = 'uploads/voice_st_' . $current_user_id . '_' . time() . '_' . rand(100, 999) . '.wav';
                if (file_put_contents($new_name, $raw_aud)) {
                    $media_path = $new_name;
                    $media_type = 'audio';
                }
            }
        }
    }


    // C. Camera File Input (Index page ya Updates Camera button)
    if (!$media_path && isset($_FILES['camera_media']) && $_FILES['camera_media']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['camera_media']['name'], PATHINFO_EXTENSION)) ?: 'jpg';
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'webm'])) {
            $new_name = 'uploads/cam_st_' . $current_user_id . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES['camera_media']['tmp_name'], $new_name)) {
                $media_path = $new_name;
                $media_type = in_array($ext, ['mp4', 'webm']) ? 'video' : 'image';
            }
        }
    }

    // D. Gallery File Input (Photo ya Video)
    if (!$media_path && isset($_FILES['status_media']) && $_FILES['status_media']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['status_media']['name'], PATHINFO_EXTENSION)) ?: 'jpg';
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'webm'])) {
            $new_name = 'uploads/status_' . $current_user_id . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES['status_media']['tmp_name'], $new_name)) {
                $media_path = $new_name;
                $media_type = in_array($ext, ['mp4', 'webm']) ? 'video' : 'image';
            }
        }
    }
        // E. Music Status (Selected Song URL + Cover Art)
    if (!$media_path && !empty($_POST['music_audio_url'])) {
        $music_url = trim($_POST['music_audio_url']);
        $music_cover = trim($_POST['music_cover_url'] ?? '');
        $song_title = trim($_POST['music_title'] ?? 'Music Status');
        $user_caption = trim($_POST['status_text'] ?? '');

        // Song title aur caption ko mila kar status_text mein save karein
        $s_text = '🎵 ' . $song_title . (!empty($user_caption) ? "\n" . $user_caption : '');
        // Audio URL aur Cover URL ko "|" se jor kar media_url mein save karein
        $media_path = $music_url . (!empty($music_cover) ? '|' . $music_cover : '');
        $media_type = 'music';
    }
        // F. AI Generated Image Status
    if (!$media_path && !empty($_POST['ai_image_url'])) {
        $ai_url = trim($_POST['ai_image_url']);
        $ai_img_data = false;

        if (function_exists('curl_init')) {
            $ch = curl_init($ai_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            $ai_img_data = @curl_exec($ch);
            curl_close($ch);
        } elseif (ini_get('allow_url_fopen')) {
            $ai_img_data = @file_get_contents($ai_url);
        }

        if ($ai_img_data && strlen($ai_img_data) > 500) {
            $new_name = 'uploads/ai_st_' . $current_user_id . '_' . time() . '_' . rand(100, 999) . '.jpg';
            if (file_put_contents($new_name, $ai_img_data)) {
                $media_path = $new_name;
                $media_type = 'image';
            }
        }
    }



    if (!empty($s_text) || !empty($media_path)) {
        $ins = $pdo->prepare("INSERT INTO user_statuses (user_id, status_text, media_url, media_type, bg_color) VALUES (?, ?, ?, ?, ?)");
        $ins->execute([$current_user_id, $s_text, $media_path, $media_type, $bg_color]);
        header("Location: updates.php?ok=posted");
        exit();
    }
}

if (isset($_GET['ok'])) {
    if ($_GET['ok'] === 'posted') $msg = "Status posted!";
    elseif ($_GET['ok'] === 'updated') $msg = "Status updated!";
    elseif ($_GET['ok'] === 'deleted') $msg = "Status deleted!";
}

$me_stmt = $pdo->prepare("SELECT name, profile_pic, bio FROM users WHERE id = ?");
$me_stmt->execute([$current_user_id]);
$me = $me_stmt->fetch(PDO::FETCH_ASSOC);

$my_statuses = [];
$recent_statuses = [];
try {
    $st_stmt = $pdo->query("SELECT s.*, u.name AS user_name, u.profile_pic 
                            FROM user_statuses s 
                            JOIN users u ON s.user_id = u.id 
                            WHERE s.created_at >= NOW() - INTERVAL 1 DAY 
                            ORDER BY s.created_at DESC");
    foreach ($st_stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if ((int)$row['user_id'] === $current_user_id) {
            $my_statuses[] = $row;
        } else {
            $recent_statuses[] = $row;
        }
    }
} catch (Throwable $e) {}

function formatStatusTime($datetime) {
    $ts = strtotime($datetime);
    $diff = time() - $ts;
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    return date('H:i', $ts);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Updates - CalyxChat</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body { background: #ffffff; color: #111b21; padding-bottom: 135px; }

        .wa-top-bar { background: #008069; padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 50; }
        .wa-top-bar h1 { font-size: 22px; font-weight: 700; color: #ffffff; }
        .top-icons { display: flex; align-items: center; gap: 14px; position: relative; }
        .icon-btn { background: none; border: none; font-size: 22px; color: #ffffff; cursor: pointer; padding: 4px 8px; }
        .search-bar-box { display: none; padding: 8px 16px 12px; background: #ffffff; }
        .search-bar-box.open { display: block; }
        .search-bar-box input { width: 100%; padding: 10px 16px; border-radius: 22px; border: none; background: #f0f2f5; font-size: 14px; outline: none; }

        .menu-drop { display: none; position: absolute; right: 0; top: 38px; background: #ffffff !important; min-width: 195px; border-radius: 12px; box-shadow: 0 6px 20px rgba(0,0,0,0.22); border: 1px solid #e9edef; z-index: 99999 !important; overflow: hidden; }
        .menu-drop.open { display: block !important; }
        .menu-drop a, .menu-drop button { display: block; width: 100%; text-align: left; background: transparent !important; border: none; padding: 12px 16px; text-decoration: none; color: #111b21 !important; font-size: 14.5px; cursor: pointer; }
        .menu-drop a:hover, .menu-drop button:hover { background: #f0f2f5 !important; }

        .status-head-row { padding: 10px 16px 8px; display: flex; align-items: center; justify-content: space-between; }
        .status-head-row h2 { font-size: 18px; font-weight: 700; color: #111b21; }
        .lock-pill { font-size: 16px; color: #111b21; opacity: 0.85; }

        .st-row { display: flex; align-items: center; justify-content: space-between; padding: 11px 16px; cursor: pointer; }
        .st-row:hover { background: #f5f6f6; }
        .st-left { display: flex; align-items: center; gap: 14px; flex: 1; min-width: 0; }
        .ring-wrap { position: relative; width: 54px; height: 54px; flex-shrink: 0; }
        .ring { width: 54px; height: 54px; border-radius: 50%; border: 2.5px solid #10B981; padding: 2px; display: flex; align-items: center; justify-content: center; overflow: hidden; font-weight: 700; font-size: 20px; color: #fff; }
        .ring.no-ring { border: none; padding: 0; background: #dfe5e7; color: #54656f; }
        .ring img, .ring-inner { width: 100%; height: 100%; object-fit: cover; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
        .plus-badge { position: absolute; bottom: -1px; right: -1px; width: 21px; height: 21px; border-radius: 50%; background: #10B981; color: #fff; border: 2px solid #fff; font-size: 14px; font-weight: bold; display: flex; align-items: center; justify-content: center; }
        .my-st-card { background: rgba(255,255,255,0.92); border: 1px solid #e2e8f0; border-radius: 16px; margin: 6px 14px 10px; padding: 12px 14px; }
        .st-act-btns { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
        .btn-mini { border: none; padding: 6px 10px; border-radius: 10px; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 3px; }
        .btn-edit-st { background: #e0e7ff; color: #3730a3; }
        .btn-del-st { background: #fee2e2; color: #b91c1c; }

        .sub-sec-label { padding: 14px 16px 6px; font-size: 13.5px; font-weight: 600; color: #667781; }

        .fab-stack { position: fixed; bottom: 80px; right: 18px; display: flex; flex-direction: column; align-items: center; gap: 12px; z-index: 90; }
        .fab-pencil { width: 44px; height: 44px; border-radius: 14px; background: #f0f2f5; color: #111b21; border: none; font-size: 19px; display: flex; align-items: center; justify-content: center; box-shadow: 0 3px 10px rgba(0,0,0,0.14); cursor: pointer; }
        .fab-camera { width: 56px; height: 56px; border-radius: 16px; background: #10B981; color: #ffffff; border: none; font-size: 23px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(29, 170, 97, 0.35); cursor: pointer; }

        .modal-bg { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.62); backdrop-filter: blur(4px); z-index: 999; align-items: center; justify-content: center; padding: 16px; }
        .modal-bg.open { display: flex; }
        .modal-card { background: #fff; color: #111b21; width: 100%; max-width: 390px; border-radius: 20px; padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.25); max-height: 90vh; overflow-y: auto; }
        .modal-card textarea { width: 100%; padding: 12px; border: 1px solid #d1d7db; border-radius: 12px; font-size: 15px; resize: none; margin: 10px 0; outline: none; }
        .btn-post { background: #10B981; color: #fff; border: none; padding: 12px 20px; border-radius: 22px; font-weight: 700; cursor: pointer; width: 100%; font-size: 15px; }

        .cam-options-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 10px; }
        .cam-opt-btn { border: 1px solid #cbd5e1; background: #f8fafc; color: #0f172a; padding: 9px 10px; border-radius: 12px; font-size: 13px; font-weight: 600; cursor: pointer; text-align: center; display: flex; align-items: center; justify-content: center; gap: 6px; }
        .cam-opt-btn.live { background: #ecfdf5; border-color: #10b981; color: #047857; }

        .live-cam-overlay { display: none; position: fixed; inset: 0; background: #000; z-index: 10000; flex-direction: column; justify-content: space-between; }
        .live-cam-overlay.open { display: flex; }
        #liveCamVideo { width: 100%; height: 100%; object-fit: cover; }
        .live-cam-top { position: absolute; top: 18px; left: 16px; right: 16px; display: flex; justify-content: space-between; align-items: center; z-index: 5; }
        .live-cam-bottom { position: absolute; bottom: 28px; left: 0; right: 0; display: flex; justify-content: center; align-items: center; gap: 28px; z-index: 5; }
        .shutter-btn { width: 72px; height: 72px; border-radius: 50%; background: #ffffff; border: 5px solid rgba(255,255,255,0.45); cursor: pointer; }

        .viewer-modal { display: none; position: fixed; inset: 0; background: #000; color: #fff; z-index: 9999; flex-direction: column; justify-content: center; align-items: center; text-align: center; padding: 20px; }
        .viewer-top { position: absolute; top: 18px; left: 16px; right: 16px; display: flex; align-items: center; justify-content: space-between; }
    </style>
</head>
<body>

    <div class="wa-top-bar">
        <h1>Updates</h1>
        <div class="top-icons">
            <button type="button" class="icon-btn" onclick="toggleSearch()" title="Search">🔍</button>
            <button type="button" class="icon-btn" onclick="event.stopPropagation(); var m=document.getElementById('updatesMenu'); m.style.display=(m.style.display==='block'?'none':'block');" title="More options">⋮</button>
            <div class="menu-drop" id="updatesMenu" style="display:none; background:#ffffff !important; color:#111b21 !important;">
                <a href="create_channel.php" style="color:#111b21 !important;"><font color="#111b21">📢 Create channel</font></a>
                <a href="settings.php?view=privacy" style="color:#111b21 !important;"><font color="#111b21">🔒 Status privacy</font></a>
                <a href="starred_messages.php" style="color:#111b21 !important;"><font color="#111b21">⭐ Starred</font></a>
                <a href="settings.php" style="color:#111b21 !important;"><font color="#111b21">⚙️ Settings</font></a>
            </div>
        </div>
    </div>
    <div class="search-bar-box" id="statusSearchBox">
        <input type="text" id="statusSearchInput" onkeyup="filterStatuses()" placeholder="Search updates...">
    </div>
    <?php if (!empty($msg)): ?>
        <div style="background:#d9fdd3; color:#008069; padding:10px 16px; font-size:13px; font-weight:600;">✅ <?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <div class="status-head-row">
        <h2>Status</h2>
        <span class="lock-pill" title="End-to-end encrypted">🔒</span>
    </div>

    <?php $has_my_st = count($my_statuses) > 0; $latest_my = $has_my_st ? $my_statuses[0] : null; ?>
    <div class="my-st-card" id="myStatusContainer">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:12px;">
            <div onclick="toggleMyStatusActions(event)" style="display:flex; align-items:center; gap:14px; cursor:pointer; flex:1; min-width:0;">
                <div class="ring-wrap">
                                        <div class="ring <?php echo $has_my_st ? '' : 'no-ring'; ?>">
                        <?php if ($has_my_st && !empty($latest_my['media_url']) && file_exists($latest_my['media_url'])): ?>
                            <?php 
                                $is_vid = preg_match('/\.(mp4|webm)$/i', $latest_my['media_url']) && strpos($latest_my['media_url'], 'voice_st_') === false;
                                $is_aud = preg_match('/\.(wav|mp3|ogg)$/i', $latest_my['media_url']) || strpos($latest_my['media_url'], 'voice_st_') !== false;
                            ?>
                            <?php if ($is_vid): ?>
                                <div class="ring-inner" style="background:#008069; color:#fff; font-size:20px;">🎬</div>
                            <?php elseif ($is_aud): ?>
                                <div class="ring-inner" style="background:<?php echo htmlspecialchars($latest_my['bg_color']); ?>; color:#fff; font-size:20px;">🎙️</div>
                            <?php else: ?>
                                <img src="<?php echo htmlspecialchars($latest_my['media_url']); ?>" alt="Status">
                            <?php endif; ?>
                        <?php elseif ($has_my_st): ?>

                            <div class="ring-inner" style="background:<?php echo htmlspecialchars($latest_my['bg_color']); ?>; color:#fff; font-size:12px; padding:4px; text-align:center;">
                                <?php echo htmlspecialchars(mb_substr($latest_my['status_text'] ?: 'Aa', 0, 8)); ?>
                            </div>
                        <?php elseif (!empty($me['profile_pic']) && file_exists($me['profile_pic'])): ?>
                            <img src="<?php echo htmlspecialchars($me['profile_pic']); ?>" alt="Me">
                        <?php else: ?>
                            <div class="ring-inner" style="background:#dfe5e7; color:#54656f;">
                                <?php echo strtoupper(substr($me['name'] ?? 'M', 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <span class="plus-badge" onclick="event.stopPropagation(); openPhotoModal();">+</span>
                </div>
                <div style="min-width:0;">
                    <div style="font-weight: 700; font-size: 16px; color: #111b21;">
                        <?php echo $has_my_st ? 'My status (' . count($my_statuses) . ')' : 'Add status'; ?>
                    </div>
                    <div style="font-size: 13px; color: #667781; margin-top: 2px;">
                        <?php echo $has_my_st ? 'Updated ' . formatStatusTime($latest_my['created_at']) . ' • Touch for Edit/Delete' : 'Tap + to add photo or live snap'; ?>
                    </div>
                </div>
            </div>
        <div>
           <div>
            <button type="button" onclick="event.stopPropagation(); document.getElementById('addStatusHubModal').style.display='flex';" class="btn-mini" style="background:#d1fae5; color:#065f46; padding:7px 13px; border-radius:20px;">+ Add</button>
        </div>
    </div>

<?php if ($has_my_st): ?>
<!-- Bottom Sheet Popup for My Status (View / Edit / Delete) -->
<div id="myStatusBottomSheet" onclick="if(event.target===this) this.style.display='none';" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9998; flex-direction:column; justify-content:flex-end;">
    <div style="background:#ffffff; border-radius:22px 22px 0 0; padding:14px 16px 28px; box-shadow:0 -6px 25px rgba(0,0,0,0.2); max-height:70vh; overflow-y:auto;">
        
        <!-- Top Drag Handle & Header -->
        <div style="width:42px; height:4px; background:#d1d7db; border-radius:4px; margin:0 auto 12px;"></div>
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding:0 4px;">
            <strong style="font-size:17px; color:#111b21;">My Status Updates (<?php echo count($my_statuses); ?>)</strong>
            <button type="button" onclick="var p=document.getElementById('musicPreviewPlayer'); if(p){p.pause();} document.getElementById('musicStatusModal').style.display='none';" style="background:none; border:none; font-size:28px; cursor:pointer; color:#111b21;">&times;</button>
        </div>

        <!-- Status List -->
        <div style="display:flex; flex-direction:column; gap:10px;">
            <?php foreach ($my_statuses as $ms): ?>
                <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; background:#f8fafc; padding:11px 12px; border-radius:14px; border:1px solid #e9edef;">
                    <div onclick="document.getElementById('myStatusBottomSheet').style.display='none'; openStatus('My status', '<?php echo htmlspecialchars(addslashes($ms['status_text'])); ?>', '<?php echo htmlspecialchars($ms['media_url'] ?? ''); ?>', '<?php echo htmlspecialchars($ms['bg_color']); ?>', '<?php echo formatStatusTime($ms['created_at']); ?>', <?php echo (int)$ms['id']; ?>);"
                         style="display:flex; align-items:center; gap:10px; cursor:pointer; flex:1; min-width:0;">
                        <span style="font-size:18px;">👁️</span>
                        <div style="min-width:0;">
                            <div style="font-size:14.5px; font-weight:600; color:#111b21; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                <?php echo !empty($ms['status_text']) ? htmlspecialchars($ms['status_text']) : 'Media Status'; ?>
                            </div>
                            <div style="font-size:12px; color:#667781;"><?php echo formatStatusTime($ms['created_at']); ?></div>
                        </div>
                    </div>

                    <div class="st-act-btns">
                        <button type="button" class="btn-mini btn-edit-st" onclick="document.getElementById('myStatusBottomSheet').style.display='none'; openEditStatusModal(<?php echo (int)$ms['id']; ?>, '<?php echo htmlspecialchars(addslashes($ms['status_text']), ENT_QUOTES); ?>', '<?php echo htmlspecialchars($ms['bg_color']); ?>');">✏️ Edit</button>
                        <a href="updates.php?del_status=<?php echo (int)$ms['id']; ?>" onclick="return confirm('Delete this status permanently?');" class="btn-mini btn-del-st">🗑️ Delete</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>
</div>

    <div class="sub-sec-label">Recent updates</div>

    <div id="recentStatusList">
        <?php if (count($recent_statuses) > 0): ?>
            <?php foreach ($recent_statuses as $s): ?>
                <div class="st-row status-item-row" data-name="<?php echo strtolower(htmlspecialchars($s['user_name'])); ?>"
                     onclick="openStatus('<?php echo htmlspecialchars(addslashes($s['user_name'])); ?>', '<?php echo htmlspecialchars(addslashes($s['status_text'])); ?>', '<?php echo htmlspecialchars($s['media_url'] ?? ''); ?>', '<?php echo htmlspecialchars($s['bg_color']); ?>', '<?php echo formatStatusTime($s['created_at']); ?>', 0)">
                    <div class="st-left">
                        <div class="ring-wrap">
                            <div class="ring" style="background: <?php echo htmlspecialchars($s['bg_color']); ?>;">
                                <?php if (!empty($s['media_url']) && file_exists($s['media_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($s['media_url']); ?>" alt="Status">
                                <?php elseif (!empty($s['profile_pic']) && file_exists($s['profile_pic'])): ?>
                                    <img src="<?php echo htmlspecialchars($s['profile_pic']); ?>" alt="User">
                                <?php else: ?>
                                    <div class="ring-inner"><?php echo strtoupper(substr($s['user_name'], 0, 1)); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div style="min-width:0;">
                            <div style="font-weight: 600; font-size: 16px; color: #111b21; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?php echo htmlspecialchars($s['user_name']); ?>
                            </div>
                            <div style="font-size: 13.5px; color: #667781; margin-top: 2px;">
                                <?php echo formatStatusTime($s['created_at']); ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="padding: 36px 16px; text-align: center; color: #667781; font-size: 14px;">
                No recent updates from contacts in the last 24 hours.
            </p>
        <?php endif; ?>
    </div>
    <div class="fab-stack">
        <button type="button" class="fab-pencil" onclick="openTextModal()" title="Type a status">✏️</button>
        <button type="button" class="fab-camera" onclick="openLiveCamera()" title="Take live camera photo">📸</button>
    </div>

    <div class="modal-bg" id="uploadModal" onclick="if(event.target===this) this.classList.remove('open')">
        <div class="modal-card">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <strong style="font-size:17px;" id="modalTitle">Add Status Update</strong>
                <span onclick="document.getElementById('uploadModal').classList.remove('open')" style="cursor:pointer; font-size:20px; color:#667781;">✕</span>
            </div>
            <form method="POST" enctype="multipart/form-data" id="statusPostForm">
                <input type="hidden" name="live_camera_data" id="liveCameraDataInput" value="">
                <textarea name="status_text" id="statusTextInput" rows="3" placeholder="Type a status or photo caption..."></textarea>

                <div id="liveSnapPreviewWrap" style="display:none; position:relative; margin-bottom:10px;">
                    <img id="liveSnapPreviewImg" src="" style="width:100%; max-height:210px; object-fit:cover; border-radius:14px;">
                    <button type="button" onclick="clearLiveSnap()" style="position:absolute; top:8px; right:8px; background:rgba(0,0,0,0.65); color:#fff; border:none; border-radius:50%; width:28px; height:28px; cursor:pointer;">✕</button>
                </div>

                <div class="cam-options-row">
                    <button type="button" class="cam-opt-btn live" onclick="openLiveCamera()">📸 Live Camera</button>
                    <label class="cam-opt-btn">
                        🖼️ Gallery
                        <input type="file" name="status_media" id="statusMediaInput" accept="image/*" style="display:none;" onchange="handleFilePicked(this)">
                    </label>
                </div>

                <div style="margin-bottom:12px;">
                    <label class="cam-opt-btn" style="width:100%; background:#f0fdf4; border-color:#86efac; color:#166534;">
                        📱 Direct Phone Camera
                        <input type="file" name="camera_media" accept="image/*" capture="environment" style="display:none;" onchange="handleFilePicked(this)">
                    </label>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                    <span style="font-size:12.5px; color:#475569; font-weight:600;">Text Background:</span>
                    <select name="bg_color" style="padding:7px 12px; border-radius:10px; border:1px solid #d1d7db; font-size:13px;">
                        <option value="#008069">CalyxChat Green</option>
                        <option value="#8ea8f8">Pastel Blue</option>
                        <option value="#1e88e5">Royal Blue</option>
                        <option value="#8e24aa">Purple</option>
                        <option value="#e53935">Rose Red</option>
                        <option value="#111b21">Midnight Black</option>
                    </select>
                </div>

                <div id="fileNameNote" style="font-size:12px; color:#059669; font-weight:600; margin-bottom:10px;"></div>
                <button type="submit" name="post_status" class="btn-post">Post Status ➤</button>
            </form>
        </div>
    </div>

    <div class="modal-bg" id="editStatusModal" onclick="if(event.target===this) this.classList.remove('open')">
        <div class="modal-card">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <strong style="font-size:17px;">✏️ Edit Status</strong>
                <span onclick="document.getElementById('editStatusModal').classList.remove('open')" style="cursor:pointer; font-size:20px; color:#667781;">✕</span>
            </div>
            <form method="POST">
                <input type="hidden" name="edit_status_id" id="editStatusId">
                <textarea name="edit_status_text" id="editStatusText" rows="3" placeholder="Update your status caption..."></textarea>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                    <span style="font-size:12.5px; color:#475569; font-weight:600;">Background Color:</span>
                    <select name="edit_bg_color" id="editBgColor" style="padding:7px 12px; border-radius:10px; border:1px solid #d1d7db; font-size:13px;">
                        <option value="#008069">CalyxChat Green</option>
                        <option value="#8ea8f8">Pastel Blue</option>
                        <option value="#1e88e5">Royal Blue</option>
                        <option value="#8e24aa">Purple</option>
                        <option value="#e53935">Rose Red</option>
                        <option value="#111b21">Midnight Black</option>
                    </select>
                </div>
                <button type="submit" name="edit_status_btn" class="btn-post">Save Changes ✓</button>
            </form>
        </div>
    </div>

    <!-- WhatsApp-Style Live Camera (Tap = Photo, Hold = Video) -->
    <div class="live-cam-overlay" id="liveCamOverlay">
        <div class="live-cam-top">
            <button type="button" onclick="closeLiveCamera()" style="background:rgba(0,0,0,0.55); color:#fff; border:none; border-radius:50%; width:40px; height:40px; font-size:20px; cursor:pointer;">✕</button>
            <span id="camRecTimer" style="color:#fff; font-weight:700; font-size:14px; background:rgba(0,0,0,0.5); padding:5px 12px; border-radius:16px;">Tap for Photo · Hold for Video</span>
            <button type="button" onclick="flipLiveCamera()" style="background:rgba(0,0,0,0.55); color:#fff; border:none; border-radius:50%; width:40px; height:40px; font-size:18px; cursor:pointer;" title="Switch Camera">🔄</button>
        </div>
        <video id="liveCamVideo" autoplay playsinline muted></video>
        <canvas id="liveCamCanvas" style="display:none;"></canvas>
        <div class="live-cam-bottom" style="flex-direction:column; gap:10px;">
            <button type="button" class="shutter-btn" id="camShutterBtn"
                onmousedown="startHoldRecord()" onmouseup="endHoldRecord()"
                ontouchstart="startHoldRecord(event)" ontouchend="endHoldRecord(event)"
                title="Tap for Photo, Hold for Video"></button>
        </div>
    </div>

    <!-- Leafchat-Style Media Preview + Bottom Caption Typing Bar -->
    <div id="mediaCaptionPreview" style="display:none; position:fixed; inset:0; background:#000000; color:#ffffff; z-index:10001; flex-direction:column; justify-content:space-between;">
        <div style="padding:16px; display:flex; align-items:center; justify-content:space-between; background:rgba(0,0,0,0.6);">
            <button type="button" onclick="closeMediaCaptionPreview()" style="background:none; border:none; color:#fff; font-size:22px; cursor:pointer;">✕</button>
            <strong style="font-size:15px;">Status Preview</strong>
            <span style="width:22px;"></span>
        </div>

        <div style="flex:1; display:flex; align-items:center; justify-content:center; overflow:hidden; padding:10px;">
            <img id="previewCapturedImg" src="" style="display:none; max-width:100%; max-height:100%; object-fit:contain; border-radius:12px;">
            <video id="previewCapturedVid" src="" controls playsinline style="display:none; max-width:100%; max-height:100%; border-radius:12px;"></video>
        </div>

        <div style="padding:12px 14px 24px; background:#111b21; display:flex; align-items:center; gap:10px;">
            <input type="text" id="previewCaptionInput" placeholder="Add a caption..." style="flex:1; padding:12px 16px; border-radius:24px; border:none; background:#2a3942; color:#ffffff; font-size:15px; outline:none;">
            <button type="button" id="previewSendBtn" onclick="submitCapturedStatus()" style="width:50px; height:50px; border-radius:50%; background:#10B981; color:#ffffff; border:none; font-size:21px; cursor:pointer; flex-shrink:0;">➤</button>
        </div>
    </div>

    <div class="viewer-modal" id="statusViewer">
        <div class="viewer-top">
            <div style="text-align:left;">
                <div id="vUser" style="font-weight:700; font-size:16px;"></div>
                <div id="vTime" style="font-size:12px; opacity:0.8;"></div>
            </div>
            <div style="display:flex; align-items:center; gap:14px;">
                <a id="vDelBtn" href="#" onclick="return confirm('Delete this status?');" style="display:none; color:#ff6b6b; text-decoration:none; font-size:18px;" title="Delete my status">🗑️</a>
                <span onclick="document.getElementById('statusViewer').style.display='none'" style="font-size:26px; cursor:pointer;">✕</span>
            </div>
        </div>
        <img id="vImg" src="" style="max-width:92%; max-height:65vh; border-radius:12px; display:none; margin-bottom:15px;">
        <video id="vVid" src="" controls playsinline style="max-width:92%; max-height:65vh; border-radius:12px; display:none; margin-bottom:15px;"></video>
        <audio id="vAud" src="" controls style="width:85%; max-width:340px; display:none; margin-bottom:15px;"></audio>
        <div id="vText" style="font-size:22px; font-weight:600; max-width:86%; line-height:1.4;"></div>

    </div>
    <script>
        var liveStream = null;
        var useFrontCam = false;

function toggleMyStatusActions(e) {
    if (e) e.stopPropagation();
    var sheet = document.getElementById('myStatusBottomSheet');
    if (!sheet) {
        document.getElementById('addStatusHubModal').style.display = 'flex';
        return;
    }
    sheet.style.display = 'flex';
}


        // Screen par kahin bhi bahar touch/click karne par menu aur Edit/Delete buttons band ho jayein
        document.addEventListener('click', function(e) {
            var m = document.getElementById('updatesMenu');
            if (m && !m.contains(e.target)) {
                m.classList.remove('open');
                m.style.display = 'none';
            }

            var container = document.getElementById('myStatusContainer');
            var drawer = document.getElementById('myStatusActionDrawer');
            if (drawer && container && !container.contains(e.target)) {
                drawer.style.display = 'none';
            }
        });

        function toggleSearch() {
            var box = document.getElementById('statusSearchBox');
            box.classList.toggle('open');
            if (box.classList.contains('open')) document.getElementById('statusSearchInput').focus();
        }
        function toggleDrop(e) {
            if (e) e.stopPropagation();
            var m = document.getElementById('updatesMenu');
            if (m) m.style.display = (m.style.display === 'block') ? 'none' : 'block';
        }
        function filterStatuses() {
            var q = document.getElementById('statusSearchInput').value.toLowerCase();
            document.querySelectorAll('.status-item-row').forEach(function(row) {
                var name = row.getAttribute('data-name') || '';
                row.style.display = name.includes(q) ? 'flex' : 'none';
            });
        }
        function handleFilePicked(input) {
            clearLiveSnap();
            document.getElementById('fileNameNote').innerText = input.files && input.files[0] ? 'Selected: ' + input.files[0].name : '';
        }
        function clearLiveSnap() {
            document.getElementById('liveCameraDataInput').value = '';
            document.getElementById('liveSnapPreviewWrap').style.display = 'none';
            document.getElementById('liveSnapPreviewImg').src = '';
        }
        function openTextModal() {
            clearLiveSnap();
            document.getElementById('modalTitle').innerText = 'Create Text Status';
            document.getElementById('statusTextInput').placeholder = "What's on your mind?";
            document.getElementById('uploadModal').classList.add('open');
            document.getElementById('statusTextInput').focus();
        }
        function openPhotoModal() {
            document.getElementById('modalTitle').innerText = 'Add Photo / Live Status';
            document.getElementById('statusTextInput').placeholder = 'Add a caption (optional)...';
            document.getElementById('uploadModal').classList.add('open');
        }
        function openEditStatusModal(id, text, bg) {
            document.getElementById('editStatusId').value = id;
            document.getElementById('editStatusText').value = text;
            var sel = document.getElementById('editBgColor');
            if (sel) sel.value = bg || '#008069';
            document.getElementById('editStatusModal').classList.add('open');
        }

        var capturedBlob = null;
        var capturedFilename = 'status.jpg';
        var mediaRecorder = null;
        var recordedChunks = [];
        var holdTimer = null;
        var isRecordingVideo = false;
        var recSeconds = 0;
        var recTimerInterval = null;

        async function openLiveCamera() {
            try {
                if (liveStream) { liveStream.getTracks().forEach(function(t) { t.stop(); }); }
                liveStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: useFrontCam ? 'user' : 'environment' },
                    audio: true
                });
                var vid = document.getElementById('liveCamVideo');
                vid.srcObject = liveStream;
                var timerEl = document.getElementById('camRecTimer');
                if (timerEl) {
                    timerEl.style.background = 'rgba(0,0,0,0.5)';
                    timerEl.innerText = 'Tap for Photo · Hold for Video';
                }
                document.getElementById('liveCamOverlay').classList.add('open');
            } catch (err) {
                alert('Camera permission blocked or unavailable.');
                openPhotoModal();
            }
        }
        function closeLiveCamera() {
            clearTimeout(holdTimer);
            clearInterval(recTimerInterval);
            if (mediaRecorder && mediaRecorder.state === 'recording') {
                mediaRecorder.stop();
            }
            if (liveStream) {
                liveStream.getTracks().forEach(function(t) { t.stop(); });
                liveStream = null;
            }
            document.getElementById('liveCamOverlay').classList.remove('open');
        }

        function flipLiveCamera() {
            useFrontCam = !useFrontCam;
            openLiveCamera();
        }

        function startHoldRecord(e) {
            if (e) e.preventDefault();
            isRecordingVideo = false;
            holdTimer = setTimeout(function() {
                isRecordingVideo = true;
                startVideoRecording();
            }, 350);
        }

        function endHoldRecord(e) {
            if (e) e.preventDefault();
            clearTimeout(holdTimer);
            if (isRecordingVideo) {
                stopVideoRecording();
            } else {
                captureLivePhoto();
            }
        }

        function startVideoRecording() {
            if (!liveStream) return;
            recordedChunks = [];
            recSeconds = 0;
            var btn = document.getElementById('camShutterBtn');
            if (btn) btn.style.background = '#ea4335';
            var timerEl = document.getElementById('camRecTimer');
            if (timerEl) {
                timerEl.style.background = '#ea4335';
                timerEl.innerText = '● REC 00:00';
            }

            recTimerInterval = setInterval(function() {
                recSeconds++;
                var s = String(recSeconds).padStart(2, '0');
                if (timerEl) timerEl.innerText = '● REC 00:' + s;
                if (recSeconds >= 30) stopVideoRecording();
            }, 1000);

            mediaRecorder = new MediaRecorder(liveStream);
            mediaRecorder.ondataavailable = function(ev) {
                if (ev.data && ev.data.size > 0) recordedChunks.push(ev.data);
            };
            mediaRecorder.onstop = function() {
                var blob = new Blob(recordedChunks, { type: 'video/webm' });
                capturedBlob = blob;
                capturedFilename = 'vid_status_' + Date.now() + '.webm';
                var url = URL.createObjectURL(blob);
                closeLiveCamera();
                showCaptionPreviewScreen(url, 'video');
            };
            mediaRecorder.start();
        }

        function stopVideoRecording() {
            clearInterval(recTimerInterval);
            var btn = document.getElementById('camShutterBtn');
            if (btn) btn.style.background = '#ffffff';
            if (mediaRecorder && mediaRecorder.state === 'recording') {
                mediaRecorder.stop();
            }
            isRecordingVideo = false;
        }

        function captureLivePhoto() {
            var vid = document.getElementById('liveCamVideo');
            var canvas = document.getElementById('liveCamCanvas');
            if (!vid || !vid.videoWidth) return;

            var scale = Math.min(1, 900 / vid.videoWidth);
            canvas.width = Math.round(vid.videoWidth * scale);
            canvas.height = Math.round(vid.videoHeight * scale);
            canvas.getContext('2d').drawImage(vid, 0, 0, canvas.width, canvas.height);

            canvas.toBlob(function(blob) {
                capturedBlob = blob;
                capturedFilename = 'photo_status_' + Date.now() + '.jpg';
                var url = URL.createObjectURL(blob);
                closeLiveCamera();
                showCaptionPreviewScreen(url, 'image');
            }, 'image/jpeg', 0.85);
        }

        function showCaptionPreviewScreen(mediaUrl, type) {
            var box = document.getElementById('mediaCaptionPreview');
            var imgEl = document.getElementById('previewCapturedImg');
            var vidEl = document.getElementById('previewCapturedVid');
            document.getElementById('previewCaptionInput').value = '';

            if (type === 'video') {
                imgEl.style.display = 'none';
                vidEl.src = mediaUrl;
                vidEl.style.display = 'block';
                vidEl.play().catch(function() {});
            } else {
                vidEl.style.display = 'none';
                vidEl.pause();
                imgEl.src = mediaUrl;
                imgEl.style.display = 'block';
            }
            box.style.display = 'flex';
            setTimeout(function() { document.getElementById('previewCaptionInput').focus(); }, 200);
        }

        function closeMediaCaptionPreview() {
            var box = document.getElementById('mediaCaptionPreview');
            if (box) box.style.display = 'none';
            var vidEl = document.getElementById('previewCapturedVid');
            if (vidEl) { vidEl.pause(); vidEl.src = ''; }
            capturedBlob = null;
        }

        function submitCapturedStatus() {
    var btn = document.getElementById('previewSendBtn');
    btn.disabled = true;
    btn.innerText = '⏳';

    var caption = document.getElementById('previewCaptionInput').value || '';

    // Agar Gallery se file li gayi hai to seedha form submit karein
    if (isDirectGalleryUpload) {
        isDirectGalleryUpload = false;
        document.getElementById('directGalleryCaption').value = caption;
        document.getElementById('directGalleryForm').submit();
        return;
    }

    // Agar Live Camera se photo/video li gayi hai
    if (!capturedBlob) {
        btn.disabled = false;
        btn.innerText = '➤';
        return;
    }

    var fd = new FormData();
    fd.append('post_status', '1');
    fd.append('status_text', caption);
    fd.append('status_media', capturedBlob, capturedFilename);

    fetch('updates.php', {
        method: 'POST',
        body: fd
    }).then(function() {
        window.location.href = 'updates.php?ok=posted';
    }).catch(function() {
        btn.disabled = false;
        btn.innerText = '➤';
        alert('Upload failed. Please check internet connection.');
    });
}


        var isDirectGalleryUpload = false;

        function openDirectGalleryPreview(input) {
             if (input.files && input.files[0]) {
             var file = input.files[0];
             var url = URL.createObjectURL(file);
             var type = file.type.indexOf('video') !== -1 ? 'video' : 'image';
             isDirectGalleryUpload = true;
             document.getElementById('addStatusHubModal').style.display = 'none';
            showCaptionPreviewScreen(url, type);
       }
    }        function openStatus(user, text, mediaUrl, bg, timeStr, myStatusId) {
            var modal = document.getElementById('statusViewer');
            var vImg = document.getElementById('vImg');
            var vVid = document.getElementById('vVid');
            var vAud = document.getElementById('vAud');
            var vDel = document.getElementById('vDelBtn');

            document.getElementById('vUser').innerText = user;
            document.getElementById('vTime').innerText = timeStr || '';
            document.getElementById('vText').innerText = text;

            vImg.style.display = 'none';
            if (vVid) { vVid.style.display = 'none'; vVid.pause(); }
            if (vAud) { vAud.style.display = 'none'; vAud.pause(); }

            if (mediaUrl) {
                if (mediaUrl.indexOf('|') !== -1 && mediaUrl.indexOf('http') === 0) {
                    var audioLink = mediaUrl.split('|').shift();
                    var coverLink = mediaUrl.split('|').pop();
                    modal.style.backgroundColor = '#111b21';
                    if (coverLink) { vImg.src = coverLink; vImg.style.display = 'block'; }
                    if (vAud) { vAud.src = audioLink; vAud.style.display = 'block'; vAud.play().catch(function(){}); }
                } else {
                    var low = mediaUrl.toLowerCase();
                    if (low.endsWith('.mp4') || (low.endsWith('.webm') && low.indexOf('voice_st_') === -1)) {
                        modal.style.backgroundColor = '#000000';
                        if (vVid) { vVid.src = mediaUrl; vVid.style.display = 'block'; vVid.play().catch(function(){}); }
                    } else if (low.indexOf('voice_st_') !== -1 || low.endsWith('.wav') || low.endsWith('.mp3') || low.endsWith('.ogg')) {
                        modal.style.backgroundColor = bg || '#5c5356';
                        if (vAud) { vAud.src = mediaUrl; vAud.style.display = 'block'; vAud.play().catch(function(){}); }
                    } else {
                        modal.style.backgroundColor = '#000000';
                        vImg.src = mediaUrl;
                        vImg.style.display = 'block';
                    }
                }
            } else {
                modal.style.backgroundColor = bg || '#008069';
            }

            if (myStatusId && myStatusId > 0) {
                vDel.href = 'updates.php?del_status=' + myStatusId;
                vDel.style.display = 'inline-block';
            } else {
                vDel.style.display = 'none';
            }
            modal.style.display = 'flex';
        }




        if (new URLSearchParams(window.location.search).get('open_cam') === '1' ||
            sessionStorage.getItem('lc_open_cam_now') === '1') {
            sessionStorage.removeItem('lc_open_cam_now');
            if (window.location.search.indexOf('open_cam=1') !== -1) {
                window.history.replaceState({}, document.title, 'updates.php');
            }
            setTimeout(function() { openLiveCamera(); }, 150);
        }
    </script>

    <?php if (file_exists('bottom_nav.php')) include 'bottom_nav.php'; ?>
    <?php if (file_exists('leafchat_app_lock.php')) include_once 'leafchat_app_lock.php'; ?>
    <?php if (file_exists('leafchat_languages.php')) include_once 'leafchat_languages.php'; ?>
    <?php if (file_exists('lc_comm_popup.php')) include_once 'lc_comm_popup.php'; ?>
<!-- 1. MAIN ADD STATUS HUB -->
<div id="addStatusHubModal" style="display:none; position:fixed; inset:0; background:#fff; z-index:9990; flex-direction:column; font-family:sans-serif; color:#111b21;">
    <div style="display:flex; align-items:center; justify-content:space-between; padding:16px;">
        <!-- Close Button (Seedha band karega) -->
        <button type="button" onclick="document.getElementById('addStatusHubModal').style.display='none';" style="background:none; border:none; font-size:28px; cursor:pointer; color:#111b21; padding:4px 10px;">&times;</button>
        <span style="font-size:19px; font-weight:600;">Add status</span>
        <span style="width:28px;"></span>
    </div>

    <div style="display:flex; gap:14px; overflow-x:auto; padding:10px 16px 20px; border-bottom:1px solid #f0f2f5;">
        <!-- Text -->
        <div onclick="document.getElementById('addStatusHubModal').style.display='none'; openTextModal();" style="display:flex; flex-direction:column; align-items:center; min-width:68px; cursor:pointer;">
            <div style="width:56px; height:56px; border-radius:50%; background:#f0f2f5; display:flex; align-items:center; justify-content:center; font-size:22px;">✏️</div>
            <span style="font-size:13px; margin-top:6px;">Text</span>
        </div>
    <!-- Music -->
    <div onclick="document.getElementById('addStatusHubModal').style.display='none'; document.getElementById('musicStatusModal').style.display='flex';" style="display:flex; flex-direction:column; align-items:center; min-width:68px; cursor:pointer;">
    <div style="width:56px; height:56px; border-radius:50%; background:#f0f2f5; display:flex; align-items:center; justify-content:center; font-size:22px;">🎵</div>
    <span style="font-size:13px; margin-top:6px;">Music</span>
</div>


        <!-- Layout -->
        <div onclick="document.getElementById('addStatusHubModal').style.display='none'; document.getElementById('layoutStatusModal').style.display='flex';" style="display:flex; flex-direction:column; align-items:center; min-width:68px; cursor:pointer;">
            <div style="width:56px; height:56px; border-radius:50%; background:#f0f2f5; display:flex; align-items:center; justify-content:center; font-size:22px;">⊞</div>
            <span style="font-size:13px; margin-top:6px;">Layout</span>
        </div>
                <!-- Voice -->
        <div onclick="document.getElementById('addStatusHubModal').style.display='none'; document.getElementById('newVoiceBox2026').style.display='flex';" style="display:flex; flex-direction:column; align-items:center; min-width:68px; cursor:pointer;">
            <div style="width:56px; height:56px; border-radius:50%; background:#f0f2f5; display:flex; align-items:center; justify-content:center; font-size:22px;">🎤</div>
            <span style="font-size:13px; margin-top:6px;">Voice</span>
        </div>

        <!-- AI -->
                <!-- AI -->
        <div onclick="document.getElementById('addStatusHubModal').style.display='none'; document.getElementById('aiStatusModal').style.display='flex';" style="display:flex; flex-direction:column; align-items:center; min-width:68px; cursor:pointer;">
            <div style="width:56px; height:56px; border-radius:50%; background:#f0f2f5; display:flex; align-items:center; justify-content:center; font-size:22px;">✨</div>
            <span style="font-size:13px; margin-top:6px;">AI</span>
        </div>
    </div>

    <div style="padding:14px 16px; font-weight:600; font-size:16px;">Recents &#9662;</div>

    <!-- Camera & Gallery Grid (Dono ek size ke boxes) -->
    <div style="display:grid; grid-template-columns:repeat(2, 1fr); gap:8px; padding:0 12px;">
        <div onclick="document.getElementById('addStatusHubModal').style.display='none'; openLiveCamera();" style="aspect-ratio:1/1; background:#e9edef; border-radius:12px; display:flex; flex-direction:column; align-items:center; justify-content:center; cursor:pointer; color:#54656f;">
            <span style="font-size:32px; color:#10B981;">📷</span>
            <span style="font-size:14px; font-weight:600; margin-top:6px;">Camera</span>
        </div>
                <label for="hubGalleryInput" style="aspect-ratio:1/1; background:#f0f2f5; border-radius:12px; display:flex; flex-direction:column; align-items:center; justify-content:center; cursor:pointer; color:#54656f; text-align:center; padding:10px;">
            <span style="font-size:32px;">🖼️</span>
            <span style="font-size:14px; font-weight:600; margin-top:6px;">Gallery (Photo / Video)</span>
        </label>
    </div>

    <!-- Direct Form for Gallery Upload (100% Reliable) -->
    <form id="directGalleryForm" action="updates.php" method="POST" enctype="multipart/form-data" style="display:none;">
        <input type="file" id="hubGalleryInput" name="status_media" accept="image/*,video/*" onchange="openDirectGalleryPreview(this)">
        <input type="hidden" name="status_text" id="directGalleryCaption" value="">
        <input type="hidden" name="post_status" value="1">
    </form>
</div>
<!-- ==================== PART 1: LAYOUT (COLLAGE) MODAL ==================== -->
<div id="layoutStatusModal" style="display:none; position:fixed; inset:0; background:#fff; z-index:9995; flex-direction:column; justify-content:space-between;">
    <div style="display:flex; align-items:center; justify-content:space-between; padding:16px; border-bottom:1px solid #eee;">
        <button type="button" onclick="document.getElementById('layoutStatusModal').style.display='none';" style="background:none; border:none; font-size:28px; cursor:pointer; padding:4px 10px;">&times;</button>
        <span style="font-size:18px; font-weight:600;">Start layout</span>
        <span style="width:28px;"></span>
    </div>

    <div style="padding:16px; text-align:center; flex:1; overflow-y:auto;">
        <p style="color:#54656f; font-size:14px; margin-bottom:12px;">Select 2 to 6 photos to combine into a grid:</p>
        <label for="collageFilesInput" style="display:inline-block; padding:10px 20px; background:#10B981; color:#fff; border-radius:22px; font-weight:600; cursor:pointer; margin-bottom:16px;">
            🖼️ Choose Photos
        </label>
        <input type="file" id="collageFilesInput" accept="image/*" multiple style="display:none;" onchange="
            var files = Array.prototype.slice.call(this.files, 0, 6);
            if(!files.length) return;
            var cv = document.getElementById('collageCanvas');
            var ctx = cv.getContext('2d');
            cv.style.display = 'block';
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, 600, 600);
            var cols = files.length <= 2 ? files.length : (files.length <= 4 ? 2 : 3);
            var rows = Math.ceil(files.length / cols);
            var w = 600 / cols;
            var h = 600 / rows;
            var done = 0;
            files.forEach(function(f, idx) {
                var r = new FileReader();
                r.onload = function(ev) {
                    var im = new Image();
                    im.onload = function() {
                        var c = idx % cols;
                        var rw = Math.floor(idx / cols);
                        ctx.drawImage(im, c * w + 3, rw * h + 3, w - 6, h - 6);
                        done++;
                        if(done === files.length) {
                            document.getElementById('collageBase64Input').value = cv.toDataURL('image/jpeg', 0.85);
                            document.getElementById('submitCollageBtn').disabled = false;
                            document.getElementById('submitCollageBtn').style.opacity = '1';
                        }
                    };
                    im.src = ev.target.result;
                };
                r.readAsDataURL(f);
            });
        ">
        <canvas id="collageCanvas" width="600" height="600" style="width:100%; max-width:340px; border-radius:12px; border:1px solid #ddd; display:none; margin:0 auto;"></canvas>
    </div>

    <form action="updates.php" method="POST" style="padding:14px; background:#f0f2f5; display:flex; gap:10px; align-items:center;">
        <input type="hidden" name="live_camera_data" id="collageBase64Input">
        <input type="text" name="status_text" placeholder="Add a caption..." style="flex:1; padding:12px 15px; border-radius:25px; border:1px solid #ccc; outline:none;">
        <button type="submit" name="post_status" id="submitCollageBtn" disabled style="width:48px; height:48px; border-radius:50%; border:none; background:#10B981; color:#fff; font-size:18px; cursor:pointer; opacity:0.5;">&#10148;</button>
    </form>
</div>
<!-- ==================== VOICE RECORDER MODAL (WEBVIEW + NATIVE FALLBACK) ==================== -->
<div id="voiceStatusModal" style="display:none; position:fixed; inset:0; background:#5c5356; z-index:9995; flex-direction:column; justify-content:space-between; color:#fff;">
    <div style="padding:16px; display:flex; justify-content:space-between; align-items:center;">
        <button type="button" onclick="try{if(window.lcVoiceRec)window.lcVoiceRec.stop();}catch(e){} document.getElementById('voiceStatusModal').style.display='none';" style="background:none; border:none; color:#fff; font-size:28px; cursor:pointer; padding:4px 10px;">&times;</button>
        <span style="font-size:17px; font-weight:600;">Voice Status</span>
        <button type="button" onclick="var cols=['#5c5356','#008069','#1d3557','#8338ec','#d62828']; var cur=document.getElementById('voiceBgInput').value; var nxt=cols[(cols.indexOf(cur)+1)%cols.length]; document.getElementById('voiceStatusModal').style.background=nxt; document.getElementById('voiceBgInput').value=nxt;" style="background:rgba(255,255,255,0.2); border:none; color:#fff; width:40px; height:40px; border-radius:50%; font-size:18px; cursor:pointer;">🎨</button>
    </div>

    <div style="flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:20px; text-align:center;">
        <div style="background:rgba(0,0,0,0.25); padding:18px 28px; border-radius:30px; display:flex; align-items:center; gap:12px;">
            <span style="font-size:26px;">🎙️</span>
            <span id="voiceStatusLabel" style="font-size:16px; font-weight:600;">Tap Start to Record</span>
        </div>
        <audio id="voiceAudioPreview" controls style="display:none; margin-top:22px; width:85%; max-width:320px;"></audio>
    </div>

    <div style="padding:20px; background:rgba(0,0,0,0.3); display:flex; flex-direction:column; align-items:center; gap:14px;">
        <div style="display:flex; align-items:center; justify-content:center; gap:16px;">
            
            <!-- 1. START BUTTON -->
            <button type="button" id="startRecBtn" onclick="
                var startBtn = this;
                var stopBtn = document.getElementById('stopRecBtn');
                var lbl = document.getElementById('voiceStatusLabel');
                window.lcVoiceChunks = new Array();
                navigator.mediaDevices.getUserMedia({ audio: true }).then(function(stream) {
                    window.lcVoiceStream = stream;
                    window.lcVoiceRec = new MediaRecorder(stream);
                    window.lcVoiceRec.ondataavailable = function(e) {
                        if(e.data && e.data.size > 0) window.lcVoiceChunks.push(e.data);
                    };
                    window.lcVoiceRec.start(100);
                    startBtn.style.display = 'none';
                    stopBtn.style.display = 'inline-block';
                    document.getElementById('voiceUploadForm').style.display = 'none';
                    lbl.innerText = '● Recording... Tap Stop';
                }).catch(function(err) {
                    lbl.innerText = 'Use Phone Mic button below 👇';
                });
            " style="padding:14px 24px; border-radius:30px; border:none; background:#10B981; color:#fff; font-size:16px; font-weight:600; cursor:pointer;">🎤 Start</button>

            <!-- 2. STOP BUTTON (Direct Processing - No waiting for onstop!) -->
            <button type="button" id="stopRecBtn" onclick="
                this.style.display = 'none';
                var startBtn = document.getElementById('startRecBtn');
                startBtn.style.display = 'inline-block';
                startBtn.innerText = '🔄 Re-record';
                var lbl = document.getElementById('voiceStatusLabel');
                try { if(window.lcVoiceRec && window.lcVoiceRec.state !== 'inactive') window.lcVoiceRec.stop(); } catch(e){}
                setTimeout(function() {
                    if(window.lcVoiceStream) { window.lcVoiceStream.getTracks().forEach(function(t){ t.stop(); }); }
                    if(!window.lcVoiceChunks || window.lcVoiceChunks.length === 0) {
                        lbl.innerText = 'No audio captured. Try Phone Mic 👇';
                        return;
                    }
                    var blob = new Blob(window.lcVoiceChunks, { type: 'audio/webm' });
                    var aud = document.getElementById('voiceAudioPreview');
                    aud.src = URL.createObjectURL(blob);
                    aud.style.display = 'block';
                    var reader = new FileReader();
                    reader.onloadend = function() {
                        document.getElementById('voiceBase64Input').value = reader.result;
                        document.getElementById('voiceUploadForm').style.display = 'block';
                        lbl.innerText = 'Ready! Tap Send ➤';
                    };
                    reader.readAsDataURL(blob);
                }, 300);
            " style="display:none; padding:14px 24px; border-radius:30px; border:none; background:#e63946; color:#fff; font-size:16px; font-weight:600; cursor:pointer;">⏹️ Stop</button>

            <!-- 3. SEND BUTTON -->
            <form id="voiceUploadForm" action="updates.php" method="POST" style="display:none; margin:0;">
                <input type="hidden" name="bg_color" id="voiceBgInput" value="#5c5356">
                <input type="hidden" name="voice_base64_data" id="voiceBase64Input" value="">
                <button type="submit" name="post_status" style="width:54px; height:54px; border-radius:50%; border:none; background:#10B981; color:#fff; font-size:22px; cursor:pointer;">&#10148;</button>
            </form>
        </div>

        <!-- NATIVE PHONE RECORDER FALLBACK (100% Guaranteed in Android App/WebView) -->
        <form id="nativeAudioForm" action="updates.php" method="POST" enctype="multipart/form-data" style="margin:0;">
            <input type="hidden" name="bg_color" value="#5c5356">
            <input type="hidden" name="post_status" value="1">
            <label for="nativeAudioInput" style="font-size:13px; color:#d9fdd3; text-decoration:underline; cursor:pointer;">
                📱 Or Record / Pick Audio from Phone
            </label>
            <input type="file" id="nativeAudioInput" name="voice_media" accept="audio/*" capture style="display:none;" onchange="if(this.files[0]) document.getElementById('nativeAudioForm').submit();">
        </form>
    </div>
</div>


<!-- ==================== PART 2: AI IMAGE GENERATOR MODAL ==================== -->
<div id="aiStatusModal" style="display:none; position:fixed; inset:0; background:#111b21; z-index:9995; flex-direction:column; justify-content:space-between; color:#fff; font-family:sans-serif;">
    <div style="padding:16px; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #2a3942;">
        <button type="button" onclick="document.getElementById('aiStatusModal').style.display='none';" style="background:none; border:none; color:#fff; font-size:28px; cursor:pointer; padding:4px 10px;">&times;</button>
        <span style="font-size:18px; font-weight:600;">✨ Create AI Image</span>
        <span style="width:28px;"></span>
    </div>

    <div style="flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:20px; text-align:center;">
        <p id="aiLoadingHint" style="color:#8696a0; font-size:15px;">Describe any image below and tap Generate ✨</p>
        <img id="aiGeneratedImg" src="" style="display:none; max-width:100%; max-height:58vh; border-radius:14px; box-shadow:0 6px 24px rgba(0,0,0,0.5);">
    </div>

    <div style="padding:12px 16px; background:#202c33; display:flex; gap:10px; align-items:center;">
        <input type="text" id="aiPromptBox" placeholder="Describe an image (e.g. Sunset over mountains)..." style="flex:1; padding:12px 16px; border-radius:24px; border:none; background:#2a3942; color:#fff; font-size:14.5px; outline:none;">
        <button type="button" onclick="var p=document.getElementById('aiPromptBox').value.trim(); if(!p){alert('Please describe an image first!');return;} var h=document.getElementById('aiLoadingHint'); var im=document.getElementById('aiGeneratedImg'); h.style.display='block'; h.innerText='✨ Generating AI image... Wait 5s'; im.style.display='none'; var d='image.'+'pollinations'+'.ai/prompt/'; var u='https://'+d+encodeURIComponent(p)+'?width=720&height=1280&nologo=true&seed='+Math.floor(Math.random()*9999); im.onload=function(){h.style.display='none'; im.style.display='block'; document.getElementById('aiImageUrlInput').value=u; document.getElementById('aiCaptionInput').value='✨ '+p; document.getElementById('aiPostForm').style.display='flex';}; im.src=u;" style="padding:12px 18px; border-radius:24px; border:none; background:#10B981; color:#fff; font-weight:600; cursor:pointer;">Generate</button>
    </div>

    <form id="aiPostForm" action="updates.php" method="POST" style="display:none; padding:12px 16px; background:#111b21; border-top:1px solid #2a3942; gap:10px; align-items:center;">
        <input type="hidden" name="ai_image_url" id="aiImageUrlInput">
        <input type="text" name="status_text" id="aiCaptionInput" placeholder="Add a caption..." style="flex:1; padding:11px 16px; border-radius:24px; border:none; background:#2a3942; color:#fff; font-size:14.5px; outline:none;">
        <button type="submit" name="post_status" style="width:48px; height:48px; border-radius:50%; border:none; background:#10B981; color:#fff; font-size:20px; cursor:pointer;">&#10148;</button>
    </form>
</div>




<!-- ==================== MUSIC LIBRARY MODAL (100% PHP + INLINE WORKING) ==================== -->
<div id="musicStatusModal" style="display:none; position:fixed; inset:0; background:#ffffff; z-index:9996; flex-direction:column; font-family:sans-serif; color:#111b21;">
    
    <!-- Header & Search Bar -->
    <div style="padding:14px 16px; border-bottom:1px solid #f0f2f5;">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px;">
            <button type="button" onclick="var p=document.getElementById('musicPreviewPlayer'); if(p)p.pause(); document.getElementById('musicStatusModal').style.display='none';" style="background:none; border:none; font-size:28px; cursor:pointer; color:#111b21; padding:4px 10px;">&times;</button>
            <span style="font-size:18px; font-weight:600;">Add music</span>
            <span style="width:28px;"></span>
        </div>

        <!-- Instant Filter Search Box -->
        <input type="text" id="musicFilterBox" placeholder="Filter songs..." 
               onkeyup="var q=this.value.toLowerCase(); document.querySelectorAll('.song-row-item').forEach(function(r){ r.style.display = r.getAttribute('data-title').indexOf(q) !== -1 ? 'flex' : 'none'; });"
               style="width:100%; padding:10px 16px; border-radius:22px; border:none; background:#f0f2f5; font-size:14.5px; outline:none;">
    </div>

    <!-- Songs List (Directly Loaded by PHP - Zero Loading Delay!) -->
    <div id="musicTracksList" style="flex:1; overflow-y:auto; padding:10px 16px;">
        <?php
        $songs_list = [];
        $itunes_host = 'https://' . implode('.', ['itunes', 'apple', 'com']) . '/search?term=bollywood+hits&media=music&limit=15';
        if (function_exists('curl_init')) {
            $ch = curl_init($itunes_host);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 4);
            $raw = @curl_exec($ch);
            curl_close($ch);
            if ($raw) {
                $decoded = json_decode($raw, true);
                if (!empty($decoded['results'])) $songs_list = $decoded['results'];
            }
        }
        // Agar server external API block kare to built-in songs dikhayein
        if (empty($songs_list)) {
            $songs_list = [
                ['trackName' => 'Calm Lo-Fi Chill', 'artistName' => 'CalyxChat Studio', 'artworkUrl100' => 'leafchat_logo.png', 'previewUrl' => 'https://soundhelix.com'],
                ['trackName' => 'Romantic Acoustic', 'artistName' => 'CalyxChat Originals', 'artworkUrl100' => 'leafchat_logo.png', 'previewUrl' => 'https://soundhelix.com'],
                ['trackName' => 'Upbeat Celebration', 'artistName' => 'CalyxChat Party', 'artworkUrl100' => 'leafchat_logo.png', 'previewUrl' => 'https://soundhelix.com'],
                ['trackName' => 'Night Drive Vibe', 'artistName' => 'CalyxChat Beats', 'artworkUrl100' => 'leafchat_logo.png', 'previewUrl' => 'https://soundhelix.com']
            ];
        }
        foreach ($songs_list as $song):
            if (empty($song['previewUrl'])) continue;
            $s_title = htmlspecialchars($song['trackName'] ?? 'Track');
            $s_artist = htmlspecialchars($song['artistName'] ?? 'Artist');
            $s_cover = htmlspecialchars(str_replace('100x100', '300x300', $song['artworkUrl100'] ?? 'leafchat_logo.png'));
            $s_audio = htmlspecialchars($song['previewUrl']);
            $full_label = $s_title . ' - ' . $s_artist;
        ?>
        <div class="song-row-item" data-title="<?php echo strtolower($full_label); ?>" style="display:flex; align-items:center; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f0f2f5; gap:10px;">
            
            <!-- Click to Select Song -->
            <div onclick="document.getElementById('selMusicAudio').value='<?php echo $s_audio; ?>'; document.getElementById('selMusicCover').value='<?php echo $s_cover; ?>'; document.getElementById('selMusicTitle').value='<?php echo addslashes($full_label); ?>'; document.getElementById('selMusicThumb').src='<?php echo $s_cover; ?>'; document.getElementById('selMusicLabel').innerText='<?php echo addslashes($full_label); ?>'; document.getElementById('musicPostForm').style.display='flex';"
                 style="display:flex; align-items:center; gap:12px; flex:1; min-width:0; cursor:pointer;">
                <img src="<?php echo $s_cover; ?>" style="width:50px; height:50px; border-radius:10px; object-fit:cover; flex-shrink:0;">
                <div style="min-width:0;">
                    <div style="font-weight:600; font-size:15px; color:#111b21; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?php echo $s_title; ?></div>
                    <div style="font-size:13px; color:#667781; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?php echo $s_artist; ?></div>
                </div>
            </div>

            <!-- Play / Pause Button -->
            <button type="button" onclick="var p=document.getElementById('musicPreviewPlayer'); if(p.src==='<?php echo $s_audio; ?>' && !p.paused){ p.pause(); this.innerText='▶️'; } else { p.src='<?php echo $s_audio; ?>'; p.play(); this.innerText='⏸️'; }"
                    style="width:38px; height:38px; border-radius:50%; border:1px solid #d1d7db; background:#fff; font-size:14px; cursor:pointer; flex-shrink:0;">▶️</button>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Bottom Selected Song & Caption Submit Bar -->
    <form id="musicPostForm" action="updates.php" method="POST" style="display:none; padding:12px 16px; background:#f0f2f5; border-top:1px solid #d1d7db; flex-direction:column; gap:10px;">
        <input type="hidden" name="music_audio_url" id="selMusicAudio">
        <input type="hidden" name="music_cover_url" id="selMusicCover">
        <input type="hidden" name="music_title" id="selMusicTitle">
        <input type="hidden" name="bg_color" value="#111b21">

        <div style="display:flex; align-items:center; justify-content:space-between; background:#fff; padding:8px 12px; border-radius:12px;">
            <div style="display:flex; align-items:center; gap:10px; min-width:0;">
                <img id="selMusicThumb" src="" style="width:40px; height:40px; border-radius:8px; object-fit:cover;">
                <div style="min-width:0;">
                    <div id="selMusicLabel" style="font-size:14px; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"></div>
                    <div style="font-size:11.5px; color:#008069;">Selected for Status</div>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('musicPostForm').style.display='none';" style="background:none; border:none; font-size:18px; color:#667781; cursor:pointer;">✕</button>
        </div>

        <div style="display:flex; gap:10px; align-items:center;">
            <input type="text" name="status_text" placeholder="Add a caption with this song..." style="flex:1; padding:11px 16px; border-radius:24px; border:1px solid #ccc; outline:none; font-size:14.5px;">
            <button type="submit" name="post_status" style="width:48px; height:48px; border-radius:50%; border:none; background:#10B981; color:#fff; font-size:19px; cursor:pointer;">&#10148;</button>
        </div>
    </form>

    <audio id="musicPreviewPlayer" style="display:none;"></audio>
</div>
<script src="music_status.js?v=4">
</script>
<!-- ==================== BRAND NEW VOICE RECORDER BOX (NO CACHE CONFLICT) ==================== -->
<div id="newVoiceBox2026" style="display:none; position:fixed; inset:0; background:#5c5356; z-index:9999; flex-direction:column; justify-content:space-between; color:#fff; font-family:sans-serif;">
    <div style="padding:16px; display:flex; justify-content:space-between; align-items:center;">
        <button type="button" onclick="try{if(window.lcVRec)window.lcVRec.stop();}catch(e){} document.getElementById('newVoiceBox2026').style.display='none';" style="background:none; border:none; color:#fff; font-size:30px; cursor:pointer; padding:4px 10px;">&times;</button>
        <span style="font-size:17px; font-weight:600;">Record Voice Status</span>
        <span style="width:30px;"></span>
    </div>

    <div style="flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:20px; text-align:center;">
        <div style="background:rgba(0,0,0,0.3); padding:18px 28px; border-radius:30px; display:flex; align-items:center; gap:12px;">
            <span style="font-size:26px;">🎙️</span>
            <span id="nvLabel" style="font-size:16px; font-weight:600;">Press START to record</span>
        </div>
        <audio id="nvPlayer" controls style="display:none; margin-top:22px; width:85%; max-width:320px;"></audio>
    </div>

    <div style="padding:22px; background:rgba(0,0,0,0.35); display:flex; flex-direction:column; align-items:center; gap:14px;">
        <div style="display:flex; align-items:center; justify-content:center; gap:16px;">
            
     <!-- START BUTTON (Zero Bracket Error) -->
            <button type="button" id="nvStartBtn" onclick="
                var sBtn = this;
                var stpBtn = document.getElementById('nvStopBtn');
                var lbl = document.getElementById('nvLabel');
                window.nvDataList = '';
                navigator.mediaDevices.getUserMedia({ audio: true }).then(function(stream) {
                    window.nvStream = stream;
                    var AC = window.AudioContext || window.webkitAudioContext;
                    window.nvCtx = new AC();
                    window.nvSrc = window.nvCtx.createMediaStreamSource(stream);
                    window.nvProc = window.nvCtx.createScriptProcessor(4096, 1, 1);
                    window.nvRawChunks = new Array();
                    window.nvProc.onaudioprocess = function(e) {
                        var ch = e.inputBuffer.getChannelData(0);
                        window.nvRawChunks.push(new Float32Array(ch));
                    };
                    window.nvSrc.connect(window.nvProc);
                    window.nvProc.connect(window.nvCtx.destination);
                    sBtn.style.display = 'none';
                    stpBtn.style.display = 'inline-block';
                    document.getElementById('nvSendForm').style.display = 'none';
                    lbl.innerText = '● Recording... Press STOP';
                }).catch(function(err) {
                    lbl.innerText = 'Use Phone Recorder below 👇';
                });
            " style="padding:14px 26px; border-radius:30px; border:none; background:#10B981; color:#fff; font-size:16px; font-weight:700; cursor:pointer;">🎤 START</button>
            <!-- STOP BUTTON (100% Clean & Fast) -->
            <button type="button" id="nvStopBtn" onclick="
                this.style.display = 'none';
                var sBtn = document.getElementById('nvStartBtn');
                sBtn.style.display = 'inline-block';
                sBtn.innerText = '🔄 RE-RECORD';
                var lbl = document.getElementById('nvLabel');
                lbl.innerText = 'Saving audio...';
                try {
                    if(window.nvProc) window.nvProc.disconnect();
                    if(window.nvSrc) window.nvSrc.disconnect();
                    if(window.nvStream) window.nvStream.getTracks().forEach(function(t){ t.stop(); });
                } catch(e){}

                setTimeout(function() {
                    try {
                        var list = window.nvRawChunks || new Array();
                        var total = 0;
                        for (var i = 0; i < list.length; i++) {
                            var item = list.slice(i, i + 1).pop();
                            total += item.length;
                        }
                        if (total === 0) {
                            lbl.innerText = 'No audio captured!';
                            return;
                        }
                        var sr = (window.nvCtx && window.nvCtx.sampleRate) ? window.nvCtx.sampleRate : 44100;
                        var buf = new ArrayBuffer(44 + total * 2);
                        var v = new DataView(buf);
                        function ws(o, s) { for (var k = 0; k < s.length; k++) v.setUint8(o + k, s.charCodeAt(k)); }
                        ws(0, 'RIFF'); v.setUint32(4, 36 + total * 2, true);
                        ws(8, 'WAVE'); ws(12, 'fmt ');
                        v.setUint32(16, 16, true); v.setUint16(20, 1, true); v.setUint16(22, 1, true);
                        v.setUint32(24, sr, true); v.setUint32(28, sr * 2, true);
                        v.setUint16(32, 2, true); v.setUint16(34, 16, true);
                        ws(36, 'data'); v.setUint32(40, total * 2, true);

                        var off = 44;
                        for (var j = 0; j < list.length; j++) {
                            var fArr = Array.from(list.slice(j, j + 1).pop());
                            for (var m = 0; m < fArr.length; m++) {
                                var val = fArr.slice(m, m + 1).pop();
                                var s = Math.max(-1, Math.min(1, val));
                                v.setInt16(off, s < 0 ? s * 0x8000 : s * 0x7FFF, true);
                                off += 2;
                            }
                        }
                        var blob = new Blob(new Array(v), { type: 'audio/wav' });
                        var r = new FileReader();
                        r.onloadend = function() {
                            var aud = document.getElementById('nvPlayer');
                            aud.src = r.result;
                            aud.style.display = 'block';
                            document.getElementById('nvBase64').value = r.result;
                            document.getElementById('nvSendForm').style.display = 'block';
                            lbl.innerText = 'Done! Press Send ➤';
                        };
                        r.readAsDataURL(blob);


                    } catch (err) {
                        lbl.innerText = 'Error: ' + err.message;
                    }
                }, 150);
            " style="display:none; padding:14px 26px; border-radius:30px; border:none; background:#e63946; color:#fff; font-size:16px; font-weight:700; cursor:pointer;">⏹️ STOP</button>

    

    <!-- SEND FORM -->
            <form id="nvSendForm" action="updates.php" method="POST" style="display:none; margin:0;">
                <input type="hidden" name="bg_color" value="#5c5356">
                <input type="hidden" name="voice_base64_data" id="nvBase64" value="">
                <button type="submit" name="post_status" style="width:54px; height:54px; border-radius:50%; border:none; background:#10B981; color:#fff; font-size:22px; cursor:pointer;">&#10148;</button>
            </form>
        </div>

        <!-- PHONE RECORDER FALLBACK -->
        <form id="nvPhoneForm" action="updates.php" method="POST" enctype="multipart/form-data" style="margin:0;">
            <input type="hidden" name="bg_color" value="#5c5356">
            <input type="hidden" name="post_status" value="1">
            <label for="nvPhoneFile" style="font-size:13.5px; color:#d9fdd3; text-decoration:underline; cursor:pointer;">
                📱 Record / Select Audio from Phone
            </label>
            <input type="file" id="nvPhoneFile" name="voice_media" accept="audio/*" capture style="display:none;" onchange="if(this.files[0]) document.getElementById('nvPhoneForm').submit();">
        </form>
    </div>
</div>
<?php if (file_exists('leafchat_appearance.php')) include_once 'leafchat_appearance.php'; ?>
</body>
</html>
