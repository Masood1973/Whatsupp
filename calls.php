<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int)$_SESSION['user_id'];
$info_user_id = isset($_GET['info_user']) ? (int)$_GET['info_user'] : 0;
$calls = [];
$contacts = [];

// Clear Entire Call Log + WebRTC Signals
if (isset($_GET['clear_logs'])) {
    try {
        $pdo->prepare("DELETE ws FROM webrtc_signals ws JOIN calls c ON ws.call_id = c.id WHERE c.caller_id = ? OR c.receiver_id = ?")
            ->execute([$current_user_id, $current_user_id]);
        $del = $pdo->prepare("DELETE FROM calls WHERE caller_id = ? OR receiver_id = ?");
        $del->execute([$current_user_id, $current_user_id]);
        header("Location: calls.php");
        exit();
    } catch (Throwable $e) {}
}

// Clear Specific Contact's Call History + WebRTC Signals
if (isset($_GET['clear_user_logs']) && $info_user_id > 0) {
    try {
        $pdo->prepare("DELETE ws FROM webrtc_signals ws JOIN calls c ON ws.call_id = c.id WHERE (c.caller_id = ? AND c.receiver_id = ?) OR (c.caller_id = ? AND c.receiver_id = ?)")
            ->execute([$current_user_id, $info_user_id, $info_user_id, $current_user_id]);
        $del = $pdo->prepare("DELETE FROM calls WHERE (caller_id = ? AND receiver_id = ?) OR (caller_id = ? AND receiver_id = ?)");
        $del->execute([$current_user_id, $info_user_id, $info_user_id, $current_user_id]);
        header("Location: calls.php");
        exit();
    } catch (Throwable $e) {}
}

