<?php
session_start();
session_unset();
session_destroy();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logging Out - CalyxChat</title>
    <link rel="icon" type="image/png" href="leafchat_logo.png?v=3">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body {
            background: #f0f2f5;
            height: 100vh;
            height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .logout-popup {
            background: #ffffff;
            width: 90%;
            max-width: 340px;
            border-radius: 24px;
            padding: 36px 24px;
            text-align: center;
            box-shadow: 0 14px 36px rgba(0, 0, 0, 0.14);
            animation: popAndFade 2.6s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        @keyframes popAndFade {
            0% {
                opacity: 0;
                transform: scale(0.75) translateY(25px);
            }
            22% {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
            65% {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
            100% {
                opacity: 0;
                transform: scale(0.92) translateY(-15px);
            }
        }
        .logo-box {
            margin: 0 auto 16px;
            display: inline-block;
            animation: pulseLogo 1.2s ease-in-out infinite alternate;
        }
        .logo-box img {
            width: 88px;
            height: 88px;
            border-radius: 24px;
            object-fit: cover;
            box-shadow: 0 10px 24px rgba(5, 150, 105, 0.28);
        }
        @keyframes pulseLogo {
            from { transform: scale(1); }
            to { transform: scale(1.06); }
        }
        h2 { font-size: 20px; color: #111b21; font-weight: 700; margin-bottom: 6px; }
        p { font-size: 13.5px; color: #667781; }
    </style>
</head>
<body>
    <div class="logout-popup">
        <div class="logo-box">
            <img src="leafchat_logo.png?v=3" alt="CalyxChat">
        </div>
        <h2>Logging out...</h2>
        <p>See you soon on CalyxChat</p>
    </div>

    <script>
        setTimeout(() => {
            window.top.location.href = 'login.php';
        }, 2500);
    </script>
</body>
</html>
