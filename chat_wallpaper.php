<?php
// Per-Contact Chat Wallpaper & Bubble Theme Engine
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_chat_themes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        owner_id INT NOT NULL,
        peer_id INT NOT NULL,
        theme_key VARCHAR(40) DEFAULT 'default',
        bg_value VARCHAR(255) DEFAULT '#EDF7F1',
        bubble_out VARCHAR(60) DEFAULT '#d9fdd3',
        bubble_in VARCHAR(60) DEFAULT '#ffffff',
        text_out VARCHAR(30) DEFAULT '#111b21',
        text_in VARCHAR(30) DEFAULT '#111b21',
        dim_level INT DEFAULT 25,
        UNIQUE KEY uniq_owner_peer (owner_id, peer_id)
    )");
} catch (Throwable $e) {}

// Save Preset or Custom Photo Wallpaper for This Contact (or All Contacts)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_chat_theme'])) {
    $t_key = trim($_POST['theme_key'] ?? 'default');
    $bg_val = trim($_POST['bg_value'] ?? '#EDF7F1');
    $b_out = trim($_POST['bubble_out'] ?? '#d9fdd3');
    $b_in = trim($_POST['bubble_in'] ?? '#ffffff');
    $t_out = trim($_POST['text_out'] ?? '#111b21');
    $t_in = trim($_POST['text_in'] ?? '#111b21');
    $dim = max(0, min(80, (int)($_POST['dim_level'] ?? 25)));
    $apply_all = !empty($_POST['apply_all_chats']);

    if (!is_dir('uploads')) { @mkdir('uploads', 0755, true); }

    if (isset($_FILES['custom_wp_photo']) && $_FILES['custom_wp_photo']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['custom_wp_photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $wp_file = 'uploads/wp_' . $current_user_id . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES['custom_wp_photo']['tmp_name'], $wp_file)) {
                $t_key = 'photo';
                $bg_val = $wp_file;
            }
        }
    }

    $ins = $pdo->prepare("INSERT INTO user_chat_themes (owner_id, peer_id, theme_key, bg_value, bubble_out, bubble_in, text_out, text_in, dim_level)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE theme_key=VALUES(theme_key), bg_value=VALUES(bg_value), bubble_out=VALUES(bubble_out), bubble_in=VALUES(bubble_in), text_out=VALUES(text_out), text_in=VALUES(text_in), dim_level=VALUES(dim_level)");

    if ($apply_all) {
        // Save global fallback (peer_id = 0) and clear per-contact overrides
        $pdo->prepare("DELETE FROM user_chat_themes WHERE owner_id = ?")->execute([$current_user_id]);
        $ins->execute([$current_user_id, 0, $t_key, $bg_val, $b_out, $b_in, $t_out, $t_in, $dim]);
    } else {
        $ins->execute([$current_user_id, $chat_with_id, $t_key, $bg_val, $b_out, $b_in, $t_out, $t_in, $dim]);
    }

    header("Location: chat.php?chat_with=" . $chat_with_id);
    exit();
}

// Fetch Active Theme for This Contact (fallback to peer_id = 0 global chat theme)
$active_ct = [
    'theme_key' => 'default',
    'bg_value' => $my_wp ?? '#EDF7F1',
    'bubble_out' => '#d9fdd3',
    'bubble_in' => '#ffffff',
    'text_out' => '#111b21',
    'text_in' => '#111b21',
    'dim_level' => 25
];

