Php
<?php
<?php
session_start();
require_once 'db.php'; // Yeh line har file ke top par lagayein
// Current page ka naam maloom karne ke liye taake active tab highlight ho
$current_page = basename($['PHP_SELF']);

// Agar database se unread counts aa rahe hain to unhein dikhayein, warna 0 rakhein
$unread_chats = isset($unread_chats_count) ? (int)$unread_chats_count : 3;
$has_new_updates = isset($has_new_status) ? (bool)$has_new_status : true;
$missed_calls = isset($missed_calls_count) ? (int)$missed_calls_count : 1;
?>

<style>
    /* Reset aur Basic Styling */
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }

    body {
        background-color: #f0f2f5;
        padding-bottom: 70px; /* Mobile par bottom nav ke liye jagah */
    }

    /* Mobile Bottom Navigation Bar */
    .wa-nav {
        position: fixed;
        bottom: 0;
        left: 0;
        width: 100%;
        height: 65px;
        background-color: #ffffff;
        border-top: 1px solid #e9edef;
        display: flex;
        justify-content: space-around;
        align-items: center;
        z-index: 1000;
        box-shadow: 0 -1px 5px rgba(0, 0, 0, 0.05);
    }

    .wa-nav-item {
        text-decoration: none;
        color: #54656f;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        flex: 1;
        height: 100%;
        position: relative;
        transition: color 0.2s;
    }

    .wa-icon-box {
        position: relative;
        padding: 4px 18px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 3px;
        transition: background-color 0.2s;
    }

    .wa-nav-item svg {
        width: 24px;
        height: 24px;
        fill: currentColor;
    }

    .wa-nav-label {
        font-size: 12px;
        font-weight: 500;
    }

    /* Active Tab Styling (CalyxChat Green Pill) */
    .wa-nav-item.active {
        color: #008069;
    }

    .wa-nav-item.active .wa-icon-box {
        background-color: #d9fdd3;
    }

    .wa-nav-item.active .wa-nav-label {
        font-weight: 700;
        color: #111b21;
    }

    /* Notification Badges & Dots */
    .wa-badge {
        position: absolute;
        top: 0px;
        right: 10px;
        background-color: #10B981;
        color: #ffffff;
        font-size: 10px;
        font-weight: bold;
        padding: 2px 5px;
        border-radius: 10px;
        min-width: 18px;
        text-align: center;
    }

    .wa-dot {
        position: absolute;
        top: 4px;
        right: 14px;
        width: 8px;
        height: 8px;
        background-color: #10B981;
        border-radius: 50%;
    }

    .wa-desktop-only {
        display: none;
    }

    /* Desktop / Computer Screen View (768px se bari screen par Left Sidebar) */
    @media (min-width: 768px) {
        body {
            padding-bottom: 0;
            padding-left: 72px; /* Left sidebar ke liye jagah */
        }

        .wa-nav {
            top: 0;
            left: 0;
            width: 72px;
            height: 100vh;
            flex-direction: column;
            justify-content: flex-start;
            padding-top: 15px;
            border-top: none;
            border-right: 1px solid #e9edef;
            background-color: #f0f2f5;
        }

        .wa-nav-item {
            flex: 0 0 auto;
            width: 100%;
            height: 60px;
            margin-bottom: 8px;
        }

        .wa-icon-box {
            padding: 8px;
            border-radius: 50%;
            margin-bottom: 0;
        }

        .wa-nav-label {
            display: none; /* Desktop par sirf icons dikhayein */
        }

        .wa-badge {
            top: 2px;
            right: 2px;
        }

        .wa-dot {
            top: 5px;
            right: 5px;
        }

        .wa-desktop-only {
            display: flex;
            margin-top: auto;
            margin-bottom: 15px;
        }
    }
</style>

