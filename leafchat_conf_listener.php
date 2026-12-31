<?php

if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($pdo) && file_exists('db.php')) { require_once 'db.php'; }
// CalyxChat Incoming Joint/Conference Call Listener & Ringtone Popup

if (isset($_GET['check_conf_invite']) && isset($_SESSION['user_id']) && isset($pdo)) { }
// CalyxChat Incoming Joint/Conference Call Listener & Ringtone Popup
if (isset($_GET['check_conf_invite']) && isset($_SESSION['user_id']) && isset($pdo)) {
    header('Content-Type: application/json');
    $uid = (int)$_SESSION['user_id'];
    try {
        $st = $pdo->prepare("SELECT ci.id, ci.room_code, ci.call_type, u.name AS inviter_name
                             FROM conf_invites ci
                             JOIN users u ON u.id = ci.inviter_id
                             WHERE ci.invitee_id = ? AND ci.status = 'ringing'
                             AND ci.created_at >= NOW() - INTERVAL 45 SECOND
                             ORDER BY ci.id DESC LIMIT 1");
        $st->execute([$uid]);
        $inv = $st->fetch(PDO::FETCH_ASSOC);
        echo json_encode(['invite' => $inv ?: null]);
    } catch (Throwable $e) {
        echo json_encode(['invite' => null]);
    }
    exit();
}

if (isset($_GET['respond_conf_invite']) && isset($_SESSION['user_id']) && isset($pdo)) {
    $inv_id = (int)($_GET['inv_id'] ?? 0);
    $ans = ($_GET['ans'] ?? '') === 'accept' ? 'accepted' : 'declined';
    try {
        $pdo->prepare("UPDATE conf_invites SET status = ? WHERE id = ? AND invitee_id = ?")
            ->execute([$ans, $inv_id, (int)$_SESSION['user_id']]);
    } catch (Throwable $e) {}
    exit('ok');
}
?>

<!-- Incoming Joint Call Full-Screen Popup -->
<div id="lcConfIncomingModal" style="display:none; position:fixed; inset:0; background:linear-gradient(160deg,#071511,#004d40); color:#fff; z-index:2147483647; flex-direction:column; align-items:center; justify-content:space-between; padding:55px 20px;">
    <div style="text-align:center;">
        <div style="font-size:13px; color:#10B981; font-weight:700; margin-bottom:14px;">👥 INCOMING JOINT CALL</div>
        <div id="lcConfCallerAvatar" style="width:96px; height:96px; border-radius:50%; background:#10B981; margin:0 auto 14px; display:flex; align-items:center; justify-content:center; font-size:38px; font-weight:700;">👥</div>
        <div id="lcConfCallerName" style="font-size:24px; font-weight:700;">Contact</div>
        <div id="lcConfCallSub" style="font-size:15px; color:#d9fdd3; margin-top:6px;">Ringing...</div>
    </div>

    <div style="display:flex; gap:48px; align-items:center; margin-bottom:24px;">
        <button type="button" onclick="replyConfInvite('decline')" style="width:66px; height:66px; border-radius:50%; background:#ea4335; color:#fff; border:none; font-size:26px; cursor:pointer; box-shadow:0 6px 20px rgba(234,67,53,0.45);">📵</button>
        <button type="button" onclick="replyConfInvite('accept')" style="width:66px; height:66px; border-radius:50%; background:#10B981; color:#fff; border:none; font-size:26px; cursor:pointer; box-shadow:0 6px 20px rgba(37,211,102,0.45);">📞</button>
    </div>
</div>

<script>
(function() {
    let activeInvite = null;
    let ringTimer = null;

    function playConfBell() {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            const ctx = new Ctx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(520, ctx.currentTime);
            osc.frequency.setValueAtTime(660, ctx.currentTime + 0.18);
            gain.gain.setValueAtTime(0.25, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.55);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.55);
        } catch (e) {}
    }

    window.replyConfInvite = function(action) {
        if (!activeInvite) return;
        if (ringTimer) { clearInterval(ringTimer); ringTimer = null; }
        const inv = activeInvite;
        activeInvite = null;
        document.getElementById('lcConfIncomingModal').style.display = 'none';

        fetch('leafchat_conf_listener.php?respond_conf_invite=1&inv_id=' + inv.id + '&ans=' + action)
            .finally(() => {
                if (action === 'accept') {
                    window.location.href = 'conference_call.php?room=' + encodeURIComponent(inv.room_code) + '&type=' + encodeURIComponent(inv.call_type);
                }
            });
    };

    setInterval(() => {
        if (window.location.pathname.indexOf('conference_call.php') !== -1) return;
        fetch('leafchat_conf_listener.php?check_conf_invite=1')
            .then(r => r.json())
            .then(data => {
                if (data.invite && (!activeInvite || activeInvite.id !== data.invite.id)) {
                    activeInvite = data.invite;
                    document.getElementById('lcConfCallerName').innerText = data.invite.inviter_name || 'CalyxChat User';
                    document.getElementById('lcConfCallerAvatar').innerText = (data.invite.inviter_name || 'U').charAt(0).toUpperCase();
                    document.getElementById('lcConfCallSub').innerText = 'Joint ' + (data.invite.call_type === 'video' ? 'Video' : 'Voice') + ' Call...';
                    document.getElementById('lcConfIncomingModal').style.display = 'flex';
                    playConfBell();
                    if (!ringTimer) ringTimer = setInterval(playConfBell, 1800);
                } else if (!data.invite && activeInvite) {
                    activeInvite = null;
                    if (ringTimer) { clearInterval(ringTimer); ringTimer = null; }
                    document.getElementById('lcConfIncomingModal').style.display = 'none';
                }
            }).catch(() => {});
    }, 2000);
})();
</script>
