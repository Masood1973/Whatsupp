<?php
session_start();
require 'db.php';
require_once 'send_call_push.php';

if (isset($_GET['ack_ring']) && isset($_GET['call_id']) && (int)$_GET['call_id'] > 0) {
    $pdo->prepare("UPDATE calls SET status = 'ringing_delivered' WHERE id = ? AND status = 'ringing'")
        ->execute([(int)$_GET['call_id']]);
    exit('ok');
}

if (isset($_GET['check_call_status']) && isset($_GET['call_id']) && (int)$_GET['call_id'] > 0) {
    header('Content-Type: application/json');
    $st = $pdo->prepare("SELECT status FROM calls WHERE id = ?");
    $st->execute([(int)$_GET['call_id']]);
    echo json_encode(['status' => ($st->fetchColumn() ?: 'ended')]);
    exit();
}

if (isset($_GET['end_call']) && isset($_GET['call_id']) && (int)$_GET['call_id'] > 0) {
    $cid = (int)$_GET['call_id'];
    $reason = isset($_GET['reason']) ? $_GET['reason'] : '';

    $cStmt = $pdo->prepare("SELECT caller_id, receiver_id, call_type, status FROM calls WHERE id = ?");
    $cStmt->execute([$cid]);
    $callRow = $cStmt->fetch(PDO::FETCH_ASSOC);

    $finalStatus = 'ended';
    if ($callRow && in_array($callRow['status'], ['ringing', 'ringing_delivered'], true)) {
        $finalStatus = ($reason === 'rejected') ? 'rejected' : 'missed';

        $label = ($finalStatus === 'rejected')
            ? (($callRow['call_type'] === 'video') ? '📹 Declined video call' : '📞 Declined voice call')
            : (($callRow['call_type'] === 'video') ? '📹 Missed video call' : '📞 Missed voice call');

        $msgStmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, is_read) VALUES (?, ?, ?, 0)");
        $msgStmt->execute([(int)$callRow['caller_id'], (int)$callRow['receiver_id'], $label]);

        if ($finalStatus === 'missed') {
            $uStmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
            $uStmt->execute([(int)$callRow['caller_id']]);
            $callerName = $uStmt->fetchColumn() ?: 'CalyxChat User';
            if (function_exists('sendMissedCallPush')) {
                sendMissedCallPush($pdo, (int)$callRow['receiver_id'], $callerName, $callRow['call_type']);
            }
        } elseif ($finalStatus === 'rejected') {
            $uStmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
            $uStmt->execute([(int)$callRow['receiver_id']]);
            $receiverName = $uStmt->fetchColumn() ?: 'CalyxChat User';
            if (function_exists('sendRejectedCallPush')) {
                sendRejectedCallPush($pdo, (int)$callRow['caller_id'], $receiverName, $callRow['call_type']);
            }
        }
    }

    $pdo->prepare("UPDATE calls SET status = ? WHERE id = ?")->execute([$finalStatus, $cid]);
    exit($finalStatus);
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int)$_SESSION['user_id'];
$chat_with_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$call_type = (isset($_GET['type']) && $_GET['type'] === 'video') ? 'video' : 'voice';
$is_answer = isset($_GET['answer']) ? 1 : 0;
$call_id = isset($_GET['call_id']) ? (int)$_GET['call_id'] : 0;

if ($chat_with_id <= 0) {
    header("Location: index.php");
    exit();
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS calls (
        id INT AUTO_INCREMENT PRIMARY KEY,
        caller_id INT NOT NULL,
        receiver_id INT NOT NULL,
        call_type VARCHAR(20) DEFAULT 'voice',
        status VARCHAR(30) DEFAULT 'ringing',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS webrtc_signals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        call_id INT NOT NULL,
        sender_id INT NOT NULL,
        sig_type VARCHAR(30) NOT NULL,
        sig_data MEDIUMTEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Throwable $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['send_signal']) && $call_id > 0) {
    $raw = json_decode(file_get_contents('php://input'), true);
    if (!empty($raw['type']) && isset($raw['data'])) {
        $ins = $pdo->prepare("INSERT INTO webrtc_signals (call_id, sender_id, sig_type, sig_data) VALUES (?, ?, ?, ?)");
        $ins->execute([$call_id, $current_user_id, $raw['type'], json_encode($raw['data'])]);
    }
    header('Content-Type: application/json');
    echo json_encode(['ok' => true]);
    exit();
}