<nav class="wa-nav">
    <!-- 1. Chats Tab -->
    <a href="index.php" class="wa-nav-item <?= ($current_page == 'index.php' || $current_page == 'chat.php') ? 'active' : '' ?>" title="Chats">
        <div class="wa-icon-box">
            <svg viewBox="0 0 24 24">
                <path d="M19.005 3.175H4.674C3.642 3.175 3 3.789 3 4.821V21.02l3.544-3.514h12.461c1.033 0 2.064-1.06 2.064-2.093V4.821c-.001-1.032-1.032-1.646-2.064-1.646zm-4.989 9.869H7.041V11.1h6.975v1.944zm3-4H7.041V7.1h9.975v1.944z"/>
            </svg>
            <?php if ($unread_chats > 0): ?>
                <span class="wa-badge"><?= $unread_chats ?></span>
            <?php endif; ?>
        </div>
        <span class="wa-nav-label">Chats</span>
    </a>

    <!-- 2. Updates (Status & Channels) Tab -->
    <a href="updates.php" class="wa-nav-item <?= ($current_page == 'updates.php') ? 'active' : '' ?>" title="Updates">
        <div class="wa-icon-box">
            <svg viewBox="0 0 24 24">
                <path d="M12.072 1.761a10.05 10.05 0 0 0-9.303 5.65.977.977 0 0 0 1.756.855 8.098 8.098 0 0 1 7.496-4.553.977.977 0 1 0 .051-1.952zM1.926 13.64a10.052 10.052 0 0 0 7.461 7.925.977.977 0 0 0 .471-1.895 8.097 8.097 0 0 1-6.012-6.386.977.977 0 0 0-1.92.356zm13.729 7.454a10.053 10.053 0 0 0 6.201-8.946.976.976 0 1 0-1.951-.081v.014a8.097 8.097 0 0 1-4.997 7.209.977.977 0 0 0 .727 1.813l.02-.009z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>
            <?php if ($has_new_updates): ?>
                <span class="wa-dot"></span>
            <?php endif; ?>
        </div>
        <span class="wa-nav-label">Updates</span>
    </a>

    <!-- 3. Communities Tab -->
    <a href="communities.php" class="wa-nav-item <?= ($current_page == 'communities.php') ? 'active' : '' ?>" title="Communities">
        <div class="wa-icon-box">
            <svg viewBox="0 0 24 24">
                <path d="M12 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm-5.5 1a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5zm11 0a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5zM12 13c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4zm-6.5.5c-1.83 0-4.5.92-4.5 2.75V18h3.5v-1c0-1.35.78-2.55 2-3.35-.32-.09-.66-.15-1-.15zm13 0c-.34 0-.68.06-1 .15 1.22.8 2 2 2 3.35v1H23v-1.75c0-1.83-2.67-2.75-4.5-2.75z"/>
            </svg>
        </div>
        <span class="wa-nav-label">Communities</span>
    </a>

    <!-- 4. Calls Tab -->
    <a href="calls.php" class="wa-nav-item <?= ($current_page == 'calls.php') ? 'active' : '' ?>" title="Calls">
        <div class="wa-icon-box">
            <svg viewBox="0 0 24 24">
                <path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/>
            </svg>
            <?php if ($missed_calls > 0): ?>
                <span class="wa-badge"><?= $missed_calls ?></span>
            <?php endif; ?>
        </div>
        <span class="wa-nav-label">Calls</span>
    </a>

    <!-- Desktop par Settings Icon -->
    <a href="settings.php" class="wa-nav-item wa-desktop-only <?= ($current_page == 'settings.php') ? 'active' : '' ?>" title="Settings">
        <div class="wa-icon-box">
            <svg viewBox="0 0 24 24">
                <path d="M19.14 12.94c.04-.3.06-.61.06-.94 0-.32-.02-.64-.07-.94l2.03-1.58a.49.49 0 0 0 .12-.61l-1.92-3.32a.488.488 0 0 0-.59-.22l-2.39.96c-.5-.38-1.03-.7-1.62-.94l-.36-2.54a.484.484 0 0 0-.48-.41h-3.84c-.24 0-.43.17-.47.41l-.36 2.54c-.59.24-1.13.57-1.62.94l-2.39-.96c-.22-.08-.47 0-.59.22L2.74 8.87c-.12.21-.08.47.12.61l2.03 1.58c-.05.3-.09.63-.09.94s.02.64.07.94l-2.03 1.58a.49.49 0 0 0-.12.61l1.92 3.32c.12.22.37.29.59.22l2.39-.96c.5.38 1.03.7 1.62.94l.36 2.54c.05.24.24.41.48.41h3.84c.24 0 .44-.17.47-.41l.36-2.54c.59-.24 1.13-.56 1.62-.94l2.39.96c.22.08.47 0 .59-.22l1.92-3.32c.12-.22.07-.47-.12-.61l-2.01-1.58zM12 15.6c-1.98 0-3.6-1.62-3.6-3.6s1.62-3.6 3.6-3.6 3.6 1.62 3.6 3.6-1.62 3.6-3.6 3.6z"/>
            </svg>
        </div>
    </a>
</nav>
