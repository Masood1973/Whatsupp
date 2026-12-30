<?php
session_start();
require 'db.php';
require_once 'send_call_push.php';

if (isset($_GET['check_group_status']) && isset($_GET['gcall_id']) && (int)$_GET['gcall_id'] > 0) {
    header('Content-Type: application/json');
    $st = $pdo->prepare("SELECT status FROM group_calls WHERE id = ?");
    $st->execute([(int)$_GET['gcall_id']]);
    echo json_encode(['status' => ($st->fetchColumn() ?: 'ended')]);
    exit();
}

if (isset($_GET['reject_group_call']) && isset($_GET['gcall_id']) && (int)$_GET['gcall_id'] > 0) {
    $gcid = (int)$_GET['gcall_id'];
    $uid = isset($_GET['uid']) ? (int)$_GET['uid'] : 0;

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS group_call_rejects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            gcall_id INT NOT NULL,
            user_id INT NOT NULL,
            UNIQUE KEY uniq_gcr (gcall_id, user_id)
        )");
    } catch (Throwable $e) {}

    if ($uid > 0) {
        $pdo->prepare("INSERT IGNORE INTO group_call_rejects (gcall_id, user_id) VALUES (?, ?)")->execute([$gcid, $uid]);
    }

    $gcSt = $pdo->prepare("SELECT group_id, started_by, call_type FROM group_calls WHERE id = ?");
    $gcSt->execute([$gcid]);
    $gcRow = $gcSt->fetch(PDO::FETCH_ASSOC);

    if ($gcRow) {
        $gid = (int)$gcRow['group_id'];
        $starterId = (int)$gcRow['started_by'];

        $totalMembers = 0;
        try {
            $mSt = $pdo->prepare("SELECT COUNT(*) FROM chat_group_members WHERE group_id = ? AND user_id != ?");
            $mSt->execute([$gid, $starterId]);
            $totalMembers = (int)$mSt->fetchColumn();
        } catch (Throwable $e) {}
        if ($totalMembers === 0) {
            try {
                $mSt = $pdo->prepare("SELECT COUNT(*) FROM group_members WHERE group_id = ? AND user_id != ?");
                $mSt->execute([$gid, $starterId]);
                $totalMembers = (int)$mSt->fetchColumn();
            } catch (Throwable $e) {}
        }

        $rejSt = $pdo->prepare("SELECT COUNT(*) FROM group_call_rejects WHERE gcall_id = ?");
        $rejSt->execute([$gcid]);
        $rejCount = (int)$rejSt->fetchColumn();

        $activeSt = $pdo->prepare("SELECT COUNT(*) FROM group_call_participants WHERE gcall_id = ? AND user_id != ?");
        $activeSt->execute([$gcid, $starterId]);
        $activeOthers = (int)$activeSt->fetchColumn();

        if ($activeOthers === 0 && $totalMembers > 0 && $rejCount >= $totalMembers) {
            $pdo->prepare("UPDATE group_calls SET status = 'rejected' WHERE id = ?")->execute([$gcid]);
        }

        if ($uid > 0 && function_exists('sendRejectedCallPush')) {
            $uSt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
            $uSt->execute([$uid]);
            $rejName = $uSt->fetchColumn() ?: 'Member';
            sendRejectedCallPush($pdo, $starterId, $rejName, 'group_' . $gcRow['call_type']);
        }
    }
    exit('rejected');
}

