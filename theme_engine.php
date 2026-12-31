<!-- Global CalyxChat Themes Pack -->
<style id="LeafChatThemeStyles">
    :root {
        --bg-main: #f4faf6;
        --bg-sec: #e8f3ec;
        --bg-card: #ffffff;
        --text-main: #0b241b;
        --text-muted: #527063;
        --border-col: #d5e7dc;
        --accent-col: #0e9f6e;
        --pill-bg: #d1fae5;
        --chat-bg: #edf7f1;
    }

    body[data-theme="dark"] {
        --bg-main: #071511;
        --bg-sec: #0f261f;
        --bg-card: #0b1d18;
        --text-main: #eef7f2;
        --text-muted: #8ab0a0;
        --border-col: #19382e;
        --accent-col: #10b981;
        --pill-bg: #0e392c;
        --chat-bg: #071511;
    }

    body[data-theme="midnight"] {
        --bg-main: #0f172a;
        --bg-sec: #1e293b;
        --bg-card: #162032;
        --text-main: #f1f5f9;
        --text-muted: #94a3b8;
        --border-col: #283548;
        --accent-col: #38bdf8;
        --pill-bg: #0c4a6e;
        --chat-bg: #0b1120;
    }

    body[data-theme="purple"] {
        --bg-main: #160d24;
        --bg-sec: #25173b;
        --bg-card: #1d122e;
        --text-main: #f3e8ff;
        --text-muted: #a896bd;
        --border-col: #311f4d;
        --accent-col: #c084fc;
        --pill-bg: #3b1d5e;
        --chat-bg: #120a1f;
    }

    body[data-theme="rose"] {
        --bg-main: #fff8f9;
        --bg-sec: #fce7eb;
        --bg-card: #ffffff;
        --text-main: #2a1218;
        --text-muted: #7a525c;
        --border-col: #f5d0d8;
        --accent-col: #e11d48;
        --pill-bg: #ffe4e8;
        --chat-bg: #fdf2f4;
    }

    /* Apply Variables Across App Elements */
    body[data-theme]:not([data-theme="light"]) {
        background-color: var(--bg-main) !important;
        color: var(--text-main) !important;
    }
    body[data-theme]:not([data-theme="light"]) .top-sticky-area,
    body[data-theme]:not([data-theme="light"]) .wa-top-bar,
    body[data-theme]:not([data-theme="light"]) .wa-header,
    body[data-theme]:not([data-theme="light"]) .header,
    body[data-theme]:not([data-theme="light"]) .wa-bottom-nav,
    body[data-theme]:not([data-theme="light"]) .chats-vertical-list,
    body[data-theme]:not([data-theme="light"]) .comm-hero,
    body[data-theme]:not([data-theme="light"]) .comm-list-card,
    body[data-theme]:not([data-theme="light"]) .sticky-add-bar {
        background-color: var(--bg-card) !important;
        color: var(--text-main) !important;
        border-color: var(--border-col) !important;
    }
    body[data-theme]:not([data-theme="light"]) .search-box,
    body[data-theme]:not([data-theme="light"]) .filter-chip,
    body[data-theme]:not([data-theme="light"]) .qa-circle,
    body[data-theme]:not([data-theme="light"]) .sec-divider,
    body[data-theme]:not([data-theme="light"]) .dropdown-menu,
    body[data-theme]:not([data-theme="light"]) .menu-drop,
    body[data-theme]:not([data-theme="light"]) .mob-modal-box,
    body[data-theme]:not([data-theme="light"]) .wa-modal-card,
    body[data-theme]:not([data-theme="light"]) .modal-card {
        background-color: var(--bg-sec) !important;
        color: var(--text-main) !important;
        border-color: var(--border-col) !important;
    }
    body[data-theme]:not([data-theme="light"]) .filter-chip.active,
    body[data-theme]:not([data-theme="light"]) .wa-nav-btn.active .wa-icon-wrap {
        background-color: var(--pill-bg) !important;
        color: var(--text-main) !important;
    }
    body[data-theme]:not([data-theme="light"]) .chat-title,
    body[data-theme]:not([data-theme="light"]) .wa-nav-btn.active .wa-nav-text,
    body[data-theme]:not([data-theme="light"]) .dropdown-menu a,
    body[data-theme]:not([data-theme="light"]) .menu-drop a,
    body[data-theme]:not([data-theme="light"]) input,
    body[data-theme]:not([data-theme="light"]) textarea,
    body[data-theme]:not([data-theme="light"]) select {
        color: var(--text-main) !important;
    }
    body[data-theme]:not([data-theme="light"]) .chat-preview,
    body[data-theme]:not([data-theme="light"]) .chat-time,
    body[data-theme]:not([data-theme="light"]) .wa-nav-btn {
        color: var(--text-muted) !important;
    }
    body[data-theme]:not([data-theme="light"]) .chat-row:hover,
    body[data-theme]:not([data-theme="light"]) .call-row:hover,
    body[data-theme]:not([data-theme="light"]) .st-row:hover,
    body[data-theme]:not([data-theme="light"]) .tree-row:hover {
        background-color: var(--bg-sec) !important;
    }
    body[data-theme]:not([data-theme="light"]) .chat-row,
    body[data-theme]:not([data-theme="light"]) .tree-row,
    body[data-theme]:not([data-theme="light"]) .tabs-scroll-container {
        border-color: var(--border-col) !important;
    }

    /* Theme Grid Cards */
    .theme-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-top: 12px; }
    .theme-opt { border: 2px solid #e9edef; border-radius: 12px; padding: 12px; cursor: pointer; display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 13.5px; }
    .theme-opt.active-th { border-color: #10B981; }
    .th-dot { width: 22px; height: 22px; border-radius: 50%; flex-shrink: 0; border: 1px solid rgba(0,0,0,0.15); }
</style>

<!-- Theme Picker Modal -->
<div id="LeafChatThemeModal" onclick="if(event.target===this) this.style.display='none'" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.55); z-index:999999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:var(--bg-card, #fff); color:var(--text-main, #111b21); border-radius:18px; width:100%; max-width:350px; padding:20px; box-shadow:0 8px 25px rgba(0,0,0,0.25);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
            <strong style="font-size:17px;">🎨 App Themes</strong>
            <button type="button" onclick="document.getElementById('LeafChatThemeModal').style.display='none'" style="border:none; background:none; font-size:18px; color:inherit; cursor:pointer;">✕</button>
        </div>
        <p style="font-size:12.5px; color:var(--text-muted, #667781);">Choose a look for CalyxChat</p>

        <div class="theme-grid">
            <div class="theme-opt" data-th="light" onclick="setLeafChatTheme('light')">
                <span class="th-dot" style="background:#ffffff;"></span> Light
            </div>
            <div class="theme-opt" data-th="dark" onclick="setLeafChatTheme('dark')">
                <span class="th-dot" style="background:#071511;"></span> Dark
            </div>
            <div class="theme-opt" data-th="midnight" onclick="setLeafChatTheme('midnight')">
                <span class="th-dot" style="background:#0f172a;"></span> Midnight
            </div>
            <div class="theme-opt" data-th="purple" onclick="setLeafChatTheme('purple')">
                <span class="th-dot" style="background:#25173b;"></span> Royal
            </div>
            <div class="theme-opt" data-th="rose" onclick="setLeafChatTheme('rose')">
                <span class="th-dot" style="background:#ffe4e8;"></span> Warm Rose
            </div>
        </div>
    </div>
</div>

<script>
function setLeafChatTheme(themeName) {
    document.body.setAttribute('data-theme', themeName);
    localStorage.setItem('LeafChat_active_theme', themeName);
    document.querySelectorAll('.theme-opt').forEach(el => {
        el.classList.toggle('active-th', el.getAttribute('data-th') === themeName);
    });
}
(function() {
    const savedTheme = localStorage.getItem('LeafChat_active_theme') || 'light';
    setLeafChatTheme(savedTheme);
})();
</script>
