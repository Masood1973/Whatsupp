<?php
// CalyxChat Style Chat 3-Dots Menu & More Submenu Module
if (isset($pdo) && isset($current_user_id) && isset($chat_with_id) && $chat_with_id > 0) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS user_blocks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            blocker_id INT NOT NULL,
            blocked_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_blk (blocker_id, blocked_id)
        )");
    } catch (Throwable $e) {}

    // 1. Export Chat as Downloadable .txt File
    if (isset($_GET['export_chat'])) {
        $st = $pdo->prepare("SELECT m.*, u.name AS sender_name FROM messages m JOIN users u ON m.sender_id = u.id WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?) ORDER BY m.id ASC");
        $st->execute([$current_user_id, $chat_with_id, $chat_with_id, $current_user_id]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $out = "CalyxChat Exported Conversation\n==============================\n\n";
        foreach ($rows as $r) {
            $time = $r['created_at'] ?? '';
            $out .= "[" . $time . "] " . $r['sender_name'] . ": " . ($r['message'] ?: '[Media File]') . "\n";
        }
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="LeafChat_Export_' . $chat_with_id . '.txt"');
        echo $out;
        exit();
    }

    // 2. Toggle Block / Unblock Contact
    if (isset($_GET['toggle_block'])) {
        $chk = $pdo->prepare("SELECT id FROM user_blocks WHERE blocker_id = ? AND blocked_id = ?");
        $chk->execute([$current_user_id, $chat_with_id]);
        if ($chk->fetch()) {
            $pdo->prepare("DELETE FROM user_blocks WHERE blocker_id = ? AND blocked_id = ?")->execute([$current_user_id, $chat_with_id]);
        } else {
            $pdo->prepare("INSERT IGNORE INTO user_blocks (blocker_id, blocked_id) VALUES (?, ?)")->execute([$current_user_id, $chat_with_id]);
        }
        echo "<script>window.location.href='chat.php?chat_with=" . $chat_with_id . "';</script>";
        exit();
    }
}

$is_contact_blocked = false;
$contact_profile = ['name' => 'Contact', 'phone' => '', 'bio' => 'Hey there! I am using LeafChat.', 'profile_pic' => ''];
if (isset($pdo) && isset($chat_with_id) && $chat_with_id > 0) {
    $bchk = $pdo->prepare("SELECT id FROM user_blocks WHERE blocker_id = ? AND blocked_id = ?");
    $bchk->execute([$current_user_id, $chat_with_id]);
    $is_contact_blocked = (bool)$bchk->fetch();

    $ust = $pdo->prepare("SELECT name, phone, bio, profile_pic FROM users WHERE id = ?");
    $ust->execute([$chat_with_id]);
    if ($u = $ust->fetch(PDO::FETCH_ASSOC)) {
        $contact_profile = $u;
    }
}
?>
<!-- In-Chat Live Search Bar -->
<div id="lcInChatSearchBar" style="display:none; position:fixed; top:58px; left:0; right:0; background:#ffffff; padding:8px 14px; box-shadow:0 4px 12px rgba(0,0,0,0.12); z-index:9990; align-items:center; gap:8px;">
    <input type="text" id="lcInChatSearchInp" onkeyup="filterInChatMessages(this.value)" placeholder="Search in this chat..." style="flex:1; padding:8px 14px; border-radius:20px; border:1px solid #cbd5e1; font-size:14px; outline:none;">
    <button type="button" onclick="closeInChatSearch()" style="background:none; border:none; font-size:18px; color:#64748b; cursor:pointer;">✕</button>
</div>

<!-- WhatsApp-Style 3-Dots Dropdown Menu -->
<div id="lcChatDotsOverlay" onclick="if(event.target===this) closeLcChatDots()" style="display:none; position:fixed; inset:0; background:transparent; z-index:99990;">
    <div id="lcChatMainDrop" style="position:fixed; top:54px; right:12px; background:#ffffff; color:#111b21; border-radius:16px; padding:8px 0; width:225px; box-shadow:0 8px 28px rgba(0,0,0,0.2); z-index:99991;">
        <button type="button" onclick="openLcChatSubModal('lcViewContactModal')" class="lc-cd-item">👤 <span>View contact</span></button>
        <button type="button" onclick="openInChatSearch()" class="lc-cd-item">🔍 <span>Search</span></button>
        <a href="chat.php?chat_with=<?= (int)$chat_with_id ?>&toggle_block=1" onclick="return confirm('Report this contact?')" class="lc-cd-item">👎 <span>Report</span></a>
        <a href="chat.php?chat_with=<?= (int)$chat_with_id ?>&toggle_block=1" class="lc-cd-item">🚫 <span><?= $is_contact_blocked ? 'Unblock' : 'Block' ?></span></a>
        <button type="button" onclick="toggleLcMuteChat()" class="lc-cd-item">🔕 <span id="lcMuteLabel">Mute notifications</span></button>
        <button type="button" onclick="openLcChatSubModal('lcDisappearModal')" class="lc-cd-item">⏳ <span>Disappearing messages</span></button>
        <button type="button" onclick="showLcMoreSubmenu()" class="lc-cd-item" style="justify-content:space-between;">
            <span style="display:flex; align-items:center; gap:12px;">⋯ <span>More</span></span>
            <span style="color:#64748b;">▸</span>
        </button>
    </div>

    <!-- More Sub-Menu -->
    <div id="lcChatMoreDrop" style="display:none; position:fixed; top:54px; right:12px; background:#ffffff; color:#111b21; border-radius:16px; padding:8px 0; width:230px; box-shadow:0 8px 28px rgba(0,0,0,0.2); z-index:99992;">
        <button type="button" onclick="openLcSharedMediaModal()" class="lc-cd-item">🖼️ <span>Media, links and docs</span></button>
        <a href="chat.php?chat_with=<?= (int)$chat_with_id ?>&clear_chat=1" onclick="return confirm('Clear all messages in this chat?')" class="lc-cd-item">🗑️ <span>Clear chat</span></a>
        <a href="chat.php?chat_with=<?= (int)$chat_with_id ?>&export_chat=1" class="lc-cd-item">📤 <span>Export chat</span></a>
        <button type="button" onclick="addLcChatShortcut()" class="lc-cd-item">📲 <span>Add shortcut</span></button>
    </div>
