<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int)$_SESSION['user_id'];

try { $pdo->exec("ALTER TABLE users ADD COLUMN email VARCHAR(150) DEFAULT NULL"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE users ADD COLUMN two_step_pin VARCHAR(20) DEFAULT NULL"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE users ADD COLUMN security_notif TINYINT(1) DEFAULT 1"); } catch (Throwable $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_account_sub'])) {
    $sub = $_POST['save_account_sub'];
    if ($sub === 'password') {
        $new_pass = trim($_POST['new_password'] ?? '');
        if (strlen($new_pass) >= 4) {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashed, $current_user_id]);
            header("Location: account_settings.php?msg=Password+updated");
            exit();
        }
    } elseif ($sub === 'email') {
        $new_email = trim($_POST['new_email'] ?? '');
        $pdo->prepare("UPDATE users SET email = ? WHERE id = ?")->execute([$new_email, $current_user_id]);
        header("Location: account_settings.php?msg=Email+saved");
        exit();
    } elseif ($sub === 'pin') {
        $new_pin = preg_replace('/[^0-9]/', '', $_POST['new_pin'] ?? '');
        $pdo->prepare("UPDATE users SET two_step_pin = ? WHERE id = ?")->execute([$new_pin ?: null, $current_user_id]);
        header("Location: account_settings.php?msg=Two-step+verification+updated");
        exit();
    } elseif ($sub === 'username') {
        $new_un = preg_replace('/[^a-zA-Z0-9_.]/', '', trim($_POST['new_username'] ?? ''));
        $pdo->prepare("UPDATE users SET username = ? WHERE id = ?")->execute([$new_un, $current_user_id]);
        header("Location: account_settings.php?msg=Username+updated");
        exit();
    } elseif ($sub === 'phone') {
        $new_ph = trim($_POST['new_phone'] ?? '');
        if ($new_ph !== '') {
            $pdo->prepare("UPDATE users SET phone = ? WHERE id = ?")->execute([$new_ph, $current_user_id]);
            header("Location: account_settings.php?msg=Phone+number+updated");
            exit();
        }
    } elseif ($sub === 'sec_notif') {
        $val = isset($_POST['sec_notif_on']) ? 1 : 0;
        $pdo->prepare("UPDATE users SET security_notif = ? WHERE id = ?")->execute([$val, $current_user_id]);
        header("Location: account_settings.php?msg=Security+preferences+saved");
        exit();
    }
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$current_user_id]);
$me = $stmt->fetch(PDO::FETCH_ASSOC);
$display_name = $me['name'] ?? 'CalyxChat User';
$handle = !empty($me['username']) ? '@' . $me['username'] : '@' . strtolower(preg_replace('/\s+/', '', $display_name)) . $current_user_id;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account - CalyxChat</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body { background: #f6f7f8; color: #111b21; padding-bottom: 40px; }
.acc-bar { 
    position: sticky; top: 0; z-index: 50; 
    background: var(--lc-accent, #008069) !important; 
    color: #ffffff !important; 
    padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; 
}
.acc-bar-left { display: flex; align-items: center; gap: 16px; }
.acc-bar *, .acc-back { 
    text-decoration: none; 
    color: #ffffff !important; 
    fill: #ffffff !important; 
    display: inline-flex; align-items: center; 
}

        .acc-bar-left { display: flex; align-items: center; gap: 16px; }
        .acc-sec-lbl { padding: 18px 20px 8px; font-size: 13.5px; font-weight: 600; color: #667781; }
        .acc-group { background: #ffffff; margin: 0 14px; border-radius: 18px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.04); }
        .acc-row { display: flex; align-items: center; gap: 16px; padding: 16px 18px; text-decoration: none; color: #111b21; font-size: 16px; font-weight: 500; cursor: pointer; border-bottom: 1px solid #f1f5f9; background: #ffffff; }
        .acc-row:last-child { border-bottom: none; }
        .acc-row:active { background: #f1f5f9; }
        .acc-ico { width: 24px; text-align: center; font-size: 19px; color: #54656f; flex-shrink: 0; }
        .acc-sub-val { margin-left: auto; font-size: 12.5px; color: #667781; max-width: 140px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .lc-modal { display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.65); z-index: 99999; align-items: center; justify-content: center; padding: 16px; }
        .lc-card { background: #ffffff; color: #111b21; border-radius: 22px; width: 100%; max-width: 375px; padding: 22px; box-shadow: 0 18px 45px rgba(0,0,0,0.25); }
        .lc-inp { width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 12px; font-size: 14.5px; margin-bottom: 12px; outline: none; }
        .lc-btn { width: 100%; padding: 12px; border: none; border-radius: 22px; background: #10B981; color: #ffffff; font-size: 14.5px; font-weight: 700; cursor: pointer; }
    </style>
</head>
<body>
    <div class="acc-bar">
        <div class="acc-bar-left">
            <a href="settings.php" class="acc-back">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            </a>
            <div class="acc-title">Account</div>
        </div>
        <a href="linked_devices.php" style="text-decoration:none; color:#111b21; font-size:20px; padding:4px 8px;" title="Linked Devices">⋮</a>
    </div>

    <?php if (!empty($_GET['msg'])): ?>
        <div style="background:#d1fae5; color:#065f46; padding:10px 16px; margin:0 14px 12px; border-radius:12px; font-size:13.5px; font-weight:600; text-align:center;">
            ✅ <?= htmlspecialchars($_GET['msg']) ?>
        </div>
    <?php endif; ?>

        <!-- Multi-Account Switcher (Up to 4 Accounts) -->
    <div class="acc-sec-lbl" style="padding-top:6px;">Accounts on this device (Max 4)</div>
    <div class="acc-group" id="lcMultiAccountBox">
        <div style="padding:16px; text-align:center; color:#667781; font-size:13.5px;">Loading accounts...</div>
    </div>

    <script>
    (function() {
        const CURRENT_UID = <?= (int)$current_user_id ?>;
        const MAX_ACCOUNTS = 4;

        function renderAccountsList(accounts) {
            const box = document.getElementById('lcMultiAccountBox');
            if (!box) return;

            let html = accounts.map(acc => {
                const isActive = (parseInt(acc.id, 10) === CURRENT_UID);
                const initial = (acc.name || 'U').charAt(0).toUpperCase();
                const avatarHtml = acc.profile_pic
                    ? `<img src="${acc.profile_pic}" style="width:42px; height:42px; border-radius:50%; object-fit:cover;">`
                    : `<div style="width:42px; height:42px; border-radius:50%; background:#d8fdd2; color:#008069; font-weight:700; font-size:17px; display:flex; align-items:center; justify-content:center;">${initial}</div>`;

                const switchUrl = `switch_account.php?uid=${acc.id}&token=${encodeURIComponent(acc.token)}`;
                return `
                    <div onclick="${isActive ? '' : `window.location.href='${switchUrl}'`}"
                         class="acc-row" style="justify-content:space-between; ${isActive ? 'background:#f0fdf4;' : ''}">
                        <div style="display:flex; align-items:center; gap:12px; min-width:0;">
                            ${avatarHtml}
                            <div style="min-width:0;">
                                <div style="font-weight:600; font-size:15.5px; color:#111b21; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${acc.name}</div>
                                <div style="font-size:12.5px; color:#667781;">${acc.phone || ('@' + (acc.username || 'user' + acc.id))}</div>
                            </div>
                        </div>
                        <div style="display:flex; align-items:center; gap:8px;">
                            ${isActive
                                ? '<span style="background:#10B981; color:#fff; width:24px; height:24px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-size:13px; font-weight:bold;">✓</span>'
                                : `<button type="button" onclick="event.stopPropagation(); removeSavedAccount(${acc.id});" style="background:#fee2e2; color:#dc2626; border:none; padding:4px 9px; border-radius:10px; font-size:11.5px; font-weight:600; cursor:pointer;">Remove</button>`
                            }
                        </div>
                    </div>
                `;
            }).join('');

            if (accounts.length < MAX_ACCOUNTS) {
                html += `
                    <a href="login.php?add_account=1" class="acc-row" style="color:#008069; font-weight:600;">
                        <span class="acc-ico" style="color:#008069;">👤+</span>
                        <span>Add account (${accounts.length}/${MAX_ACCOUNTS})</span>
                    </a>
                `;
            } else {
                html += `
                    <div style="padding:11px 18px; font-size:12.5px; color:#667781; background:#f8fafc; text-align:center;">
                        Maximum 4 accounts added on this device
                    </div>
                `;
            }
            box.innerHTML = html;
        }

        window.removeSavedAccount = function(uid) {
            if (!confirm('Remove this account from quick switcher?')) return;
            let list = JSON.parse(localStorage.getItem('lc_saved_accounts') || '[]');
            list = list.filter(a => parseInt(a.id, 10) !== parseInt(uid, 10));
            localStorage.setItem('lc_saved_accounts', JSON.stringify(list));
            renderAccountsList(list);
        };

        // Current active account ko server se fetch karke localStorage mein sync karein
        fetch('switch_account.php?get_current=1')
            .then(r => r.json())
            .then(cur => {
                let list = JSON.parse(localStorage.getItem('lc_saved_accounts') || '[]');
                if (cur && cur.id) {
                    const idx = list.findIndex(a => parseInt(a.id, 10) === parseInt(cur.id, 10));
                    if (idx !== -1) list[idx] = cur;
                    else if (list.length < MAX_ACCOUNTS) list.push(cur);
                    localStorage.setItem('lc_saved_accounts', JSON.stringify(list));
                }
                renderAccountsList(list);
            }).catch(() => {
                renderAccountsList(JSON.parse(localStorage.getItem('lc_saved_accounts') || '[]'));
            });
    })();
    </script>


    <div class="acc-sec-lbl">Login and security</div>
    <div class="acc-group">
        <div class="acc-row" onclick="if(window.openLcAppLockSetup){openLcAppLockSetup();}else{alert('App Lock active');}">
            <span class="acc-ico">🗝️</span>
            <span>Passkeys</span>
            <span class="acc-sub-val">Biometric / PIN</span>
        </div>
        <div class="acc-row" onclick="openAccModal('passwordModal')">
            <span class="acc-ico">***</span>
            <span>Password</span>
        </div>
        <div class="acc-row" onclick="openAccModal('emailModal')">
            <span class="acc-ico">✉️</span>
            <span>Email address</span>
            <span class="acc-sub-val"><?= htmlspecialchars($me['email'] ?? 'Add') ?></span>
        </div>
        <div class="acc-row" onclick="openAccModal('pinModal')">
            <span class="acc-ico">🔐</span>
            <span>Two-step verification</span>
            <span class="acc-sub-val"><?= !empty($me['two_step_pin']) ? 'On' : 'Off' ?></span>
        </div>
        <div class="acc-row" onclick="openAccModal('secNotifModal')">
            <span class="acc-ico">🛡️</span>
            <span>Security notifications</span>
        </div>
    </div>

    <div class="acc-sec-lbl">Your account</div>
    <div class="acc-group">
        <div class="acc-row" onclick="openAccModal('usernameModal')">
            <span class="acc-ico">@</span>
            <span>Username</span>
            <span class="acc-sub-val"><?= htmlspecialchars($handle) ?></span>
        </div>
        <div class="acc-row" onclick="openAccModal('phoneModal')">
            <span class="acc-ico">📲</span>
            <span>Change phone number</span>
            <span class="acc-sub-val"><?= htmlspecialchars($me['phone'] ?? '') ?></span>
        </div>
        <a href="updates.php" class="acc-row">
            <span class="acc-ico">🎚️</span>
            <span>Ad preferences for Status &amp; Channels</span>
        </a>
    </div>

    <div class="acc-group" style="margin-top:18px;">
        <a href="logout.php" onclick="return confirm('Log out of CalyxChat?')" class="acc-row" style="color:#dc2626; font-weight:600;">
            <span class="acc-ico" style="color:#dc2626;">🚪</span>
            <span>Log out</span>
        </a>
    </div>
    <!-- Modals -->
    <div id="passwordModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <form method="POST" class="lc-card">
            <strong style="font-size:17px; display:block; margin-bottom:10px;">Change Password</strong>
            <input type="hidden" name="save_account_sub" value="password">
            <input type="password" name="new_password" required minlength="4" placeholder="Enter new password" class="lc-inp">
            <button type="submit" class="lc-btn">Save Password</button>
        </form>
    </div>

    <div id="emailModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <form method="POST" class="lc-card">
            <strong style="font-size:17px; display:block; margin-bottom:10px;">Email Address</strong>
            <input type="hidden" name="save_account_sub" value="email">
            <input type="email" name="new_email" value="<?= htmlspecialchars($me['email'] ?? '') ?>" placeholder="you@example.com" class="lc-inp">
            <button type="submit" class="lc-btn">Save Email</button>
        </form>
    </div>

    <div id="pinModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <form method="POST" class="lc-card">
            <strong style="font-size:17px; display:block; margin-bottom:6px;">Two-step Verification</strong>
            <p style="font-size:12.5px; color:#667781; margin-bottom:12px;">Enter a 6-digit PIN (leave blank to turn off).</p>
            <input type="hidden" name="save_account_sub" value="pin">
            <input type="text" name="new_pin" maxlength="6" value="<?= htmlspecialchars($me['two_step_pin'] ?? '') ?>" placeholder="6-digit PIN" class="lc-inp">
            <button type="submit" class="lc-btn">Save PIN</button>
        </form>
    </div>

    <div id="secNotifModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <form method="POST" class="lc-card">
            <strong style="font-size:17px; display:block; margin-bottom:8px;">Security Notifications</strong>
            <p style="font-size:13px; color:#475569; margin-bottom:14px;">Get notified when your security code or login device changes.</p>
            <input type="hidden" name="save_account_sub" value="sec_notif">
            <label style="display:flex; align-items:center; gap:10px; font-size:14.5px; font-weight:600; margin-bottom:16px;">
                <input type="checkbox" name="sec_notif_on" <?= !empty($me['security_notif']) ? 'checked' : '' ?> style="width:18px; height:18px; accent-color:#10B981;">
                Show security notifications
            </label>
            <button type="submit" class="lc-btn">Save</button>
        </form>
    </div>

    <div id="usernameModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <form method="POST" class="lc-card">
            <strong style="font-size:17px; display:block; margin-bottom:10px;">Set Username</strong>
            <input type="hidden" name="save_account_sub" value="username">
            <input type="text" name="new_username" value="<?= htmlspecialchars($me['username'] ?? '') ?>" placeholder="username" class="lc-inp">
            <button type="submit" class="lc-btn">Save Username</button>
        </form>
    </div>

    <div id="phoneModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <form method="POST" class="lc-card">
            <strong style="font-size:17px; display:block; margin-bottom:10px;">Change Phone Number</strong>
            <input type="hidden" name="save_account_sub" value="phone">
            <input type="text" name="new_phone" value="<?= htmlspecialchars($me['phone'] ?? '') ?>" required placeholder="+92 300 1234567" class="lc-inp">
            <button type="submit" class="lc-btn">Update Number</button>
        </form>
    </div>

    <script>
        function openAccModal(id) {
            var el = document.getElementById(id);
            if (el) el.style.display = 'flex';
        }
</script>
<?php if (file_exists('leafchat_appearance.php')) include_once 'leafchat_appearance.php'; ?>
</body>
</html>
