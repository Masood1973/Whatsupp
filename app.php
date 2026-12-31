<?php
if (isset($_GET['embedded'])) {
    echo '<style>.wa-bottom-nav { display: none !important; } body { padding-bottom: 12px !important; }</style>';
    if (file_exists('lc_clean_themes.php')) include_once 'lc_clean_themes.php';
    return;
}

session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>CalyxChat</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            width: 100%; height: 100%; height: 100dvh;
            overflow: hidden; background: #ffffff;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            touch-action: pan-y;
        }
        .pager-viewport {
            width: 100vw;
            height: calc(100dvh - 64px);
            overflow: hidden;
            position: relative;
        }
        .pager-track {
            display: flex;
            width: 400vw;
            height: 100%;
            will-change: transform;
            transform: translate3d(0, 0, 0);
        }
        .pager-track.animating {
            transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .pager-slide {
            width: 100vw;
            height: 100%;
            flex-shrink: 0;
            border: none;
            background: transparent;
        }
        .shell-bottom-nav {
            position: fixed; bottom: 0; left: 0; right: 0;
            height: 64px; background: #ffffff;
            border-top: 1px solid #e9edef;
            display: flex; align-items: center; justify-content: space-around;
            z-index: 9999;
        }
        .shell-tab {
            flex: 1; height: 100%; border: none; background: transparent;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            color: #54656f; font-size: 12px; font-weight: 500; cursor: pointer;
            -webkit-tap-highlight-color: transparent;
        }
        .shell-tab .pill {
            padding: 4px 18px; border-radius: 16px; margin-bottom: 2px;
            transition: background 0.22s ease, transform 0.2s ease;
        }
        .shell-tab svg { width: 23px; height: 23px; fill: currentColor; display: block; }
        .shell-tab.active { color: #008069; font-weight: 700; }
        .shell-tab.active .pill { background: #d9fdd3; }
    </style>
</head>
<body>

    <div class="pager-viewport" id="pagerViewport">
                <div class="pager-track" id="pagerTrack">
            <iframe class="pager-slide" src="index.php?embedded=1" id="tabFrame0"></iframe>
            <iframe class="pager-slide" data-src="updates.php?embedded=1" id="tabFrame1"></iframe>
            <iframe class="pager-slide" data-src="communities.php?embedded=1" id="tabFrame2"></iframe>
            <iframe class="pager-slide" data-src="calls.php?embedded=1" id="tabFrame3"></iframe>
        </div>
    </div>

    <nav class="shell-bottom-nav" id="shellNav">
        <button class="shell-tab active" onclick="goToTab(0)">
            <span class="pill"><svg viewBox="0 0 24 24"><path d="M19.005 3.175H4.674C3.642 3.175 3 3.789 3 4.821V21.02l3.544-3.514h12.461c1.033 0 2.064-1.06 2.064-2.093V4.821c-.001-1.032-1.032-1.646-2.064-1.646z"/></svg></span>
            <span>Chats</span>
        </button>
        <button class="shell-tab" onclick="goToTab(1)">
            <span class="pill"><svg viewBox="0 0 24 24"><path d="M12.072 1.761a10.05 10.05 0 0 0-9.303 5.65.977.977 0 0 0 1.756.855 8.098 8.098 0 0 1 7.496-4.553.977.977 0 1 0 .051-1.952z"/><circle cx="12" cy="12" r="3"/></svg></span>
            <span>Updates</span>
        </button>
        <button class="shell-tab" onclick="goToTab(2)">
            <span class="pill"><svg viewBox="0 0 24 24"><path d="M12 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm-5.5 1a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5zm11 0a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5zM12 13c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg></span>
            <span>Communities</span>
        </button>
        <button class="shell-tab" onclick="goToTab(3)">
            <span class="pill"><svg viewBox="0 0 24 24"><path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/></svg></span>
            <span>Calls</span>
        </button>
    </nav>

    <script>
        const track = document.getElementById('pagerTrack');
        const tabs = document.querySelectorAll('.shell-tab');
        let currentIdx = 0;
        let rafId = null;
        let targetX = 0;

        function ensureTabLoaded(idx) {
            const f = document.getElementById('tabFrame' + idx);
            if (f && !f.src && f.getAttribute('data-src')) {
                f.src = f.getAttribute('data-src');
            }
        }

        function renderTrack() {
            track.style.transform = `translate3d(${targetX}px, 0, 0)`;
            rafId = null;
        }

        function setTrackX(px, animate) {
            targetX = px;
            if (animate) {
                track.classList.add('animating');
                track.style.transform = `translate3d(${px}px, 0, 0)`;
            } else {
                track.classList.remove('animating');
                if (!rafId) rafId = requestAnimationFrame(renderTrack);
            }
        }

        function goToTab(idx, animate = true) {
            currentIdx = Math.max(0, Math.min(3, idx));
            ensureTabLoaded(currentIdx);
            setTrackX(-currentIdx * window.innerWidth, animate);
            tabs.forEach((t, i) => t.classList.toggle('active', i === currentIdx));
        }

        function bindFrameTouch(frame) {
            try {
                const doc = frame.contentDocument;
                if (!doc) return;

                doc.addEventListener('click', function(e) {
                    const a = e.target.closest('a[href]');
                    if (!a) return;
                    const href = a.getAttribute('href');
                    if (href && !href.startsWith('#') && !href.startsWith('javascript:')) {
                        const parts = href.split('?');
                        const page = parts[0];
                        const hasQuery = parts.length > 1 && parts[1] !== 'embedded=1';
                        const tabMap = { 'index.php': 0, 'updates.php': 1, 'communities.php': 2, 'calls.php': 3 };

                        if (tabMap.hasOwnProperty(page) && !hasQuery) {
                            e.preventDefault();
                            goToTab(tabMap[page], true);
                        } else if (hasQuery && tabMap.hasOwnProperty(page)) {
                            return;
                        } else {
                            e.preventDefault();
                            window.top.location.href = href;
                        }
                    }
                }, true);

                let sx = 0, sy = 0, lastDx = 0, dragging = false;

                doc.addEventListener('touchstart', function(e) {
                    if (e.touches.length !== 1) return;
                    if (e.target.closest('.tabs-scroll-container, .st-horizontal, input, textarea, [id*="Modal"]')) {
                        sx = 0;
                        return;
                    }
                    sx = e.touches[0].screenX;
                    sy = e.touches[0].screenY;
                    lastDx = 0;
                    dragging = false;
                    track.classList.remove('animating');
                }, { passive: true });

                doc.addEventListener('touchmove', function(e) {
                    if (!sx || e.touches.length !== 1) return;
                    const dx = e.touches[0].screenX - sx;
                    const dy = e.touches[0].screenY - sy;
                    lastDx = dx;

                    if (!dragging && Math.abs(dx) > 6 && Math.abs(dx) > Math.abs(dy)) {
                        dragging = true;
                        if (dx < 0 && currentIdx < 3) ensureTabLoaded(currentIdx + 1);
                        if (dx > 0 && currentIdx > 0) ensureTabLoaded(currentIdx - 1);
                    }

                    if (dragging) {
                        if (e.cancelable) e.preventDefault();
                        const w = window.innerWidth;
                        let offset = (-currentIdx * w) + dx;
                        if (offset > 0) offset = 0;
                        const maxOffset = -3 * w;
                        if (offset < maxOffset) offset = maxOffset;
                        setTrackX(offset, false);
                    }
                }, { passive: false });

                doc.addEventListener('touchend', function() {
                    if (!sx) return;
                    sx = 0;
                    if (dragging) {
                        const threshold = window.innerWidth * 0.22;
                        if (lastDx < -threshold && currentIdx < 3) goToTab(currentIdx + 1, true);
                        else if (lastDx > threshold && currentIdx > 0) goToTab(currentIdx - 1, true);
                        else goToTab(currentIdx, true);
                    }
                    dragging = false;
                }, { passive: true });
            } catch (err) {}
        }

        [0, 1, 2, 3].forEach(i => {
            const f = document.getElementById('tabFrame' + i);
            if (f.contentDocument && f.contentDocument.readyState === 'complete') {
                bindFrameTouch(f);
            }
            f.addEventListener('load', () => bindFrameTouch(f));
        });

        setTimeout(() => {
            [1, 2, 3].forEach(i => ensureTabLoaded(i));
        }, 350);
    </script>
</body>
</html>

