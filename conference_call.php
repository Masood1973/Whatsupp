<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int)$_SESSION['user_id'];
$room_code = preg_replace('/[^a-zA-Z0-9_-]/', '', $_GET['room'] ?? '');
$call_type = (isset($_GET['type']) && $_GET['type'] === 'video') ? 'video' : 'voice';

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS conf_rooms (
        room_code VARCHAR(60) PRIMARY KEY,
        host_id INT NOT NULL,
        call_type VARCHAR(20) DEFAULT 'voice',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS conf_participants (
        room_code VARCHAR(60) NOT NULL,
        user_id INT NOT NULL,
        last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (room_code, user_id)
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS conf_invites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        room_code VARCHAR(60) NOT NULL,
        inviter_id INT NOT NULL,
        invitee_id INT NOT NULL,
        call_type VARCHAR(20) DEFAULT 'voice',
        status VARCHAR(20) DEFAULT 'ringing',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS conf_signals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        room_code VARCHAR(60) NOT NULL,
        sender_id INT NOT NULL,
        target_id INT NOT NULL,
        sig_type VARCHAR(30) NOT NULL,
        sig_data MEDIUMTEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Throwable $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['invite_more']) && $room_code !== '') {
    $raw = json_decode(file_get_contents('php://input'), true);
    $uid = (int)($raw['invitee_id'] ?? 0);
    if ($uid > 0 && $uid !== $current_user_id) {
        $pdo->prepare("INSERT INTO conf_invites (room_code, inviter_id, invitee_id, call_type, status) VALUES (?, ?, ?, ?, 'ringing')")
            ->execute([$room_code, $current_user_id, $uid, $call_type]);
    }
    header('Content-Type: application/json');
    echo json_encode(['ok' => true]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['send_signal']) && $room_code !== '') {
    $raw = json_decode(file_get_contents('php://input'), true);
    $target_id = (int)($raw['target_id'] ?? 0);
    if ($target_id > 0 && !empty($raw['type']) && isset($raw['data'])) {
        $pdo->prepare("INSERT INTO conf_signals (room_code, sender_id, target_id, sig_type, sig_data) VALUES (?, ?, ?, ?, ?)")
            ->execute([$room_code, $current_user_id, $target_id, $raw['type'], json_encode($raw['data'])]);
    }
    header('Content-Type: application/json');
    echo json_encode(['ok' => true]);
    exit();
}

if (isset($_GET['poll_conf']) && $room_code !== '') {
    header('Content-Type: application/json');
    $last_sig = isset($_GET['last_sig']) ? (int)$_GET['last_sig'] : 0;

    $pdo->prepare("REPLACE INTO conf_participants (room_code, user_id, last_seen) VALUES (?, ?, NOW())")
        ->execute([$room_code, $current_user_id]);
    $pdo->exec("DELETE FROM conf_participants WHERE last_seen < NOW() - INTERVAL 14 SECOND");

    $p_st = $pdo->prepare("SELECT u.id, u.name FROM conf_participants cp JOIN users u ON cp.user_id = u.id WHERE cp.room_code = ? AND u.id != ?");
    $p_st->execute([$room_code, $current_user_id]);
    $peers = $p_st->fetchAll(PDO::FETCH_ASSOC);

    $s_st = $pdo->prepare("SELECT id, sender_id, sig_type, sig_data FROM conf_signals WHERE room_code = ? AND target_id = ? AND id > ? ORDER BY id ASC");
    $s_st->execute([$room_code, $current_user_id, $last_sig]);
    $signals = $s_st->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['peers' => $peers, 'signals' => $signals]);
    exit();
}

if (isset($_GET['leave_conf']) && $room_code !== '') {
    $pdo->prepare("DELETE FROM conf_participants WHERE room_code = ? AND user_id = ?")->execute([$room_code, $current_user_id]);
    exit('left');
}

if ($room_code === '') {
    $room_code = 'conf_' . $current_user_id . '_' . time();
    header("Location: conference_call.php?room=" . $room_code . "&type=" . $call_type);
    exit();
}