if (isset($_GET['poll_signals']) && $call_id > 0) {
    header('Content-Type: application/json');
    $last_sig = isset($_GET['last_sig']) ? (int)$_GET['last_sig'] : 0;

    $st = $pdo->prepare("SELECT status FROM calls WHERE id = ?");
    $st->execute([$call_id]);
    $status = $st->fetchColumn() ?: 'ended';

    $s_stmt = $pdo->prepare("SELECT id, sig_type, sig_data FROM webrtc_signals WHERE call_id = ? AND sender_id != ? AND id > ? ORDER BY id ASC");
    $s_stmt->execute([$call_id, $current_user_id, $last_sig]);
    $signals = $s_stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['status' => $status, 'signals' => $signals]);
    exit();
}

$u_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$u_stmt->execute([$chat_with_id]);
$partner = $u_stmt->fetch(PDO::FETCH_ASSOC);

if (!$partner) {
    header("Location: index.php");
    exit();
}

if (!$is_answer && $call_id <= 0) {
    $pdo->prepare("UPDATE calls SET status = 'ended' WHERE (caller_id = ? OR receiver_id = ?) AND status IN ('ringing', 'ringing_delivered')")
        ->execute([$current_user_id, $current_user_id]);
    $ins = $pdo->prepare("INSERT INTO calls (caller_id, receiver_id, call_type, status) VALUES (?, ?, ?, 'ringing')");
    $ins->execute([$current_user_id, $chat_with_id, $call_type]);
    $new_id = $pdo->lastInsertId();
    $me_stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
    $me_stmt->execute([$current_user_id]);
    $myName = $me_stmt->fetchColumn() ?: 'CalyxChat User';
    sendIncomingCallPush($pdo, $chat_with_id, $myName, $new_id, $call_type, $current_user_id);

    header("Location: call_screen.php?user_id=" . $chat_with_id . "&type=" . $call_type . "&call_id=" . $new_id);
    exit();
}

if ($is_answer && $call_id > 0) {
    $pdo->prepare("UPDATE calls SET status = 'connected' WHERE id = ?")->execute([$call_id]);
}