</div>

<style>
    .lc-cd-item {
        width: 100%; display: flex; align-items: center; gap: 12px;
        padding: 11px 18px; border: none; background: transparent;
        font-size: 14.5px; font-weight: 500; color: #111b21;
        text-decoration: none; cursor: pointer; text-align: left;
    }
    .lc-cd-item:hover { background: #f1f5f9; }
</style>
<!-- Modal 1: View Contact Info -->
<div id="lcViewContactModal" onclick="if(event.target===this) this.style.display='none'" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.62); backdrop-filter:blur(6px); z-index:999999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#ffffff; color:#1e293b; border-radius:24px; width:100%; max-width:350px; padding:22px; text-align:center; box-shadow:0 18px 45px rgba(0,0,0,0.3);">
        <div style="display:flex; justify-content:flex-end;">
            <button type="button" onclick="document.getElementById('lcViewContactModal').style.display='none'" style="border:none; background:none; font-size:20px; color:#64748b; cursor:pointer;">✕</button>
        </div>
        <div style="width:76px; height:76px; border-radius:50%; background:#e2e8f0; margin:0 auto 12px; display:flex; align-items:center; justify-content:center; font-size:30px; font-weight:700; color:#475569; overflow:hidden;">
            <?php if (!empty($contact_profile['profile_pic']) && file_exists($contact_profile['profile_pic'])): ?>
                <img src="<?= htmlspecialchars($contact_profile['profile_pic']) ?>" style="width:100%; height:100%; object-fit:cover;">
            <?php else: ?>
                <?= strtoupper(substr($contact_profile['name'] ?? 'U', 0, 1)) ?>
            <?php endif; ?>
        </div>
        <h3 style="font-size:19px; margin-bottom:4px;"><?= htmlspecialchars($contact_profile['name'] ?? 'Contact') ?></h3>
        <div style="font-size:13.5px; color:#059669; font-weight:600; margin-bottom:10px;"><?= htmlspecialchars($contact_profile['phone'] ?: 'CalyxChat User') ?></div>
        <div style="background:#f8fafc; padding:10px 14px; border-radius:14px; font-size:13px; color:#475569; margin-bottom:16px;">
            <?= htmlspecialchars($contact_profile['bio'] ?: 'Hey there! I am using LeafChat.') ?>
        </div>
        <div style="display:flex; gap:10px;">
            <a href="call_screen.php?user_id=<?= (int)$chat_with_id ?>&type=voice" style="flex:1; padding:10px; border-radius:14px; background:#ecfdf5; color:#059669; text-decoration:none; font-weight:700; font-size:13px;">📞 Voice</a>
            <a href="call_screen.php?user_id=<?= (int)$chat_with_id ?>&type=video" style="flex:1; padding:10px; border-radius:14px; background:#eff6ff; color:#2563eb; text-decoration:none; font-weight:700; font-size:13px;">📹 Video</a>
        </div>
    </div>
</div>

<!-- Modal 2: Disappearing Messages Timer -->
<div id="lcDisappearModal" onclick="if(event.target===this) this.style.display='none'" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.62); backdrop-filter:blur(6px); z-index:999999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#ffffff; color:#1e293b; border-radius:24px; width:100%; max-width:340px; padding:22px; box-shadow:0 18px 45px rgba(0,0,0,0.3);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
            <strong style="font-size:16.5px;">⏳ Disappearing Messages</strong>
            <button type="button" onclick="document.getElementById('lcDisappearModal').style.display='none'" style="border:none; background:none; font-size:18px; color:#64748b; cursor:pointer;">✕</button>
        </div>
        <p style="font-size:12.5px; color:#64748b; margin-bottom:14px;">Set timer for new messages in this chat:</p>
        <div style="display:flex; flex-direction:column; gap:8px;">
            <button type="button" onclick="setLcDisappearTimer('24 Hours')" class="lc-cd-item" style="background:#f8fafc; border-radius:12px;">⏱️ 24 Hours</button>
            <button type="button" onclick="setLcDisappearTimer('7 Days')" class="lc-cd-item" style="background:#f8fafc; border-radius:12px;">📅 7 Days</button>
            <button type="button" onclick="setLcDisappearTimer('Off')" class="lc-cd-item" style="background:#fef2f2; color:#dc2626; border-radius:12px;">🚫 Off</button>
        </div>
    </div>