$ct_st = $pdo->prepare("SELECT * FROM user_chat_themes WHERE owner_id = ? AND peer_id IN (?, 0) ORDER BY peer_id DESC LIMIT 1");
$ct_st->execute([$current_user_id, $chat_with_id]);
if ($row_ct = $ct_st->fetch(PDO::FETCH_ASSOC)) {
    $active_ct = $row_ct;
}
?>
<?php
$is_photo_wp = ($active_ct['theme_key'] === 'photo' && !empty($active_ct['bg_value']) && file_exists($active_ct['bg_value']));
$is_doodle = in_array($active_ct['theme_key'], ['default', 'dark_doodle']);
$doodle_stroke = ($active_ct['theme_key'] === 'dark_doodle') ? '%23ffffff' : '%23000000';
$doodle_op = ($active_ct['theme_key'] === 'dark_doodle') ? '0.045' : '0.05';
$doodle_svg = "data:image/svg+xml,%3Csvg xmlns='http://w3.org' width='90' height='90' viewBox='0 0 90 90'%3E%3Cg fill='none' stroke='{$doodle_stroke}' stroke-opacity='{$doodle_op}' stroke-width='1.5'%3E%3Cpath d='M18 22h18a6 6 0 0 1 6 6v8a6 6 0 0 1-6 6H24l-6 5v-5a6 6 0 0 1-6-6v-8a6 6 0 0 1 6-6z'/%3E%3Ccircle cx='66' cy='26' r='8'/%3E%3Cpath d='M56 64l6-6 6 6M22 66a7 7 0 1 0 14 0 7 7 0 1 0-14 0'/%3E%3C/g%3E%3C/svg%3E";
?>
<style id="perContactChatTheme">
    html, body, .messages-box {
        <?php if ($is_photo_wp): ?>
            background-color: #071511 !important;
        <?php else: ?>
            background-color: <?= htmlspecialchars($active_ct['bg_value']) ?> !important;
        <?php endif; ?>
    }
    .messages-box {
        position: relative;
        <?php if ($is_photo_wp): ?>
            background-image: linear-gradient(rgba(0,0,0,<?= round($active_ct['dim_level'] / 100, 2) ?>), rgba(0,0,0,<?= round($active_ct['dim_level'] / 100, 2) ?>)), url('<?= htmlspecialchars($active_ct['bg_value']) ?>') !important;
            background-size: cover !important;
            background-position: center !important;
            background-attachment: fixed !important;
        <?php elseif ($is_doodle): ?>
            background-image: url("<?= $doodle_svg ?>") !important;
            background-repeat: repeat !important;
        <?php else: ?>
            background-image: none !important;
        <?php endif; ?>
    }
    .msg-sent {
        background: <?= htmlspecialchars($active_ct['bubble_out']) ?> !important;
        color: <?= htmlspecialchars($active_ct['text_out']) ?> !important;
    }
    .msg-sent .msg-time {
        color: <?= $active_ct['text_out'] === '#ffffff' ? 'rgba(255,255,255,0.75)' : '#667781' ?> !important;
    }
    .msg-received {
        background: <?= htmlspecialchars($active_ct['bubble_in']) ?> !important;
        color: <?= htmlspecialchars($active_ct['text_in']) ?> !important;
    }
    .msg-received .msg-time {
        color: <?= $active_ct['text_in'] === '#ffffff' ? 'rgba(255,255,255,0.72)' : '#667781' ?> !important;
    }

    .ct-modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); backdrop-filter: blur(5px); z-index: 99999; align-items: center; justify-content: center; padding: 14px; }
    .ct-modal.open { display: flex; }
    .ct-card { background: #ffffff; color: #111b21; width: 100%; max-width: 390px; border-radius: 22px; padding: 20px; max-height: 88vh; overflow-y: auto; box-shadow: 0 12px 35px rgba(0,0,0,0.3); }
    .ct-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin: 12px 0 16px; }
    .ct-swatch { border: 2px solid #e9edef; border-radius: 14px; padding: 10px; cursor: pointer; display: flex; flex-direction: column; gap: 6px; transition: transform 0.15s; }
    .ct-swatch:active { transform: scale(0.97); }
    .ct-swatch.active { border-color: #059669; box-shadow: 0 0 0 2px rgba(5,150,105,0.25); }
    .ct-preview-box { height: 42px; border-radius: 9px; padding: 6px; display: flex; flex-direction: column; justify-content: space-between; border: 1px solid rgba(0,0,0,0.08); }
    .ct-pill-in { width: 55%; height: 9px; border-radius: 6px; }
    .ct-pill-out { width: 55%; height: 9px; border-radius: 6px; align-self: flex-end; }
</style>
<!-- Per-Contact Chat Theme & Wallpaper Modal -->
<div class="ct-modal" id="chatThemeModal" onclick="if(event.target===this) this.classList.remove('open')">
    <div class="ct-card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
            <strong style="font-size:17px;">🎨 Chat Theme & Wallpaper</strong>
            <button type="button" onclick="document.getElementById('chatThemeModal').classList.remove('open')" style="border:none; background:none; font-size:20px; cursor:pointer; color:#667781;">✕</button>
        </div>
        <p style="font-size:12.5px; color:#667781;">Customize wallpaper & bubble colors for <strong><?= htmlspecialchars($chat_user['name']) ?></strong></p>

        <form method="POST" enctype="multipart/form-data" id="chatThemeForm">
            <input type="hidden" name="save_chat_theme" value="1">
            <input type="hidden" name="theme_key" id="ctKey" value="<?= htmlspecialchars($active_ct['theme_key']) ?>">
            <input type="hidden" name="bg_value" id="ctBg" value="<?= htmlspecialchars($active_ct['bg_value']) ?>">
            <input type="hidden" name="bubble_out" id="ctOut" value="<?= htmlspecialchars($active_ct['bubble_out']) ?>">
            <input type="hidden" name="bubble_in" id="ctIn" value="<?= htmlspecialchars($active_ct['bubble_in']) ?>">
            <input type="hidden" name="text_out" id="ctTOut" value="<?= htmlspecialchars($active_ct['text_out']) ?>">
            <input type="hidden" name="text_in" id="ctTIn" value="<?= htmlspecialchars($active_ct['text_in']) ?>">

            <div class="ct-grid">
                <div class="ct-swatch <?= $active_ct['theme_key']==='default'?'active':'' ?>" onclick="pickChatPreset('default','#EDF7F1','#d9fdd3','#ffffff','#111b21','#111b21')">
                    <div class="ct-preview-box" style="background:#EDF7F1;"><div class="ct-pill-in" style="background:#ffffff;"></div><div class="ct-pill-out" style="background:#d9fdd3;"></div></div>
                    <strong style="font-size:12px;">Classic Doodle</strong>
                </div>
                <div class="ct-swatch <?= $active_ct['theme_key']==='dark_doodle'?'active':'' ?>" onclick="pickChatPreset('dark_doodle','#071511','#005c4b','#202c33','#ffffff','#ffffff')">
                    <div class="ct-preview-box" style="background:#071511;"><div class="ct-pill-in" style="background:#202c33;"></div><div class="ct-pill-out" style="background:#005c4b;"></div></div>
                    <strong style="font-size:12px;">Dark Doodle</strong>
                </div>
                <div class="ct-swatch <?= $active_ct['theme_key']==='aurora'?'active':'' ?>" onclick="pickChatPreset('aurora','#041f24','#0d9488','#11323b','#ffffff','#ffffff')">
                    <div class="ct-preview-box" style="background:#041f24;"><div class="ct-pill-in" style="background:#11323b;"></div><div class="ct-pill-out" style="background:#0d9488;"></div></div>
                    <strong style="font-size:12px;">Aurora Teal</strong>
                </div>
                <div class="ct-swatch <?= $active_ct['theme_key']==='indigo'?'active':'' ?>" onclick="pickChatPreset('indigo','#0f172a','#2563eb','#1e293b','#ffffff','#ffffff')">
                    <div class="ct-preview-box" style="background:#0f172a;"><div class="ct-pill-in" style="background:#1e293b;"></div><div class="ct-pill-out" style="background:#2563eb;"></div></div>
                    <strong style="font-size:12px;">Midnight Indigo</strong>
                </div>
                <div class="ct-swatch <?= $active_ct['theme_key']==='rose'?'active':'' ?>" onclick="pickChatPreset('rose','#fff1f2','#e11d48','#ffffff','#ffffff','#111b21')">
                    <div class="ct-preview-box" style="background:#fff1f2;"><div class="ct-pill-in" style="background:#ffffff;"></div><div class="ct-pill-out" style="background:#e11d48;"></div></div>
                    <strong style="font-size:12px;">Sunset Rose</strong>
                </div>
                <div class="ct-swatch <?= $active_ct['theme_key']==='gold'?'active':'' ?>" onclick="pickChatPreset('gold','#141210','#b45309','#26221e','#ffffff','#fef9c3')">
                    <div class="ct-preview-box" style="background:#141210;"><div class="ct-pill-in" style="background:#26221e;"></div><div class="ct-pill-out" style="background:#b45309;"></div></div>
                    <strong style="font-size:12px;">Obsidian Gold</strong>
                </div>
                <div class="ct-swatch <?= $active_ct['theme_key']==='violet'?'active':'' ?>" onclick="pickChatPreset('violet','#13091f','#7c3aed','#241338','#ffffff','#ffffff')">
                    <div class="ct-preview-box" style="background:#13091f;"><div class="ct-pill-in" style="background:#241338;"></div><div class="ct-pill-out" style="background:#7c3aed;"></div></div>
                    <strong style="font-size:12px;">Cyber Violet</strong>
                </div>
                <div class="ct-swatch <?= $active_ct['theme_key']==='mint'?'active':'' ?>" onclick="pickChatPreset('mint','#ecfdf5','#059669','#ffffff','#ffffff','#064e3b')">
                    <div class="ct-preview-box" style="background:#ecfdf5;"><div class="ct-pill-in" style="background:#ffffff;"></div><div class="ct-pill-out" style="background:#059669;"></div></div>
                    <strong style="font-size:12px;">CalyxChat Mint</strong>
                </div>
            </div>

            <!-- Custom Photo Wallpaper & Dimmer -->
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:14px; padding:12px; margin-bottom:12px;">
                <label style="display:block; font-size:12.5px; font-weight:700; color:#334155; margin-bottom:6px;">🖼️ Custom Photo Wallpaper</label>
                <input type="file" name="custom_wp_photo" accept="image/*" style="font-size:12px; width:100%; margin-bottom:10px;">
                <div style="display:flex; justify-content:space-between; font-size:12px; color:#64748b;">
                    <span>Wallpaper Dimmer</span>
                    <span id="dimValLbl"><?= (int)$active_ct['dim_level'] ?>%</span>
                </div>
                <input type="range" name="dim_level" min="0" max="80" value="<?= (int)$active_ct['dim_level'] ?>" oninput="document.getElementById('dimValLbl').innerText=this.value+'%'" style="width:100%; accent-color:#059669;">
            </div>

            <label style="display:flex; align-items:center; gap:8px; font-size:13px; color:#475569; margin-bottom:14px; cursor:pointer;">
                <input type="checkbox" name="apply_all_chats" value="1" style="width:16px; height:16px; accent-color:#059669;">
                <span>Apply to all chats</span>
            </label>

            <button type="submit" style="width:100%; padding:12px; background:#059669; color:#ffffff; border:none; border-radius:24px; font-size:14.5px; font-weight:700; cursor:pointer;">
                Save Chat Theme ✓
            </button>
        </form>
    </div>
</div>

<script>
function pickChatPreset(key, bg, outCol, inCol, tOut, tIn) {
    document.getElementById('ctKey').value = key;
    document.getElementById('ctBg').value = bg;
    document.getElementById('ctOut').value = outCol;
    document.getElementById('ctIn').value = inCol;
    document.getElementById('ctTOut').value = tOut;
    document.getElementById('ctTIn').value = tIn;
    document.getElementById('chatThemeForm').submit();
}
</script>