$pName = $partner['name'] ?? 'User';
$pPic = $partner['profile_pic'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ucfirst($call_type); ?> Call - <?php echo htmlspecialchars($pName); ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body {
            background: <?php echo $call_type === 'video' ? '#000000' : 'linear-gradient(160deg, #071511 0%, #004d40 100%)'; ?>;
            color: #ffffff; height: 100vh; height: 100dvh; display: flex; flex-direction: column;
            justify-content: space-between; align-items: center; padding: 30px 20px;
            overflow: hidden; position: relative;
        }
        #remoteVideo {
            position: absolute; inset: 0; width: 100%; height: 100%;
            object-fit: cover; z-index: 1; background: #000000;
            display: <?php echo $call_type === 'video' ? 'block' : 'none'; ?>;
        }
        #localVideo {
            position: absolute; inset: 0; width: 100%; height: 100%;
            object-fit: cover; z-index: 2; opacity: 1; transform: scaleX(-1);
            transition: all 0.3s ease;
            display: <?php echo $call_type === 'video' ? 'block' : 'none'; ?>;
        }
        #localVideo.pip-mode,
        #remoteVideo.pip-mode {
            inset: auto !important;
            top: 82px !important;
            right: 16px !important;
            width: 112px !important;
            height: 156px !important;
            border-radius: 16px !important;
            z-index: 12 !important;
            border: 2px solid rgba(255,255,255,0.5) !important;
            box-shadow: 0 6px 18px rgba(0,0,0,0.45) !important;
            cursor: pointer !important;
        }
        #localVideo.full-bg,
        #remoteVideo.full-bg {
            inset: 0 !important;
            width: 100% !important;
            height: 100% !important;
            border-radius: 0 !important;
            z-index: 1 !important;
            border: none !important;
            box-shadow: none !important;
        }
        .overlay-ui {
            position: relative; z-index: 5; width: 100%; height: 100%;
            display: flex; flex-direction: column; justify-content: space-between; align-items: center;
            pointer-events: none;
        }
        .top-info { text-align: center; margin-top: 16px; }
        .avatar {
            width: 110px; height: 110px; border-radius: 50%; background: #10B981; color: #fff;
            display: flex; align-items: center; justify-content: center; font-size: 40px;
            font-weight: bold; margin: 0 auto 14px; border: 3px solid rgba(255,255,255,0.3); object-fit: cover;
        }
        .caller-name { font-size: 24px; font-weight: 600; margin-bottom: 6px; text-shadow: 0 1px 4px rgba(0,0,0,0.85); }
        .call-status { font-size: 16px; color: #10B981; font-weight: 600; text-shadow: 0 1px 4px rgba(0,0,0,0.85); }
        .audio-mode-pill {
            display: inline-block; margin-top: 8px; padding: 4px 12px; border-radius: 14px;
            background: rgba(255,255,255,0.14); font-size: 12px; color: #d9fdd3;
        }
        .controls-bar {
            background: rgba(17, 27, 33, 0.9); padding: 14px 26px; border-radius: 40px;
            display: flex; align-items: center; gap: 18px; margin-bottom: 12px;
            pointer-events: auto;
        }
        .ctrl-btn {
            width: 52px; height: 52px; border-radius: 50%; background: rgba(255,255,255,0.16);
            color: #fff; border: none; font-size: 20px; cursor: pointer;
            display: flex; align-items: center; justify-content: center;
        }
        .ctrl-btn.active { background: #ffffff; color: #111b21; }
        .end-btn {
            width: 58px; height: 58px; border-radius: 50%; background: #ea4335; color: #fff;
            font-size: 22px; border: none; display: flex; align-items: center; justify-content: center; cursor: pointer;
        }
    </style>
</head>
<body>
    <video id="remoteVideo" autoplay playsinline></video>
    <video id="localVideo" autoplay muted playsinline></video>
    <audio id="remoteAudio" autoplay playsinline></audio>

    <div class="overlay-ui">
        <div class="top-info" id="topInfoBox">
            <div style="font-size:12px; color:#d9fdd3; margin-bottom:12px;">🔒 End-to-end encrypted</div>
            <?php if (!empty($pPic) && file_exists($pPic)): ?>
                <img src="<?php echo htmlspecialchars($pPic); ?>" class="avatar" id="callerAvatar" alt="Avatar">
            <?php else: ?>
                <div class="avatar" id="callerAvatar"><?php echo strtoupper(substr($pName, 0, 1)); ?></div>
            <?php endif; ?>
            <div class="caller-name"><?php echo htmlspecialchars($pName); ?></div>
            <div class="call-status" id="statusText"><?php echo $is_answer ? 'Connecting...' : 'Calling...'; ?></div>
            <div class="audio-mode-pill" id="audioRoutePill"><?php echo $call_type === 'video' ? '🔊 Loudspeaker' : '📱 Earpiece HD'; ?></div>
        </div>

        <div class="controls-bar">
            <button type="button" class="ctrl-btn <?php echo $call_type === 'video' ? 'active' : ''; ?>" id="spkBtn" title="Toggle Earpiece / Speaker">
                <?php echo $call_type === 'video' ? '🔊' : '📱'; ?>
            </button>
            <?php if ($call_type === 'video'): ?>
                <button type="button" class="ctrl-btn" id="flipCamBtn" onclick="flipCamera()" title="Flip Camera">🔄</button>
            <?php endif; ?>
            <button type="button" class="ctrl-btn" id="muteBtn" title="Mute / Unmute">🎤</button>
            <button type="button" class="end-btn" id="endCallBtn" onclick="hangUp()" title="End Call">📵</button>
        </div>
    </div>
    <script>
        const callId = <?php echo (int)$call_id; ?>;
        const partnerId = <?php echo (int)$chat_with_id; ?>;
        const isVideo = <?php echo $call_type === 'video' ? 'true' : 'false'; ?>;
        const isReceiver = <?php echo $is_answer ? 'true' : 'false'; ?>;

        let isConnected = false;
        let isMuted = false;
        let isLoudspeaker = isVideo;
        let callActive = true;
        let lastSigId = 0;
        let timerStarted = false;
        let callTimerInterval = null;
        let pollInterval = null;
        let currentFacing = 'user';
        let localStream = null;
        let peerConn = null;
        let offerSent = false;
        let mediaReady = false;
        let pendingCandidates = [];
        let audioCtx = null;

        const statusText = document.getElementById('statusText');
        const audioRoutePill = document.getElementById('audioRoutePill');
        const localVideo = document.getElementById('localVideo');
        const remoteVideo = document.getElementById('remoteVideo');
        const remoteAudio = document.getElementById('remoteAudio');
        const spkBtn = document.getElementById('spkBtn');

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

        function createCrystalClearMicStream(rawStream) {
            try {
                const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                audioCtx = new AudioContextClass({ sampleRate: 48000 });
                if (audioCtx.state === 'suspended') {
                    audioCtx.resume().catch(() => {});
                }
                const source = audioCtx.createMediaStreamSource(rawStream);

                const highPass = audioCtx.createBiquadFilter();
                highPass.type = 'highpass';
                highPass.frequency.value = 150;
                highPass.Q.value = 0.85;

                const notch50 = audioCtx.createBiquadFilter();
                notch50.type = 'notch';
                notch50.frequency.value = 50;
                notch50.Q.value = 10;

                const notch60 = audioCtx.createBiquadFilter();
                notch60.type = 'notch';
                notch60.frequency.value = 60;
                notch60.Q.value = 10;

                const lowPass = audioCtx.createBiquadFilter();
                lowPass.type = 'lowpass';
                lowPass.frequency.value = 6200;
                lowPass.Q.value = 0.8;

                const vocalBoost = audioCtx.createBiquadFilter();
                vocalBoost.type = 'peaking';
                vocalBoost.frequency.value = 2400;
                vocalBoost.Q.value = 1.2;
                vocalBoost.gain.value = 4.0;

                const analyser = audioCtx.createAnalyser();
                analyser.fftSize = 512;
                const gateGain = audioCtx.createGain();
                gateGain.gain.value = 1.0;
                const dataArray = new Uint8Array(analyser.frequencyBinCount);

                const gateTimer = setInterval(() => {
                    if (!callActive || !audioCtx || audioCtx.state === 'closed') {
                        clearInterval(gateTimer);
                        return;
                    }
                    if (audioCtx.state === 'suspended') {
                        audioCtx.resume().catch(() => {});
                    }
                    analyser.getByteFrequencyData(dataArray);
                    let sum = 0;
                    for (let i = 2; i < 40; i++) sum += dataArray[i];
                    const avgVoice = sum / 38;
                    const targetGain = (avgVoice > 14) ? 1.0 : 0.04;
                    gateGain.gain.setTargetAtTime(targetGain, audioCtx.currentTime, 0.025);
                }, 40);

                const compressor = audioCtx.createDynamicsCompressor();
                compressor.threshold.value = -26;
                compressor.knee.value = 18;
                compressor.ratio.value = 4.5;
                compressor.attack.value = 0.004;
                compressor.release.value = 0.14;

                const dest = audioCtx.createMediaStreamDestination();
                source.connect(highPass);
                highPass.connect(notch50);
                notch50.connect(notch60);
                notch60.connect(lowPass);
                lowPass.connect(vocalBoost);
                vocalBoost.connect(analyser);
                analyser.connect(gateGain);
                gateGain.connect(compressor);
                compressor.connect(dest);

                const cleanStream = new MediaStream();
                dest.stream.getAudioTracks().forEach(t => cleanStream.addTrack(t));
                rawStream.getVideoTracks().forEach(t => cleanStream.addTrack(t));
                return cleanStream;
            } catch (e) {
                return rawStream;
            }
        }

        function optimizeOpusAudio(sdp) {
            return sdp.replace(/a=fmtp:111 (.*)/g, 'a=fmtp:111 $1;usedtx=0;useinbandfec=1;stereo=0;maxaveragebitrate=48000');
        }

        async function routeAudioOutput() {
            spkBtn.classList.toggle('active', isLoudspeaker);
            spkBtn.innerText = isLoudspeaker ? '🔊' : '📱';
            if (audioRoutePill) {
                audioRoutePill.innerText = isLoudspeaker ? '🔊 Loudspeaker' : '📱 Earpiece HD';
            }

            if (window.LeafNativeAudio && typeof window.LeafNativeAudio.setAudioRoute === 'function') {
                window.LeafNativeAudio.setAudioRoute(isLoudspeaker ? 'speaker' : 'earpiece');
            }

            const targetEl = isVideo ? remoteVideo : remoteAudio;
            if (!targetEl) return;

            targetEl.muted = false;
            targetEl.volume = isLoudspeaker ? 1.0 : 0.75;

            if (typeof targetEl.setSinkId === 'function' && navigator.mediaDevices && navigator.mediaDevices.enumerateDevices) {
                try {
                    const devices = await navigator.mediaDevices.enumerateDevices();
                    const outputs = devices.filter(d => d.kind === 'audiooutput');
                    let chosen = null;

                    if (!isLoudspeaker) {
                        chosen = outputs.find(d => /earpiece|receiver|handset|phone/i.test(d.label))
                              || outputs.find(d => d.deviceId !== 'default' && !/speaker|bluetooth/i.test(d.label));
                    } else {
                        chosen = outputs.find(d => /speaker/i.test(d.label))
                              || outputs.find(d => d.deviceId === 'default');
                    }

                    if (chosen && chosen.deviceId) {
                        await targetEl.setSinkId(chosen.deviceId);
                    }
                } catch (e) {}
            }
            targetEl.play().catch(() => {});
        }

        spkBtn.addEventListener('click', () => {
            isLoudspeaker = !isLoudspeaker;
            routeAudioOutput();
        });
        function sendSignal(type, data) {
            if (!callActive || callId <= 0) return;
            fetch('call_screen.php?user_id=' + partnerId + '&call_id=' + callId + '&send_signal=1', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ type: type, data: data })
            }).catch(() => {});
        }

        function startTimer() {
            if (timerStarted) return;
            timerStarted = true;
            routeAudioOutput();
            if (isVideo) {
                const av = document.getElementById('callerAvatar');
                if (av) av.style.display = 'none';
                localVideo.classList.add('pip-mode');
            }
            let sec = 0;
            statusText.innerText = '00:00';
            callTimerInterval = setInterval(() => {
                if (!callActive) {
                    clearInterval(callTimerInterval);
                    return;
                }
                sec++;
                let m = String(Math.floor(sec / 60)).padStart(2, '0');
                let s = String(sec % 60).padStart(2, '0');
                statusText.innerText = m + ':' + s;
            }, 1000);
        }

        async function initMediaAndWebRTC() {
            peerConn = new RTCPeerConnection(rtcConfig);

            peerConn.ontrack = (event) => {
                const remoteStream = event.streams[0] || new MediaStream([event.track]);
                if (isVideo) {
                    remoteVideo.srcObject = remoteStream;
                    remoteVideo.muted = false;
                    remoteVideo.play().catch(() => {});
                } else {
                    remoteAudio.srcObject = remoteStream;
                    remoteAudio.muted = false;
                    remoteAudio.play().catch(() => {});
                }
                routeAudioOutput();
                startTimer();
            };

            peerConn.onicecandidate = (event) => {
                if (event.candidate) {
                    sendSignal('candidate', event.candidate);
                }
            };

            peerConn.oniceconnectionstatechange = async () => {
                if (!peerConn) return;
                const st = peerConn.iceConnectionState;
                if (st === 'connected' || st === 'completed') {
                    routeAudioOutput();
                    startTimer();
                } else if (st === 'disconnected' || st === 'failed') {
                    statusText.innerText = 'Reconnecting audio...';
                    if (!isReceiver && peerConn.restartIce) {
                        peerConn.restartIce();
                        const offer = await peerConn.createOffer({ iceRestart: true });
                        offer.sdp = optimizeOpusAudio(offer.sdp);
                        await peerConn.setLocalDescription(offer);
                        sendSignal('offer', offer);
                    }
                }
            };

            try {
                const rawStream = await navigator.mediaDevices.getUserMedia({
                    audio: {
                        channelCount: 1,
                        sampleRate: 48000,
                        echoCancellation: true,
                        noiseSuppression: true,
                        autoGainControl: true
                    },
                    video: isVideo ? { facingMode: currentFacing, width: { ideal: 1280 }, height: { ideal: 720 } } : false
                });

                localStream = createCrystalClearMicStream(rawStream);

                if (isVideo) {
                    localVideo.srcObject = localStream;
                }
                localStream.getTracks().forEach(track => {
                    peerConn.addTrack(track, localStream);
                });
            } catch (e) {
                statusText.innerText = "Mic/Camera blocked - check permissions";
            }

            mediaReady = true;
            routeAudioOutput();
        }

        async function flushPendingCandidates() {
            while (pendingCandidates.length > 0 && peerConn && peerConn.remoteDescription) {
                const cand = pendingCandidates.shift();
                try {
                    await peerConn.addIceCandidate(new RTCIceCandidate(cand));
                } catch (e) {}
            }
        }

        async function handleRemoteSignal(sig) {
            while (!mediaReady && callActive) {
                await new Promise(r => setTimeout(r, 120));
            }
            if (!peerConn || !callActive) return;
            const payload = JSON.parse(sig.sig_data);

            try {
                if (sig.sig_type === 'offer') {
                    await peerConn.setRemoteDescription(new RTCSessionDescription(payload));
                    await flushPendingCandidates();
                    const answer = await peerConn.createAnswer();
                    answer.sdp = optimizeOpusAudio(answer.sdp);
                    await peerConn.setLocalDescription(answer);
                    sendSignal('answer', answer);
                    routeAudioOutput();
                    startTimer();
                } else if (sig.sig_type === 'answer') {
                    await peerConn.setRemoteDescription(new RTCSessionDescription(payload));
                    await flushPendingCandidates();
                    routeAudioOutput();
                    startTimer();
                } else if (sig.sig_type === 'candidate') {
                    if (peerConn.remoteDescription && peerConn.remoteDescription.type) {
                        await peerConn.addIceCandidate(new RTCIceCandidate(payload));
                    } else {
                        pendingCandidates.push(payload);
                    }
                }
            } catch (e) {}
        }

        async function flipCamera() {
            if (!isVideo || !localStream) return;
            currentFacing = (currentFacing === 'user') ? 'environment' : 'user';
            localVideo.style.transform = (currentFacing === 'user') ? 'scaleX(-1)' : 'scaleX(1)';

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
                localVideo.srcObject = localStream;

                if (peerConn) {
                    const sender = peerConn.getSenders().find(s => s.track && s.track.kind === 'video');
                    if (sender) await sender.replaceTrack(newTrack);
                }
            } catch (e) {}
        }
        document.body.addEventListener('touchstart', () => {
            if (audioCtx && audioCtx.state === 'suspended') audioCtx.resume().catch(() => {});
            if (remoteAudio && remoteAudio.srcObject) remoteAudio.play().catch(() => {});
            if (remoteVideo && remoteVideo.srcObject) remoteVideo.play().catch(() => {});
        }, { once: true });

        (async () => {
            await initMediaAndWebRTC();

            if (!isReceiver) {
                setTimeout(() => {
                    if (callActive && !isConnected && !timerStarted) {
                        statusText.innerText = 'No answer';
                        setTimeout(() => hangUp(), 1500);
                    }
                }, 35000);
            }

            pollInterval = setInterval(() => {
                if (!callActive || callId <= 0) return;
                fetch('call_screen.php?user_id=' + partnerId + '&call_id=' + callId + '&poll_signals=1&last_sig=' + lastSigId)
                    .then(r => r.json())
                    .then(async (data) => {
                        if (!callActive) return;
                        if (data.status === 'rejected') {
                            clearInterval(pollInterval);
                            statusText.style.color = '#ea4335';
                            statusText.innerText = 'Call declined';
                            setTimeout(() => cleanupAndExit(), 1500);
                            return;
                        }
                        if (data.status === 'ended' || data.status === 'missed') {
                            cleanupAndExit();
                            return;
                        }


                        if (data.status === 'ringing_delivered' && !isConnected && !timerStarted) {
                            statusText.innerText = 'Ringing...';
                        }
                        if (data.status === 'connected' && !isConnected) {
                            isConnected = true;
                            if (!isReceiver && !offerSent && peerConn && mediaReady) {
                                offerSent = true;
                                const offer = await peerConn.createOffer();
                                offer.sdp = optimizeOpusAudio(offer.sdp);
                                await peerConn.setLocalDescription(offer);
                                sendSignal('offer', offer);
                            }
                        }
                        if (data.signals && data.signals.length > 0) {
                            for (const s of data.signals) {
                                lastSigId = Math.max(lastSigId, parseInt(s.id));
                                await handleRemoteSignal(s);
                            }
                        }
                    }).catch(() => {});
            }, 600);
        })();

        const muteBtn = document.getElementById('muteBtn');
        muteBtn.addEventListener('click', () => {
            isMuted = !isMuted;
            muteBtn.classList.toggle('active', isMuted);
            muteBtn.innerText = isMuted ? '🔇' : '🎤';
            if (localStream) {
                localStream.getAudioTracks().forEach(t => t.enabled = !isMuted);
            }
        });

        function cleanupAndExit() {
            callActive = false;
            if (callTimerInterval) clearInterval(callTimerInterval);
            if (pollInterval) clearInterval(pollInterval);
            if (window.LeafNativeAudio && typeof window.LeafNativeAudio.resetAudio === 'function') {
                window.LeafNativeAudio.resetAudio();
            }
            if (localStream) {
                localStream.getTracks().forEach(t => t.stop());
                localStream = null;
            }
            if (peerConn) {
                try { peerConn.close(); } catch (e) {}
                peerConn = null;
            }
            if (audioCtx) {
                audioCtx.close().catch(() => {});
                audioCtx = null;
            }
            window.location.replace('chat.php?chat_with=' + partnerId);
        }

        function hangUp() {
            if (!callActive) return;
            statusText.innerText = 'Ending call...';
            callActive = false;
            fetch('call_screen.php?user_id=' + partnerId + '&call_id=' + callId + '&end_call=1', {
                keepalive: true
            }).catch(() => {});
            setTimeout(() => cleanupAndExit(), 200);
        }

        let isVideoSwapped = false;
        function toggleVideoPipSwap() {
            if (!isVideo || !timerStarted) return;
            isVideoSwapped = !isVideoSwapped;

            if (isVideoSwapped) {
                localVideo.classList.remove('pip-mode');
                localVideo.classList.add('full-bg');
                remoteVideo.classList.remove('full-bg');
                remoteVideo.classList.add('pip-mode');
            } else {
                remoteVideo.classList.remove('pip-mode');
                remoteVideo.classList.add('full-bg');
                localVideo.classList.remove('full-bg');
                localVideo.classList.add('pip-mode');
            }
        }

        if (localVideo) {
            localVideo.addEventListener('click', function() {
                if (localVideo.classList.contains('pip-mode')) toggleVideoPipSwap();
            });
        }
        if (remoteVideo) {
            remoteVideo.addEventListener('click', function() {
                if (remoteVideo.classList.contains('pip-mode')) toggleVideoPipSwap();
            });
        }
    </script>
</body>
</html>
