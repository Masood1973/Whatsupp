<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

try { $pdo->exec("ALTER TABLE users ADD COLUMN email VARCHAR(255) DEFAULT NULL"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(50) DEFAULT NULL"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE users ADD COLUMN password VARCHAR(255) DEFAULT NULL"); } catch (Throwable $e) {}

$step = isset($_SESSION['signup_otp']) ? 2 : 1;
$err = '';
$info = '';

if (isset($_GET['reset'])) {
    unset($_SESSION['signup_otp'], $_SESSION['signup_data']);
    header("Location: signup.php");
    exit();
}

// STEP 1: Generate & Send OTP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_otp'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $pass = $_POST['password'] ?? '';

    if (empty($name) || empty($email) || empty($pass)) {
        $err = "Please fill in Name, Email, and Password.";
    } else {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? OR (phone != '' AND phone = ?)");
        $chk->execute([$email, $phone]);
        if ($chk->fetch()) {
            $err = "This email or phone is already registered. Please login.";
        } else {
            $otp = rand(100000, 999999);
            $_SESSION['signup_otp'] = (string)$otp;
            $_SESSION['signup_data'] = [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'password' => password_hash($pass, PASSWORD_DEFAULT)
            ];

            $subject = "Your CalyxChat Verification Code: $otp";
            $message = "Hello $name,\n\nYour 6-digit CalyxChat verification OTP is: $otp\n\nDo not share this code with anyone.";
            $headers = "From: no-reply@" . ($_SERVER['HTTP_HOST'] ?? 'leafchat.com');
            @mail($email, $subject, $message, $headers);

            $step = 2;
            $info = "OTP sent to <strong>" . htmlspecialchars($email) . "</strong>! (Verification Code: <strong>$otp</strong>)";
        }
    }
}

// STEP 2: Verify OTP & Create Account
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_otp'])) {
    $entered_otp = trim($_POST['otp_code'] ?? '');
    if (isset($_SESSION['signup_otp']) && $entered_otp === $_SESSION['signup_otp']) {
        $data = $_SESSION['signup_data'];
        try {
            $ins = $pdo->prepare("INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)");
            $ins->execute([$data['name'], $data['email'], $data['phone'], $data['password']]);
            $new_user_id = $pdo->lastInsertId();

            unset($_SESSION['signup_otp'], $_SESSION['signup_data']);
            $_SESSION['user_id'] = $new_user_id;
            header("Location: index.php");
            exit();
        } catch (Throwable $e) {
            $err = "Account creation error: " . $e->getMessage();
            $step = 2;
        }
    } else {
        $err = "Invalid OTP code. Please try again.";
        $step = 2;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - CalyxChat</title>
    <link rel="icon" type="image/png" href="leafchat_logo.png?v=3">
    <meta name="theme-color" content="#0B3D2E">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body {
            background: linear-gradient(180deg, #059669 0%, #059669 220px, #f0fdf4 220px, #f0fdf4 100%);
            min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;
        }
        .auth-card {
            background: #ffffff; width: 100%; max-width: 420px; border-radius: 24px;
            box-shadow: 0 12px 35px rgba(4, 120, 87, 0.14); padding: 32px 26px;
        }
        .brand { text-align: center; margin-bottom: 22px; }
        .brand-logo {
            width: 82px; height: 82px; border-radius: 22px; object-fit: cover;
            margin: 0 auto 14px; display: block;
            box-shadow: 0 8px 22px rgba(5, 150, 105, 0.24);
        }
        .brand h2 { font-size: 22px; color: #0f172a; font-weight: 700; }
        .brand p { font-size: 13.5px; color: #64748b; margin-top: 4px; }
        .alert-err { background: #fef2f2; color: #dc2626; padding: 10px 14px; border-radius: 10px; font-size: 13.5px; margin-bottom: 16px; }
        .alert-info { background: #d1fae5; color: #047857; padding: 10px 14px; border-radius: 10px; font-size: 13.5px; margin-bottom: 16px; line-height: 1.4; }
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; font-size: 12.5px; font-weight: 600; color: #475569; margin-bottom: 5px; }
        .form-group input {
            width: 100%; padding: 12px 14px; border: 1.5px solid #e2e8f0; border-radius: 10px;
            font-size: 15px; outline: none; transition: border-color 0.2s;
        }
        .form-group input:focus { border-color: #059669; }
        .otp-input { text-align: center; letter-spacing: 8px; font-size: 22px !important; font-weight: 700; }
        .btn-primary {
            width: 100%; padding: 13px; background: #059669; color: #fff; border: none;
            border-radius: 25px; font-size: 15.5px; font-weight: 600; cursor: pointer;
            margin-top: 6px; transition: background 0.2s;
        }
        .btn-primary:hover { background: #047857; }
        .footer-link { text-align: center; margin-top: 18px; font-size: 14px; color: #64748b; }
        .footer-link a { color: #059669; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="brand">
            <img src="leafchat_logo.png?v=3" alt="CalyxChat" class="brand-logo">
            <h2><?= $step === 1 ? 'Create CalyxChat Account' : 'Verify OTP' ?></h2>
            <p><?= $step === 1 ? 'Fast, reliable text, audio, and video communication' : 'Enter the 6-digit code sent to your email' ?></p>
        </div>

        <?php if (!empty($err)): ?>
            <div class="alert-err">⚠️ <?= htmlspecialchars($err) ?></div>
        <?php endif; ?>
        <?php if (!empty($info)): ?>
            <div class="alert-info">📩 <?= $info ?></div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
            <form method="POST">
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
                <button type="submit" name="send_otp" class="btn-primary">Send OTP →</button>
            </form>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label>6-Digit Verification Code</label>
                    <input type="text" name="otp_code" class="otp-input" maxlength="6" placeholder="000000" required autofocus>
                </div>
                <button type="submit" name="verify_otp" class="btn-primary">Verify & Create Account ✓</button>
            </form>
            <div class="footer-link">
                <a href="signup.php?reset=1">← Change Email / Resend OTP</a>
            </div>
        <?php endif; ?>

        <div class="footer-link">
            Already have an account? <a href="login.php">Sign In here</a>
        </div>
    </div>
</body>
</html>