</div>

<!-- Modal 3: Media, Links and Docs -->
<div id="lcSharedMediaModal" onclick="if(event.target===this) this.style.display='none'" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.62); backdrop-filter:blur(6px); z-index:999999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#ffffff; color:#1e293b; border-radius:24px; width:100%; max-width:370px; padding:20px; max-height:82vh; overflow-y:auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <strong style="font-size:16.5px;">🖼️ Media, links and docs</strong>
            <button type="button" onclick="document.getElementById('lcSharedMediaModal').style.display='none'" style="border:none; background:none; font-size:18px; color:#64748b; cursor:pointer;">✕</button>
        </div>
        <div id="lcSharedMediaGrid" style="display:grid; grid-template-columns:repeat(3, 1fr); gap:8px;"></div>
    </div>
</div>
<script>
const lcChatTargetId = <?= (int)($chat_with_id ?? 0) ?>;

window.toggleLcChatDotsMenu = function(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    const ov = document.getElementById('lcChatDotsOverlay');
    const mainD = document.getElementById('lcChatMainDrop');
    const moreD = document.getElementById('lcChatMoreDrop');
    if (!ov) return;
    if (ov.style.display === 'block') {
        ov.style.display = 'none';
    } else {
        mainD.style.display = 'block';
        moreD.style.display = 'none';
        ov.style.display = 'block';
        const isMuted = localStorage.getItem('lc_mute_chat_' + lcChatTargetId) === '1';
        const lbl = document.getElementById('lcMuteLabel');
        if (lbl) lbl.innerText = isMuted ? 'Unmute notifications' : 'Mute notifications';
    }
};

function closeLcChatDots() {
    const ov = document.getElementById('lcChatDotsOverlay');
    if (ov) ov.style.display = 'none';
}

function showLcMoreSubmenu() {
    document.getElementById('lcChatMainDrop').style.display = 'none';
    document.getElementById('lcChatMoreDrop').style.display = 'block';
}

function openLcChatSubModal(id) {
    closeLcChatDots();
    const m = document.getElementById(id);
    if (m) m.style.display = 'flex';
}

function openInChatSearch() {
    closeLcChatDots();
    const bar = document.getElementById('lcInChatSearchBar');
    if (bar) {
        bar.style.display = 'flex';
        document.getElementById('lcInChatSearchInp').focus();
    }
}

function closeInChatSearch() {
    document.getElementById('lcInChatSearchBar').style.display = 'none';
    document.getElementById('lcInChatSearchInp').value = '';
    filterInChatMessages('');
}

function filterInChatMessages(q) {
    q = q.toLowerCase();
    document.querySelectorAll('.msg-bubble').forEach(b => {
        b.style.display = b.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
}

function toggleLcMuteChat() {
    closeLcChatDots();
    const key = 'lc_mute_chat_' + lcChatTargetId;
    const next = localStorage.getItem(key) === '1' ? '0' : '1';
    localStorage.setItem(key, next);
    alert(next === '1' ? '🔕 Notifications muted for this chat.' : '🔔 Notifications unmuted.');
}

function setLcDisappearTimer(val) {
    localStorage.setItem('lc_disappear_' + lcChatTargetId, val);
    document.getElementById('lcDisappearModal').style.display = 'none';
    alert('⏳ Disappearing messages set to: ' + val);
}

function openLcSharedMediaModal() {
    closeLcChatDots();
    const grid = document.getElementById('lcSharedMediaGrid');
    grid.innerHTML = '';
    const imgs = document.querySelectorAll('.messages-box img');
    if (imgs.length === 0) {
        grid.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:24px; color:#64748b; font-size:13px;">No shared media in this chat yet.</div>';
    } else {
        imgs.forEach(img => {
            const tile = document.createElement('a');
            tile.href = img.src;
            tile.target = '_blank';
            tile.style.cssText = 'aspect-ratio:1/1; border-radius:10px; overflow:hidden; display:block; background:#f1f5f9;';
            tile.innerHTML = '<img src="' + img.src + '" style="width:100%; height:100%; object-fit:cover;">';
            grid.appendChild(tile);
        });
    }
    document.getElementById('lcSharedMediaModal').style.display = 'flex';
}

function addLcChatShortcut() {
    closeLcChatDots();
    const url = window.location.href;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).catch(() => {});
    }
    alert('📲 Chat shortcut link copied! Add to Home Screen from your browser menu to pin this contact.');
}
</script>
