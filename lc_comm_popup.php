<?php
if (isset($_GET['check_cg_popup']) && isset($pdo) && isset($current_user_id)) {
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: application/json');
    $lastId = (int)$_GET['check_cg_popup'];
    $st = $pdo->prepare("SELECT cm.id, cm.message, cm.group_id, cg.community_id, cg.name AS group_name, c.name AS comm_name, u.name AS sender_name
                         FROM community_messages cm
                         JOIN community_groups cg ON cm.group_id = cg.id
                         JOIN communities c ON cg.community_id = c.id
                         JOIN community_group_members cgm ON cg.id = cgm.group_id
                         JOIN users u ON cm.sender_id = u.id
                         WHERE cgm.user_id = ? AND cm.sender_id != ? AND cm.id > ?
                         ORDER BY cm.id DESC LIMIT 1");
    $st->execute([$current_user_id, $current_user_id, $lastId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    echo json_encode($row ?: ['id' => 0]);
    exit();
}
?>
<div id="lcCgLivePopup" style="display:none; position:fixed; top:14px; left:12px; right:12px; background:#113b32; color:#ffffff; padding:13px 16px; border-radius:16px; box-shadow:0 10px 28px rgba(0,0,0,0.3); z-index:2147483647; align-items:center; justify-content:space-between; gap:12px;">
    <div id="lcCgPopupClick" style="flex:1; min-width:0; cursor:pointer;">
        <div id="lcCgPopTitle" style="font-size:12.5px; font-weight:700; color:#55e688;"></div>
        <div id="lcCgPopBody" style="font-size:14px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-top:2px;"></div>
    </div>
    <button type="button" onclick="document.getElementById('lcCgLivePopup').style.display='none'" style="background:none; border:none; color:#ffffff; font-size:18px; cursor:pointer;">✕</button>
</div>
<script>
setInterval(function() {
    const lastSeen = parseInt(localStorage.getItem('lc_last_cg_msg_id') || '0', 10);
    fetch('lc_comm_popup.php?check_cg_popup=' + lastSeen)
        .then(r => r.json())
        .then(data => {
            if (data && data.id && parseInt(data.id, 10) > lastSeen) {
                localStorage.setItem('lc_last_cg_msg_id', data.id);
                if (lastSeen > 0) {
                    const box = document.getElementById('lcCgLivePopup');
                    document.getElementById('lcCgPopTitle').innerText = '🏘️ ' + data.comm_name + ' • ' + data.group_name;
                    document.getElementById('lcCgPopBody').innerText = data.sender_name + ': ' + data.message;
                    document.getElementById('lcCgPopupClick').onclick = function() {
                        window.location.href = 'communities.php?comm_id=' + data.community_id + '&cg_id=' + data.group_id;
                    };
                    box.style.display = 'flex';
                    setTimeout(() => { box.style.display = 'none'; }, 6000);
                }
            }
        }).catch(() => {});
}, 3500);
</script>