// Fetch All Call History (with custom contact names if saved)
try {
    $stmt = $pdo->prepare("SELECT c.*, 
                           COALESCE(NULLIF(uc1.custom_name, ''), u1.name) AS caller_name, u1.profile_pic AS caller_pic,
                           COALESCE(NULLIF(uc2.custom_name, ''), u2.name) AS receiver_name, u2.profile_pic AS receiver_pic
                           FROM calls c
                           JOIN users u1 ON c.caller_id = u1.id
                           JOIN users u2 ON c.receiver_id = u2.id
                           LEFT JOIN user_contacts uc1 ON uc1.contact_user_id = u1.id AND uc1.owner_id = ?
                           LEFT JOIN user_contacts uc2 ON uc2.contact_user_id = u2.id AND uc2.owner_id = ?
                           WHERE c.caller_id = ? OR c.receiver_id = ?
                           ORDER BY c.created_at DESC");
    $stmt->execute([$current_user_id, $current_user_id, $current_user_id, $current_user_id]);
    $calls = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

// Fetch Only Saved Contacts (Synced with Index & Desktop)
try {
    $c_stmt = $pdo->prepare("SELECT u.id, COALESCE(NULLIF(uc.custom_name, ''), u.name) AS name, u.profile_pic 
                             FROM user_contacts uc 
                             JOIN users u ON uc.contact_user_id = u.id 
                             WHERE uc.owner_id = ? ORDER BY name ASC");
    $c_stmt->execute([$current_user_id]);
    $contacts = $c_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}
function renderCallStatusIcon($is_outgoing, $is_missed, $is_rejected = false) {
    if ($is_rejected) {
        return '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#d93025" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
            <circle cx="12" cy="12" r="9"/><line x1="8" y1="8" x2="16" y2="16"/>
        </svg>';
    }
    if ($is_missed) {
        return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ea0038" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
            <path d="M16 3l-4 4-4-4"/><path d="M8 3h3v3"/>
            <path fill="#ea0038" stroke="none" d="M21 15.5c-2.5-1.8-5.6-2.8-9-2.8s-6.5 1-9 2.8c-.6.4-.8 1.2-.4 1.8l1.6 2.2c.4.6 1.2.8 1.8.4 1.2-.7 2.5-1.2 3.9-1.4.5-.1.9-.5.9-1v-1.8c.7-.1 1.5-.1 2.2 0v1.8c0 .5.4.9.9 1 1.4.2 2.7.7 3.9 1.4.6.4 1.4.2 1.8-.4l1.6-2.2c.4-.6.2-1.4-.4-1.8z"/>
        </svg>';
    }
    $color = $is_outgoing ? '#027eb5' : '#10B981';
    $arrow = $is_outgoing
        ? '<polyline points="15 3 21 3 21 9"/><line x1="14" y1="10" x2="21" y2="3"/>'
        : '<polyline points="21 9 15 9 15 3"/><line x1="21" y1="3" x2="15" y2="9"/>';
    return '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="' . $color . '" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
        ' . $arrow . '
        <path fill="' . $color . '" stroke="none" d="M6.62 10.79a15.05 15.05 0 006.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.245.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/>
    </svg>';
}


// If a contact was tapped, fetch their Profile & Call History for "Call info" screen
$info_user = null;
$user_call_history = [];
if ($info_user_id > 0) {
    try {
        $u_st = $pdo->prepare("SELECT u.*, COALESCE(NULLIF(uc.custom_name, ''), u.name) AS name 
                               FROM users u 
                               LEFT JOIN user_contacts uc ON uc.contact_user_id = u.id AND uc.owner_id = ?
                               WHERE u.id = ?");
        $u_st->execute([$current_user_id, $info_user_id]);
        $info_user = $u_st->fetch(PDO::FETCH_ASSOC);

        $h_st = $pdo->prepare("SELECT * FROM calls WHERE (caller_id = ? AND receiver_id = ?) OR (caller_id = ? AND receiver_id = ?) ORDER BY created_at DESC");
        $h_st->execute([$current_user_id, $info_user_id, $info_user_id, $current_user_id]);
        $user_call_history = $h_st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calls - CalyxChat</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body { background: #ffffff; color: #111b21; padding-bottom: 85px; }

        .wa-top-bar { background: #ffffff; padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 50; }
        .wa-top-bar h1 { font-size: 22px; font-weight: 700; color: #111b21; }
        .top-icons { display: flex; align-items: center; gap: 14px; position: relative; }
        .icon-btn { background: none; border: none; font-size: 20px; color: #111b21; cursor: pointer; padding: 4px; text-decoration: none; }
        .search-bar-box { display: none; padding: 6px 16px 12px; background: #ffffff; }
        .search-bar-box.open { display: block; }
        .search-bar-box input { width: 100%; padding: 10px 16px; border-radius: 22px; border: none; background: #f0f2f5; font-size: 14px; outline: none; }

        .menu-drop { display: none; position: absolute; right: 0; top: 36px; background: #ffffff; min-width: 185px; border-radius: 12px; box-shadow: 0 4px 16px rgba(0,0,0,0.15); border: 1px solid #f0f2f5; z-index: 100; overflow: hidden; }
        .menu-drop.open { display: block; }
        .menu-drop a { display: block; padding: 12px 16px; text-decoration: none; color: #111b21; font-size: 14px; }
        .menu-drop a:hover { background: #f5f6f6; }

        .quick-actions-row { display: flex; justify-content: space-around; padding: 10px 10px 18px; border-bottom: 1px solid #f5f6f6; }
        .qa-item { display: flex; flex-direction: column; align-items: center; gap: 7px; text-decoration: none; color: #54656f; font-size: 12px; font-weight: 500; cursor: pointer; background: none; border: none; }
        .qa-circle { width: 52px; height: 52px; border-radius: 50%; background: #f0f2f5; color: #111b21; display: flex; align-items: center; justify-content: center; font-size: 21px; }

        .sec-title { padding: 16px 16px 8px; font-size: 16px; font-weight: 700; color: #111b21; }
        .call-row { display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; }
        .call-row:hover { background: #f5f6f6; }
        .call-left { display: flex; align-items: center; gap: 14px; flex: 1; min-width: 0; text-decoration: none; color: inherit; }
        .avatar { width: 48px; height: 48px; border-radius: 50%; background: #dfe5e7; color: #54656f; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 18px; object-fit: cover; flex-shrink: 0; }
        .call-btn { text-decoration: none; font-size: 20px; color: #111b21; padding: 8px; }

        /* Call Info Profile View (Matches Screenshot) */
        .info-hero { display: flex; flex-direction: column; align-items: center; text-align: center; padding: 12px 20px 22px; border-bottom: 1px solid #f0f2f5; }
        .info-avatar-lg { width: 104px; height: 104px; border-radius: 50%; background: #10B981; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 40px; font-weight: 700; object-fit: cover; margin-bottom: 14px; }
        .info-name { font-size: 22px; font-weight: 600; color: #111b21; margin-bottom: 4px; }
        .info-sub { font-size: 14.5px; color: #667781; margin-bottom: 20px; }
        .info-actions { display: flex; justify-content: center; gap: 22px; width: 100%; }

        .fab-call { position: fixed; bottom: 82px; right: 18px; width: 56px; height: 56px; border-radius: 16px; background: #10B981; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 24px; text-decoration: none; box-shadow: 0 4px 12px rgba(29, 170, 97, 0.35); z-index: 90; border: none; cursor: pointer; }
        .wa-modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.45); z-index: 9999; align-items: center; justify-content: center; padding: 16px; }
        .wa-modal.open { display: flex; }
        .wa-modal-card { background: #ffffff; border-radius: 18px; width: 100%; max-width: 360px; padding: 20px; max-height: 80vh; overflow-y: auto; }
        .dial-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin: 14px 0; }
        .dial-key { background: #f0f2f5; border: none; border-radius: 50%; height: 56px; font-size: 20px; font-weight: 600; color: #111b21; cursor: pointer; }
    </style>
</head>
<body>
<?php if ($info_user): ?>
    <!-- SCREEN 1: CALL INFO PROFILE VIEW (Matches Your Screenshot) -->
    <div class="wa-top-bar">
        <h1>Calls</h1>
        <div class="top-icons">
            <button type="button" class="icon-btn" onclick="toggleSearch()" title="Search">🔍</button>
            <button type="button" class="icon-btn" onclick="event.stopPropagation(); var m=document.getElementById('callsMenu'); m.style.display=(m.style.display==='block'?'none':'block');" title="More options">⋮</button>
            <div class="menu-drop" id="callsMenu" style="display:none; position:absolute; right:0; top:38px; background:#ffffff !important; color:#111b21 !important; border-radius:14px; padding:6px 0; width:195px; box-shadow:0 8px 24px rgba(0,0,0,0.22); z-index:99999 !important; text-align:left; border:1px solid #e9edef;">
                <a href="calls.php?clear_logs=1" onclick="return confirm('Clear entire call log?');" style="display:block; padding:11px 16px; color:#111b21 !important; text-decoration:none; font-size:14.5px;"><font color="#111b21">🗑️ Clear call log</font></a>
                <a href="#" onclick="document.getElementById('callsMenu').style.display='none'; document.getElementById('scheduleModal').classList.add('open'); return false;" style="display:block; padding:11px 16px; color:#111b21 !important; text-decoration:none; font-size:14.5px;"><font color="#111b21">📅 Schedule calls</font></a>
                <a href="settings.php" style="display:block; padding:11px 16px; color:#111b21 !important; text-decoration:none; font-size:14.5px;"><font color="#111b21">⚙️ Settings</font></a>
            </div>
        </div>
    </div>



    <div class="info-hero">
        <?php if (!empty($info_user['profile_pic']) && file_exists($info_user['profile_pic'])): ?>
            <img src="<?= htmlspecialchars($info_user['profile_pic']) ?>" class="info-avatar-lg" alt="DP">
        <?php else: ?>
            <div class="info-avatar-lg"><?= strtoupper(substr($info_user['name'], 0, 1)) ?></div>
        <?php endif; ?>

        <div class="info-name"><?= htmlspecialchars($info_user['name']) ?></div>
        <div class="info-sub">
            <?= !empty($info_user['phone']) ? htmlspecialchars($info_user['phone']) : htmlspecialchars($info_user['bio'] ?? 'Hey there! I am using LeafChat.') ?>
        </div>

        <!-- 4 Action Circles: Message, Voice, Video, Info -->
        <div class="info-actions">
            <a href="chat.php?chat_with=<?= $info_user_id ?>" class="qa-item">
                <div class="qa-circle">💬</div>
                <span>Message</span>
            </a>
            <a href="call_screen.php?user_id=<?= $info_user_id ?>&type=voice" class="qa-item">
                <div class="qa-circle">📞</div>
                <span>Voice</span>
            </a>
            <a href="call_screen.php?user_id=<?= $info_user_id ?>&type=video" class="qa-item">
                <div class="qa-circle">📹</div>
                <span>Video</span>
            </a>
            <a href="chat.php?chat_with=<?= $info_user_id ?>" class="qa-item">
                <div class="qa-circle">ⓘ</div>
                <span>Info</span>
            </a>
        </div>
    </div>

    <!-- Specific Contact's Call History -->
    <div style="padding: 14px 18px 6px; font-size: 13.5px; font-weight: 600; color: #667781;">
        Call History
    </div>

    <?php if (count($user_call_history) > 0): ?>
        <?php foreach ($user_call_history as $hc):
            $is_out = ($hc['caller_id'] == $current_user_id);
            $st = $hc['status'] ?? '';
            $is_rej = in_array($st, ['rejected', 'declined']);
            $is_miss = (!$is_out && $st === 'missed');
            $is_alert = ($is_miss || $is_rej);
            $ctype = ($hc['call_type'] ?? 'voice') === 'video' ? 'video call' : 'voice call';
            if ($is_rej) {
                $label = "Rejected $ctype";
            } elseif ($is_miss) {
                $label = "Missed $ctype";
            } elseif ($is_out) {
                $label = "Outgoing $ctype";
            } else {
                $label = "Incoming $ctype";
            }
            $hts = strtotime($hc['created_at']);
            $day_lbl = (date('Y-m-d') === date('Y-m-d', $hts)) ? 'Today' : date('j F Y', $hts);
        ?>
            <div style="padding: 12px 18px; border-bottom: 1px solid #f8f9fa;">
                <div style="font-size: 12px; color: #667781; margin-bottom: 6px;"><?= $day_lbl ?></div>
                <div style="display: flex; align-items: center; gap: 14px;">
                    <?= renderCallStatusIcon($is_out, $is_miss, $is_rej) ?>
                    <div>
                        <div style="font-size: 15.5px; font-weight: 600; color: <?= $is_alert ? '#ea0038' : '#111b21' ?>;">
                            <?= ucfirst($label) ?>
                        </div>
                        <div style="font-size: 13px; color: #667781; margin-top: 2px;">
                            <?= date('H:i', $hts) ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>


    <?php else: ?>
        <p style="padding: 24px 18px; color: #667781; font-size: 13.5px;">No call logs found with this contact.</p>
    <?php endif; ?>

<?php else: ?>
    <!-- SCREEN 2: MAIN CALLS LIST SCREEN -->
    <div class="wa-top-bar">
        <h1>Calls</h1>
        <div class="top-icons">
            <button type="button" class="icon-btn" onclick="toggleSearch()" title="Search">🔍</button>
            <button type="button" class="icon-btn" onclick="toggleDrop(event)" title="More options">⋮</button>
            <div class="menu-drop" id="callsMenu">
                <a href="calls.php?clear_logs=1" onclick="return confirm('Clear entire call log?');">🗑️ Clear call log</a>
                <a href="#" onclick="document.getElementById('callsMenu').style.display='none'; document.getElementById('scheduleModal').classList.add('open'); return false;">📅 Schedule calls</a>
                <a href="settings.php">⚙️ Settings</a>
            </div>

        </div>
    </div>

    <div class="search-bar-box" id="callSearchBox">
        <input type="text" id="callSearchInput" onkeyup="filterCalls()" placeholder="Search calls...">
    </div>
<div style="position:sticky; top:58px; z-index:45; background:#ffffff; display:flex; gap:10px; padding:10px 14px; border-bottom:1px solid #f0f2f5;">
    <a href="conference_call.php?type=voice" style="flex:1; background:#008069; color:#fff; text-align:center; padding:10px; border-radius:16px; text-decoration:none; font-weight:700; font-size:13.5px;">📞 Joint Voice Call</a>
    <a href="conference_call.php?type=video" style="flex:1; background:#2563eb; color:#fff; text-align:center; padding:10px; border-radius:16px; text-decoration:none; font-weight:700; font-size:13.5px;">📹 Joint Video Call</a>
</div>


    <div class="quick-actions-row">
        <button type="button" class="qa-item" onclick="document.getElementById('newCallModal').classList.add('open')">
            <div class="qa-circle">📞</div>
            <span>Call</span>
        </button>
        <button type="button" class="qa-item" onclick="document.getElementById('scheduleModal').classList.add('open')">
            <div class="qa-circle">📅</div>
            <span>Schedule</span>
        </button>
        <button type="button" class="qa-item" onclick="document.getElementById('keypadModal').classList.add('open')">
            <div class="qa-circle">🔢</div>
            <span>Keypad</span>
        </button>
        <button type="button" class="qa-item" onclick="document.getElementById('favModal').classList.add('open')">
            <div class="qa-circle">🤍</div>
            <span>Favourites</span>
        </button>
    </div>

    <div class="sec-title">Recent</div>

    <div id="callsList">
        <?php if (count($calls) > 0): ?>
            <?php foreach ($calls as $c): 
                $is_outgoing = ($c['caller_id'] == $current_user_id);
                $st = $c['status'] ?? '';
                $is_rejected = in_array($st, ['rejected', 'declined']);
                $is_missed = (!$is_outgoing && $st === 'missed');
                $is_alert = ($is_missed || $is_rejected);
                $status_tag = $is_rejected ? 'Rejected call' : ($is_missed ? 'Missed call' : ($is_outgoing ? 'Outgoing' : 'Incoming'));

                $other_id = $is_outgoing ? $c['receiver_id'] : $c['caller_id'];
                $other_name = $is_outgoing ? $c['receiver_name'] : $c['caller_name'];
                $other_pic = $is_outgoing ? $c['receiver_pic'] : $c['caller_pic'];
                $type = $c['call_type'] ?? 'voice';

                $ts = strtotime($c['created_at']);
                $date_str = (date('Y-m-d') === date('Y-m-d', $ts))
                    ? 'Today, ' . date('H:i', $ts)
                    : date('j F, H:i', $ts);
            ?>
                <div class="call-row" data-name="<?= strtolower(htmlspecialchars($other_name)) ?>">
                    <a href="calls.php?info_user=<?= $other_id ?>" class="call-left">
                        <?php if (!empty($other_pic) && file_exists($other_pic)): ?>
                            <img src="<?= htmlspecialchars($other_pic) ?>" class="avatar" alt="DP">
                        <?php else: ?>
                            <div class="avatar"><?= strtoupper(substr($other_name, 0, 1)) ?></div>
                        <?php endif; ?>
                        <div style="min-width: 0;">
                            <div style="font-weight: 600; font-size: 16px; color: <?= $is_alert ? '#ea0038' : '#111b21' ?>; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?= htmlspecialchars($other_name) ?>
                            </div>
                            <div style="font-size: 13px; color: <?= $is_alert ? '#ea0038' : '#667781' ?>; display: flex; align-items: center; gap: 6px; margin-top: 3px;">
                                <?= renderCallStatusIcon($is_outgoing, $is_missed, $is_rejected) ?>
                                <span><?= $status_tag ?> • <?= $date_str ?></span>
                            </div>
                        </div>
                    </a>
                    <a href="call_screen.php?user_id=<?= $other_id ?>&type=<?= $type ?>" class="call-btn" title="Call">
                        <?= $type === 'video' ? '📹' : '📞' ?>
                    </a>
                </div>
            <?php endforeach; ?>



        <?php else: ?>
            <p style="text-align:center; padding:50px 20px; color:#667781; font-size:14px;">
                No recent calls yet. Tap the green call button below to start a call!
            </p>
        <?php endif; ?>
    </div>

    <button type="button" class="fab-call" onclick="document.getElementById('newCallModal').classList.add('open')" title="New Call">
        📞<span style="font-size:14px; font-weight:bold; margin-left:-2px; margin-top:-8px;">+</span>
    </button>
<?php endif; ?>
    <!-- MODAL 1: New Call Contact List -->
    <div class="wa-modal" id="newCallModal">
        <div class="wa-modal-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                <strong style="font-size:17px;">Select contact to call</strong>
                <button type="button" onclick="document.getElementById('newCallModal').classList.remove('open')" style="border:none; background:none; font-size:18px; cursor:pointer;">✕</button>
            </div>
            <?php foreach ($contacts as $ct): ?>
                <div style="display:flex; align-items:center; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f5f6f6;">
                    <a href="calls.php?info_user=<?= $ct['id'] ?>" style="display:flex; align-items:center; gap:12px; text-decoration:none; color:inherit;">
                        <div class="avatar" style="width:40px; height:40px; font-size:15px;"><?= strtoupper(substr($ct['name'], 0, 1)) ?></div>
                        <strong style="font-size:15px;"><?= htmlspecialchars($ct['name']) ?></strong>
                    </a>
                    <div style="display:flex; gap:12px;">
                        <a href="call_screen.php?user_id=<?= $ct['id'] ?>&type=voice" style="text-decoration:none; font-size:19px;" title="Voice Call">📞</a>
                        <a href="call_screen.php?user_id=<?= $ct['id'] ?>&type=video" style="text-decoration:none; font-size:19px;" title="Video Call">📹</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- MODAL 2: Keypad Dialer -->
    <div class="wa-modal" id="keypadModal">
        <div class="wa-modal-card" style="text-align:center;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                <strong style="font-size:16px;">Keypad</strong>
                <button type="button" onclick="document.getElementById('keypadModal').classList.remove('open')" style="border:none; background:none; font-size:18px; cursor:pointer;">✕</button>
            </div>
            <input type="text" id="dialDisplay" readonly placeholder="Enter number" style="width:100%; border:none; border-bottom:1px solid #e9edef; font-size:24px; font-weight:700; text-align:center; padding:10px; outline:none;">
            <div class="dial-grid">
                <button type="button" class="dial-key" onclick="addDigit('1')">1</button>
                <button type="button" class="dial-key" onclick="addDigit('2')">2</button>
                <button type="button" class="dial-key" onclick="addDigit('3')">3</button>
                <button type="button" class="dial-key" onclick="addDigit('4')">4</button>
                <button type="button" class="dial-key" onclick="addDigit('5')">5</button>
                <button type="button" class="dial-key" onclick="addDigit('6')">6</button>
                <button type="button" class="dial-key" onclick="addDigit('7')">7</button>
                <button type="button" class="dial-key" onclick="addDigit('8')">8</button>
                <button type="button" class="dial-key" onclick="addDigit('9')">9</button>
                <button type="button" class="dial-key" onclick="addDigit('*')">*</button>
                <button type="button" class="dial-key" onclick="addDigit('0')">0</button>
                <button type="button" class="dial-key" onclick="clearDigit()">⌫</button>
            </div>
            <button type="button" onclick="document.getElementById('keypadModal').classList.remove('open'); document.getElementById('newCallModal').classList.add('open');" style="background:#10B981; color:#fff; border:none; width:56px; height:56px; border-radius:50%; font-size:22px; cursor:pointer;">📞</button>
        </div>
    </div>

    <!-- MODAL 3: Schedule Call -->
    <div class="wa-modal" id="scheduleModal">
        <div class="wa-modal-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <strong style="font-size:16px;">Schedule a call</strong>
                <button type="button" onclick="document.getElementById('scheduleModal').classList.remove('open')" style="border:none; background:none; font-size:18px; cursor:pointer;">✕</button>
            </div>
            <p style="font-size:13px; color:#667781; margin-bottom:12px;">Pick a date and time to share a call reminder link in chat.</p>
            <input type="text" placeholder="Call topic (e.g. Project Sync)" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:10px; margin-bottom:10px;">
            <input type="datetime-local" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:10px; margin-bottom:14px;">
            <button type="button" onclick="alert('Call link copied! Share it in any chat.'); document.getElementById('scheduleModal').classList.remove('open');" style="background:#008069; color:#fff; border:none; width:100%; padding:11px; border-radius:22px; font-weight:600; cursor:pointer;">Create Call Link</button>
        </div>
    </div>

    <!-- MODAL 4: Favourites -->
    <div class="wa-modal" id="favModal">
        <div class="wa-modal-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <strong style="font-size:16px;">Favourites</strong>
                <button type="button" onclick="document.getElementById('favModal').classList.remove('open')" style="border:none; background:none; font-size:18px; cursor:pointer;">✕</button>
            </div>
            <?php foreach (array_slice($contacts, 0, 5) as $fav): ?>
                <div style="display:flex; align-items:center; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f5f6f6;">
                    <a href="calls.php?info_user=<?= $fav['id'] ?>" style="display:flex; align-items:center; gap:12px; text-decoration:none; color:inherit;">
                        <div class="avatar" style="width:40px; height:40px; font-size:15px;"><?= strtoupper(substr($fav['name'], 0, 1)) ?></div>
                        <strong style="font-size:15px;"><?= htmlspecialchars($fav['name']) ?></strong>
                    </a>
                    <a href="call_screen.php?user_id=<?= $fav['id'] ?>&type=voice" style="text-decoration:none; font-size:19px;">📞</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        function toggleSearch() {
            const box = document.getElementById('callSearchBox');
            box.classList.toggle('open');
            if (box.classList.contains('open')) {
                document.getElementById('callSearchInput').focus();
            }
        }
        function toggleDrop(e) {
            e.stopPropagation();
            document.getElementById('callsMenu').classList.toggle('open');
        }
        window.addEventListener('click', () => {
            const m = document.getElementById('callsMenu');
            if (m) m.classList.remove('open');
        });
        function filterCalls() {
            const q = document.getElementById('callSearchInput').value.toLowerCase();
            document.querySelectorAll('.call-row').forEach(row => {
                const name = row.getAttribute('data-name') || '';
                row.style.display = name.includes(q) ? 'flex' : 'none';
            });
        }
        function addDigit(d) {
            document.getElementById('dialDisplay').value += d;
        }
        function clearDigit() {
            const el = document.getElementById('dialDisplay');
            el.value = el.value.slice(0, -1);
        }
    </script>

    <?php if (file_exists('bottom_nav.php')) include 'bottom_nav.php'; ?>
    <?php if (file_exists('leafchat_app_lock.php')) include_once 'leafchat_app_lock.php'; ?>
    <?php if (file_exists('leafchat_languages.php')) include_once 'leafchat_languages.php'; ?>
    <?php include_once 'lc_comm_popup.php'; ?>
<style>
    /* Calls ke 3-dots menu ko har haal mein dark text aur white background dene ke liye */
    body .wa-top-bar .top-icons #callsMenu,
    body .wa-top-bar .top-icons #callInfoMenu,
    body .wa-top-bar .top-icons .menu-drop {
        background: #ffffff !important;
        background-color: #ffffff !important;
        color: #111b21 !important;
        border: 1px solid #d1d7db !important;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.28) !important;
    }

    body .wa-top-bar .top-icons #callsMenu a,
    body .wa-top-bar .top-icons #callsMenu a *,
    body .wa-top-bar .top-icons #callInfoMenu a,
    body .wa-top-bar .top-icons #callInfoMenu a *,
    body .wa-top-bar .top-icons .menu-drop a,
    body .wa-top-bar .top-icons .menu-drop a * {
        color: #111b21 !important;
        -webkit-text-fill-color: #111b21 !important;
        background: transparent !important;
    }
</style>
</body>
</html>