if (isset($_GET['missed_group_call']) && isset($_GET['gcall_id']) && (int)$_GET['gcall_id'] > 0) {
    $gcid = (int)$_GET['gcall_id'];
    $gcSt = $pdo->prepare("SELECT group_id, started_by, call_type, status FROM group_calls WHERE id = ?");
    $gcSt->execute([$gcid]);
    $gcRow = $gcSt->fetch(PDO::FETCH_ASSOC);

    if ($gcRow && $gcRow['status'] === 'active') {
        $pdo->prepare("UPDATE group_calls SET status = 'missed' WHERE id = ?")->execute([$gcid]);

        $gid = (int)$gcRow['group_id'];
        $starterId = (int)$gcRow['started_by'];

        $gSt = $pdo->prepare("SELECT group_name FROM chat_groups WHERE id = ?");
        $gSt->execute([$gid]);
        $gName = $gSt->fetchColumn() ?: 'Group';

        $uSt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
        $uSt->execute([$starterId]);
        $sName = $uSt->fetchColumn() ?: 'Someone';

        $memberIds = [];
        try {
            $mSt = $pdo->prepare("SELECT user_id FROM chat_group_members WHERE group_id = ? AND user_id != ?");
            $mSt->execute([$gid, $starterId]);
            $memberIds = $mSt->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable $e) {}
        if (empty($memberIds)) {
            try {
                $mSt = $pdo->prepare("SELECT user_id FROM group_members WHERE group_id = ? AND user_id != ?");
                $mSt->execute([$gid, $starterId]);
                $memberIds = $mSt->fetchAll(PDO::FETCH_COLUMN);
            } catch (Throwable $e) {}
        }

        if (function_exists('sendMissedCallPush')) {
            foreach ($memberIds as $mid) {
                sendMissedCallPush($pdo, (int)$mid, "$gName ($sName)", 'group_' . $gcRow['call_type']);
            }
        }
    }
    exit('missed');
}
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int)$_SESSION['user_id'];
$group_id = isset($_GET['group_id']) ? (int)$_GET['group_id'] : 0;
$call_type = (isset($_GET['type']) && $_GET['type'] === 'video') ? 'video' : 'voice';
$gcall_id = isset($_GET['gcall_id']) ? (int)$_GET['gcall_id'] : 0;

if ($group_id <= 0) {
    header("Location: groups.php");
    exit();
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS group_calls (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_id INT NOT NULL,
        started_by INT NOT NULL,
        call_type VARCHAR(20) DEFAULT 'video',
        status VARCHAR(20) DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS group_call_participants (
        id INT AUTO_INCREMENT PRIMARY KEY,
        gcall_id INT NOT NULL,
        user_id INT NOT NULL,
        last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_gc_user (gcall_id, user_id)
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS group_call_signals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        gcall_id INT NOT NULL,
        sender_id INT NOT NULL,
        target_id INT NOT NULL,
        sig_type VARCHAR(30) NOT NULL,
        sig_data MEDIUMTEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS group_call_rejects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        gcall_id INT NOT NULL,
        user_id INT NOT NULL,
        UNIQUE KEY uniq_gcr (gcall_id, user_id)
    )");
} catch (Throwable $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['send_signal']) && $gcall_id > 0) {
    $raw = json_decode(file_get_contents('php://input'), true);
    $target_id = (int)($raw['target_id'] ?? 0);
    if ($target_id > 0 && !empty($raw['type']) && isset($raw['data'])) {
        $ins = $pdo->prepare("INSERT INTO group_call_signals (gcall_id, sender_id, target_id, sig_type, sig_data) VALUES (?, ?, ?, ?, ?)");
        $ins->execute([$gcall_id, $current_user_id, $target_id, $raw['type'], json_encode($raw['data'])]);
    }
    header('Content-Type: application/json');
    echo json_encode(['ok' => true]);
    exit();
}

if (isset($_GET['poll_group']) && $gcall_id > 0) {
    header('Content-Type: application/json');
    $last_sig = isset($_GET['last_sig']) ? (int)$_GET['last_sig'] : 0;

    $pdo->prepare("INSERT INTO group_call_participants (gcall_id, user_id, last_seen) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE last_seen = NOW()")
        ->execute([$gcall_id, $current_user_id]);

    $pdo->prepare("DELETE FROM group_call_participants WHERE gcall_id = ? AND last_seen < NOW() - INTERVAL 12 SECOND")
        ->execute([$gcall_id]);

    $p_st = $pdo->prepare("SELECT u.id, u.name, u.profile_pic FROM group_call_participants gcp JOIN users u ON gcp.user_id = u.id WHERE gcp.gcall_id = ? AND u.id != ?");
    $p_st->execute([$gcall_id, $current_user_id]);
    $peers = $p_st->fetchAll(PDO::FETCH_ASSOC);

    $s_st = $pdo->prepare("SELECT id, sender_id, sig_type, sig_data FROM group_call_signals WHERE gcall_id = ? AND target_id = ? AND id > ? ORDER BY id ASC");
    $s_st->execute([$gcall_id, $current_user_id, $last_sig]);
    $signals = $s_st->fetchAll(PDO::FETCH_ASSOC);

    $st_gc = $pdo->prepare("SELECT status FROM group_calls WHERE id = ?");
    $st_gc->execute([$gcall_id]);
    $gc_status = $st_gc->fetchColumn() ?: 'ended';

    $rejected_names = [];
    try {
        $rj_st = $pdo->prepare("SELECT u.name FROM group_call_rejects gcr JOIN users u ON gcr.user_id = u.id WHERE gcr.gcall_id = ?");
        $rj_st->execute([$gcall_id]);
        $rejected_names = $rj_st->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) {}

    echo json_encode([
        'status' => $gc_status,
        'peers' => $peers,
        'signals' => $signals,
        'rejected_names' => $rejected_names
    ]);
    exit();
}

