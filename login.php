<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';

if (isset($_SESSION['user_id']) && !isset($_GET['add_account']) && !isset($_GET['switch'])) {
    header("Location: index.php");
    exit();
}


try { $pdo->exec("ALTER TABLE users ADD COLUMN email VARCHAR(255) DEFAULT NULL"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(50) DEFAULT NULL"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE users ADD COLUMN password VARCHAR(255) DEFAULT NULL"); } catch (Throwable $e) {}

$err = '';
$info = '';
$trigger_emailjs = false;
$ejs_payload = null;
$open_sheet = isset($_GET['mode']) ? true : false;
$tab = (isset($_GET['mode']) && in_array($_GET['mode'], ['login', 'signup', 'forgot'])) ? $_GET['mode'] : 'signup';

if (isset($_GET['reset'])) {
    unset($_SESSION['signup_otp'], $_SESSION['signup_data'], $_SESSION['reset_otp'], $_SESSION['reset_email']);
    header("Location: login.php");
    exit();
}

if (isset($_SESSION['signup_otp'])) {
    $open_sheet = true;
    $tab = 'otp';
} elseif (isset($_SESSION['reset_otp'])) {
    $open_sheet = true;
    $tab = 'reset_verify';
}

// 1. Signup Step 1: Send OTP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_otp'])) {
    $open_sheet = true;
    $tab = 'signup';
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $pass = $_POST['password'] ?? '';

    if (empty($name) || empty($email) || empty($pass)) {
        $err = "Please fill in all required fields.";
    } else {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? OR (phone != '' AND phone = ?)");
        $chk->execute([$email, $phone]);
        if ($chk->fetch()) {
            $err = "Email or phone already registered. Switch to Sign In.";
        } else {
            $otp = (string)rand(100000, 999999);
            $_SESSION['signup_otp'] = $otp;
            $_SESSION['signup_data'] = [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'password' => password_hash($pass, PASSWORD_DEFAULT)
            ];
            $tab = 'otp';
            $trigger_emailjs = true;
            $ejs_payload = ['name' => $name, 'email' => $email, 'otp' => $otp, 'purpose' => 'account verification'];
            $info = "Sending OTP to <strong>" . htmlspecialchars($email) . "</strong>...";
        }
    }
}

// 2. Signup Step 2: Verify OTP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_otp'])) {
    $open_sheet = true;
    $tab = 'otp';
    if (isset($_SESSION['signup_otp']) && trim($_POST['otp_code'] ?? '') === $_SESSION['signup_otp']) {
        $data = $_SESSION['signup_data'];
        try {
            try { $pdo->exec("ALTER TABLE users ADD COLUMN bio VARCHAR(255) DEFAULT 'Hey there! I am using LeafChat.'"); } catch (Throwable $e) {}
            $default_bio = 'Hey there! I am using LeafChat.';
            $ins = $pdo->prepare("INSERT INTO users (name, email, phone, password, bio) VALUES (?, ?, ?, ?, ?)");
            $ins->execute([$data['name'], $data['email'], $data['phone'], $data['password'], $default_bio]);
            $_SESSION['user_id'] = (int)$pdo->lastInsertId();
            unset($_SESSION['signup_otp'], $_SESSION['signup_data']);
            header("Location: index.php");
            exit();
        } catch (Throwable $e) {
            $err = "Could not create account: " . $e->getMessage();
        }
    } else {
        $err = "Invalid OTP code. Try again.";
    }
}

// 3. Forgot Password Step 1: Send Reset OTP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reset_otp'])) {
    $open_sheet = true;
    $tab = 'forgot';
    $email = trim($_POST['reset_email'] ?? '');

    $stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$u) {
        $err = "No account found with this email address.";
    } else {
        $otp = (string)rand(100000, 999999);
        $_SESSION['reset_otp'] = $otp;
        $_SESSION['reset_email'] = $u['email'];
        $tab = 'reset_verify';
        $trigger_emailjs = true;
        $ejs_payload = ['name' => $u['name'], 'email' => $u['email'], 'otp' => $otp, 'purpose' => 'password reset'];
        $info = "Sending password reset OTP to <strong>" . htmlspecialchars($u['email']) . "</strong>...";
    }
}

