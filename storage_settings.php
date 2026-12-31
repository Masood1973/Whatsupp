<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int)$_SESSION['user_id'];

try { $pdo->exec("ALTER TABLE users ADD COLUMN storage_prefs_json TEXT DEFAULT NULL"); } catch (Throwable $e) {}

// Calculate real uploads folder size for this app
$uploads_bytes = 0;
$uploads_files = 0;
if (is_dir('uploads')) {
    foreach (glob('uploads/*') as $f) {
        if (is_file($f)) {
            $uploads_bytes += filesize($f);
            $uploads_files++;
        }
    }
}
$storage_mb = number_format($uploads_bytes / (1024 * 1024), 2) . ' MB';

$stmt = $pdo->prepare("SELECT storage_prefs_json FROM users WHERE id = ?");
$stmt->execute([$current_user_id]);
$raw_json = $stmt->fetchColumn();

$st_defaults = [
    'less_data_calls' => 0,
    'mobile_data'     => 'Photos',
    'wifi_data'       => 'All media',
    'roaming_data'    => 'No media',
    'upload_quality'  => 'Standard quality'
];
$saved_st = !empty($raw_json) ? json_decode($raw_json, true) : [];
$sp = array_merge($st_defaults, is_array($saved_st) ? $saved_st : []);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_storage_key'])) {
    $skey = $_POST['save_storage_key'];
    if (array_key_exists($skey, $st_defaults)) {
        if (isset($_POST['media_checks']) && is_array($_POST['media_checks'])) {
            $sp[$skey] = count($_POST['media_checks']) === 4 ? 'All media' : implode(', ', $_POST['media_checks']);
        } elseif (isset($_POST['is_checkbox_group'])) {
            $sp[$skey] = 'No media';
        } else {
            $sp[$skey] = $_POST['save_storage_val'] ?? '';
        }
        $pdo->prepare("UPDATE users SET storage_prefs_json = ? WHERE id = ?")->execute([json_encode($sp), $current_user_id]);
    }
    header("Location: storage_settings.php?ok=1");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Storage and data - CalyxChat</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body { background: #f6f7f8; color: #111b21; padding-bottom: 40px; }
        .stg-bar { position: sticky; top: 0; z-index: 50; background: var(--lc-accent, #008069) !important; color: #ffffff !important; padding: 14px 16px; display: flex; align-items: center; gap: 16px; }
        .stg-back { text-decoration: none; color: #ffffff !important; display: inline-flex; align-items: center; }
        .stg-title { font-size: 20px; font-weight: 600; color: #ffffff !important; }
        .stg-sec-lbl { padding: 14px 20px 8px; font-size: 13.5px; font-weight: 600; color: #667781; }
        .stg-group { background: #ffffff; margin: 0 14px 14px; border-radius: 18px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.04); }
        .stg-row { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 15px 18px; text-decoration: none; color: #111b21; cursor: pointer; border-bottom: 1px solid #f1f5f9; background: #ffffff; }
        .stg-row:last-child { border-bottom: none; }
        .stg-row:active { background: #f1f5f9; }
        .stg-ico { width: 24px; text-align: center; font-size: 19px; color: #54656f; flex-shrink: 0; }
        .stg-row-main { flex: 1; min-width: 0; }
        .stg-row-title { font-size: 16px; font-weight: 500; color: #111b21; }
        .stg-row-sub { font-size: 13.5px; color: #667781; margin-top: 3px; line-height: 1.35; }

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
    <div class="stg-bar">
        <a href="settings.php" class="stg-back">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        </a>
        <div class="stg-title">Storage and data</div>
    </div>

    <?php if (isset($_GET['ok'])): ?>
        <div style="background:#d1fae5; color:#065f46; padding:9px 16px; margin:0 14px 10px; border-radius:12px; font-size:13px; font-weight:600; text-align:center;">
            ✅ Storage setting updated
        </div>
    <?php endif; ?>

    <!-- Manage Storage & Network Usage -->
    <div class="stg-group">
        <div class="stg-row" onclick="openStgModal('manageStorageModal')">
            <span class="stg-ico">📁</span>
            <div class="stg-row-main">
                <div class="stg-row-title">Manage storage</div>
                <div class="stg-row-sub"><?= $storage_mb ?> used (<?= $uploads_files ?> media files)</div>
            </div>
        </div>

        <div class="stg-row" onclick="openStgModal('networkUsageModal')">
            <span class="stg-ico">🔄</span>
            <div class="stg-row-main">
                <div class="stg-row-title">Network usage</div>
                <div class="stg-row-sub">Sent &amp; received data statistics</div>
            </div>
        </div>

        <div class="stg-row">
            <span class="stg-ico">📞</span>
            <div class="stg-row-main">
                <div class="stg-row-title">Use less data for calls</div>
                <div class="stg-row-sub">Reduce data consumption during voice &amp; video calls</div>
            </div>
            <label class="wa-switch">
                <input type="checkbox" <?= !empty($sp['less_data_calls']) ? 'checked' : '' ?> onchange="submitStgToggle('less_data_calls', this.checked ? 1 : 0)">
                <span class="wa-slider"></span>
            </label>
        </div>
    </div>

    <!-- Media auto-download -->
    <div class="stg-sec-lbl">Media auto-download</div>
    <div class="stg-group">
        <div class="stg-row" onclick="openAutoDownModal('mobile_data', 'When using mobile data', '<?= htmlspecialchars($sp['mobile_data']) ?>')">
            <div class="stg-row-main">
                <div class="stg-row-title">When using mobile data</div>
                <div class="stg-row-sub"><?= htmlspecialchars($sp['mobile_data']) ?></div>
            </div>
        </div>

        <div class="stg-row" onclick="openAutoDownModal('wifi_data', 'When connected on Wi-Fi', '<?= htmlspecialchars($sp['wifi_data']) ?>')">
            <div class="stg-row-main">
                <div class="stg-row-title">When connected on Wi-Fi</div>
                <div class="stg-row-sub"><?= htmlspecialchars($sp['wifi_data']) ?></div>
            </div>
        </div>

        <div class="stg-row" onclick="openAutoDownModal('roaming_data', 'When roaming', '<?= htmlspecialchars($sp['roaming_data']) ?>')">
            <div class="stg-row-main">
                <div class="stg-row-title">When roaming</div>
                <div class="stg-row-sub"><?= htmlspecialchars($sp['roaming_data']) ?></div>
            </div>
        </div>
    </div>

    <!-- Media upload quality -->
    <div class="stg-sec-lbl">Media upload quality</div>
    <div class="stg-group">
        <div class="stg-row" onclick="openStgModal('uploadQualityModal')">
            <span class="stg-ico">🖼️</span>
            <div class="stg-row-main">
                <div class="stg-row-title">Media upload quality</div>
                <div class="stg-row-sub"><?= htmlspecialchars($sp['upload_quality']) ?></div>
            </div>
        </div>
    </div>
    <!-- Hidden Form for Instant Save -->
    <form id="stgSaveForm" method="POST" style="display:none;">
        <input type="hidden" name="save_storage_key" id="stgKeyInp">
        <input type="hidden" name="save_storage_val" id="stgValInp">
    </form>

    <!-- Manage Storage Modal -->
    <div id="manageStorageModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <div class="lc-card" style="text-align:center;">
            <div style="font-size:36px; margin-bottom:6px;">📁</div>
            <strong style="font-size:18px; display:block; margin-bottom:4px;">Storage Usage</strong>
            <div style="font-size:24px; font-weight:700; color:#008069; margin:8px 0;"><?= $storage_mb ?></div>
            <p style="font-size:13px; color:#667781; margin-bottom:16px;">Total <?= $uploads_files ?> photos, voice notes, and status files stored on server.</p>
            <button type="button" onclick="clearLocalAppCache()" class="lc-btn" style="background:#f59e0b; margin-bottom:10px;">🧹 Clear App Cache</button>
            <button type="button" onclick="closeStgModal('manageStorageModal')" class="lc-btn">Done</button>
        </div>
    </div>

    <!-- Network Usage Modal -->
    <div id="networkUsageModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <div class="lc-card">
            <strong style="font-size:17px; display:block; margin-bottom:12px;">🔄 Network usage</strong>
            <div style="background:#f8fafc; border-radius:14px; padding:12px 14px; margin-bottom:14px; border:1px solid #e2e8f0; font-size:14px;">
                <div style="display:flex; justify-content:space-between; padding:6px 0; border-bottom:1px solid #e2e8f0;"><span>📞 Calls</span><strong>Optimized</strong></div>
                <div style="display:flex; justify-content:space-between; padding:6px 0; border-bottom:1px solid #e2e8f0;"><span>🖼️ Media</span><strong><?= $storage_mb ?></strong></div>
                <div style="display:flex; justify-content:space-between; padding:6px 0;"><span>💬 Messages</span><strong>Active</strong></div>
            </div>
            <button type="button" onclick="closeStgModal('networkUsageModal')" class="lc-btn">Close</button>
        </div>
    </div>

    <!-- Auto-Download Checkboxes Modal -->
    <div id="autoDownModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <form method="POST" class="lc-card">
            <strong id="autoDownTitle" style="font-size:17px; display:block; margin-bottom:12px;">Media auto-download</strong>
            <input type="hidden" name="save_storage_key" id="autoDownKeyInp">
            <input type="hidden" name="is_checkbox_group" value="1">
            <div style="display:flex; flex-direction:column; gap:10px; margin-bottom:16px;">
                <label style="display:flex; align-items:center; gap:10px; font-size:15px; cursor:pointer;"><input type="checkbox" name="media_checks[]" value="Photos" id="chkPhotos" style="width:18px; height:18px; accent-color:#10B981;"> Photos</label>
                <label style="display:flex; align-items:center; gap:10px; font-size:15px; cursor:pointer;"><input type="checkbox" name="media_checks[]" value="Audio" id="chkAudio" style="width:18px; height:18px; accent-color:#10B981;"> Audio</label>
                <label style="display:flex; align-items:center; gap:10px; font-size:15px; cursor:pointer;"><input type="checkbox" name="media_checks[]" value="Videos" id="chkVideos" style="width:18px; height:18px; accent-color:#10B981;"> Videos</label>
                <label style="display:flex; align-items:center; gap:10px; font-size:15px; cursor:pointer;"><input type="checkbox" name="media_checks[]" value="Documents" id="chkDocs" style="width:18px; height:18px; accent-color:#10B981;"> Documents</label>
            </div>
            <button type="submit" class="lc-btn">OK</button>
        </form>
    </div>

    <!-- Upload Quality Modal -->
    <div id="uploadQualityModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <div class="lc-card">
            <strong style="font-size:17px; display:block; margin-bottom:6px;">Media upload quality</strong>
            <p style="font-size:12.5px; color:#667781; margin-bottom:14px;">Choose the quality of media files to be sent.</p>
            <div style="display:flex; flex-direction:column; gap:10px;">
                <button type="button" onclick="submitStgToggle('upload_quality', 'Standard quality')" style="width:100%; text-align:left; padding:12px 14px; border:1px solid #e2e8f0; border-radius:12px; background:#f8fafc; font-size:14.5px; font-weight:600; cursor:pointer;">🔘 Standard quality (Faster to send)</button>
                <button type="button" onclick="submitStgToggle('upload_quality', 'HD quality')" style="width:100%; text-align:left; padding:12px 14px; border:1px solid #e2e8f0; border-radius:12px; background:#f8fafc; font-size:14.5px; font-weight:600; cursor:pointer;">🔘 HD quality (Clearer, larger file)</button>
            </div>
        </div>
    </div>

    <script>
        function submitStgToggle(key, val) {
            localStorage.setItem('lc_stg_' + key, val);
            document.getElementById('stgKeyInp').value = key;
            document.getElementById('stgValInp').value = val;
            document.getElementById('stgSaveForm').submit();
        }
        function openAutoDownModal(key, title, curVal) {
            document.getElementById('autoDownTitle').innerText = title;
            document.getElementById('autoDownKeyInp').value = key;
            var isAll = (curVal === 'All media');
            document.getElementById('chkPhotos').checked = isAll || curVal.indexOf('Photos') !== -1;
            document.getElementById('chkAudio').checked = isAll || curVal.indexOf('Audio') !== -1;
            document.getElementById('chkVideos').checked = isAll || curVal.indexOf('Videos') !== -1;
            document.getElementById('chkDocs').checked = isAll || curVal.indexOf('Documents') !== -1;
            document.getElementById('autoDownModal').style.display = 'flex';
        }
        function clearLocalAppCache() {
            if ('caches' in window) {
                caches.keys().then(function(names) {
                    names.forEach(function(name) { caches.delete(name); });
                });
            }
            alert('App cache cleared successfully!');
            closeStgModal('manageStorageModal');
        }
        function openStgModal(id) { var el = document.getElementById(id); if (el) el.style.display = 'flex'; }
        function closeStgModal(id) { var el = document.getElementById(id); if (el) el.style.display = 'none'; }
    </script>
    <?php if (file_exists('leafchat_app_lock.php')) include_once 'leafchat_app_lock.php'; ?>
<?php if (file_exists('leafchat_appearance.php')) include_once 'leafchat_appearance.php'; ?>
<?php include __DIR__ . '/leafchat_appearance.php'; ?>

</body>
</html>