if (isset($_GET['leave_call']) && $gcall_id > 0) {
    $pdo->prepare("DELETE FROM group_call_participants WHERE gcall_id = ? AND user_id = ?")->execute([$gcall_id, $current_user_id]);
    $cnt = $pdo->prepare("SELECT COUNT(*) FROM group_call_participants WHERE gcall_id = ?");
    $cnt->execute([$gcall_id]);
    if ((int)$cnt->fetchColumn() === 0) {
        $pdo->prepare("UPDATE group_calls SET status = 'ended' WHERE id = ?")->execute([$gcall_id]);
    }
    exit('left');
}

$g_st = $pdo->prepare("SELECT group_name FROM chat_groups WHERE id = ?");
$g_st->execute([$group_id]);
$group_name = $g_st->fetchColumn() ?: 'Group Call';

if ($gcall_id <= 0) {
    $chk = $pdo->prepare("SELECT id, call_type FROM group_calls WHERE group_id = ? AND status = 'active' AND created_at >= NOW() - INTERVAL 2 HOUR ORDER BY id DESC LIMIT 1");
    $chk->execute([$group_id]);
    $existing = $chk->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        $gcall_id = (int)$existing['id'];
        $call_type = $existing['call_type'];
    } else {
        $ins = $pdo->prepare("INSERT INTO group_calls (group_id, started_by, call_type, status) VALUES (?, ?, ?, 'active')");
        $ins->execute([$group_id, $current_user_id, $call_type]);
        $gcall_id = (int)$pdo->lastInsertId();

        $me_st = $pdo->prepare("SELECT name FROM users WHERE id = ?");
        $me_st->execute([$current_user_id]);
        $starterName = $me_st->fetchColumn() ?: 'Someone';
        $displayTitle = $group_name . " (" . $starterName . ")";

        $memberIds = [];
        try {
            $m_st = $pdo->prepare("SELECT user_id FROM chat_group_members WHERE group_id = ? AND user_id != ?");
            $m_st->execute([$group_id, $current_user_id]);
            $memberIds = $m_st->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable $e) {}

        if (empty($memberIds)) {
            try {
                $m_st = $pdo->prepare("SELECT user_id FROM group_members WHERE group_id = ? AND user_id != ?");
                $m_st->execute([$group_id, $current_user_id]);
                $memberIds = $m_st->fetchAll(PDO::FETCH_COLUMN);
            } catch (Throwable $e) {}
        }

        if (function_exists('sendIncomingCallPush')) {
            foreach ($memberIds as $mid) {
                sendIncomingCallPush(
                    $pdo,
                    (int)$mid,
                    $displayTitle,
                    $gcall_id,
                    'group_' . $call_type,
                    $group_id
                );
            }
        }
    }
    header("Location: group_call.php?group_id=" . $group_id . "&type=" . $call_type . "&gcall_id=" . $gcall_id);
    exit();
}

