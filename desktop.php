<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int)$_SESSION['user_id'];
$active_chat_id = isset($_GET['chat_with']) ? (int)$_GET['chat_with'] : 0;
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'chats';

$pdo->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?")->execute([$current_user_id]);

$me_stmt = $pdo->prepare("SELECT name, profile_pic FROM users WHERE id = ?");
$me_stmt->execute([$current_user_id]);
$me_user = $me_stmt->fetch(PDO::FETCH_ASSOC);
$my_initial = $me_user ? strtoupper(substr($me_user['name'], 0, 1)) : 'U';
$my_pic = $me_user['profile_pic'] ?? '';

$pending_grp_invites = 0;
try {
    $inv_badge = $pdo->prepare("SELECT COUNT(*) FROM group_invites WHERE user_id = ?");
    $inv_badge->execute([$current_user_id]);
    $pending_grp_invites = (int)$inv_badge->fetchColumn();
} catch (Throwable $e) {}

$stmt = $pdo->prepare("SELECT u.id, COALESCE(NULLIF(uc.custom_name, ''), u.name) AS name, u.profile_pic,
        (u.last_seen >= NOW() - INTERVAL 15 SECOND) AS is_online,
        COALESCE(uc.is_pinned, 0) AS is_pinned,
        (SELECT message FROM messages WHERE (sender_id = u.id AND receiver_id = :me) OR (sender_id = :me AND receiver_id = u.id) ORDER BY created_at DESC LIMIT 1) AS last_msg,
        (SELECT created_at FROM messages WHERE (sender_id = u.id AND receiver_id = :me) OR (sender_id = :me AND receiver_id = u.id) ORDER BY created_at DESC LIMIT 1) AS last_time,
        (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = :me AND is_read = 0) AS unread_count
        FROM users u 
        LEFT JOIN user_contacts uc ON uc.contact_user_id = u.id AND uc.owner_id = :me
        WHERE u.id != :me AND COALESCE(uc.is_archived, 0) = 0
          AND (uc.id IS NOT NULL OR EXISTS (
              SELECT 1 FROM messages m WHERE (m.sender_id = u.id AND m.receiver_id = :me) OR (m.sender_id = :me AND m.receiver_id = u.id)
          ))
        ORDER BY is_pinned DESC, last_time DESC, name ASC");
$stmt->execute(['me' => $current_user_id]);
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$unread_chats_count = 0;
foreach ($contacts as $c) {
    if ((int)$c['unread_count'] > 0) $unread_chats_count++;
}
$php_accent = isset($_COOKIE['lc_accent']) ? htmlspecialchars($_COOKIE['lc_accent'], ENT_QUOTES, 'UTF-8') : '#008069';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<script>
if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)) {
    window.location.replace('index.php');
}
</script>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CalyxChat Web</title>
    <link rel="icon" type="image/png" sizes="192x192" href="/icon-192.png">
    <meta name="theme-color" content="<?= $php_accent ?>">
        <style>
        :root { --lc-accent: <?= $php_accent ?>; }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        html, body { height: 100%; width: 100%; overflow: hidden; background: #f0f2f5; color: #111b21; }
        .app-shell { display: flex; width: 100vw; height: 100vh; overflow: hidden; }

        .nav-rail { width: 64px; height: 100%; background: #f8fafc; border-right: 1px solid #e2e8f0; display: flex; flex-direction: column; align-items: center; padding: 14px 0; gap: 10px; flex-shrink: 0; z-index: 50; }
        .rail-btn { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #54656f; text-decoration: none; position: relative; font-size: 19px; transition: 0.15s; cursor: pointer; }
        .rail-btn:hover { background: #e8f5e9; color: var(--lc-accent, #008069); }
        .rail-btn.active { background: #d8fdd2; color: var(--lc-accent); }
        .rail-badge { position: absolute; top: 2px; right: 2px; background: var(--lc-accent); color: #fff; font-size: 10px; font-weight: 700; min-width: 16px; height: 16px; border-radius: 8px; display: flex; align-items: center; justify-content: center; padding: 0 4px; }
        .rail-bottom { margin-top: auto; display: flex; flex-direction: column; align-items: center; gap: 12px; }
        .rail-avatar { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; border: 2px solid var(--lc-accent); }

        .chats-sidebar { width: 390px; height: 100%; background: #ffffff; border-right: 1px solid #e9edef; display: flex; flex-direction: column; flex-shrink: 0; }
       .sidebar-header {
    padding: 12px 18px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: var(--lc-accent, #008069) !important;
    color: #ffffff !important;
    border-bottom: 1px solid rgba(0,0,0,0.12);
}
        .brand-wrap { display: flex; align-items: center; gap: 10px; }
        .brand-title { font-size: 21px; font-weight: 700; color: #ffffff !important; }
        .header-tools { display: flex; align-items: center; gap: 6px; position: relative; }
        .icon-action { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #54656f; text-decoration: none; border: none; background: transparent; font-size: 18px; cursor: pointer; }
        .icon-action:hover { background: #f0f2f5; }
        .desk-dropdown { display: none; position: absolute; right: 0; top: 42px; background: #ffffff; min-width: 195px; box-shadow: 0 6px 20px rgba(0,0,0,0.15); border-radius: 12px; z-index: 1000; padding: 6px 0; border: 1px solid #e9edef; }
        .desk-dropdown.show { display: block; }
        .desk-dropdown a { display: block; padding: 10px 16px; text-decoration: none; color: #111b21; font-size: 14px; }
        .desk-dropdown a:hover { background: #f5f6f6; }

        .search-wrap { padding: 4px 14px 10px; }
        .search-input-box { display: flex; align-items: center; background: #f0f2f5; border-radius: 10px; padding: 8px 14px; gap: 10px; }
        .search-input-box input { border: none; background: transparent; outline: none; width: 100%; font-size: 14px; color: #111b21; }
        .chips-row { display: flex; align-items: center; gap: 6px; padding: 2px 14px 12px; border-bottom: 1px solid #f0f2f5; }
        .chip-btn { border: none; background: #f0f2f5; color: #54656f; font-size: 13px; font-weight: 600; padding: 6px 13px; border-radius: 18px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; }
        .chip-btn.active { background: #d8fdd2; color: #005c4b; }
        .chip-count { background: var(--lc-accent); color: #fff; font-size: 10.5px; font-weight: 700; padding: 1px 6px; border-radius: 10px; }

        .contacts-list { flex: 1; overflow-y: auto; }
        .contact-item { display: flex; align-items: center; padding: 12px 16px; text-decoration: none; color: inherit; border-bottom: 1px solid #f8fafc; }
        .contact-item:hover { background: #f5f6f6; }
        .contact-item.active { background: #f0f2f5; }
        .avatar-wrap { position: relative; margin-right: 14px; flex-shrink: 0; }
        .avatar { width: 48px; height: 48px; border-radius: 50%; background: #dfe5e7; color: #54656f; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 18px; object-fit: cover; }
        .online-dot { position: absolute; bottom: 1px; right: 1px; width: 12px; height: 12px; background: #10B981; border: 2px solid #ffffff; border-radius: 50%; }
        .badge { background: var(--lc-accent); color: #fff; font-size: 11px; font-weight: 700; min-width: 20px; height: 20px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; padding: 0 6px; margin-left: 6px; }
        .header-tools { display: flex; align-items: center; gap: 6px; position: relative; }
        .icon-action {
    width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center;
    justify-content: center; color: #ffffff !important; text-decoration: none; border: none;
    background: transparent; font-size: 18px; cursor: pointer;
}
        .icon-action:hover { background: rgba(255,255,255,0.18); }
        .main-stage { flex: 1; height: 100%; background: #f8fafc; display: flex; flex-direction: column; align-items: center; justify-content: center; position: relative; }
        .main-stage iframe { width: 100%; height: 100%; border: none; background: #ffffff; }
        .welcome-wrap { display: flex; flex-direction: column; align-items: center; justify-content: center; max-width: 460px; padding: 24px; text-align: center; }
        .promo-card { background: #ffffff; border-radius: 18px; padding: 32px; box-shadow: 0 2px 12px rgba(0,0,0,0.05); border: 1px solid #e9edef; margin-bottom: 24px; }
        .btn-calls { display: inline-block; background: var(--lc-accent); color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 600; padding: 10px 24px; border-radius: 22px; margin-top: 14px; }
        .quick-grid { display: flex; justify-content: center; gap: 16px; flex-wrap: wrap; }
        .quick-tile { display: flex; flex-direction: column; align-items: center; gap: 6px; text-decoration: none; color: #54656f; width: 74px; font-size: 11.5px; }
        .tile-box { width: 50px; height: 50px; border-radius: 14px; background: #ffffff; border: 1px solid #e9edef; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .sidebar-title-dark { font-size: 21px; font-weight: 700; color: #ffffff !important; }
    
    
    
    </style>
<style id="lcFixLeftSubHeaders">
    /* Left sidebar aur us ke andar khulne wale sab sub-menus (Account, Privacy, Lists, Chats, Appearance, Notifications) ki height 56px par lock karne ke liye */
    .app-shell > div:nth-child(2) [class*="-header"],
    .app-shell > div:nth-child(2) [class*="-bar"],
    .app-shell > div:nth-child(2) [class*="-head"],
    .sidebar-header {
        height: 56px !important;
        min-height: 56px !important;
        max-height: 56px !important;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
        display: flex !important;
        align-items: center !important;
        box-sizing: border-box !important;
    }
</style>
<style id="lcSyncCommunityBars">
    /* Community ke left aur right dono headers ko ek hi theme color aur 56px height dene ke liye */
    .comm-header, .comm-chat-header, .cg-header, [class*="comm-"][class*="head"], [class*="comm-"][class*="bar"] {
        background: var(--lc-accent, #008069) !important;
        background-color: var(--lc-accent, #008069) !important;
        color: #ffffff !important;
        height: 56px !important;
        min-height: 56px !important;
        padding: 0 16px !important;
        display: flex !important;
        align-items: center !important;
        box-sizing: border-box !important;
    }
    .comm-header *, .comm-chat-header *, .cg-header *, [class*="comm-"][class*="head"] *, [class*="comm-"][class*="bar"] * {
        color: #ffffff !important;
    }
    /* Desktop par right community chat ke andar se back arrow chhupane ke liye */
    @media (min-width: 768px) {
        .comm-chat-header a[href*="comm"], .cg-header a[href*="comm"] {
            display: none !important;
        }
    }
</style>

</head>
<body>
    <div class="app-shell">
        <div class="nav-rail">
            <a href="desktop.php" class="rail-btn <?= $active_tab === 'chats' ? 'active' : '' ?>" title="Chats">💬</a>
            <a href="desktop.php?tab=calls" class="rail-btn <?= $active_tab === 'calls' ? 'active' : '' ?>" title="Calls">📞</a>
            <a href="desktop.php?tab=status" class="rail-btn <?= $active_tab === 'status' ? 'active' : '' ?>" title="Status">⭕</a>
            <a href="desktop.php?tab=communities" class="rail-btn <?= $active_tab === 'communities' ? 'active' : '' ?>" title="Communities">🌐</a>
            <a href="desktop.php?tab=groups" class="rail-btn <?= $active_tab === 'groups' ? 'active' : '' ?>" title="Groups">
                👥
                <?php if ($pending_grp_invites > 0): ?><span class="rail-badge"><?= $pending_grp_invites ?></span><?php endif; ?>
            </a>
            <a href="desktop.php?tab=starred" class="rail-btn <?= $active_tab === 'starred' ? 'active' : '' ?>" title="Starred">⭐</a>
            <a href="leafchat_ai.php" target="rightFrame" onclick="showStage(this)" class="rail-btn" title="CalyxChat AI">✨</a>

            <div class="rail-bottom">
                <a href="desktop.php?tab=settings" class="rail-btn <?= $active_tab === 'settings' ? 'active' : '' ?>" title="Settings">⚙️</a>
                <a href="desktop.php?tab=settings" class="rail-btn" title="Profile">
                    <?php if (!empty($my_pic) && file_exists($my_pic)): ?>
                        <img src="<?= htmlspecialchars($my_pic) ?>" class="rail-avatar" alt="Profile">
                    <?php else: ?>
                        <div style="width:34px; height:34px; border-radius:50%; background:var(--lc-accent); color:#fff; font-size:13px; font-weight:700; display:flex; align-items:center; justify-content:center;"><?= $my_initial ?></div>
                    <?php endif; ?>
                </a>
            </div>
        </div>

        <?php if ($active_tab === 'status' && file_exists('desktop_status.php')): include 'desktop_status.php'; ?>
        <?php elseif ($active_tab === 'communities' && file_exists('desktop_communities.php')): include 'desktop_communities.php'; ?>
        <?php elseif ($active_tab === 'groups' && file_exists('desktop_groups.php')): include 'desktop_groups.php'; ?>
        <?php elseif ($active_tab === 'starred' && file_exists('desktop_starred.php')): include 'desktop_starred.php'; ?>
        <?php elseif ($active_tab === 'settings' && file_exists('desktop_settings.php')): include 'desktop_settings.php'; ?>
        <?php else: ?>
            <div class="chats-sidebar">
                <div class="sidebar-header">
                    <div class="brand-wrap">
                        <img src="leafchat_logo.png" alt="CalyxChat" style="width:28px; height:28px; border-radius:7px; object-fit:contain;">
                        <div class="brand-title">CalyxChat</div>
                    </div>
                    <div class="header-tools">
                        <a href="new_chat.php" target="rightFrame" onclick="showStage()" class="icon-action" title="New chat">📝</a>
                        <button type="button" class="icon-action" onclick="toggleDeskMenu(event)" title="Menu">⋮</button>
                        <div class="desk-dropdown" id="deskMenu">
                            <a href="new_chat.php?mode=group" target="rightFrame" onclick="showStage()">👥 New group</a>
                            <a href="new_chat.php?mode=broadcast" target="rightFrame" onclick="showStage()">📢 New broadcast</a>
                            <a href="desktop.php?tab=starred">⭐ Starred messages</a>
                            <a href="desktop.php?tab=settings">⚙️ Settings</a>
                            <a href="logout.php" style="color:#dc2626; border-top:1px solid #f1f5f9;">🚪 Log out</a>
                        </div>
                    </div>
                </div>

                <div class="search-wrap">
                    <div class="search-input-box">
                        <span>🔍</span>
                        <input type="text" id="deskSearch" onkeyup="filterDesk()" placeholder="Search or start a new chat">
                    </div>
                </div>

                <div class="chips-row">
                    <button type="button" class="chip-btn active" onclick="filterTab('all', this)">All</button>
                    <button type="button" class="chip-btn" onclick="filterTab('unread', this)">Unread <?= $unread_chats_count > 0 ? $unread_chats_count : '' ?></button>
                    <a href="desktop.php?tab=groups" class="chip-btn">Groups</a>
                    <a href="new_chat.php" target="rightFrame" onclick="showStage()" class="chip-btn">+</a>
                </div>

                <div class="contacts-list" id="deskContactList">
                    <?php foreach ($contacts as $c): $unread = ((int)$c['unread_count'] > 0); ?>
                        <a href="chat.php?chat_with=<?= $c['id'] ?>" target="rightFrame" class="contact-item <?= $active_chat_id === (int)$c['id'] ? 'active' : '' ?>" data-unread="<?= $unread ? '1' : '0' ?>" onclick="openChat(this)">
                            <div class="avatar-wrap">
                                <?php if (!empty($c['profile_pic']) && file_exists($c['profile_pic'])): ?>
                                    <img src="<?= htmlspecialchars($c['profile_pic']) ?>" class="avatar" alt="DP">
                                <?php else: ?>
                                    <div class="avatar"><?= strtoupper(substr($c['name'], 0, 1)) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($c['is_online'])): ?><span class="online-dot"></span><?php endif; ?>
                            </div>
                            <div style="flex:1; min-width:0;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:3px;">
                                    <strong style="font-size:15.5px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= htmlspecialchars($c['name']) ?></strong>
                                    <span style="font-size:11.5px; color:<?= $unread ? 'var(--lc-accent)' : '#667781' ?>;">
                                        <?= $c['last_time'] ? date('h:i A', strtotime($c['last_time'])) : '' ?>
                                    </span>
                                </div>
                                <div style="display:flex; justify-content:space-between; align-items:center;">
                                    <span style="font-size:13.5px; color:#667781; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        <?= $c['last_msg'] ? htmlspecialchars($c['last_msg']) : 'Tap to start chatting' ?>
                                    </span>
                                    <?php if ($unread): ?><span class="badge"><?= $c['unread_count'] ?></span><?php endif; ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="main-stage">
                <div class="welcome-wrap" id="welcomeBox" style="display: <?= $active_chat_id > 0 ? 'none' : 'flex' ?>;">
                    <div class="promo-card">
                        <img src="leafchat_logo.png" alt="CalyxChat" style="width:64px; height:64px; margin:0 auto; display:block; border-radius:16px; box-shadow:0 4px 12px rgba(0,0,0,0.1);">
                        <h3 style="margin:16px 0 8px;">Welcome to CalyxChat Web</h3>
                        <p style="font-size:13.5px; color:#667781; line-height:1.45;">Select any chat, group, or settings option from the left sidebar to message seamlessly on your desktop.</p>
                        <a href="desktop.php?tab=calls" class="btn-calls">Go to Calls</a>
                    </div>
                    <div class="quick-grid">
                        <a href="new_chat.php" target="rightFrame" onclick="showStage()" class="quick-tile"><div class="tile-box">💬</div><span>New chat</span></a>
                        <a href="desktop.php?tab=groups" class="quick-tile"><div class="tile-box">👥</div><span>Groups</span></a>
                        <a href="desktop.php?tab=calls" class="quick-tile"><div class="tile-box">📹</div><span>Calls</span></a>
                        <a href="desktop.php?tab=settings" class="quick-tile"><div class="tile-box">⚙️</div><span>Settings</span></a>
                    </div>
                </div>
                <iframe name="rightFrame" id="rightFrame" src="<?= $active_chat_id > 0 ? 'chat.php?chat_with=' . $active_chat_id : '' ?>" style="display: <?= $active_chat_id > 0 ? 'block' : 'none' ?>;"></iframe>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function showStage(railEl) {
            const wb = document.getElementById('welcomeBox');
            const rf = document.getElementById('rightFrame');
            if (wb) wb.style.display = 'none';
            if (rf) rf.style.display = 'block';
            if (railEl) {
                document.querySelectorAll('.rail-btn').forEach(b => b.classList.remove('active'));
                railEl.classList.add('active');
            }
        }
        function openChat(el) {
            showStage();
            document.querySelectorAll('.contact-item').forEach(r => r.classList.remove('active'));
            el.classList.add('active');
            const b = el.querySelector('.badge');
            if (b) b.remove();
        }
        function toggleDeskMenu(e) {
            e.stopPropagation();
            document.getElementById('deskMenu').classList.toggle('show');
        }
        window.addEventListener('click', function() {
            const m = document.getElementById('deskMenu');
            if (m) m.classList.remove('show');
        });
        function filterDesk() {
            const q = document.getElementById('deskSearch').value.toLowerCase();
            document.querySelectorAll('.contact-item').forEach(row => {
                const name = row.querySelector('strong').innerText.toLowerCase();
                row.style.display = name.includes(q) ? 'flex' : 'none';
            });
        }
        function filterTab(type, btn) {
            document.querySelectorAll('.chip-btn').forEach(c => c.classList.remove('active'));
            btn.classList.add('active');
            document.querySelectorAll('.contact-item').forEach(row => {
                row.style.display = (type === 'unread' && row.getAttribute('data-unread') !== '1') ? 'none' : 'flex';
            });
        }

        const rightFrame = document.getElementById('rightFrame');
        if (rightFrame) {
            rightFrame.addEventListener('load', function() {
                try {
                    const frameDoc = rightFrame.contentDocument || rightFrame.contentWindow.document;
                    frameDoc.querySelectorAll('a[href="index.php"]').forEach(link => {
                        link.addEventListener('click', function(e) {
                            e.preventDefault();
                            document.getElementById('rightFrame').style.display = 'none';
                            document.getElementById('welcomeBox').style.display = 'flex';
                        });
                    });
                } catch (e) {}
            });
        }
    </script>
    <?php if (file_exists('leafchat_appearance.php')) include_once 'leafchat_appearance.php'; ?>
</body>
</html>