// 4. Forgot Password Step 2: Verify OTP & Update Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_reset_btn'])) {
    $open_sheet = true;
    $tab = 'reset_verify';
    $code = trim($_POST['reset_code'] ?? '');
    $new_pass = $_POST['new_password'] ?? '';

    if (strlen($new_pass) < 4) {
        $err = "Please enter a new password (at least 4 characters).";
    } elseif (isset($_SESSION['reset_otp'], $_SESSION['reset_email']) && $code === $_SESSION['reset_otp']) {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password = ? WHERE email = ?")->execute([$hashed, $_SESSION['reset_email']]);
        unset($_SESSION['reset_otp'], $_SESSION['reset_email']);
        $tab = 'login';
        $info = "Password updated successfully! Please sign in with your new password.";
    } else {
        $err = "Invalid reset OTP code. Please check your email and try again.";
    }
}

// 5. Login Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_btn'])) {
    $open_sheet = true;
    $tab = 'login';
    $login_id = trim($_POST['login_id'] ?? '');
    $clean_phone = preg_replace('/\s+/', '', $login_id);
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(email) = LOWER(?) OR (phone != '' AND REPLACE(phone, ' ', '') = ?) LIMIT 1");
    $stmt->execute([$login_id, $clean_phone]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && (password_verify($password, $user['password']) || $password === $user['password'])) {
        ini_set('session.gc_maxlifetime', 2592000);
        session_set_cookie_params(2592000);
        $_SESSION['user_id'] = (int)$user['id'];
        header("Location: index.php");
        exit();
    } else {
        $err = "Invalid email/phone or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to CalyxChat</title>
    <script>
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js');
    }
    </script>
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="image/png" href="leafchat_logo.png?v=3">
    <link rel="apple-touch-icon" href="leafchat_logo.png?v=3">
    <meta name="theme-color" content="#0B3D2E">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body { background: #ffffff; color: #0f172a; height: 100vh; height: 100dvh; overflow: hidden; display: flex; align-items: center; justify-content: center; }

        .welcome-screen {
            display: <?= $open_sheet ? 'none' : 'flex' ?>;
            flex-direction: column; align-items: center; justify-content: center;
            text-align: center; padding: 30px 24px; width: 100%; height: 100%;
        }
        .welcome-ring {
            width: 210px; height: 210px; border-radius: 50%; background: radial-gradient(circle, #d1fae5 0%, #ffffff 72%);
            display: flex; align-items: center; justify-content: center; margin-bottom: 24px; cursor: pointer;
        }
        .welcome-logo-lg {
            width: 118px; height: 118px; border-radius: 30px; object-fit: cover;
            box-shadow: 0 12px 28px rgba(5, 150, 105, 0.25);
        }
        .modal-logo-sm {
            width: 72px; height: 72px; border-radius: 20px; object-fit: cover;
            margin: 0 auto 14px; display: block;
            box-shadow: 0 6px 16px rgba(5, 150, 105, 0.22);
        }
        .welcome-screen h1 { font-size: 26px; font-weight: 700; color: #0f172a; margin-bottom: 10px; }
        .welcome-screen p { font-size: 14px; color: #64748b; max-width: 320px; line-height: 1.5; margin-bottom: 30px; }
        .btn-agree {
            background: #059669; color: #fff; border: none; padding: 14px 38px; border-radius: 28px;
            font-size: 16px; font-weight: 600; cursor: pointer; box-shadow: 0 4px 14px rgba(5, 150, 105, 0.28);
            transition: background 0.2s ease;
        }
        .btn-agree:hover { background: #047857; }
        .safe-footer { margin-top: 28px; font-size: 12px; color: #94a3b8; }

        .modal-overlay {
            display: <?= $open_sheet ? 'flex' : 'none' ?>;
            position: fixed; inset: 0; background: #f0fdf4;
            align-items: center; justify-content: center; padding: 16px; z-index: 100;
        }
        .auth-card {
            width: 100%; max-width: 420px; background: #ffffff; border-radius: 24px;
            padding: 26px 26px 30px; box-shadow: 0 12px 35px rgba(4, 120, 87, 0.12);
            max-height: 92vh; overflow-y: auto; animation: popUp 0.3s ease;
        }
        @keyframes popUp { from { transform: translateY(40px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .tab-bar { display: flex; background: #f1f5f9; border-radius: 12px; padding: 4px; margin-bottom: 18px; }
        .tab-btn { flex: 1; padding: 9px; border: none; background: transparent; border-radius: 9px; font-weight: 600; font-size: 14px; color: #64748b; cursor: pointer; }
        .tab-btn.active { background: #ffffff; color: #059669; box-shadow: 0 2px 6px rgba(0,0,0,0.08); }
        .form-group { margin-bottom: 13px; }
        .form-group label { display: block; font-size: 12.5px; font-weight: 600; color: #475569; margin-bottom: 5px; }
        .form-group input { width: 100%; padding: 11px 14px; border: 1.5px solid #e2e8f0; border-radius: 10px; font-size: 15px; outline: none; }
        .form-group input:focus { border-color: #059669; }
        .btn-submit { width: 100%; padding: 13px; background: #059669; color: #fff; border: none; border-radius: 25px; font-size: 15px; font-weight: 600; cursor: pointer; margin-top: 6px; transition: background 0.2s ease; }
        .btn-submit:hover { background: #047857; }
        .alert-err { background: #fef2f2; color: #dc2626; padding: 10px; border-radius: 8px; font-size: 13px; margin-bottom: 12px; }
        .alert-info { background: #d1fae5; color: #047857; padding: 10px; border-radius: 8px; font-size: 13px; margin-bottom: 12px; }
        .forgot-link { display: inline-block; font-size: 13px; color: #059669; font-weight: 600; text-decoration: none; cursor: pointer; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="welcome-screen" id="welcomeScreen">
        <div class="welcome-ring" onclick="openModal()">
            <img src="leafchat_logo.png?v=3" alt="CalyxChat" class="welcome-logo-lg">
        </div>
        <h1>Welcome to CalyxChat</h1>
        <p>Fast, reliable text, audio, and video communication. Tap below to get started.</p>
        <button type="button" class="btn-agree" onclick="openModal()">Agree and continue</button>
        <div class="safe-footer">CalyxChat &bull; Personal Communication App</div>
    </div>
    <div class="modal-overlay" id="modalOverlay">
        <div class="auth-card">
            <div style="text-align:right;">
                <span onclick="closeModal()" style="cursor:pointer; font-size:20px; color:#64748b;">✕</span>
            </div>

            <img src="leafchat_logo.png?v=3" alt="CalyxChat" class="modal-logo-sm">

            <?php if (!empty($err)): ?><div class="alert-err">⚠️ <?= htmlspecialchars($err) ?></div><?php endif; ?>
            <?php if (!empty($info)): ?><div class="alert-info" id="otpStatusBanner">📩 <?= $info ?></div><?php endif; ?>

            <?php if ($tab === 'otp'): ?>
                <h3 style="text-align:center; margin-bottom:14px;">Verify 6-Digit OTP</h3>
                <form method="POST">
                    <div class="form-group">
                        <input type="text" name="otp_code" maxlength="6" placeholder="000000" style="text-align:center; letter-spacing:8px; font-size:22px; font-weight:700;" required autofocus>
                    </div>
                    <button type="submit" name="verify_otp" class="btn-submit">Verify & Create Account ✓</button>
                </form>
                <div style="text-align:center; margin-top:14px; font-size:13px;">
                    <a href="login.php?reset=1" style="color:#059669; text-decoration:none; font-weight:600;">← Change Email / Resend OTP</a>
                </div>

            <?php elseif ($tab === 'reset_verify'): ?>
                <h3 style="text-align:center; margin-bottom:14px;">Set New Password</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>6-Digit OTP from Email</label>
                        <input type="text" name="reset_code" maxlength="6" placeholder="000000" style="text-align:center; letter-spacing:6px; font-size:20px; font-weight:700;" required autofocus>
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" placeholder="Enter new password" required>
                    </div>
                    <button type="submit" name="confirm_reset_btn" class="btn-submit">Update Password ✓</button>
                </form>
                <div style="text-align:center; margin-top:14px; font-size:13px;">
                    <a href="login.php?reset=1" style="color:#059669; text-decoration:none; font-weight:600;">← Back to Login</a>
                </div>
            <?php else: ?>
                <div class="tab-bar" id="mainTabBar" style="display: <?= $tab === 'forgot' ? 'none' : 'flex' ?>;">
                    <button type="button" class="tab-btn <?= $tab === 'signup' ? 'active' : '' ?>" id="tabSignupBtn" onclick="switchTab('signup')">Create Account</button>
                    <button type="button" class="tab-btn <?= $tab === 'login' ? 'active' : '' ?>" id="tabLoginBtn" onclick="switchTab('login')">Sign In</button>
                </div>

                <!-- Create Account Form -->
                <form method="POST" id="signupForm" style="display: <?= $tab === 'signup' ? 'block' : 'none' ?>;">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" placeholder="Enter your name" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address (for OTP)</label>
                        <input type="email" name="email" placeholder="name@example.com" required>
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone" placeholder="+974 0000 0000">
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" placeholder="Create password" required>
                    </div>
                    <button type="submit" name="send_otp" class="btn-submit">Send OTP →</button>
                </form>

                <!-- Sign In Form -->
                <form method="POST" id="loginForm" style="display: <?= $tab === 'login' ? 'block' : 'none' ?>;">
                    <div class="form-group">
                        <label>Email or Phone</label>
                        <input type="text" name="login_id" placeholder="Enter email or phone" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" placeholder="Enter password" required>
                    </div>
                    <button type="submit" name="login_btn" class="btn-submit">Sign In →</button>
                    <div style="text-align:center;">
                        <a class="forgot-link" onclick="switchTab('forgot')">Forgot Password?</a>
                    </div>
                </form>

                <!-- Forgot Password Form -->
                <form method="POST" id="forgotForm" style="display: <?= $tab === 'forgot' ? 'block' : 'none' ?>;">
                    <h3 style="text-align:center; margin-bottom:6px; font-size:18px;">Reset Password</h3>
                    <p style="text-align:center; font-size:13px; color:#64748b; margin-bottom:14px;">Enter your registered email to receive a reset OTP.</p>
                    <div class="form-group">
                        <label>Registered Email</label>
                        <input type="email" name="reset_email" placeholder="name@example.com" required>
                    </div>
                    <button type="submit" name="send_reset_otp" class="btn-submit">Send Reset OTP →</button>
                    <div style="text-align:center;">
                        <a class="forgot-link" onclick="switchTab('login')">← Back to Sign In</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function openModal() {
            document.getElementById('welcomeScreen').style.display = 'none';
            document.getElementById('modalOverlay').style.display = 'flex';
        }
        function closeModal() {
            document.getElementById('modalOverlay').style.display = 'none';
            document.getElementById('welcomeScreen').style.display = 'flex';
        }
        function switchTab(mode) {
            const tabBar = document.getElementById('mainTabBar');
            if (tabBar) tabBar.style.display = (mode === 'forgot') ? 'none' : 'flex';

            document.getElementById('signupForm').style.display = (mode === 'signup') ? 'block' : 'none';
            document.getElementById('loginForm').style.display = (mode === 'login') ? 'block' : 'none';
            document.getElementById('forgotForm').style.display = (mode === 'forgot') ? 'block' : 'none';

            document.getElementById('tabSignupBtn').classList.toggle('active', mode === 'signup');
            document.getElementById('tabLoginBtn').classList.toggle('active', mode === 'login');
        }
    </script>

    <?php if ($trigger_emailjs && !empty($ejs_payload)): ?>
    <script>
        (function() {
            const pubKey = 'MrUsHj9Dh_bLHYgc6';
            const serviceId = 'service_8v9x551';
            const templateId = 'template_5g4xqcv';
            const payload = <?= json_encode($ejs_payload) ?>;

            const params = {
                to_email: payload.email,
                email: payload.email,
                user_email: payload.email,
                name: payload.name,
                to_name: payload.name,
                from_name: 'CalyxChat',
                otp: payload.otp,
                passcode: payload.otp,
                message: 'Your CalyxChat ' + payload.purpose + ' OTP code is: ' + payload.otp
            };

            function dispatchOtp() {
                if (typeof emailjs === 'undefined') return;
                emailjs.init({ publicKey: pubKey });
                emailjs.send(serviceId, templateId, params)
                    .then(function() {
                        const banner = document.getElementById('otpStatusBanner');
                        if (banner) {
                            banner.innerHTML = '📩 OTP sent to <strong>' + payload.email + '</strong>! Check your Inbox or Spam folder.';
                        }
                    })
                    .catch(function(err) {
                        const banner = document.getElementById('otpStatusBanner');
                        if (banner) {
                            banner.innerHTML = '⚠️ Could not send email (' + (err.text || 'Check EmailJS template settings') + ').';
                        }
                    });
            }

            const sdk = document.createElement('script');
            sdk.src = 'https://' + 'cdn.jsdelivr.net/npm/@emailjs/browser@4/dist/email.min.js';
            sdk.onload = dispatchOtp;
            document.head.appendChild(sdk);
        })();
    </script>
    <?php endif; ?>
</body>
</html>
