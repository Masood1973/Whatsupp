<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Agar koi purana link ?view=privacy khole to seedha privacy_settings.php par bhej dein
if (isset($_GET['view']) && $_GET['view'] === 'privacy') {
    header("Location: privacy_settings.php");
    exit();
}

$current_user_id = (int)$_SESSION['user_id'];
$toast_msg = '';

try { $pdo->exec("ALTER TABLE users ADD COLUMN username VARCHAR(60) DEFAULT NULL"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE users ADD COLUMN status_note VARCHAR(120) DEFAULT 'Song on repeat? 🎵'"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE users ADD COLUMN profile_pic VARCHAR(255) DEFAULT NULL"); } catch (Throwable $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile_btn'])) {
    $new_name = trim($_POST['name'] ?? '');
    $new_user = preg_replace('/[^a-zA-Z0-9_.]/', '', trim($_POST['username'] ?? ''));
    $new_bio = trim($_POST['bio'] ?? '');
    $new_note = trim($_POST['status_note'] ?? '');

    if ($new_name !== '') {
        $pdo->prepare("UPDATE users SET name = ?, username = ?, bio = ?, status_note = ? WHERE id = ?")
            ->execute([$new_name, $new_user, $new_bio, $new_note, $current_user_id]);
    }

    if (!is_dir('uploads')) { @mkdir('uploads', 0755, true); }

    if (!empty($_POST['avatar_base64']) && strpos($_POST['avatar_base64'], 'data:image/') === 0) {
        $parts = explode(',', $_POST['avatar_base64'], 2);
        if (count($parts) === 2) {
            $raw = base64_decode($parts[1]);
            if ($raw !== false) {
                $dest = 'uploads/avatar_' . $current_user_id . '_' . time() . '.jpg';
                if (file_put_contents($dest, $raw)) {
                    $pdo->prepare("UPDATE users SET profile_pic = ? WHERE id = ?")->execute([$dest, $current_user_id]);
                }
            }
        }
    } elseif (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $dest = 'uploads/avatar_' . $current_user_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $dest)) {
                $pdo->prepare("UPDATE users SET profile_pic = ? WHERE id = ?")->execute([$dest, $current_user_id]);
            }
        }
    }

    header("Location: settings.php?saved=1");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_feedback_btn'])) {
    header("Location: settings.php?feedback=1");
    exit();
}

