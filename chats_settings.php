<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int)$_SESSION['user_id'];

try { $pdo->exec("ALTER TABLE users ADD COLUMN chat_prefs_json TEXT DEFAULT NULL"); } catch (Throwable $e) {}

// Chat History Bulk Actions
if (isset($_GET['history_act'])) {
    $act = $_GET['history_act'];
    if ($act === 'archive_all') {
        $pdo->prepare("UPDATE user_contacts SET is_archived = 1, is_pinned = 0 WHERE owner_id = ?")->execute([$current_user_id]);
        header("Location: chats_settings.php?msg=All+chats+archived");
        exit();
    } elseif ($act === 'clear_all') {
        $pdo->prepare("DELETE FROM messages WHERE sender_id = ? OR receiver_id = ?")->execute([$current_user_id, $current_user_id]);
        header("Location: chats_settings.php?msg=All+chat+messages+cleared");
        exit();
    }
}

$stmt = $pdo->prepare("SELECT chat_prefs_json FROM users WHERE id = ?");
$stmt->execute([$current_user_id]);
$raw_json = $stmt->fetchColumn();

$chat_defaults = [
    'enter_is_send'       => 0,
    'media_visibility'    => 1,
    'font_size'           => 'Medium',
    'voice_transcripts'   => 1,
    'sticker_suggestions' => 1,
    'recent_media'        => 1,
    'private_processing'  => 1
];
$saved_prefs = !empty($raw_json) ? json_decode($raw_json, true) : [];
$cp = array_merge($chat_defaults, is_array($saved_prefs) ? $saved_prefs : []);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_chat_key'])) {
    $ckey = $_POST['save_chat_key'];
    if (array_key_exists($ckey, $chat_defaults)) {
        $cp[$ckey] = $_POST['save_chat_val'] ?? '';
        $pdo->prepare("UPDATE users SET chat_prefs_json = ? WHERE id = ?")->execute([json_encode($cp), $current_user_id]);
    }
    header("Location: chats_settings.php?ok=1");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chats - CalyxChat</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body { background: #f6f7f8; color: #111b21; padding-bottom: 40px; }
        .cht-bar { 
    position: sticky; top: 0; z-index: 50; 
    background: var(--lc-accent, #008069) !important; 
    color: #ffffff !important; 
    padding: 14px 16px; display: flex; align-items: center; gap: 16px; 
}
.cht-bar *, .cht-back { 
    text-decoration: none; 
    color: #ffffff !important; 
    fill: #ffffff !important; 
    display: inline-flex; align-items: center; 
}
.cht-title { font-size: 20px; font-weight: 600; color: #ffffff !important; }

        .cht-sec-lbl { padding: 14px 20px 8px; font-size: 13.5px; font-weight: 600; color: #667781; }
        .cht-group { background: #ffffff; margin: 0 14px 14px; border-radius: 18px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.04); }
        .cht-row { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 15px 18px; text-decoration: none; color: #111b21; cursor: pointer; border-bottom: 1px solid #f1f5f9; background: #ffffff; }
        .cht-row:last-child { border-bottom: none; }
        .cht-row:active { background: #f1f5f9; }
        .cht-row-main { flex: 1; min-width: 0; }
        .cht-row-title { font-size: 16px; font-weight: 500; color: #111b21; }
        .cht-row-sub { font-size: 13.5px; color: #667781; margin-top: 3px; line-height: 1.35; }
        .cht-ico { width: 24px; text-align: center; font-size: 19px; color: #54656f; flex-shrink: 0; }

        .wa-switch { position: relative; display: inline-block; width: 48px; height: 28px; flex-shrink: 0; }
        .wa-switch input { opacity: 0; width: 0; height: 0; }
        .wa-slider { position: absolute; cursor: pointer; inset: 0; background-color: #94a3b8; transition: .25s; border-radius: 34px; }
        .wa-slider:before { position: absolute; content: "−"; font-size: 13px; font-weight: bold; color: #64748b; display: flex; align-items: center; justify-content: center; height: 22px; width: 22px; left: 3px; bottom: 3px; background-color: white; transition: .25s; border-radius: 50%; }
        .wa-switch input:checked + .wa-slider { background-color: #10B981; }
        .wa-switch input:checked + .wa-slider:before { content: "✓"; color: #10B981; transform: translateX(20px); }

        .lc-modal { display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.65); z-index: 99999; align-items: center; justify-content: center; padding: 16px; }
        .lc-card { background: #ffffff; color: #111b21; border-radius: 22px; width: 100%; max-width: 375px; padding: 22px; box-shadow: 0 18px 45px rgba(0,0,0,0.25); }
        .lc-btn { width: 100%; padding: 12px; border: none; border-radius: 22px; background: #10B981; color: #ffffff; font-size: 14.5px; font-weight: 700; cursor: pointer; }
    </style>
</head>
<body>
    <div class="cht-bar">
        <a href="settings.php" class="cht-back">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        </a>
        <div class="cht-title">Chats</div>
    </div>

    <?php if (isset($_GET['ok'])): ?>
        <div style="background:#d1fae5; color:#065f46; padding:9px 16px; margin:0 14px 10px; border-radius:12px; font-size:13px; font-weight:600; text-align:center;">
            ✅ Chat setting updated
        </div>
    <?php elseif (!empty($_GET['msg'])): ?>
        <div style="background:#d1fae5; color:#065f46; padding:9px 16px; margin:0 14px 10px; border-radius:12px; font-size:13px; font-weight:600; text-align:center;">
            ✅ <?= htmlspecialchars($_GET['msg']) ?>
        </div>
    <?php endif; ?>

    <div class="cht-sec-lbl">Chat settings</div>
    <div class="cht-group">
        <div class="cht-row">
            <div class="cht-row-main">
                <div class="cht-row-title">Enter is send</div>
                <div class="cht-row-sub">Enter key will send your message</div>
            </div>
            <label class="wa-switch">
                <input type="checkbox" <?= !empty($cp['enter_is_send']) ? 'checked' : '' ?> onchange="submitChatToggle('enter_is_send', this.checked ? 1 : 0)">
                <span class="wa-slider"></span>
            </label>
        </div>

        <div class="cht-row">
            <div class="cht-row-main">
                <div class="cht-row-title">Media visibility</div>
                <div class="cht-row-sub">Show newly downloaded media in your device's gallery</div>
            </div>
            <label class="wa-switch">
                <input type="checkbox" <?= !empty($cp['media_visibility']) ? 'checked' : '' ?> onchange="submitChatToggle('media_visibility', this.checked ? 1 : 0)">
                <span class="wa-slider"></span>
            </label>
        </div>

        <div class="cht-row" onclick="openFontSizeModal()">
            <div class="cht-row-main">
                <div class="cht-row-title">Font size</div>
                <div class="cht-row-sub"><?= htmlspecialchars($cp['font_size']) ?></div>
            </div>
        </div>

        <div class="cht-row" onclick="openChtModal('transcriptModal')">
            <div class="cht-row-main">
                <div class="cht-row-title">Voice message transcripts</div>
                <div class="cht-row-sub">Read new voice messages</div>
            </div>
        </div>

        <div class="cht-row">
            <div class="cht-row-main">
                <div class="cht-row-title">Sticker suggestions</div>
                <div class="cht-row-sub">See suggested stickers as you type a message</div>
            </div>
            <label class="wa-switch">
                <input type="checkbox" <?= !empty($cp['sticker_suggestions']) ? 'checked' : '' ?> onchange="submitChatToggle('sticker_suggestions', this.checked ? 1 : 0)">
                <span class="wa-slider"></span>
            </label>
        </div>

        <div class="cht-row">
            <div class="cht-row-main">
                <div class="cht-row-title">Recent media suggestions</div>
                <div class="cht-row-sub">Show recently captured photos in chats for quicker sharing</div>
            </div>
            <label class="wa-switch">
                <input type="checkbox" <?= !empty($cp['recent_media']) ? 'checked' : '' ?> onchange="submitChatToggle('recent_media', this.checked ? 1 : 0)">
                <span class="wa-slider"></span>
            </label>
        </div>
    </div>

    <div class="cht-group">
        <div class="cht-row" style="justify-content:flex-start;" onclick="openChtModal('historyModal')">
            <span class="cht-ico">🕒</span>
            <div class="cht-row-main">
                <div class="cht-row-title">Chat history</div>
            </div>
        </div>

        <div class="cht-row" style="justify-content:flex-start;" onclick="openChtModal('privateProcModal')">
            <span class="cht-ico">🔐</span>
            <div class="cht-row-main">
                <div class="cht-row-title">Private Processing</div>
            </div>
        </div>
    </div>

    <!-- Hidden Form for Instant Save -->
    <form id="chatSaveForm" method="POST" style="display:none;">
        <input type="hidden" name="save_chat_key" id="chatKeyInp">
        <input type="hidden" name="save_chat_val" id="chatValInp">
    </form>

    <!-- Font Size Modal -->
    <div id="fontSizeModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <div class="lc-card">
            <strong style="font-size:17px; display:block; margin-bottom:14px;">Font size</strong>
            <div style="display:flex; flex-direction:column; gap:10px;">
                <button type="button" onclick="submitChatToggle('font_size', 'Small')" style="width:100%; text-align:left; padding:12px 14px; border:1px solid #e2e8f0; border-radius:12px; background:#f8fafc; font-size:13.5px; font-weight:600; cursor:pointer;">🔘 Small</button>
                <button type="button" onclick="submitChatToggle('font_size', 'Medium')" style="width:100%; text-align:left; padding:12px 14px; border:1px solid #e2e8f0; border-radius:12px; background:#f8fafc; font-size:15px; font-weight:600; cursor:pointer;">🔘 Medium</button>
                <button type="button" onclick="submitChatToggle('font_size', 'Large')" style="width:100%; text-align:left; padding:12px 14px; border:1px solid #e2e8f0; border-radius:12px; background:#f8fafc; font-size:17px; font-weight:600; cursor:pointer;">🔘 Large</button>
            </div>
        </div>
    </div>

    <!-- Voice Transcript Modal -->
    <div id="transcriptModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <div class="lc-card">
            <strong style="font-size:17px; display:block; margin-bottom:10px;">🎙️ Voice message transcripts</strong>
            <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:16px;">
                <div style="font-size:13px; color:#667781;">Convert incoming voice notes into readable text automatically.</div>
                <label class="wa-switch">
                    <input type="checkbox" <?= !empty($cp['voice_transcripts']) ? 'checked' : '' ?> onchange="submitChatToggle('voice_transcripts', this.checked ? 1 : 0)">
                    <span class="wa-slider"></span>
                </label>
            </div>
            <button type="button" onclick="closeChtModal('transcriptModal')" class="lc-btn">Done</button>
        </div>
    </div>

    <!-- Chat History Modal -->
    <div id="historyModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <div class="lc-card">
            <strong style="font-size:17px; display:block; margin-bottom:14px;">🕒 Chat history</strong>
            <div style="display:flex; flex-direction:column; gap:10px;">
                <a href="starred_messages.php" style="display:block; padding:12px 14px; border-radius:12px; background:#f8fafc; color:#111b21; text-decoration:none; font-weight:600; font-size:14.5px; border:1px solid #e2e8f0;">⭐ View Starred Messages</a>
                <a href="chats_settings.php?history_act=archive_all" onclick="return confirm('Archive all chats?')" style="display:block; padding:12px 14px; border-radius:12px; background:#f8fafc; color:#111b21; text-decoration:none; font-weight:600; font-size:14.5px; border:1px solid #e2e8f0;">📥 Archive all chats</a>
                <a href="chats_settings.php?history_act=clear_all" onclick="return confirm('Clear all chat messages permanently?')" style="display:block; padding:12px 14px; border-radius:12px; background:#fee2e2; color:#dc2626; text-decoration:none; font-weight:600; font-size:14.5px;">🧹 Clear all chats</a>
            </div>
        </div>
    </div>

    <!-- Private Processing Modal -->
    <div id="privateProcModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <div class="lc-card">
            <strong style="font-size:17px; display:block; margin-bottom:8px;">🔐 Private Processing</strong>
            <p style="font-size:13px; color:#667781; margin-bottom:14px;">Allows CalyxChat AI features like message summaries and smart suggestions without storing your private chat data.</p>
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:16px;">
                <span style="font-weight:600; font-size:14.5px;">Enable Private Processing</span>
                <label class="wa-switch">
                    <input type="checkbox" <?= !empty($cp['private_processing']) ? 'checked' : '' ?> onchange="submitChatToggle('private_processing', this.checked ? 1 : 0)">
                    <span class="wa-slider"></span>
                </label>
            </div>
            <button type="button" onclick="closeChtModal('privateProcModal')" class="lc-btn">Done</button>
        </div>
    </div>

    <script>
        function submitChatToggle(key, val) {
            localStorage.setItem('lc_chat_' + key, val);
            document.getElementById('chatKeyInp').value = key;
            document.getElementById('chatValInp').value = val;
            document.getElementById('chatSaveForm').submit();
        }
        function openFontSizeModal() { document.getElementById('fontSizeModal').style.display = 'flex'; }
        function openChtModal(id) { var el = document.getElementById(id); if (el) el.style.display = 'flex'; }
        function closeChtModal(id) { var el = document.getElementById(id); if (el) el.style.display = 'none'; }
</script>
<?php if (file_exists('leafchat_app_lock.php')) include_once 'leafchat_app_lock.php'; ?>
<?php if (file_exists('leafchat_appearance.php')) include_once 'leafchat_appearance.php'; ?>
</body>
