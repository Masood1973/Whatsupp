<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int)$_SESSION['user_id'];

try { $pdo->exec("ALTER TABLE users ADD COLUMN privacy_json TEXT DEFAULT NULL"); } catch (Throwable $e) {}

$stmt = $pdo->prepare("SELECT privacy_json FROM users WHERE id = ?");
$stmt->execute([$current_user_id]);
$raw_json = $stmt->fetchColumn();

$priv_defaults = [
    'last_seen'       => 'Nobody',
    'profile_pic'     => 'My contacts',
    'about'           => 'My contacts',
    'links'           => 'My contacts',
    'status'          => 'My contacts',
    'read_receipts'   => 1,
    'disappear_timer' => 'Off',
    'groups'          => 'My contacts',
    'silence_calls'   => 0,
    'camera_effects'  => 1,
    'protect_ip'      => 0,
    'disable_preview' => 0
];
$saved_priv = !empty($raw_json) ? json_decode($raw_json, true) : [];
$priv = array_merge($priv_defaults, is_array($saved_priv) ? $saved_priv : []);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_privacy_key'])) {
    $pkey = $_POST['save_privacy_key'];
    if (array_key_exists($pkey, $priv_defaults)) {
        $priv[$pkey] = $_POST['save_privacy_val'] ?? '';
        $pdo->prepare("UPDATE users SET privacy_json = ? WHERE id = ?")->execute([json_encode($priv), $current_user_id]);
    }
    header("Location: privacy_settings.php?ok=1");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy - CalyxChat</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
         body { background: #f6f7f8; color: #111b21; padding-bottom: 40px; }
        .prv-bar {
    position: sticky; top: 0; z-index: 50;
    background: var(--lc-accent, #008069) !important;
    color: #ffffff !important;
    padding: 14px 16px; display: flex; align-items: center; gap: 16px;
}
.prv-back, .prv-title { color: #ffffff !important; }

        .prv-title { font-size: 20px; font-weight: 600; color: #111b21; }
        .prv-sec-lbl { padding: 16px 20px 8px; font-size: 13.5px; font-weight: 600; color: #667781; }
        .prv-group { background: #ffffff; margin: 0 14px 14px; border-radius: 18px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.04); }
        .prv-row { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 15px 18px; text-decoration: none; color: #111b21; cursor: pointer; border-bottom: 1px solid #f1f5f9; background: #ffffff; }
        .prv-row:last-child { border-bottom: none; }
        .prv-row:active { background: #f1f5f9; }
        .prv-row-main { flex: 1; min-width: 0; }
        .prv-row-title { font-size: 16px; font-weight: 500; color: #111b21; }
        .prv-row-sub { font-size: 13.5px; color: #667781; margin-top: 3px; line-height: 1.35; }
        .prv-right-val { font-size: 13.5px; color: #667781; font-weight: 500; flex-shrink: 0; }

        .wa-switch { position: relative; display: inline-block; width: 48px; height: 28px; flex-shrink: 0; }
        .wa-switch input { opacity: 0; width: 0; height: 0; }
        .wa-slider { position: absolute; cursor: pointer; inset: 0; background-color: #cbd5e1; transition: .25s; border-radius: 34px; }
        .wa-slider:before { position: absolute; content: "✓"; font-size: 12px; font-weight: bold; color: #10B981; display: flex; align-items: center; justify-content: center; height: 22px; width: 22px; left: 3px; bottom: 3px; background-color: white; transition: .25s; border-radius: 50%; }
        .wa-switch input:checked + .wa-slider { background-color: #10B981; }
        .wa-switch input:checked + .wa-slider:before { transform: translateX(20px); }

        .lc-modal { display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.65); z-index: 99999; align-items: center; justify-content: center; padding: 16px; }
        .lc-card { background: #ffffff; color: #111b21; border-radius: 22px; width: 100%; max-width: 375px; padding: 22px; box-shadow: 0 18px 45px rgba(0,0,0,0.25); }
        .lc-btn { width: 100%; padding: 12px; border: none; border-radius: 22px; background: #10B981; color: #ffffff; font-size: 14.5px; font-weight: 700; cursor: pointer; }
    </style>
</head>
<body>
    <div class="prv-bar">
        <a href="settings.php" class="prv-back">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        </a>
        <div class="prv-title">Privacy</div>
    </div>

    <?php if (isset($_GET['ok'])): ?>
        <div style="background:#d1fae5; color:#065f46; padding:9px 16px; margin:0 14px 10px; border-radius:12px; font-size:13px; font-weight:600; text-align:center;">
            ✅ Privacy setting updated
        </div>
    <?php endif; ?>

    <div class="prv-sec-lbl">Who can see my personal info</div>
    <div class="prv-group">
        <div class="prv-row" onclick="openPrivChoice('last_seen', 'Last seen and online', ['Everyone', 'My contacts', 'Nobody'])">
            <div class="prv-row-main">
                <div class="prv-row-title">Last seen and online</div>
                <div class="prv-row-sub"><?= htmlspecialchars($priv['last_seen']) ?></div>
            </div>
        </div>
        <div class="prv-row" onclick="openPrivChoice('profile_pic', 'Profile picture', ['Everyone', 'My contacts', 'Nobody'])">
            <div class="prv-row-main">
                <div class="prv-row-title">Profile picture</div>
                <div class="prv-row-sub"><?= htmlspecialchars($priv['profile_pic']) ?></div>
            </div>
        </div>
        <div class="prv-row" onclick="openPrivChoice('about', 'About', ['Everyone', 'My contacts', 'Nobody'])">
            <div class="prv-row-main">
                <div class="prv-row-title">About</div>
                <div class="prv-row-sub"><?= htmlspecialchars($priv['about']) ?></div>
            </div>
        </div>
        <div class="prv-row" onclick="openPrivChoice('links', 'Links', ['Everyone', 'My contacts', 'Nobody'])">
            <div class="prv-row-main">
                <div class="prv-row-title">Links</div>
                <div class="prv-row-sub"><?= htmlspecialchars($priv['links']) ?></div>
            </div>
        </div>
        <div class="prv-row" onclick="openPrivChoice('status', 'Status', ['My contacts', 'My contacts except...', 'Only share with...'])">
            <div class="prv-row-main">
                <div class="prv-row-title">Status</div>
                <div class="prv-row-sub"><?= htmlspecialchars($priv['status']) ?></div>
            </div>
        </div>
        <div class="prv-row">
            <div class="prv-row-main">
                <div class="prv-row-title">Read receipts</div>
                <div class="prv-row-sub">If turned off, you won't send or receive Read receipts. Read receipts are always sent for group chats.</div>
            </div>
            <label class="wa-switch">
                <input type="checkbox" <?= !empty($priv['read_receipts']) ? 'checked' : '' ?> onchange="submitPrivToggle('read_receipts', this.checked ? 1 : 0)">
                <span class="wa-slider"></span>
            </label>
        </div>
    </div>

    <div class="prv-sec-lbl">Disappearing messages</div>
    <div class="prv-group">
        <div class="prv-row" onclick="openPrivChoice('disappear_timer', 'Default message timer', ['24 hours', '7 days', '90 days', 'Off'])">
            <div class="prv-row-main">
                <div class="prv-row-title">Default message timer</div>
                <div class="prv-row-sub">Start new chats with disappearing messages set to your timer</div>
            </div>
            <span class="prv-right-val"><?= htmlspecialchars($priv['disappear_timer']) ?></span>
        </div>
    </div>

    <div class="prv-group">
        <div class="prv-row" onclick="openPrivChoice('groups', 'Groups', ['Everyone', 'My contacts', 'Nobody'])">
            <div class="prv-row-main">
                <div class="prv-row-title">Groups</div>
                <div class="prv-row-sub"><?= htmlspecialchars($priv['groups']) ?></div>
            </div>
        </div>
        <div class="prv-row" onclick="openPrvModal('callsPrivModal')">
            <div class="prv-row-main">
                <div class="prv-row-title">Calls</div>
                <div class="prv-row-sub">Silence unknown callers</div>
            </div>
        </div>
        <a href="new_chat.php" class="prv-row">
            <div class="prv-row-main">
                <div class="prv-row-title">Contacts</div>
                <div class="prv-row-sub">Blocked accounts, CalyxChat contacts</div>
            </div>
        </a>
        <div class="prv-row" onclick="if(window.openLcAppLockSetup){openLcAppLockSetup();}else{alert('App Lock active');}">
            <div class="prv-row-main">
                <div class="prv-row-title">App lock</div>
                <div class="prv-row-sub">Fingerprint / 4-digit PIN security</div>
            </div>
        </div>
        <div class="prv-row" onclick="if(window.openLcAppLockSetup){openLcAppLockSetup();}">
            <div class="prv-row-main">
                <div class="prv-row-title">Chat lock</div>
            </div>
        </div>
        <div class="prv-row">
            <div class="prv-row-main">
                <div class="prv-row-title">Allow camera effects</div>
                <div class="prv-row-sub">Use effects in the camera and video calls. <span style="color:#008069; font-weight:600;">Learn more</span></div>
            </div>
            <label class="wa-switch">
                <input type="checkbox" <?= !empty($priv['camera_effects']) ? 'checked' : '' ?> onchange="submitPrivToggle('camera_effects', this.checked ? 1 : 0)">
                <span class="wa-slider"></span>
            </label>
        </div>
        <div class="prv-row" onclick="openPrvModal('advancedPrivModal')">
            <div class="prv-row-main">
                <div class="prv-row-title">Advanced</div>
                <div class="prv-row-sub">Protect IP address in calls, Disable link previews</div>
            </div>
        </div>
        <div class="prv-row" onclick="openPrvModal('checkupPrivModal')">
            <div class="prv-row-main">
                <div class="prv-row-title">Privacy checkup</div>
                <div class="prv-row-sub">Control your privacy and choose the right settings for you.</div>
            </div>
        </div>
    </div>
    <!-- Hidden Form for Instant Save -->
    <form id="privSaveForm" method="POST" style="display:none;">
        <input type="hidden" name="save_privacy_key" id="privKeyInp">
        <input type="hidden" name="save_privacy_val" id="privValInp">
    </form>

    <!-- Radio Choice Modal -->
    <div id="privChoiceModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <div class="lc-card">
            <strong id="privChoiceTitle" style="font-size:17px; display:block; margin-bottom:14px;">Select Option</strong>
            <div id="privChoiceOptions" style="display:flex; flex-direction:column; gap:10px;"></div>
        </div>
    </div>

    <!-- Calls Privacy Modal -->
    <div id="callsPrivModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <div class="lc-card">
            <strong style="font-size:17px; display:block; margin-bottom:12px;">📞 Calls Privacy</strong>
            <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:16px;">
                <div>
                    <div style="font-weight:600; font-size:14.5px;">Silence unknown callers</div>
                    <div style="font-size:12.5px; color:#667781;">Calls from unknown numbers will be silenced.</div>
                </div>
                <label class="wa-switch">
                    <input type="checkbox" <?= !empty($priv['silence_calls']) ? 'checked' : '' ?> onchange="submitPrivToggle('silence_calls', this.checked ? 1 : 0)">
                    <span class="wa-slider"></span>
                </label>
            </div>
            <button type="button" onclick="closePrvModal('callsPrivModal')" class="lc-btn">Done</button>
        </div>
    </div>

    <!-- Advanced Privacy Modal -->
    <div id="advancedPrivModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <div class="lc-card">
            <strong style="font-size:17px; display:block; margin-bottom:12px;">🛡️ Advanced Privacy</strong>
            <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px;">
                <div>
                    <div style="font-weight:600; font-size:14.5px;">Protect IP address in calls</div>
                    <div style="font-size:12.5px; color:#667781;">Relay calls through CalyxChat servers to hide your IP.</div>
                </div>
                <label class="wa-switch">
                    <input type="checkbox" <?= !empty($priv['protect_ip']) ? 'checked' : '' ?> onchange="submitPrivToggle('protect_ip', this.checked ? 1 : 0)">
                    <span class="wa-slider"></span>
                </label>
            </div>
            <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:16px;">
                <div>
                    <div style="font-weight:600; font-size:14.5px;">Disable link previews</div>
                    <div style="font-size:12.5px; color:#667781;">Prevent websites from generating link previews.</div>
                </div>
                <label class="wa-switch">
                    <input type="checkbox" <?= !empty($priv['disable_preview']) ? 'checked' : '' ?> onchange="submitPrivToggle('disable_preview', this.checked ? 1 : 0)">
                    <span class="wa-slider"></span>
                </label>
            </div>
            <button type="button" onclick="closePrvModal('advancedPrivModal')" class="lc-btn">Done</button>
        </div>
    </div>

    <!-- Privacy Checkup Modal -->
    <div id="checkupPrivModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <div class="lc-card" style="text-align:center;">
            <div style="font-size:38px; margin-bottom:8px;">🛡️</div>
            <strong style="font-size:17px; display:block; margin-bottom:6px;">Your Privacy Checkup</strong>
            <p style="font-size:13px; color:#667781; margin-bottom:16px;">Your personal info, App Lock, and Two-Step Verification are protected on LeafChat.</p>
            <button type="button" onclick="closePrvModal('checkupPrivModal')" class="lc-btn">Got it</button>
        </div>
    </div>

    <script>
        function submitPrivToggle(key, val) {
            document.getElementById('privKeyInp').value = key;
            document.getElementById('privValInp').value = val;
            document.getElementById('privSaveForm').submit();
        }
        function openPrivChoice(key, title, options) {
            document.getElementById('privChoiceTitle').innerText = title;
            var box = document.getElementById('privChoiceOptions');
            box.innerHTML = options.map(function(opt) {
                return '<button type="button" onclick="submitPrivToggle(\'' + key + '\', \'' + opt.replace(/'/g, "\\'") + '\')" style="width:100%; text-align:left; padding:12px 14px; border:1px solid #e2e8f0; border-radius:12px; background:#f8fafc; font-size:14.5px; font-weight:600; color:#111b21; cursor:pointer;">🔘 ' + opt + '</button>';
            }).join('');
            document.getElementById('privChoiceModal').style.display = 'flex';
        }
        function openPrvModal(id) { var el = document.getElementById(id); if (el) el.style.display = 'flex'; }
        function closePrvModal(id) { var el = document.getElementById(id); if (el) el.style.display = 'none'; }
    </script>
    <?php if (file_exists('leafchat_app_lock.php')) include_once 'leafchat_app_lock.php'; ?>
<?php if (file_exists('leafchat_appearance.php')) include_once 'leafchat_appearance.php'; ?>
<style>
    /* Har page ki sticky top bar ko green karne ke liye */
    [class*="-bar"], .top-bar, .chat-header, .st-top-bar {
        background: #008069 !important;
        background-color: #008069 !important;
        color: #ffffff !important;
        border-bottom: 1px solid #006d59 !important;
    }
    [class*="-bar"] *, .top-bar *, .chat-header *, .st-top-bar * {
        color: #ffffff !important;
    }
    [class*="-bar"] svg, .top-bar svg, .chat-header svg {
        fill: #ffffff !important;
        stroke: #ffffff !important;
    }
</style>
<?php if (file_exists('leafchat_appearance.php')) include_once 'leafchat_appearance.php'; ?>
</body>
</html>