if (isset($_GET['saved'])) $toast_msg = "Profile updated successfully!";
if (isset($_GET['feedback'])) $toast_msg = "Thank you! Your feedback has been sent.";

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$current_user_id]);
$me = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$me) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$display_name = $me['name'] ?? 'CalyxChat User';
$handle = !empty($me['username']) ? '@' . $me['username'] : '@' . strtolower(preg_replace('/\s+/', '', $display_name)) . $current_user_id;
$status_note = !empty($me['status_note']) ? $me['status_note'] : 'Song on repeat? 🎵';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - CalyxChat</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        html, body { background: #ffffff; color: #111b21; padding-bottom: 40px; }
        .st-top-bar { position: sticky; top: 0; z-index: 50; background: var(--lc-accent, #008069) !important; color: #ffffff !important; padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; gap: 10px; border-bottom: 1px solid rgba(0,0,0,0.12); }
        .st-top-left { display: flex; align-items: center; gap: 16px; min-width: 0; flex: 1; }
        .st-back {text-decoration: none;color: #ffffff !important;display: inline-flex;align-items: center;justify-content: center;width: 24px;height: 24px;flex-shrink: 0;}
        .st-back svg {width: 24px !important;height: 24px !important;fill: none !important;stroke: #ffffff !important;stroke-width: 2.2px !important;stroke-linecap: round !important;stroke-linejoin: round !important;}
        .st-top-name { font-size: 20px; font-weight: 600; color: #ffffff !important; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .st-top-icons { display: flex; align-items: center; gap: 14px; flex-shrink: 0; }
        .st-icon-btn { background: none; border: none; font-size: 19px; cursor: pointer; color: #ffffff !important; padding: 4px; display: flex; align-items: center; text-decoration: none; }
        .st-search-wrap { display: none; padding: 8px 16px 12px; background: #ffffff; border-bottom: 1px solid #f1f5f9; }
        .st-search-wrap.open { display: block; }
        .st-search-wrap input { width: 100%; padding: 10px 16px; border-radius: 22px; border: none; background: #f0f2f5; font-size: 14.5px; outline: none; }

        .profile-hero { text-align: center; padding: 20px 16px 18px; border-bottom: 1px solid #f1f5f9; background: #ffffff; }
        .status-bubble-pill { display: inline-block; background: #f8fafc; border: 1px solid #e2e8f0; color: #475569; font-size: 13px; font-weight: 500; padding: 6px 16px; border-radius: 20px; margin-bottom: -10px; position: relative; z-index: 2; box-shadow: 0 2px 8px rgba(0,0,0,0.05); cursor: pointer; }
        .hero-avatar-wrap { width: 96px; height: 96px; border-radius: 50%; margin: 0 auto 12px; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 38px; font-weight: 700; color: #475569; overflow: hidden; border: 3px solid #ffffff; box-shadow: 0 4px 14px rgba(0,0,0,0.1); cursor: pointer; }
        .hero-avatar-wrap img { width: 100%; height: 100%; object-fit: cover; }
        .hero-fullname { font-size: 22px; font-weight: 700; color: #111b21; margin-bottom: 2px; }
        .hero-handle { font-size: 14px; color: #667781; margin-bottom: 8px; }
        .hero-linked-note { font-size: 12.5px; color: #667781; }

        .st-list { padding: 6px 0; background: #ffffff; }
        .setting-item { display: flex; align-items: center; gap: 18px; padding: 15px 20px; text-decoration: none; color: #111b21; cursor: pointer; transition: background 0.15s; }
        .setting-item:hover { background: #f8fafc; }
        .st-row-ico { font-size: 21px; width: 26px; text-align: center; color: #54656f; flex-shrink: 0; }
        .st-row-text { flex: 1; min-width: 0; }
        .st-row-title { font-size: 16px; font-weight: 500; color: #111b21; }
        .st-row-sub { font-size: 13px; color: #667781; margin-top: 2px; }

        .eco-section { padding: 16px 20px 10px; border-top: 1px solid #f1f5f9; margin-top: 6px; background: #ffffff; }
        .eco-label { font-size: 13px; font-weight: 600; color: #667781; margin-bottom: 14px; }
        .eco-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; text-align: center; }
        .eco-btn { text-decoration: none; color: #111b21; display: flex; flex-direction: column; align-items: center; gap: 6px; font-size: 12px; font-weight: 500; }
        .eco-circle { width: 44px; height: 44px; border-radius: 50%; background: #f1f5f9; display: flex; align-items: center; justify-content: center; font-size: 20px; }

        .lc-st-modal { display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.65); z-index: 999999; align-items: center; justify-content: center; padding: 16px; }
        .lc-st-card { background: #ffffff; color: #111b21; border-radius: 22px; width: 100%; max-width: 375px; padding: 22px; box-shadow: 0 18px 45px rgba(0,0,0,0.25); max-height: 88vh; overflow-y: auto; }
        .lc-st-inp { width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 12px; font-size: 14.5px; margin-bottom: 10px; outline: none; }
        .lc-st-btn { width: 100%; padding: 12px; border: none; border-radius: 22px; background: #10B981; color: #ffffff; font-size: 14.5px; font-weight: 700; cursor: pointer; }
    </style>


</head>
<body>
<?php if (isset($_GET['edit'])): ?>
 <div class="st-top-bar">
    <div class="st-top-left">
        <a href="settings.php" class="st-back">
            <svg width="24" height="24" viewBox="0 0 24 24"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
        </a>
        <div class="st-top-name">Edit Profile</div>
    </div>
</div>


    <div style="padding:20px 18px; max-width:440px; margin:0 auto;">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="avatar_base64" id="avatarBase64Inp" value="">

            <div style="text-align:center; background:#f8fafc; padding:18px; border-radius:20px; border:1px solid #e2e8f0; margin-bottom:16px;">
                <img id="editAvatarPreview" src="<?= (!empty($me['profile_pic']) && file_exists($me['profile_pic'])) ? htmlspecialchars($me['profile_pic']) : '' ?>" style="width:92px; height:92px; border-radius:50%; object-fit:cover; background:#e2e8f0; margin:0 auto 12px; border:3px solid #10B981; display:<?= (!empty($me['profile_pic']) && file_exists($me['profile_pic'])) ? 'block' : 'none' ?>;">
                <div style="font-size:13px; font-weight:700; color:#334155; margin-bottom:8px;">📷 Choose New Profile Photo</div>
                <input type="file" name="profile_pic" accept="image/*" onchange="compressAndPreviewAvatar(this)" style="width:100%; padding:10px; background:#ffffff; border:1px solid #cbd5e1; border-radius:12px; font-size:14px;">
                <button type="button" onclick="removeProfilePicture()" style="background:#ffebee; color:#d32f2f; border:1px solid #ffcdd2; padding:8px 14px; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer; margin-top:8px;">
                🗑️ Remove Profile Photo</button>                         
                <div id="avatarPickStatus" style="font-size:12px; color:#059669; font-weight:600; margin-top:6px;"></div>
            </div>

            <label style="font-size:12.5px; font-weight:700; color:#475569; display:block; margin-bottom:4px;">Full Name</label>
            <input type="text" name="name" value="<?= htmlspecialchars($display_name) ?>" required class="lc-st-inp">

            <label style="font-size:12.5px; font-weight:700; color:#475569; display:block; margin-bottom:4px;">Username (without @)</label>
            <input type="text" name="username" value="<?= htmlspecialchars($me['username'] ?? '') ?>" placeholder="e.g. tahirkhan" class="lc-st-inp">

            <label style="font-size:12.5px; font-weight:700; color:#475569; display:block; margin-bottom:4px;">Status Bubble Note</label>
            <input type="text" name="status_note" value="<?= htmlspecialchars($status_note) ?>" placeholder="Song on repeat? 🎵" class="lc-st-inp">

            <label style="font-size:12.5px; font-weight:700; color:#475569; display:block; margin-bottom:4px;">About / Bio</label>
            <input type="text" name="bio" value="<?= htmlspecialchars($me['bio'] ?? '') ?>" placeholder="Hey there! I am using LeafChat." class="lc-st-inp">

            <button type="submit" name="save_profile_btn" class="lc-st-btn" style="margin-top:8px;">Save Profile ✓</button>
        </form>
    </div>

    <script>
    function removeProfilePicture() {
    if (!confirm('Kya aap waqai apni profile photo remove karna chahte hain?')) return;

    fetch('remove_profile_pic.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=remove'
    })
    .then(res => res.text())
    .then(data => {
        if (data.trim() === 'success') {
            // Screen par maujood profile image ko default avatar par reset karein
            var imgs = document.querySelectorAll('#profilePreviewImg, .my-profile-pic, .profile-avatar');
            imgs.forEach(function(img) {
                img.src = 'default_avatar.png'; // Apni default image ka naam likhein
            });
            alert('Profile photo remove ho gayi!');
        } else {
            alert('Error: ' + data);
        }
    })
    .catch(() => alert('Network error!'));
}

    function compressAndPreviewAvatar(input) {
        if (!input.files || !input.files[0]) return;
        document.getElementById('avatarPickStatus').innerText = '⏳ Preparing photo...';
        var reader = new FileReader();
        reader.onload = function(e) {
            var img = new Image();
            img.onload = function() {
                var canvas = document.createElement('canvas');
                var scale = Math.min(1, 500 / img.width);
                canvas.width = img.width * scale;
                canvas.height = img.height * scale;
                canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
                var dataUrl = canvas.toDataURL('image/jpeg', 0.85);
                document.getElementById('avatarBase64Inp').value = dataUrl;
                var prev = document.getElementById('editAvatarPreview');
                prev.src = dataUrl;
                prev.style.display = 'block';
                document.getElementById('avatarPickStatus').innerText = '✅ Photo ready! Tap Save Profile below.';
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
    </script>
</body>
</html>
<?php exit(); endif; ?>

    <div class="st-top-bar">
        <div class="st-top-left">
            <a href="index.php" class="st-back">
                <svg width="24" height="24" viewBox="0 0 24 24"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
            </a>
            <div class="st-top-name"><?= htmlspecialchars($display_name) ?></div>
        </div>

        <div class="st-top-icons">
            <button type="button" class="st-icon-btn" onclick="toggleStSearch()" title="Search settings">🔍</button>
            <button type="button" class="st-icon-btn" onclick="openStModal('qrModal')" title="My QR Code">📲</button>
            <a href="settings.php?edit=1" class="st-icon-btn" title="Edit Profile">✏️</a>
        </div>
    </div>

    <div class="st-search-wrap" id="stSearchWrap">
        <input type="text" id="stSearchInp" onkeyup="filterSettingsRows(this.value)" placeholder="Search settings...">
    </div>

    <?php if (!empty($toast_msg)): ?>
        <div style="background:#d1fae5; color:#065f46; padding:10px 16px; font-size:13.5px; font-weight:600; text-align:center;">✅ <?= htmlspecialchars($toast_msg) ?></div>
    <?php endif; ?>

    <div class="profile-hero">
        <div class="status-bubble-pill" onclick="window.location.href='settings.php?edit=1'"><?= htmlspecialchars($status_note) ?></div>
        <div class="hero-avatar-wrap" onclick="window.location.href='settings.php?edit=1'">
            <?php if (!empty($me['profile_pic']) && file_exists($me['profile_pic'])): ?>
                <img src="<?= htmlspecialchars($me['profile_pic']) ?>" alt="Profile">
            <?php else: ?>
                <?= strtoupper(substr($display_name, 0, 1)) ?>
            <?php endif; ?>
        </div>
        <div class="hero-fullname"><?= htmlspecialchars($display_name) ?></div>
        <div class="hero-handle"><?= htmlspecialchars($handle) ?></div>
        <div class="hero-linked-note"><?= htmlspecialchars($me['bio'] ?: 'Hey there! I am using LeafChat.') ?></div>
    </div>

        <div style="margin-top: 12px;">
            <button type="button" onclick="openQuickAccountSwitcher()" style="display:inline-flex; align-items:center; gap:7px; background:#d8fdd2; color:#005c4b; border:none; padding:7px 16px; border-radius:20px; font-size:13px; font-weight:700; cursor:pointer; box-shadow:0 2px 6px rgba(0,0,0,0.06);">
                <span style="font-size:15px;">⇄</span>
                <span>Switch Account</span>
            </button>
        </div>


    <div class="st-list" id="settingsList">
        <a href="account_settings.php" class="setting-item" data-search="account security log out phone email">
            <div class="st-row-ico">🔑</div>
            <div class="st-row-text">
                <div class="st-row-title">Account</div>
                <div class="st-row-sub">Security notifications, change number, log out</div>
            </div>
        </a>

        <a href="privacy_settings.php" class="setting-item" data-search="privacy blocked accounts disappearing messages app lock">
            <div class="st-row-ico">🔒</div>
            <div class="st-row-text">
                <div class="st-row-title">Privacy</div>
                <div class="st-row-sub">Blocked accounts, disappearing messages, app lock</div>
            </div>
        </a>

        <a href="lists_settings.php" class="setting-item" data-search="lists manage people and groups">
            <div class="st-row-ico">📋</div>
            <div class="st-row-text">
                <div class="st-row-title">Lists</div>
                <div class="st-row-sub">Manage people and groups</div>
            </div>
        </a>

            <a href="chats_settings.php" class="setting-item" data-search="chats chat history backup starred">
            <div class="st-row-ico">💬</div>
            <div class="st-row-text">
                <div class="st-row-title">Chats</div>
                <div class="st-row-sub">Theme, wallpapers, chat history</div>
            </div>
        </a>

        <div class="setting-item" data-search="appearance chat theme app icon wallpaper background" onclick="openLeafChatAppearance()">
            <div class="st-row-ico">🎨</div>
            <div class="st-row-text">
                <div class="st-row-title">Appearance</div>
                <div class="st-row-sub">Default chat theme, app icon, app theme</div>
            </div>
        </div>

<div class="setting-item" data-search="notifications message group call tones" onclick="var el=document.getElementById('lcNotificationsFullScreen'); if(el){el.style.display='flex'; if(typeof syncLcNotifLabels==='function')syncLcNotifLabels();} else {alert('File include nahi hui!');}">
    <div class="st-row-ico">🔔</div>
    <div class="st-row-text">
        <div class="st-row-title">Notifications</div>
        <div class="st-row-sub">Message, group &amp; call tones</div>
    </div>
</div>




        <a href="storage_settings.php" class="setting-item" data-search="storage and data network usage auto download">
            <div class="st-row-ico">🔄</div>
            <div class="st-row-text">
                <div class="st-row-title">Storage and data</div>
                <div class="st-row-sub">Network usage, auto-download</div>
            </div>
        </a>


        <div class="setting-item" data-search="accessibility increase contrast animation" onclick="openStModal('accessModal')">
            <div class="st-row-ico">♿</div>
            <div class="st-row-text">
                <div class="st-row-title">Accessibility</div>
                <div class="st-row-sub">Increase contrast, larger text</div>
            </div>
        </div>

        <div class="setting-item" data-search="app language urdu arabic hindi translate 64 languages" onclick="if(window.openLeafChatLanguages){openLeafChatLanguages();}">
            <div class="st-row-ico">🌐</div>
            <div class="st-row-text">
                <div class="st-row-title">App language</div>
                <div class="st-row-sub" id="currentAppLangSub">64 languages supported</div>
            </div>
        </div>
        <div class="setting-item" data-search="help center contact us privacy policy" onclick="openStModal('helpModal')">
            <div class="st-row-ico">❓</div>
            <div class="st-row-text">
                <div class="st-row-title">Help</div>
                <div class="st-row-sub">Help Center, contact us, privacy policy</div>
            </div>
        </div>

        <div class="setting-item" data-search="send feedback report technical issues" onclick="openStModal('feedbackModal')">
            <div class="st-row-ico">🐞</div>
            <div class="st-row-text">
                <div class="st-row-title">Send feedback</div>
                <div class="st-row-sub">Report technical issues</div>
            </div>
        </div>

        <div class="setting-item" data-search="invite a friend share link" onclick="inviteLeafChatFriend()">
            <div class="st-row-ico">👥</div>
            <div class="st-row-text">
                <div class="st-row-title">Invite a friend</div>
                <div class="st-row-sub">Share CalyxChat with friends</div>
            </div>
        </div>

        <div class="setting-item" data-search="early access to features beta program" onclick="openStModal('betaModal')">
            <div class="st-row-ico">🧪</div>
            <div class="st-row-text">
                <div class="st-row-title">Early access to features</div>
                <div class="st-row-sub">Join the beta program</div>
            </div>
        </div>
    </div>

    <div class="eco-section">
        <div class="eco-label">More in CalyxChat</div>
        <div class="eco-grid">
            <a href="leafchat_ai.php" class="eco-btn"><div class="eco-circle">✨</div><span>CalyxChat AI</span></a>
            <a href="updates.php" class="eco-btn"><div class="eco-circle">⭕</div><span>Updates</span></a>
            <a href="communities.php" class="eco-btn"><div class="eco-circle">👥</div><span>Communities</span></a>
            <a href="calls.php" class="eco-btn"><div class="eco-circle">📞</div><span>Calls</span></a>
        </div>
    </div>

    <div id="qrModal" class="lc-st-modal" onclick="if(event.target===this) this.style.display='none'">
        <div class="lc-st-card" style="text-align:center;">
            <strong style="font-size:17px; display:block; margin-bottom:8px;">My CalyxChat QR Code</strong>
            <p style="font-size:13px; color:#059669; font-weight:600; margin-bottom:14px;"><?= htmlspecialchars($handle) ?></p>
            <button type="button" onclick="inviteLeafChatFriend()" class="lc-st-btn">📤 Share Invite Link</button>
        </div>
    </div>

    <div id="chatsModal" class="lc-st-modal" onclick="if(event.target===this) this.style.display='none'">
        <div class="lc-st-card">
            <strong style="font-size:17px; display:block; margin-bottom:12px;">💬 Chats &amp; History</strong>
            <a href="starred_messages.php" class="lc-st-btn" style="display:block; text-align:center; text-decoration:none; background:#f59e0b; margin-bottom:10px;">⭐ Starred Messages</a>
            <button type="button" onclick="closeStModal('chatsModal')" class="lc-st-btn">Done</button>
        </div>
    </div>

    <div id="notifModal" class="lc-st-modal" onclick="if(event.target===this) this.style.display='none'"><div class="lc-st-card"><strong>🔔 Notifications</strong><p style="font-size:13.5px; color:#475569; margin:12px 0;">In-app message and incoming call ringtones are active.</p><button type="button" onclick="closeStModal('notifModal')" class="lc-st-btn">Done</button></div></div>
    <div id="storageModal" class="lc-st-modal" onclick="if(event.target===this) this.style.display='none'"><div class="lc-st-card"><strong>🔄 Storage and Data</strong><p style="font-size:13.5px; color:#475569; margin:12px 0;">Photos, voice notes, and documents auto-load over Wi-Fi and Mobile Data.</p><button type="button" onclick="closeStModal('storageModal')" class="lc-st-btn">Done</button></div></div>
    <div id="accessModal" class="lc-st-modal" onclick="if(event.target===this) this.style.display='none'"><div class="lc-st-card"><strong>♿ Accessibility</strong><p style="font-size:13.5px; color:#475569; margin:12px 0;">High-contrast readable cards and scalable system fonts are enabled.</p><button type="button" onclick="closeStModal('accessModal')" class="lc-st-btn">Done</button></div></div>
    <div id="helpModal" class="lc-st-modal" onclick="if(event.target===this) this.style.display='none'"><div class="lc-st-card"><strong>❓ CalyxChat Help</strong><p style="font-size:13.5px; color:#475569; margin:12px 0;">Need assistance? Use CalyxChat AI or Send Feedback anytime.</p><button type="button" onclick="closeStModal('helpModal')" class="lc-st-btn">Close</button></div></div>
    <div id="betaModal" class="lc-st-modal" onclick="if(event.target===this) this.style.display='none'"><div class="lc-st-card"><strong>🧪 CalyxChat Beta Program</strong><p style="font-size:13.5px; color:#475569; margin:12px 0;">You already have early access to CalyxChat AI, Fingerprint Lock, and Custom Themes!</p><button type="button" onclick="closeStModal('betaModal')" class="lc-st-btn">Awesome!</button></div></div>

    <div id="feedbackModal" class="lc-st-modal" onclick="if(event.target===this) this.style.display='none'">
        <div class="lc-st-card">
            <strong style="font-size:17px; display:block; margin-bottom:10px;">🐞 Send Feedback</strong>
            <form method="POST">
                <textarea name="feedback_text" rows="4" required placeholder="Describe any bug or feature suggestion..." style="width:100%; padding:11px; border:1px solid #cbd5e1; border-radius:12px; font-size:14px; margin-bottom:12px; outline:none;"></textarea>
                <button type="submit" name="send_feedback_btn" class="lc-st-btn">Submit Feedback ➤</button>
            </form>
        </div>
    </div>

    <script>
        function openStModal(id) { var el = document.getElementById(id); if (el) el.style.display = 'flex'; }
        function closeStModal(id) { var el = document.getElementById(id); if (el) el.style.display = 'none'; }
        function toggleStSearch() {
            var w = document.getElementById('stSearchWrap');
            w.classList.toggle('open');
            if (w.classList.contains('open')) document.getElementById('stSearchInp').focus();
        }
        function filterSettingsRows(q) {
            q = q.toLowerCase();
            document.querySelectorAll('.setting-item').forEach(function(row) {
                var txt = (row.getAttribute('data-search') + ' ' + row.innerText).toLowerCase();
                row.style.display = txt.includes(q) ? 'flex' : 'none';
            });
        }
        function inviteLeafChatFriend() {
            var url = window.location.origin + '/login.php';
            if (navigator.share) navigator.share({ title: 'Join me on CalyxChat', url: url }).catch(function() {});
            else alert('Invite link: ' + url);
        }
    </script>

    <?php if (file_exists('leafchat_app_lock.php')) include_once 'leafchat_app_lock.php'; ?>
    <?php if (file_exists('leafchat_languages.php')) include_once 'leafchat_languages.php'; ?>
    <?php if (file_exists('leafchat_tones.php')) include_once 'leafchat_tones.php'; ?>
    <!-- Quick Account Switcher Modal (Up to 4 Accounts) -->
    <div id="quickAccSwitchModal" class="lc-st-modal" onclick="if(event.target===this) this.style.display='none'">
        <div class="lc-st-card" style="padding: 20px 18px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
                <strong style="font-size:17px;">⇄ Switch Account (Max 4)</strong>
                <button type="button" onclick="document.getElementById('quickAccSwitchModal').style.display='none'" style="border:none; background:none; font-size:20px; color:#64748b; cursor:pointer;">✕</button>
            </div>
            <div id="quickAccSwitchList" style="display:flex; flex-direction:column; gap:8px;">
                <div style="text-align:center; color:#667781; font-size:13px; padding:14px;">Loading accounts...</div>
            </div>
        </div>
    </div>

    <script>
    function openQuickAccountSwitcher() {
        const modal = document.getElementById('quickAccSwitchModal');
        const box = document.getElementById('quickAccSwitchList');
        if (!modal || !box) return;
        modal.style.display = 'flex';

        const CURRENT_UID = <?= (int)$current_user_id ?>;
        const MAX_ACCOUNTS = 4;

        function renderQuickList(accounts) {
            let html = accounts.map(acc => {
                const isActive = (parseInt(acc.id, 10) === CURRENT_UID);
                const initial = (acc.name || 'U').charAt(0).toUpperCase();
                const avatarHtml = acc.profile_pic
                    ? `<img src="${acc.profile_pic}" style="width:40px; height:40px; border-radius:50%; object-fit:cover; flex-shrink:0;">`
                    : `<div style="width:40px; height:40px; border-radius:50%; background:#d8fdd2; color:#008069; font-weight:700; font-size:16px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">${initial}</div>`;

                const switchUrl = `switch_account.php?uid=${acc.id}&token=${encodeURIComponent(acc.token)}`;
                return `
                    <div onclick="${isActive ? '' : `window.location.href='${switchUrl}'`}"
                         style="display:flex; align-items:center; justify-content:space-between; padding:10px 12px; border-radius:14px; cursor:pointer; background:${isActive ? '#f0fdf4' : '#f8fafc'}; border:1px solid ${isActive ? '#bbf7d0' : '#e2e8f0'};">
                        <div style="display:flex; align-items:center; gap:11px; min-width:0;">
                            ${avatarHtml}
                            <div style="min-width:0;">
                                <div style="font-weight:700; font-size:14.5px; color:#111b21; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${acc.name}</div>
                                <div style="font-size:12px; color:#667781;">${acc.phone || ('@' + (acc.username || 'user' + acc.id))}</div>
                            </div>
                        </div>
                        ${isActive
                            ? '<span style="background:#10B981; color:#fff; width:22px; height:22px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-size:12px; font-weight:bold;">✓</span>'
                            : '<span style="color:#008069; font-size:12px; font-weight:700;">Switch →</span>'
                        }
                    </div>
                `;
            }).join('');

            if (accounts.length < MAX_ACCOUNTS) {
                html += `
                    <a href="login.php?add_account=1" style="display:flex; align-items:center; justify-content:center; gap:8px; margin-top:6px; padding:11px; border-radius:20px; background:#10B981; color:#ffffff; text-decoration:none; font-weight:700; font-size:14px;">
                        <span>👤+</span>
                        <span>Add Account (${accounts.length}/${MAX_ACCOUNTS})</span>
                    </a>
                `;
            }
            box.innerHTML = html;
        }

        fetch('switch_account.php?get_current=1')
            .then(r => r.json())
            .then(cur => {
                let list = JSON.parse(localStorage.getItem('lc_saved_accounts') || '[]');
                if (cur && cur.id) {
                    const idx = list.findIndex(a => parseInt(a.id, 10) === parseInt(cur.id, 10));
                    if (idx !== -1) list[idx] = cur;
                    else if (list.length < MAX_ACCOUNTS) list.push(cur);
                    localStorage.setItem('lc_saved_accounts', JSON.stringify(list));
                }
                renderQuickList(list);
            }).catch(() => {
                renderQuickList(JSON.parse(localStorage.getItem('lc_saved_accounts') || '[]'));
            });
    }
    </script>

<?php if (file_exists('leafchat_appearance.php')) include_once 'leafchat_appearance.php'; ?>
<?php if (file_exists('leafchat_notifications.php')) include_once 'leafchat_notifications.php'; ?>

<?php 
if (file_exists('leafchat_notifications.php')) {
    include_once 'leafchat_notifications.php';
} elseif (file_exists('leafchat_notification.php')) {
    include_once 'leafchat_notification.php';
}
?>
<?php include __DIR__ . '/leafchat_notifications.php'; ?>
<style>
    /* leafchat_appearance.php ke white theme ko override karne ke liye */
    html body .st-top-bar {
        background: #008069 !important;
        background-color: #008069 !important;
        color: #ffffff !important;
        border-bottom: 1px solid #006d59 !important;
    }
    html body .st-top-bar * {
        color: #ffffff !important;
    }
</style>
</body>
</html>
<?php