$c_st = $pdo->prepare("SELECT id, name FROM users WHERE id != ? ORDER BY name ASC");
$c_st->execute([$current_user_id]);
$all_contacts = $c_st->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CalyxChat Joint Call</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body { background: #071511; color: #fff; height: 100vh; height: 100dvh; display: flex; flex-direction: column; justify-content: space-between; overflow: hidden; }
        .cf-header { padding: 14px 18px; background: rgba(17,27,33,0.92); display: flex; align-items: center; justify-content: space-between; }
        .cf-grid { flex: 1; display: grid; gap: 8px; padding: 10px; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); align-content: center; overflow-y: auto; }
        .tile { position: relative; background: #1f2c34; border-radius: 16px; overflow: hidden; min-height: 205px; display: flex; flex-direction: column; align-items: center; justify-content: center; border: 1px solid rgba(255,255,255,0.12); }
        .tile video { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
        .tile.self video { transform: scaleX(-1); }
        .tile-av { width: 70px; height: 70px; border-radius: 50%; background: #10B981; display: flex; align-items: center; justify-content: center; font-size: 26px; font-weight: 700; }
        .tile-name { position: absolute; bottom: 10px; left: 10px; background: rgba(0,0,0,0.6); padding: 4px 10px; border-radius: 10px; font-size: 12px; font-weight: 600; z-index: 3; }
        .controls-bar { background: rgba(17,27,33,0.95); padding: 12px 22px; border-radius: 40px; display: flex; align-items: center; gap: 14px; margin: 0 auto 18px; }
        .ctrl-btn { width: 48px; height: 48px; border-radius: 50%; background: rgba(255,255,255,0.16); color: #fff; border: none; font-size: 18px; cursor: pointer; }
        .ctrl-btn.active { background: #fff; color: #111b21; }
        .end-btn { width: 54px; height: 54px; border-radius: 50%; background: #ea4335; color: #fff; font-size: 21px; border: none; cursor: pointer; }
    </style>
</head>
<body>
    <div class="cf-header">
        <div>
            <strong style="font-size:16px;">👥 Joint <?= ucfirst($call_type) ?> Call</strong>
            <div style="font-size:12px; color:#10B981;" id="cfTimer">🔒 Encrypted · 00:00</div>
        </div>
        <button type="button" onclick="document.getElementById('addPersonModal').style.display='flex'" style="background:#10B981; color:#fff; border:none; padding:7px 14px; border-radius:18px; font-size:13px; font-weight:700; cursor:pointer;">➕ Add Contact</button>
    </div>

    <div class="cf-grid" id="cfGrid">
        <div class="tile self">
            <?php if ($call_type === 'video'): ?>
                <video id="localVideo" autoplay muted playsinline></video>
            <?php else: ?>
                <div class="tile-av">You</div>
            <?php endif; ?>
            <div class="tile-name">You</div>
        </div>
    </div>

    <div class="controls-bar">
        <button type="button" class="ctrl-btn" id="spkBtn">🔊</button>
        <?php if ($call_type === 'video'): ?>
            <button type="button" class="ctrl-btn" onclick="flipCamera()">🔄</button>
        <?php endif; ?>
        <button type="button" class="ctrl-btn" id="muteBtn">🎤</button>
        <button type="button" class="end-btn" onclick="leaveConfCall()">📵</button>
    </div>

    <!-- Add Contact to Call Modal -->
    <div id="addPersonModal" onclick="if(event.target===this) this.style.display='none'" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.65); z-index:9999; align-items:center; justify-content:center; padding:16px;">
        <div style="background:#fff; color:#111b21; border-radius:20px; width:100%; max-width:340px; padding:18px; max-height:75vh; overflow-y:auto;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <strong>➕ Add Contact to Call</strong>
                <button type="button" onclick="document.getElementById('addPersonModal').style.display='none'" style="border:none; background:none; font-size:18px; cursor:pointer;">✕</button>
            </div>
            <?php foreach ($all_contacts as $c): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid #f1f5f9;">
                    <span style="font-weight:600; font-size:14.5px;"><?= htmlspecialchars($c['name']) ?></span>
                    <button type="button" onclick="inviteContactToConf(<?= (int)$c['id'] ?>, this)" style="background:#008069; color:#fff; border:none; padding:6px 14px; border-radius:16px; font-size:12.5px; font-weight:700; cursor:pointer;">Ring 📞</button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <script>
        const roomCode = <?= json_encode($room_code) ?>;
        const myId = <?= $current_user_id ?>;
        const isVideo = <?= $call_type === 'video' ? 'true' : 'false' ?>;
        let callActive = true;
        let isMuted = false;
        let lastSigId = 0;
        let currentFacing = 'user';
        let localStream = null;
        let mediaReady = false;

        const peers = {};
        const cfGrid = document.getElementById('cfGrid');

        const rtcConfig = {
            iceServers: [
                { urls: "stun:stun.relay.metered.ca:80" },
                { urls: "turn:global.relay.metered.ca:80", username: "459c02742508a57b43368f6c", credential: "RTSEy30zsU/XI56G" },
                { urls: "turn:global.relay.metered.ca:80?transport=tcp", username: "459c02742508a57b43368f6c", credential: "RTSEy30zsU/XI56G" },
                { urls: "turn:global.relay.metered.ca:443", username: "459c02742508a57b43368f6c", credential: "RTSEy30zsU/XI56G" },
                { urls: "turns:global.relay.metered.ca:443?transport=tcp", username: "459c02742508a57b43368f6c", credential: "RTSEy30zsU/XI56G" }
            ],
            iceCandidatePoolSize: 10
        };

        let sec = 0;
        setInterval(() => {
            if (!callActive) return;
            sec++;
            let m = String(Math.floor(sec / 60)).padStart(2, '0');
            let s = String(sec % 60).padStart(2, '0');
            document.getElementById('cfTimer').innerText = '🔒 Encrypted · ' + m + ':' + s;
        }, 1000);

        function inviteContactToConf(uid, btn) {
            btn.disabled = true;
            btn.innerText = 'Ringing...';
            fetch('conference_call.php?room=' + encodeURIComponent(roomCode) + '&type=' + (isVideo ? 'video' : 'voice') + '&invite_more=1', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ invitee_id: uid })
            }).catch(() => {});
        }

        function sendSignal(targetId, type, data) {
            if (!callActive) return;
            fetch('conference_call.php?room=' + encodeURIComponent(roomCode) + '&send_signal=1', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ target_id: targetId, type: type, data: data })
            }).catch(() => {});
        }

        function ensureTile(uid, name) {
            let tile = document.getElementById('tile_' + uid);
            if (!tile) {
                tile = document.createElement('div');
                tile.className = 'tile';
                tile.id = 'tile_' + uid;
                if (isVideo) {
                    const vid = document.createElement('video');
                    vid.id = 'vid_' + uid;
                    vid.autoplay = true;
                    vid.playsInline = true;
                    tile.appendChild(vid);
                } else {
                    const av = document.createElement('div');
                    av.className = 'tile-av';
                    av.innerText = (name || 'U').charAt(0).toUpperCase();
                    tile.appendChild(av);
                    const aud = document.createElement('audio');
                    aud.id = 'aud_' + uid;
                    aud.autoplay = true;
                    tile.appendChild(aud);
                }
                const lbl = document.createElement('div');
                lbl.className = 'tile-name';
                lbl.innerText = name || 'Contact';
                tile.appendChild(lbl);
                cfGrid.appendChild(tile);
            }
            return tile;
        }

        function removeTile(uid) {
            const tile = document.getElementById('tile_' + uid);
            if (tile) tile.remove();
            if (peers[uid]) {
                try { peers[uid].pc.close(); } catch (e) {}
                delete peers[uid];
            }
        }

        function getOrCreatePeer(targetId, targetName, createOfferNow) {
            if (peers[targetId]) return peers[targetId].pc;
            ensureTile(targetId, targetName);
            const pc = new RTCPeerConnection(rtcConfig);
            peers[targetId] = { pc: pc, pending: [] };

            if (localStream) {
                localStream.getTracks().forEach(t => pc.addTrack(t, localStream));
            }

            pc.ontrack = (e) => {
                const stream = e.streams[0];
                if (isVideo) {
                    const vid = document.getElementById('vid_' + targetId);
                    if (vid) { vid.srcObject = stream; vid.play().catch(() => {}); }
                } else {
                    const aud = document.getElementById('aud_' + targetId);
                    if (aud) { aud.srcObject = stream; aud.play().catch(() => {}); }
                }
            };

            pc.onicecandidate = (e) => {
                if (e.candidate) sendSignal(targetId, 'candidate', e.candidate);
            };

            if (createOfferNow) {
                pc.createOffer().then(offer => pc.setLocalDescription(offer).then(() => sendSignal(targetId, 'offer', offer))).catch(() => {});
            }
            return pc;
        }

        async function handleSignal(sig) {
            while (!mediaReady && callActive) await new Promise(r => setTimeout(r, 120));
            const sid = parseInt(sig.sender_id, 10);
            const data = JSON.parse(sig.sig_data);
            const pc = getOrCreatePeer(sid, 'Contact', false);

            try {
                if (sig.sig_type === 'offer') {
                    await pc.setRemoteDescription(new RTCSessionDescription(data));
                    while (peers[sid].pending.length) await pc.addIceCandidate(new RTCIceCandidate(peers[sid].pending.shift()));
                    const ans = await pc.createAnswer();
                    await pc.setLocalDescription(ans);
                    sendSignal(sid, 'answer', ans);
                } else if (sig.sig_type === 'answer') {
                    await pc.setRemoteDescription(new RTCSessionDescription(data));
                    while (peers[sid].pending.length) await pc.addIceCandidate(new RTCIceCandidate(peers[sid].pending.shift()));
                } else if (sig.sig_type === 'candidate') {
                    if (pc.remoteDescription && pc.remoteDescription.type) await pc.addIceCandidate(new RTCIceCandidate(data));
                    else peers[sid].pending.push(data);
                }
            } catch (e) {}
        }

        async function flipCamera() {
            if (!isVideo || !localStream) return;
            currentFacing = (currentFacing === 'user') ? 'environment' : 'user';
            const oldTrack = localStream.getVideoTracks()[0];
            if (oldTrack) oldTrack.stop();
            const ns = await navigator.mediaDevices.getUserMedia({ video: { facingMode: currentFacing }, audio: false });
            const nt = ns.getVideoTracks()[0];
            if (oldTrack) localStream.removeTrack(oldTrack);
            localStream.addTrack(nt);
            document.getElementById('localVideo').srcObject = localStream;
            for (const uid in peers) {
                const s = peers[uid].pc.getSenders().find(x => x.track && x.track.kind === 'video');
                if (s) await s.replaceTrack(nt);
            }
        }

        (async () => {
            try {
                localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: isVideo ? { facingMode: currentFacing } : false });
                if (isVideo) document.getElementById('localVideo').srcObject = localStream;
            } catch (e) {}
            mediaReady = true;

            setInterval(() => {
                if (!callActive) return;
                fetch('conference_call.php?room=' + encodeURIComponent(roomCode) + '&poll_conf=1&last_sig=' + lastSigId)
                    .then(r => r.json())
                    .then(async (res) => {
                        const active = new Set();
                        if (res.peers) {
                            res.peers.forEach(p => {
                                const pid = parseInt(p.id, 10);
                                active.add(pid);
                                ensureTile(pid, p.name);
                                if (!peers[pid] && myId > pid) getOrCreatePeer(pid, p.name, true);
                            });
                        }
                        for (const id in peers) {
                            if (!active.has(parseInt(id, 10))) removeTile(id);
                        }
                        if (res.signals) {
                            for (const s of res.signals) {
                                lastSigId = Math.max(lastSigId, parseInt(s.id, 10));
                                await handleSignal(s);
                            }
                        }
                    }).catch(() => {});
            }, 1400);
        })();

        document.getElementById('muteBtn').addEventListener('click', function() {
            isMuted = !isMuted;
            this.classList.toggle('active', isMuted);
            this.innerText = isMuted ? '🔇' : '🎤';
            if (localStream) localStream.getAudioTracks().forEach(t => t.enabled = !isMuted);
        });

        function leaveConfCall() {
            callActive = false;
            if (localStream) localStream.getTracks().forEach(t => t.stop());
            for (const id in peers) { try { peers[id].pc.close(); } catch (e) {} }
            fetch('conference_call.php?room=' + encodeURIComponent(roomCode) + '&leave_conf=1')
                .finally(() => { window.location.href = 'calls.php'; });
        }
    </script>
</body>
</html>