$pdo->prepare("INSERT INTO group_call_participants (gcall_id, user_id, last_seen) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE last_seen = NOW()")
    ->execute([$gcall_id, $current_user_id]);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($group_name) ?> - Group Call</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body {
            background: #0b141a; color: #ffffff; height: 100vh; height: 100dvh;
            display: flex; flex-direction: column; justify-content: space-between; overflow: hidden;
        }
        .gc-header {
            padding: 14px 18px; background: rgba(17, 27, 33, 0.92);
            display: flex; align-items: center; justify-content: space-between; z-index: 10;
        }
        .video-grid {
            flex: 1; display: grid; gap: 8px; padding: 10px;
            grid-template-columns: repeat(auto-fit, minmax(155px, 1fr));
            align-content: center; overflow-y: auto;
        }
        .tile {
            position: relative; background: #1f2c34; border-radius: 16px;
            overflow: hidden; min-height: 210px; display: flex; flex-direction: column;
            align-items: center; justify-content: center; border: 1px solid rgba(255,255,255,0.1);
        }
        .tile video {
            position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover;
        }
        .tile.self-tile video { transform: scaleX(-1); }
        .tile-avatar {
            width: 72px; height: 72px; border-radius: 50%; background: #00a884; color: #fff;
            display: flex; align-items: center; justify-content: center; font-size: 28px;
            font-weight: 700; z-index: 2;
        }
        .tile-name {
            position: absolute; bottom: 10px; left: 10px; background: rgba(0,0,0,0.6);
            padding: 4px 10px; border-radius: 10px; font-size: 12.5px; font-weight: 600; z-index: 3;
        }
        .controls-wrap {
            padding: 14px 20px 22px; display: flex; justify-content: center; z-index: 10;
        }
        .controls-bar {
            background: rgba(17, 27, 33, 0.95); padding: 12px 26px; border-radius: 40px;
            display: flex; align-items: center; gap: 18px; box-shadow: 0 4px 16px rgba(0,0,0,0.4);
        }
        .ctrl-btn {
            width: 50px; height: 50px; border-radius: 50%; background: rgba(255,255,255,0.16);
            color: #fff; border: none; font-size: 19px; cursor: pointer;
        }
        .ctrl-btn.active { background: #ffffff; color: #111b21; }
        .end-btn {
            width: 56px; height: 56px; border-radius: 50%; background: #ea4335; color: #fff;
            font-size: 23px; border: none; display: flex; align-items: center; justify-content: center; cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="gc-header">
        <div>
            <strong style="font-size: 16px; display: block;"><?= htmlspecialchars($group_name) ?></strong>
            <span style="font-size: 12px; color: #25d366;" id="gcStatus">🔒 Group <?= ucfirst($call_type) ?> Call · 00:00</span>
        </div>
        <span style="font-size: 12px; color: #8696a0;" id="partCount">1 in call</span>
    </div>

    <!-- Dynamic Grid of All Group Participants -->
    <div class="video-grid" id="videoGrid">
        <div class="tile self-tile" id="tile_self">
            <?php if ($call_type === 'video'): ?>
                <video id="localVideo" autoplay muted playsinline></video>
            <?php else: ?>
                <div class="tile-avatar">You</div>
            <?php endif; ?>
            <div class="tile-name">You</div>
        </div>
    </div>

    <div class="controls-wrap">
        <div class="controls-bar">
            <button type="button" class="ctrl-btn" id="spkBtn" title="Speaker">🔊</button>
            <?php if ($call_type === 'video'): ?>
                <button type="button" class="ctrl-btn" onclick="flipCamera()" title="Flip Camera">🔄</button>
            <?php endif; ?>
            <button type="button" class="ctrl-btn" id="muteBtn" title="Mute">🎤</button>
            <button type="button" class="end-btn" onclick="leaveGroupCall()" title="Leave Call">📞</button>
        </div>
    </div>

    <script>
        const gcallId = <?= $gcall_id ?>;
        const myId = <?= $current_user_id ?>;
        const isVideo = <?= $call_type === 'video' ? 'true' : 'false' ?>;
        let callActive = true;
        let isMuted = false;
        let lastSigId = 0;
        let currentFacing = 'user';
        let localStream = null;
        let mediaReady = false;

        const peers = {}; // targetId -> { pc, pendingCandidates }
        const videoGrid = document.getElementById('videoGrid');

                     const rtcConfig = {
            iceServers: [
                {
                    urls: "stun:stun.relay.metered.ca:80"
                },
                {
                    urls: "turn:global.relay.metered.ca:80",
                    username: "459c02742508a57b43368f6c",
                    credential: "RTSEy30zsU/XI56G"
                },
                {
                    urls: "turn:global.relay.metered.ca:80?transport=tcp",
                    username: "459c02742508a57b43368f6c",
                    credential: "RTSEy30zsU/XI56G"
                },
                {
                    urls: "turn:global.relay.metered.ca:443",
                    username: "459c02742508a57b43368f6c",
                    credential: "RTSEy30zsU/XI56G"
                },
                {
                    urls: "turns:global.relay.metered.ca:443?transport=tcp",
                    username: "459c02742508a57b43368f6c",
                    credential: "RTSEy30zsU/XI56G"
                }
            ],
            iceCandidatePoolSize: 10
        };

        // Call Duration Timer
        let sec = 0;
        setInterval(() => {
            if (!callActive) return;
            sec++;
            let m = String(Math.floor(sec / 60)).padStart(2, '0');
            let s = String(sec % 60).padStart(2, '0');
            document.getElementById('gcStatus').innerText = '🔒 Group <?= ucfirst($call_type) ?> Call · ' + m + ':' + s;
        }, 1000);

        function sendSignal(targetId, type, data) {
            if (!callActive) return;
            fetch('group_call.php?group_id=<?= $group_id ?>&gcall_id=' + gcallId + '&send_signal=1', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ target_id: targetId, type: type, data: data })
            }).catch(() => {});
        }
        function ensureParticipantTile(uid, name) {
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
                    av.className = 'tile-avatar';
                    av.innerText = (name || 'U').charAt(0).toUpperCase();
                    tile.appendChild(av);
                    const aud = document.createElement('audio');
                    aud.id = 'aud_' + uid;
                    aud.autoplay = true;
                    tile.appendChild(aud);
                }
                const lbl = document.createElement('div');
                lbl.className = 'tile-name';
                lbl.innerText = name || 'Member';
                tile.appendChild(lbl);
                videoGrid.appendChild(tile);
            }
            return tile;
        }

        function removeParticipantTile(uid) {
            const tile = document.getElementById('tile_' + uid);
            if (tile) tile.remove();
            if (peers[uid]) {
                try { peers[uid].pc.close(); } catch (e) {}
                delete peers[uid];
            }
        }

        function createPeerConnection(targetId, targetName, shouldCreateOffer) {
            if (peers[targetId]) return peers[targetId].pc;

            ensureParticipantTile(targetId, targetName);
            const pc = new RTCPeerConnection(rtcConfig);
            peers[targetId] = { pc: pc, pendingCandidates: [] };

            if (localStream) {
                localStream.getTracks().forEach(t => pc.addTrack(t, localStream));
            }

            pc.ontrack = (event) => {
                const remoteStream = event.streams[0];
                if (isVideo) {
                    const vid = document.getElementById('vid_' + targetId);
                    if (vid) {
                        vid.srcObject = remoteStream;
                        vid.play().catch(() => {});
                    }
                } else {
                    const aud = document.getElementById('aud_' + targetId);
                    if (aud) {
                        aud.srcObject = remoteStream;
                        aud.play().catch(() => {});
                    }
                }
            };

            pc.onicecandidate = (event) => {
                if (event.candidate) {
                    sendSignal(targetId, 'candidate', event.candidate);
                }
            };

            if (shouldCreateOffer) {
                pc.createOffer().then(offer => {
                    return pc.setLocalDescription(offer).then(() => {
                        sendSignal(targetId, 'offer', offer);
                    });
                }).catch(() => {});
            }

            return pc;
        }

        async function handleIncomingSignal(sig) {
            while (!mediaReady && callActive) {
                await new Promise(r => setTimeout(r, 150));
            }
            const senderId = parseInt(sig.sender_id, 10);
            const payload = JSON.parse(sig.sig_data);
            const pc = createPeerConnection(senderId, 'Member', false);

            try {
                if (sig.sig_type === 'offer') {
                    await pc.setRemoteDescription(new RTCSessionDescription(payload));
                    while (peers[senderId].pendingCandidates.length > 0) {
                        await pc.addIceCandidate(new RTCIceCandidate(peers[senderId].pendingCandidates.shift()));
                    }
                    const answer = await pc.createAnswer();
                    await pc.setLocalDescription(answer);
                    sendSignal(senderId, 'answer', answer);
                } else if (sig.sig_type === 'answer') {
                    await pc.setRemoteDescription(new RTCSessionDescription(payload));
                    while (peers[senderId].pendingCandidates.length > 0) {
                        await pc.addIceCandidate(new RTCIceCandidate(peers[senderId].pendingCandidates.shift()));
                    }
                } else if (sig.sig_type === 'candidate') {
                    if (pc.remoteDescription && pc.remoteDescription.type) {
                        await pc.addIceCandidate(new RTCIceCandidate(payload));
                    } else {
                        peers[senderId].pendingCandidates.push(payload);
                    }
                }
            } catch (e) {}
        }

        async function flipCamera() {
            if (!isVideo || !localStream) return;
            currentFacing = (currentFacing === 'user') ? 'environment' : 'user';
            const selfTile = document.getElementById('tile_self');
            const localVid = document.getElementById('localVideo');
            if (localVid) localVid.style.transform = (currentFacing === 'user') ? 'scaleX(-1)' : 'scaleX(1)';

            try {
                const oldTrack = localStream.getVideoTracks()[0];
                if (oldTrack) oldTrack.stop();

                const newStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: currentFacing, width: { ideal: 1280 }, height: { ideal: 720 } },
                    audio: false
                });
                const newTrack = newStream.getVideoTracks()[0];
                if (oldTrack) localStream.removeTrack(oldTrack);
                localStream.addTrack(newTrack);
                if (localVid) localVid.srcObject = localStream;

                for (const uid in peers) {
                    const sender = peers[uid].pc.getSenders().find(s => s.track && s.track.kind === 'video');
                    if (sender) await sender.replaceTrack(newTrack);
                }
            } catch (e) {}
        }
        let everHadPeer = false;

        (async () => {
            try {
                localStream = await navigator.mediaDevices.getUserMedia({
                    audio: true,
                    video: isVideo ? { facingMode: currentFacing, width: { ideal: 1280 }, height: { ideal: 720 } } : false
                });
                if (isVideo) {
                    document.getElementById('localVideo').srcObject = localStream;
                }
            } catch (e) {
                document.getElementById('gcStatus').innerText = 'Allow Camera & Mic permissions!';
            }
            mediaReady = true;

            // 35 seconds tak koi join na kare toh Missed Group Call mark karein
            setTimeout(() => {
                if (callActive && !everHadPeer) {
                    document.getElementById('gcStatus').style.color = '#ea4335';
                    document.getElementById('gcStatus').innerText = 'No one answered';
                    fetch('group_call.php?group_id=<?= $group_id ?>&gcall_id=' + gcallId + '&missed_group_call=1', {
                        keepalive: true
                    }).finally(() => {
                        setTimeout(() => leaveGroupCall(), 1200);
                    });
                }
            }, 35000);

            const gpPoll = setInterval(() => {
                if (!callActive) {
                    clearInterval(gpPoll);
                    return;
                }
                fetch('group_call.php?group_id=<?= $group_id ?>&gcall_id=' + gcallId + '&poll_group=1&last_sig=' + lastSigId)
                    .then(r => r.json())
                    .then(async (data) => {
                        if (!callActive) return;

                        if (data.status === 'rejected') {
                            clearInterval(gpPoll);
                            document.getElementById('gcStatus').style.color = '#ea4335';
                            document.getElementById('gcStatus').innerText = 'Call declined';
                            setTimeout(() => leaveGroupCall(), 1500);
                            return;
                        }

                        const activeIds = new Set();
                        if (data.peers) {
                            if (data.peers.length > 0) everHadPeer = true;
                            let countLabel = (data.peers.length + 1) + ' in call';
                            if (data.rejected_names && data.rejected_names.length > 0) {
                                countLabel += ' · Declined: ' + data.rejected_names.join(', ');
                            }
                            document.getElementById('partCount').innerText = countLabel;

                            data.peers.forEach(p => {
                                const pid = parseInt(p.id, 10);
                                activeIds.add(pid);
                                ensureParticipantTile(pid, p.name);
                                if (!peers[pid] && myId > pid) {
                                    createPeerConnection(pid, p.name, true);
                                }
                            });
                        }

                        for (const existingId in peers) {
                            if (!activeIds.has(parseInt(existingId, 10))) {
                                removeParticipantTile(existingId);
                            }
                        }

                        if (data.signals && data.signals.length > 0) {
                            for (const s of data.signals) {
                                lastSigId = Math.max(lastSigId, parseInt(s.id, 10));
                                await handleIncomingSignal(s);
                            }
                        }
                    }).catch(() => {});
            }, 1500);
        })();

        document.getElementById('spkBtn').addEventListener('click', function() {
            this.classList.toggle('active');
            const vol = this.classList.contains('active') ? 0.35 : 1.0;
            document.querySelectorAll('video:not(#localVideo), audio').forEach(el => el.volume = vol);
        });

        document.getElementById('muteBtn').addEventListener('click', function() {
            isMuted = !isMuted;
            this.classList.toggle('active', isMuted);
            this.innerText = isMuted ? '🔇' : '🎤';
            if (localStream) localStream.getAudioTracks().forEach(t => t.enabled = !isMuted);
        });

        function leaveGroupCall() {
            callActive = false;
            if (localStream) localStream.getTracks().forEach(t => t.stop());
            for (const uid in peers) {
                try { peers[uid].pc.close(); } catch (e) {}
            }
            fetch('group_call.php?group_id=<?= $group_id ?>&gcall_id=' + gcallId + '&leave_call=1', {
                keepalive: true
            }).finally(() => {
                window.location.replace('group_chat.php?group_id=<?= $group_id ?>');
            });
        }
    </script>
</body>
</html>

