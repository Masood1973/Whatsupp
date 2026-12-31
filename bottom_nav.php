<?php
$current_page = basename($_SERVER['PHP_SELF']);

if (isset($_GET['embedded'])) {
    echo '<style>
        .wa-bottom-nav { display: none !important; }
        html, body, .chats-vertical-list, .container, .page-wrap, .calls-list, .updates-list, .communities-list {
            background: #ffffff !important;
            background-color: #ffffff !important;
        }
        body { padding-bottom: 16px !important; }
        .top-sticky-area, .wa-top-bar, .page-header, .header {
            background: var(--lc-accent, #008069) !important;
            color: #ffffff !important;
        }
        .fab-new-chat, .fab-stack, .fab-call, .call-fab, a[href="new_chat.php"].fab-new-chat {
            bottom: 18px !important;
        }
        a[href="leafchat_ai.php"] {
            bottom: 86px !important;
        }
    </style>';
    echo '<script>
        (function() {
            const saved = localStorage.getItem("lc_clean_v2_main_app");
            if (!saved) return;
            try {
                const cfg = JSON.parse(saved);
                const st = document.createElement("style");
                st.id = "lcEmbeddedThemeCss";
                st.textContent = `
                    html, body, .messages-box, .chats-vertical-list, .container, .page-wrap, .calls-list, .updates-list, .communities-list,
                    body > div:not(.top-sticky-area):not(.selection-bar):not(.wa-bottom-nav):not(#lcEmbBg) {
                        background: transparent !important;
                        background-color: transparent !important;
                    }
                    .wa-top-bar, .top-sticky-area, .page-header, .header {
                        background: ${cfg.bar} !important;
                        background-color: ${cfg.bar} !important;
                    }
                    .wa-logo-text, .wa-top-bar h1, .top-icons a, .top-icons svg, .dots-btn, .icon-btn {
                        color: #111b21 !important;
                        fill: #ffffff !important;
                    }
                    .chat-row, .st-row, .group-card, .call-row, .comm-card, .update-card {
                        background: rgba(255,255,255,0.88) !important;
                        margin: 5px 12px !important;
                        border-radius: 14px !important;
                    }
                    .fab-camera, .fab-new-chat { background: ${cfg.bar} !important; color: #fff !important; }
                `;
                document.head.appendChild(st);
                document.addEventListener("DOMContentLoaded", function() {
                    const bg = document.createElement("div");
                    bg.id = "lcEmbBg";
                    bg.style.cssText = "position:fixed; inset:0; z-index:0; pointer-events:none; background-size:cover; background-position:center; background-image:url(\"" + cfg.wp + "\");";
                    document.body.insertBefore(bg, document.body.firstChild);
                });
            } catch(e) {}
        })();
    </script>';
    if (file_exists('lc_clean_themes.php')) include_once 'lc_clean_themes.php';
    return;
}

$unread_chats = isset($unread_chats_count) ? (int)$unread_chats_count : 0;
$has_new_updates = isset($has_new_status) ? (bool)$has_new_status : false;
$missed_calls = isset($missed_calls_count) ? (int)$missed_calls_count : 0;
?>

<style id="lcBottomNavBaseCss">
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
    }

    html, body {
        background-color: #ffffff;
        padding-bottom: 70px;
    }

    .top-sticky-area, .wa-top-bar, .page-header, .header, .chat-header {
        background-color: var(--lc-accent, #008069) !important;
        background: var(--lc-accent, #008069) !important;
        color: #ffffff !important;
    }
    .wa-logo-text, .wa-top-bar h1, .top-icons a, .top-icons svg, .dots-btn, .icon-btn, .chat-header .user-name, .chat-header .back-btn {
        color: #ffffff !important;
        fill: #ffffff !important;
    }

    .wa-bottom-nav {
        position: fixed;
        bottom: 0;
        left: 0;
        width: 100%;
        height: 65px;
        background-color: var(--lc-accent, #008069) !important;
        border-top: 1px solid rgba(255, 255, 255, 0.15) !important;
        display: flex;
        justify-content: space-around;
        align-items: center;
        z-index: 1000;
        box-shadow: 0 -1px 6px rgba(0, 0, 0, 0.12);
    }

    .wa-nav-btn {
        text-decoration: none;
        color: rgba(255, 255, 255, 0.80) !important;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        flex: 1;
        height: 100%;
        position: relative;
    }

    .wa-icon-wrap {
        position: relative;
        padding: 4px 18px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 3px;
    }

    .wa-nav-btn svg {
        width: 24px;
        height: 24px;
        fill: currentColor !important;
    }

    .wa-nav-text {
        font-size: 12px;
        font-weight: 500;
        color: rgba(255, 255, 255, 0.85) !important;
    }

    .wa-nav-btn.active {
        color: #ffffff !important;
    }

    .wa-nav-btn.active .wa-icon-wrap {
        background-color: rgba(255, 255, 255, 0.22) !important;
    }

    .wa-nav-btn.active .wa-nav-text {
        font-weight: 700;
        color: #ffffff !important;
    }

    .wa-nav-badge {
        position: absolute;
        top: 0px;
        right: 10px;
        background-color: #10B981;
        color: #ffffff !important;
        font-size: 10px;
        font-weight: bold;
        padding: 2px 5px;
        border-radius: 10px;
        min-width: 18px;
        text-align: center;
    }

    .wa-nav-dot {
        position: absolute;
        top: 4px;
        right: 14px;
        width: 8px;
        height: 8px;
        background-color: #10B981;
        border-radius: 50%;
    }

    @media (min-width: 768px) {
        body {
            padding-bottom: 0;
            padding-left: 72px;
        }
        .wa-bottom-nav {
            top: 0;
            left: 0;
            width: 72px;
            height: 100vh;
            flex-direction: column;
            justify-content: flex-start;
            padding-top: 15px;
            border-top: none;
            border-right: 1px solid rgba(255, 255, 255, 0.15);
            background-color: var(--lc-accent, #008069) !important;
        }
        .wa-nav-btn {
            flex: 0 0 auto;
            width: 100%;
            height: 60px;
            margin-bottom: 8px;
        }
        .wa-icon-wrap {
            padding: 8px;
            border-radius: 50%;
            margin-bottom: 0;
        }
        .wa-nav-text {
            display: none;
        }
    }

    .top-sticky-area {
        padding-top: 0 !important;
    }

    .wa-top-bar, .page-header, .header, .comm-header, .top-bar {
        height: 60px !important;
        min-height: 60px !important;
        max-height: 60px !important;
        padding: 0 16px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        box-sizing: border-box !important;
    }

    .wa-logo-text, .wa-top-bar h1, .page-header h1, .header h1, .comm-header h1 {
        font-size: 22px !important;
        line-height: 1 !important;
        margin: 0 !important;
        padding: 0 !important;
        display: flex !important;
        align-items: center !important;
    }
</style>
<nav class="wa-bottom-nav">
    <a href="index.php" class="wa-nav-btn <?= ($current_page == 'index.php') ? 'active' : '' ?>" title="Chats">
        <div class="wa-icon-wrap">
            <svg viewBox="0 0 24 24">
                <path d="M19.005 3.175H4.674C3.642 3.175 3 3.789 3 4.821V21.02l3.544-3.514h12.461c1.033 0 2.064-1.06 2.064-2.093V4.821c-.001-1.032-1.032-1.646-2.064-1.646zm-4.989 9.869H7.041V11.1h6.975v1.944zm3-4H7.041V7.1h9.975v1.944z"/>
            </svg>
            <?php if ($unread_chats > 0): ?>
                <span class="wa-nav-badge"><?= $unread_chats ?></span>
            <?php endif; ?>
        </div>
        <span class="wa-nav-text">Chats</span>
    </a>

    <a href="updates.php" class="wa-nav-btn <?= ($current_page == 'updates.php') ? 'active' : '' ?>" title="Updates">
        <div class="wa-icon-wrap">
            <svg viewBox="0 0 24 24">
                <path d="M12.072 1.761a10.05 10.05 0 0 0-9.303 5.65.977.977 0 0 0 1.756.855 8.098 8.098 0 0 1 7.496-4.553.977.977 0 1 0 .051-1.952zM1.926 13.64a10.052 10.052 0 0 0 7.461 7.925.977.977 0 0 0 .471-1.895 8.097 8.097 0 0 1-6.012-6.386.977.977 0 0 0-1.92.356zm13.729 7.454a10.053 10.053 0 0 0 6.201-8.946.976.976 0 1 0-1.951-.081v.014a8.097 8.097 0 0 1-4.997 7.209.977.977 0 0 0 .727 1.813l.02-.009z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>
            <?php if ($has_new_updates): ?>
                <span class="wa-nav-dot"></span>
            <?php endif; ?>
        </div>
        <span class="wa-nav-text">Updates</span>
    </a>

    <a href="communities.php" class="wa-nav-btn <?= ($current_page == 'communities.php') ? 'active' : '' ?>" title="Communities">
        <div class="wa-icon-wrap">
            <svg viewBox="0 0 24 24">
                <path d="M12 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm-5.5 1a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5zm11 0a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5zM12 13c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4zm-6.5.5c-1.83 0-4.5.92-4.5 2.75V18h3.5v-1c0-1.35.78-2.55 2-3.35-.32-.09-.66-.15-1-.15zm13 0c-.34 0-.68.06-1 .15 1.22.8 2 2 2 3.35v1H23v-1.75c0-1.83-2.67-2.75-4.5-2.75z"/>
            </svg>
        </div>
        <span class="wa-nav-text">Communities</span>
    </a>

    <a href="calls.php" class="wa-nav-btn <?= ($current_page == 'calls.php') ? 'active' : '' ?>" title="Calls">
        <div class="wa-icon-wrap">
            <svg viewBox="0 0 24 24">
                <path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/>
            </svg>
            <?php if ($missed_calls > 0): ?>
                <span class="wa-nav-badge"><?= $missed_calls ?></span>
            <?php endif; ?>
        </div>
        <span class="wa-nav-text">Calls</span>
    </a>
</nav>
<script>
function getLcCleanScope() {
    const p = new URLSearchParams(window.location.search);
    if (p.get('chat_with')) return 'chat_' + p.get('chat_with');
    if (p.get('user_id')) return 'chat_' + p.get('user_id');
    if (p.get('group_id')) return 'group_' + p.get('group_id');
    return 'main_app';
}

function applyLcCleanRender() {
    const scope = getLcCleanScope();
    const saved = localStorage.getItem('lc_clean_v2_' + scope) || localStorage.getItem('lc_clean_v2_main_app');

    let bgEl = document.getElementById('lcVibrantBgLayer');
    let cssEl = document.getElementById('lcVibrantCss');
    if (!cssEl) {
        cssEl = document.createElement('style');
        cssEl.id = 'lcVibrantCss';
        document.head.appendChild(cssEl);
    }

    if (!saved) {
        if (bgEl) bgEl.remove();
        cssEl.innerHTML = '';
        return;
    }

    try {
        const cfg = JSON.parse(saved);
        if (!bgEl) {
            bgEl = document.createElement('div');
            bgEl.id = 'lcVibrantBgLayer';
            document.body.appendChild(bgEl);
        }
        bgEl.style.cssText = 'position:fixed; top:0; left:0; width:100vw; height:100dvh; z-index:0; pointer-events:none; background-size:100% 100%; background-position:center; background-repeat:no-repeat; background-image:url("' + cfg.wp + '");';

        cssEl.innerHTML = `
            html, body, .messages-box, .chats-vertical-list, .container, .page-wrap, .calls-list, .updates-list, .communities-list,
            body > div:not(.top-sticky-area):not(.selection-bar):not(.wa-bottom-nav):not(.chat-header):not(.chat-footer):not(#lcVibrantBgLayer):not(#lcCleanStudioModal):not(#lcLockScreenOverlay):not(#lcBioSetupModal):not(#incomingCallModal) {
                background: transparent !important;
                background-color: transparent !important;
                border: none !important;
                box-shadow: none !important;
            }
            .top-sticky-area { position: sticky !important; top: 0 !important; z-index: 900 !important; }
            .wa-bottom-nav, .chat-footer { position: fixed !important; bottom: 0 !important; z-index: 950 !important; }
            .chats-vertical-list, .messages-box, .container { position: relative; z-index: 2; }

            .chat-row, .st-row, .group-card, .call-row, .comm-card, .update-card {
                background: rgba(255, 255, 255, 0.88) !important;
                backdrop-filter: blur(8px);
                margin: 5px 12px !important;
                border-radius: 14px !important;
                box-shadow: 0 2px 8px rgba(0,0,0,0.08) !important;
            }
            .chat-header, .wa-top-bar, .top-sticky-area, .wa-bottom-nav, .page-header, .header {
                background: ${cfg.bar} !important;
                background-color: ${cfg.bar} !important;
            }
            .wa-logo-text, .wa-top-bar h1, .chat-header .user-name, .chat-header .back-btn, .top-icons a, .top-icons svg, .dots-btn, .icon-btn, .action-icon {
                color: #ffffff !important;
                fill: #ffffff !important;
            }
            .msg-sent {
                background: ${cfg.sent} !important;
                color: ${cfg.txt} !important;
                box-shadow: 0 2px 6px rgba(0,0,0,0.12) !important;
            }
            .msg-received {
                background: ${cfg.recv} !important;
                color: #111b21 !important;
                box-shadow: 0 2px 6px rgba(0,0,0,0.12) !important;
            }
            .send-btn, .mic-btn, .fab-camera {
                background: ${cfg.bar} !important;
                color: #ffffff !important;
            }
            .menu-dropdown, .menu-drop, .group-menu, #dropdownMenu, #updatesMenu, #groupMenu {
                background: #ffffff !important;
                color: #111b21 !important;
                z-index: 2147483000 !important;
            }
            .menu-dropdown a, .menu-drop a, .group-menu a, #dropdownMenu a, #updatesMenu a, #groupMenu a {
                color: #111b21 !important;
            }
        `;
    } catch (e) {}
}

function setLcCleanTheme(wp, bar, sent, recv, txt) {
    localStorage.setItem('lc_clean_v2_' + getLcCleanScope(), JSON.stringify({ wp, bar, sent, recv, txt }));
    applyLcCleanRender();
}

function uploadLcCleanGallery(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        const img = new Image();
        img.onload = function() {
            const canvas = document.createElement('canvas');
            const scale = Math.min(1, 1080 / img.width);
            canvas.width = img.width * scale;
            canvas.height = img.height * scale;
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            setLcCleanTheme(canvas.toDataURL('image/jpeg', 0.85), '#0B3D2E', '#d9fdd3', '#ffffff', '#111b21');
        };
        img.src = e.target.result;
    };
    reader.readAsDataURL(input.files[0]);
}

function resetLcCleanTheme() {
    localStorage.removeItem('lc_clean_v2_' + getLcCleanScope());
    applyLcCleanRender();
}

window.openLeafChatWallpapers = function() {
    const m = document.getElementById('lcCleanStudioModal');
    if (m) m.style.display = 'flex';
};
window.openLeafChatThemes = window.openLeafChatWallpapers;
window.openLcCenterBg = window.openLeafChatWallpapers;
window.openChatWallpaperModal = window.openLeafChatWallpapers;
window.openThemeModal = window.openLeafChatWallpapers;

applyLcCleanRender();
</script>
<script>
(function initFeatherLightSwipeAndTabs() {
    if (window.__lcFeatherNavInitialized) return;
    window.__lcFeatherNavInitialized = true;

    const pages = ['index.php', 'updates.php', 'communities.php', 'calls.php'];
    const pageCache = {};
    let isSwitching = false;
    let lcTabAbortCtrl = null;
    let lcLastTabClick = 0;

    function getFileName(url) {
        try {
            const u = new URL(url, window.location.origin);
            return u.pathname.split('/').pop() || 'index.php';
        } catch (e) {
            return 'index.php';
        }
    }

    function prefetchAllTabs() {
        pages.forEach(p => {
            if (!pageCache[p]) {
                fetch(p, { credentials: 'same-origin' })
                    .then(r => r.text())
                    .then(html => { pageCache[p] = html; })
                    .catch(() => {});
            }
        });
    }

    async function switchTabInstant(targetUrl, pushState = true) {
        const now = Date.now();
        if (now - lcLastTabClick < 220) return;
        lcLastTabClick = now;

        const file = getFileName(targetUrl);
        if (!pages.includes(file)) {
            window.location.href = targetUrl;
            return;
        }
        const currentFile = getFileName(window.location.href);
        if (currentFile === file && targetUrl.indexOf('?') === -1) return;

        if (lcTabAbortCtrl) {
            try { lcTabAbortCtrl.abort(); } catch (err) {}
        }
        lcTabAbortCtrl = new AbortController();
        isSwitching = true;

        try {
            let html = pageCache[file];
            if (!html || targetUrl.indexOf('?') !== -1) {
                const res = await fetch(targetUrl, {
                    credentials: 'same-origin',
                    signal: lcTabAbortCtrl.signal
                });
                html = await res.text();
                pageCache[file] = html;
            } else {
                fetch(targetUrl, { credentials: 'same-origin' })
                    .then(r => r.text())
                    .then(fresh => { pageCache[file] = fresh; })
                    .catch(() => {});
            }

            const doc = new DOMParser().parseFromString(html, 'text/html');

            document.head.querySelectorAll('style:not(#lcBottomNavBaseCss):not(#lcVibrantCss):not(#lcForceEqualTopBar):not(#lcAntiFlickerCss):not(#lcDynamicGlobalStyle)').forEach(s => s.remove());
            doc.head.querySelectorAll('style').forEach(s => {
                if (!['lcBottomNavBaseCss', 'lcForceEqualTopBar', 'lcAntiFlickerCss', 'lcDynamicGlobalStyle'].includes(s.id)) {
                    const newStyle = document.createElement('style');
                    newStyle.textContent = s.textContent;
                    document.head.appendChild(newStyle);
                }
            });

            if (pushState) window.history.pushState({ url: targetUrl }, '', targetUrl);
            document.title = doc.title || 'CalyxChat';
            document.body.innerHTML = doc.body.innerHTML;
            window.scrollTo(0, 0);

            applyLcCleanRender();
            if (typeof applyGlobalLeafChatTheme === 'function') {
                applyGlobalLeafChatTheme();
            }

            document.body.querySelectorAll('script').forEach(oldScript => {
                const txt = oldScript.textContent || '';
                if (
                    oldScript.src ||
                    txt.indexOf('googleTranslateElementInit') !== -1 ||
                    txt.indexOf('initFeatherLightSwipeAndTabs') !== -1 ||
                    txt.indexOf('translate_a/element.js') !== -1
                ) {
                    oldScript.remove();
                    return;
                }
                const newScript = document.createElement('script');
                newScript.textContent = txt;
                document.body.appendChild(newScript);
                oldScript.remove();
            });
        } catch (err) {
            if (err.name !== 'AbortError') {
                window.location.href = targetUrl;
            }
        } finally {
            isSwitching = false;
        }
    }

    document.addEventListener('pointerdown', function(e) {
        const navBtn = e.target.closest('.wa-bottom-nav a.wa-nav-btn');
        if (!navBtn) return;
        const href = navBtn.getAttribute('href');
        if (!href) return;
        e.preventDefault();
        switchTabInstant(href, true);
    });

    document.addEventListener('click', function(e) {
        const navBtn = e.target.closest('.wa-bottom-nav a.wa-nav-btn');
        if (navBtn) e.preventDefault();
    });

    window.addEventListener('popstate', function(e) {
        if (e.state && e.state.url) switchTabInstant(e.state.url, false);
    });

    let startX = 0, startY = 0, swiped = false;

    document.addEventListener('touchstart', function(e) {
        if (e.touches.length !== 1) return;
        if (e.target.closest('.tabs-scroll-container, .st-horizontal, input, textarea, [id*="Modal"]')) {
            startX = 0;
            return;
        }
        startX = e.touches[0].clientX;
        startY = e.touches[0].clientY;
        swiped = false;
    }, { passive: true });

    document.addEventListener('touchmove', function(e) {
        if (!startX || swiped || e.touches.length !== 1) return;
        const diffX = e.touches[0].clientX - startX;
        const diffY = e.touches[0].clientY - startY;

        if (Math.abs(diffX) > 30 && Math.abs(diffX) > Math.abs(diffY) * 1.5) {
            swiped = true;
            const current = getFileName(window.location.href);
            const idx = pages.indexOf(current);
            if (idx === -1) return;

            if (diffX < 0 && idx < pages.length - 1) {
                switchTabInstant(pages[idx + 1], true);
            } else if (diffX > 0 && idx > 0) {
                switchTabInstant(pages[idx - 1], true);
            }
        }
    }, { passive: true });

    setTimeout(prefetchAllTabs, 120);
})();
</script>

<?php if (file_exists('leafchat_notifications.php')) include_once 'leafchat_notifications.php'; ?>
<?php if (file_exists('leafchat_conf_listener.php')) include_once 'leafchat_conf_listener.php'; ?>
<style id="lcForceEqualTopBar">
    .top-sticky-area {
        padding-top: 0px !important;
        margin-top: 0px !important;
    }
    .wa-top-bar, .page-header, .header, .comm-header {
        height: 58px !important;
        min-height: 58px !important;
        max-height: 58px !important;
        padding: 0 16px !important;
        margin: 0 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        box-sizing: border-box !important;
    }
    .wa-top-bar h1, .wa-logo-text, .page-header h1, .header h1 {
        font-size: 22px !important;
        line-height: 58px !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    .wa-top-bar .top-icons, .wa-top-bar .icon-btn, .wa-top-bar .dots-btn {
        height: 40px !important;
        display: flex !important;
        align-items: center !important;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
    }
</style>
<style id="lcAntiFlickerCss">
    body { top: 0px !important; position: static !important; }
    .goog-te-banner-frame, .skiptranslate > iframe, #goog-gt-tt { display: none !important; visibility: hidden !important; }
    font, font[style*="vertical-align: inherit"] { background: transparent !important; box-shadow: none !important; }
</style>
