<?php
// CalyxChat Rich Attachment Menu Handler (Android & iOS Direct Touch Compatible)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lc_attach_action']) && isset($pdo) && isset($current_user_id)) {
    $act = $_POST['lc_attach_action'];
    $target_uid = isset($chat_with_id) ? (int)$chat_with_id : 0;
    $target_gid = isset($group_id) ? (int)$group_id : 0;
    $msg_text = '';
    $media_url = null;

    if (!is_dir('uploads')) { @mkdir('uploads', 0755, true); }

    // 1. File Upload (Document, Photo/Video, Camera, Audio)
    if (isset($_FILES['lc_attach_file']) && $_FILES['lc_attach_file']['error'] === UPLOAD_ERR_OK) {
        $orig_name = basename($_FILES['lc_attach_file']['name']);
        $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp','mp4','webm','mov','mp3','ogg','wav','m4a','pdf','doc','docx','xls','xlsx','txt','zip'];
        if (in_array($ext, $allowed)) {
            $save_path = 'uploads/att_' . $current_user_id . '_' . time() . '_' . rand(100,999) . '.' . $ext;
            if (move_uploaded_file($_FILES['lc_attach_file']['tmp_name'], $save_path)) {
                $media_url = $save_path;
                if ($act === 'document') {
                    $msg_text = "📄 Document: " . $orig_name;
                } elseif ($act === 'audio') {
                    $msg_text = "🎧 Audio: " . $orig_name;
                }
            }
        }
    }

    // 2. Contact Share
    if ($act === 'contact') {
        $c_name = trim($_POST['share_contact_name'] ?? '');
        $c_phone = trim($_POST['share_contact_phone'] ?? '');
        if ($c_name !== '') {
            $msg_text = "👤 Contact: " . $c_name . ($c_phone ? " (" . $c_phone . ")" : "");
        }
    }

    // 3. Poll Share
    if ($act === 'poll') {
        $q = trim($_POST['poll_question'] ?? '');
        $o1 = trim($_POST['poll_opt1'] ?? '');
        $o2 = trim($_POST['poll_opt2'] ?? '');
        $o3 = trim($_POST['poll_opt3'] ?? '');
        if ($q !== '' && ($o1 !== '' || $o2 !== '')) {
            $opts = array_filter([$o1, $o2, $o3]);
            $msg_text = "📊 POLL: " . $q . "\n• " . implode("\n• ", $opts);
        }
    }

    // 4. Sticker Share
    if ($act === 'sticker') {
        $stk = trim($_POST['sticker_val'] ?? '😊');
        $msg_text = $stk;
    }

    // Insert into 1-to-1 chat OR Group chat
    if ($msg_text !== '' || $media_url !== null) {
        if ($target_uid > 0) {
            $ins = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, media_url) VALUES (?, ?, ?, ?)");
            $ins->execute([$current_user_id, $target_uid, $msg_text, $media_url]);
            echo "<script>window.location.href='chat.php?chat_with=" . $target_uid . "';</script>";
            exit();
        } elseif ($target_gid > 0) {
            $ins = $pdo->prepare("INSERT INTO group_messages (group_id, sender_id, message, media_url) VALUES (?, ?, ?, ?)");
            $ins->execute([$target_gid, $current_user_id, $msg_text, $media_url]);
            echo "<script>window.location.href='group_chat.php?group_id=" . $target_gid . "';</script>";
            exit();
        }
    }
}
?>

<!-- Attachment Floating Menu (Android & iOS Direct Touch Compatible) -->
<div id="lcAttachMenuOverlay" onclick="if(event.target===this) this.style.display='none'" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.25); z-index:999998;">
    <div style="position:fixed; bottom:74px; left:14px; background:#ffffff; border-radius:20px; padding:10px 8px; width:235px; box-shadow:0 10px 30px rgba(0,0,0,0.18); z-index:999999;">
        
        <!-- 1. Document -->
        <div class="lc-att-item" style="position:relative; overflow:hidden;">
            <span class="lc-att-ico" style="background:#7c3aed;">📄</span><span>Document</span>
            <input type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.txt,.zip" onchange="submitDirectLcFile(this, 'document')" style="position:absolute; inset:0; opacity:0; width:100%; height:100%; cursor:pointer; font-size:80px;">
        </div>

        <!-- 2. Photos & videos -->
        <div class="lc-att-item" style="position:relative; overflow:hidden;">
            <span class="lc-att-ico" style="background:#2563eb;">🖼️</span><span>Photos &amp; videos</span>
            <input type="file" accept="image/*,video/*" onchange="submitDirectLcFile(this, 'media')" style="position:absolute; inset:0; opacity:0; width:100%; height:100%; cursor:pointer; font-size:80px;">
        </div>

        <!-- 3. Camera -->
        <div class="lc-att-item" style="position:relative; overflow:hidden;">
            <span class="lc-att-ico" style="background:#ec4899;">📷</span><span>Camera</span>
            <input type="file" accept="image/*" capture="environment" onchange="submitDirectLcFile(this, 'camera')" style="position:absolute; inset:0; opacity:0; width:100%; height:100%; cursor:pointer; font-size:80px;">
        </div>

        <!-- 4. Audio -->
        <div class="lc-att-item" style="position:relative; overflow:hidden;">
            <span class="lc-att-ico" style="background:#f97316;">🎧</span><span>Audio</span>
            <input type="file" accept="audio/*" onchange="submitDirectLcFile(this, 'audio')" style="position:absolute; inset:0; opacity:0; width:100%; height:100%; cursor:pointer; font-size:80px;">
        </div>

        <!-- 5. Contact -->
        <button type="button" onclick="openLcSubModal('lcContactModal')" class="lc-att-item">
            <span class="lc-att-ico" style="background:#0284c7;">👤</span><span>Contact</span>
        </button>

        <!-- 6. Poll -->
        <button type="button" onclick="openLcSubModal('lcPollModal')" class="lc-att-item">
            <span class="lc-att-ico" style="background:#eab308;">📊</span><span>Poll</span>
        </button>

        <!-- 7. New sticker -->
        <button type="button" onclick="openLcSubModal('lcStickerModal')" class="lc-att-item">
            <span class="lc-att-ico" style="background:#10b981;">✨</span><span>New sticker</span>
        </button>
    </div>
</div>

<style>
    .lc-att-item {
        width: 100%; display: flex; align-items: center; gap: 14px;
        padding: 10px 12px; border: none; background: transparent;
        font-size: 15.5px; font-weight: 500; color: #111b21;
        border-radius: 12px; cursor: pointer; text-align: left;
    }
    .lc-att-item:hover { background: #f1f5f9; }
    .lc-att-ico {
        width: 30px; height: 30px; border-radius: 8px; color: #ffffff;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 15px; flex-shrink: 0;
    }
</style>
<!-- Sub-Modal 1: Share Contact -->
<div id="lcContactModal" onclick="if(event.target===this) this.style.display='none'" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.55); z-index:999999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#fff; border-radius:20px; width:100%; max-width:350px; padding:20px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <strong style="font-size:16px;">👤 Share Contact</strong>
            <button type="button" onclick="document.getElementById('lcContactModal').style.display='none'" style="border:none; background:none; font-size:18px; cursor:pointer;">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="lc_attach_action" value="contact">
            <input type="text" name="share_contact_name" placeholder="Contact Name" required style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:10px; margin-bottom:10px; font-size:14px;">
            <input type="text" name="share_contact_phone" placeholder="Phone Number (e.g. +974...)" required style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:10px; margin-bottom:14px; font-size:14px;">
            <button type="submit" style="width:100%; padding:11px; background:#0284c7; color:#fff; border:none; border-radius:22px; font-weight:700; cursor:pointer;">Send Contact ➤</button>
        </form>
    </div>
</div>

<!-- Sub-Modal 2: Create Poll -->
<div id="lcPollModal" onclick="if(event.target===this) this.style.display='none'" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.55); z-index:999999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#fff; border-radius:20px; width:100%; max-width:350px; padding:20px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <strong style="font-size:16px;">📊 Create Poll</strong>
            <button type="button" onclick="document.getElementById('lcPollModal').style.display='none'" style="border:none; background:none; font-size:18px; cursor:pointer;">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="lc_attach_action" value="poll">
            <input type="text" name="poll_question" placeholder="Ask a question..." required style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:10px; margin-bottom:10px; font-size:14px;">
            <input type="text" name="poll_opt1" placeholder="Option 1" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:10px; margin-bottom:8px; font-size:13.5px;">
            <input type="text" name="poll_opt2" placeholder="Option 2" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:10px; margin-bottom:8px; font-size:13.5px;">
            <input type="text" name="poll_opt3" placeholder="Option 3 (optional)" style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:10px; margin-bottom:14px; font-size:13.5px;">
            <button type="submit" style="width:100%; padding:11px; background:#eab308; color:#111b21; border:none; border-radius:22px; font-weight:700; cursor:pointer;">Send Poll ➤</button>
        </form>
    </div>
</div>

<!-- Sub-Modal 3: Stickers -->
<div id="lcStickerModal" onclick="if(event.target===this) this.style.display='none'" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.55); z-index:999999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#fff; border-radius:20px; width:100%; max-width:340px; padding:20px; text-align:center;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <strong style="font-size:16px;">✨ Stickers</strong>
            <button type="button" onclick="document.getElementById('lcStickerModal').style.display='none'" style="border:none; background:none; font-size:18px; cursor:pointer;">✕</button>
        </div>
        <form method="POST" id="lcStickerForm">
            <input type="hidden" name="lc_attach_action" value="sticker">
            <input type="hidden" name="sticker_val" id="lcStickerVal" value="❤️">
            <div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:10px; font-size:32px;">
                <?php foreach (['❤️','😂','👍','🎉','🔥','😍','🙏','🌹','🥳','😎','💯','✨'] as $st): ?>
                    <button type="button" onclick="document.getElementById('lcStickerVal').value='<?= $st ?>'; document.getElementById('lcStickerForm').submit();" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:14px; padding:8px; font-size:30px; cursor:pointer;"><?= $st ?></button>
                <?php endforeach; ?>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    ['lcAttachMenuOverlay', 'lcContactModal', 'lcPollModal', 'lcStickerModal'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });
});

window.toggleLcAttachMenu = function(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    var m = document.getElementById('lcAttachMenuOverlay');
    if (!m) return;
    m.style.display = (m.style.display === 'block') ? 'none' : 'block';
};

function submitDirectLcFile(input, actionType) {
    if (!input.files || !input.files[0]) return;
    document.getElementById('lcAttachMenuOverlay').style.display = 'none';
    var fd = new FormData();
    fd.append('lc_attach_action', actionType);
    fd.append('lc_attach_file', input.files[0]);
    fetch(window.location.href, { method: 'POST', body: fd })
        .then(function() { window.location.reload(); })
        .catch(function() { window.location.reload(); });
}

function openLcSubModal(id) {
    document.getElementById('lcAttachMenuOverlay').style.display = 'none';
    var sub = document.getElementById(id);
    if (sub) sub.style.display = 'flex';
}
</script>
