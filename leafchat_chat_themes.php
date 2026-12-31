<!-- CalyxChat WhatsApp-Style Chat Theme Studio (Featured, Nature, Live, Chat Bubble, Wallpaper & Use AI) -->
<style>
    #lcChatThemeStudio {
        display: none; position: fixed; inset: 0; background: #ffffff; color: #111b21;
        z-index: 9999999; flex-direction: column; overflow-y: auto;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .ct-top-bar {
        position: sticky; top: 0; background: #ffffff; padding: 14px 16px;
        display: flex; align-items: center; justify-content: space-between;
        border-bottom: 1px solid #f1f5f9; z-index: 10;
    }
    .ct-quick-row {
        display: flex; justify-content: space-around; padding: 18px 16px 12px;
        border-bottom: 1px solid #f1f5f9;
    }
    .ct-quick-btn {
        display: flex; flex-direction: column; align-items: center; gap: 8px;
        background: none; border: none; cursor: pointer; font-size: 13px; color: #334155; font-weight: 500;
    }
    .ct-quick-circle {
        width: 54px; height: 54px; border-radius: 50%; background: #f1f5f9;
        display: flex; align-items: center; justify-content: center; font-size: 22px;
        border: 1px solid #e2e8f0;
    }
    .ct-sec-title {
        padding: 16px 16px 10px; font-size: 15px; font-weight: 700; color: #1e293b;
    }
    .ct-scroll-row {
        display: flex; gap: 12px; overflow-x: auto; padding: 0 16px 12px;
        scrollbar-width: none;
    }
    .ct-scroll-row::-webkit-scrollbar { display: none; }
    .ct-card {
        flex: 0 0 108px; height: 182px; border-radius: 18px; padding: 12px 9px;
        display: flex; flex-direction: column; justify-content: center; gap: 10px;
        position: relative; cursor: pointer; border: 2px solid rgba(0,0,0,0.08);
        box-shadow: 0 4px 12px rgba(0,0,0,0.08); transition: transform 0.15s;
    }
    .ct-card:active { transform: scale(0.96); }
    .ct-mini-in {
        width: 68%; height: 22px; border-radius: 10px 10px 10px 3px;
        background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.12);
    }
    .ct-mini-out {
        width: 72%; height: 22px; border-radius: 10px 10px 3px 10px;
        align-self: flex-end; box-shadow: 0 1px 3px rgba(0,0,0,0.12);
    }
    .ct-live-badge {
        position: absolute; top: 8px; right: 8px; width: 20px; height: 20px;
        border-radius: 50%; background: rgba(255,255,255,0.85); color: #1e293b;
        font-size: 11px; display: flex; align-items: center; justify-content: center; font-weight: bold;
    }
</style>

<div id="lcChatThemeStudio">
    <div class="ct-top-bar">
        <div style="display:flex; align-items:center; gap:14px;">
            <button type="button" onclick="closeLcChatThemeStudio()" style="background:none; border:none; font-size:22px; cursor:pointer; color:#111b21;">←</button>
            <strong style="font-size:19px;">Chat theme</strong>
        </div>
        <button type="button" onclick="resetLcChatThemeStudio()" style="background:#f1f5f9; border:none; padding:6px 12px; border-radius:14px; font-size:12.5px; font-weight:600; color:#475569; cursor:pointer;">Reset</button>
    </div>

    <!-- Top 3 Circular Controls: Chat bubble, Wallpaper, Use AI -->
    <div class="ct-quick-row">
        <label class="ct-quick-btn">
            <div class="ct-quick-circle" style="background:#dcfce7;">💬</div>
            <span>Chat bubble</span>
            <input type="color" id="ctBubbleColorInp" value="#8ea8f8" oninput="setLcCustomBubbleOnly(this.value)" style="opacity:0; width:0; height:0; position:absolute;">
        </label>

        <label class="ct-quick-btn">
            <div class="ct-quick-circle" style="background:#fef3c7;">🖼️</div>
            <span>Wallpaper</span>
            <input type="file" accept="image/*" onchange="uploadLcStudioWallpaper(this)" style="display:none;">
        </label>

        <button type="button" class="ct-quick-btn" onclick="generateAiChatTheme()">
            <div class="ct-quick-circle" style="background:#f3e8ff;">✨</div>
            <span>Use AI</span>
        </button>
    </div>

    <!-- Row 1: Featured -->
    <div class="ct-sec-title">Featured</div>
    <div class="ct-scroll-row">
        <div class="ct-card" onclick="applyLcStudioTheme('linear-gradient(180deg,#EDF7F1,#e2dcd0)', '#d9fdd3', '#ffffff')" style="background:linear-gradient(180deg,#EDF7F1,#e2dcd0);">
            <div class="ct-mini-in"></div><div class="ct-mini-out" style="background:#d9fdd3;"></div>
        </div>
        <div class="ct-card" onclick="applyLcStudioTheme('linear-gradient(160deg,#e9d5ff,#f5d0fe,#bae6fd)', '#9333ea', '#ffffff')" style="background:linear-gradient(160deg,#e9d5ff,#f5d0fe,#bae6fd);">
            <div class="ct-mini-in"></div><div class="ct-mini-out" style="background:#9333ea;"></div>
        </div>
        <div class="ct-card" onclick="applyLcStudioTheme('linear-gradient(160deg,#0f172a,#1e3a8a,#3b82f6)', '#2563eb', '#1e293b')" style="background:linear-gradient(160deg,#0f172a,#1e3a8a,#3b82f6);">
            <div class="ct-mini-in" style="background:#1e293b;"></div><div class="ct-mini-out" style="background:#2563eb;"></div>
        </div>
        <div class="ct-card" onclick="applyLcStudioTheme('linear-gradient(160deg,#fb923c,#f97316,#7c2d12)', '#ea580c', '#ffffff')" style="background:linear-gradient(160deg,#fb923c,#f97316,#7c2d12);">
            <div class="ct-mini-in"></div><div class="ct-mini-out" style="background:#ea580c;"></div>
        </div>
        <div class="ct-card" onclick="applyLcStudioTheme('linear-gradient(160deg,#064e3b,#059669,#34d399)', '#047857', '#ffffff')" style="background:linear-gradient(160deg,#064e3b,#059669,#34d399);">
            <div class="ct-mini-in"></div><div class="ct-mini-out" style="background:#047857;"></div>
        </div>
        <div class="ct-card" onclick="applyLcStudioTheme('linear-gradient(160deg,#fde047,#facc15,#fef08a)', '#eab308', '#ffffff')" style="background:linear-gradient(160deg,#fde047,#facc15,#fef08a);">
            <div class="ct-mini-in"></div><div class="ct-mini-out" style="background:#eab308;"></div>
        </div>
    </div>

    <!-- Row 2: Nature -->
    <div class="ct-sec-title">Nature</div>
    <div class="ct-scroll-row">
        <div class="ct-card" onclick="applyLcStudioTheme('linear-gradient(180deg,#fca5a5,#b91c1c,#7f1d1d)', '#991b1b', '#ffffff')" style="background:linear-gradient(180deg,#fca5a5,#b91c1c,#7f1d1d);">
            <div class="ct-mini-in"></div><div class="ct-mini-out" style="background:#991b1b;"></div>
        </div>
        <div class="ct-card" onclick="applyLcStudioTheme('linear-gradient(180deg,#fed7aa,#78350f,#451a03)', '#1e293b', '#ffffff')" style="background:linear-gradient(180deg,#fed7aa,#78350f,#451a03);">
            <div class="ct-mini-in"></div><div class="ct-mini-out" style="background:#1e293b;"></div>
        </div>
        <div class="ct-card" onclick="applyLcStudioTheme('linear-gradient(180deg,#0e7490,#155e75,#164e63)', '#0f766e', '#ffffff')" style="background:linear-gradient(180deg,#0e7490,#155e75,#164e63);">
            <div class="ct-mini-in"></div><div class="ct-mini-out" style="background:#0f766e;"></div>
        </div>
        <div class="ct-card" onclick="applyLcStudioTheme('linear-gradient(180deg,#38bdf8,#0284c7,#f59e0b)', '#0369a1', '#ffffff')" style="background:linear-gradient(180deg,#38bdf8,#0284c7,#f59e0b);">
            <div class="ct-mini-in"></div><div class="ct-mini-out" style="background:#0369a1;"></div>
        </div>
        <div class="ct-card" onclick="applyLcStudioTheme('linear-gradient(180deg,#f472b6,#fda4af,#881337)', '#be123c', '#ffffff')" style="background:linear-gradient(180deg,#f472b6,#fda4af,#881337);">
            <div class="ct-mini-in"></div><div class="ct-mini-out" style="background:#be123c;"></div>
        </div>
    </div>

    <!-- Row 3: Live -->
    <div class="ct-sec-title">Live</div>
    <div class="ct-scroll-row" style="padding-bottom:28px;">
        <div class="ct-card" onclick="applyLcStudioTheme('linear-gradient(135deg,#fbcfe8,#ddd6fe,#bae6fd,#bbf7d0)', '#a855f7', '#ffffff')" style="background:linear-gradient(135deg,#fbcfe8,#ddd6fe,#bae6fd,#bbf7d0);">
            <span class="ct-live-badge">◎</span><div class="ct-mini-in"></div><div class="ct-mini-out" style="background:#a855f7;"></div>
        </div>
        <div class="ct-card" onclick="applyLcStudioTheme('linear-gradient(180deg,#e0f2fe,#fef9c3,#bfdbfe)', '#3b82f6', '#ffffff')" style="background:linear-gradient(180deg,#e0f2fe,#fef9c3,#bfdbfe);">
            <span class="ct-live-badge">◎</span><div class="ct-mini-in"></div><div class="ct-mini-out" style="background:#3b82f6;"></div>
        </div>
        <div class="ct-card" onclick="applyLcStudioTheme('linear-gradient(180deg,#020617,#0f172a,#1e3a8a)', '#0284c7', '#1e293b')" style="background:linear-gradient(180deg,#020617,#0f172a,#1e3a8a);">
            <span class="ct-live-badge">◎</span><div class="ct-mini-in" style="background:#1e293b;"></div><div class="ct-mini-out" style="background:#0284c7;"></div>
        </div>
        <div class="ct-card" onclick="applyLcStudioTheme('radial-gradient(circle at 30% 30%,#312e81,#090d16 80%)', '#4f46e5', '#1e293b')" style="background:radial-gradient(circle at 30% 30%,#312e81,#090d16 80%);">
            <span class="ct-live-badge">◎</span><div class="ct-mini-in" style="background:#1e293b;"></div><div class="ct-mini-out" style="background:#4f46e5;"></div>
        </div>
    </div>
</div>
<?php if (file_exists('leafchat_chat_themes.php')) include_once 'leafchat_chat_themes.php'; ?>
<script>
function getLcThemeStudioScope() {
    const p = new URLSearchParams(window.location.search);
    if (p.get('chat_with')) return 'user_' + p.get('chat_with');
    if (p.get('user_id')) return 'user_' + p.get('user_id');
    if (p.get('group_id')) return 'group_' + p.get('group_id');
    return 'global_chat';
}

function renderLcStudioTheme() {
    const scope = getLcThemeStudioScope();
    // Use per-contact theme if set, otherwise fallback to global theme set from Settings > Appearance
    const raw = localStorage.getItem('lc_studio_theme_' + scope) || localStorage.getItem('lc_studio_theme_global_chat') || '';
    let st = document.getElementById('lcStudioThemeStyleTag');
    if (!st) {
        st = document.createElement('style');
        st.id = 'lcStudioThemeStyleTag';
        document.head.appendChild(st);
    }

    if (!raw) {
        st.innerHTML = '';
        return;
    }

    try {
        const cfg = JSON.parse(raw);
        let css = '';
        if (cfg.bg) {
            css += `
                html, body, .messages-box {
                    background: ${cfg.bg} !important;
                    background-size: cover !important;
                    background-position: center !important;
                    background-attachment: fixed !important;
                }
            `;
        }
        if (cfg.outBubble) {
            const outText = (cfg.outBubble === '#d9fdd3' || cfg.outBubble === '#fef08a') ? '#111b21' : '#ffffff';
            css += `
                .msg-sent {
                    background: ${cfg.outBubble} !important;
                    color: ${outText} !important;
                }
            `;
        }
        if (cfg.inBubble) {
            const inText = (cfg.inBubble === '#1e293b') ? '#f8fafc' : '#111b21';
            css += `
                .msg-received {
                    background: ${cfg.inBubble} !important;
                    color: ${inText} !important;
                }
            `;
        }
        st.innerHTML = css;
    } catch (e) {}
}

function applyLcStudioTheme(bgVal, outBubbleCol, inBubbleCol) {
    const scope = getLcThemeStudioScope();
    localStorage.setItem('lc_studio_theme_' + scope, JSON.stringify({
        bg: bgVal,
        outBubble: outBubbleCol,
        inBubble: inBubbleCol
    }));
    renderLcStudioTheme();
    closeLcChatThemeStudio();
    alert('✅ Chat theme applied!');
}

function setLcCustomBubbleOnly(hexColor) {
    const scope = getLcThemeStudioScope();
    let cfg = {};
    try { cfg = JSON.parse(localStorage.getItem('lc_studio_theme_' + scope) || '{}'); } catch (e) {}
    cfg.outBubble = hexColor;
    localStorage.setItem('lc_studio_theme_' + scope, JSON.stringify(cfg));
    renderLcStudioTheme();
}

function uploadLcStudioWallpaper(input) {
    if (!input.files || !input.files[0]) return;
    const scope = getLcThemeStudioScope();
    const reader = new FileReader();
    reader.onload = function(e) {
        const img = new Image();
        img.onload = function() {
            const canvas = document.createElement('canvas');
            const scale = Math.min(1, 1080 / img.width);
            canvas.width = img.width * scale;
            canvas.height = img.height * scale;
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            try {
                let cfg = {};
                try { cfg = JSON.parse(localStorage.getItem('lc_studio_theme_' + scope) || '{}'); } catch (err) {}
                cfg.bg = 'linear-gradient(rgba(15,23,42,0.18), rgba(15,23,42,0.18)), url("' + canvas.toDataURL('image/jpeg', 0.82) + '")';
                localStorage.setItem('lc_studio_theme_' + scope, JSON.stringify(cfg));
                renderLcStudioTheme();
                closeLcChatThemeStudio();
                alert('✅ Wallpaper applied!');
            } catch (err) {
                alert('Image too large. Please select a smaller photo.');
            }
        };
        img.src = e.target.result;
    };
    reader.readAsDataURL(input.files[0]);
}

function generateAiChatTheme() {
    const idea = prompt('✨ Describe your dream chat theme (e.g., "Ocean sunset", "Emerald forest", "Neon cyber"):');
    if (!idea) return;
    const t = idea.toLowerCase();
    if (t.includes('green') || t.includes('forest') || t.includes('leaf') || t.includes('mint')) {
        applyLcStudioTheme('linear-gradient(160deg,#064e3b,#059669,#6ee7b7)', '#047857', '#ffffff');
    } else if (t.includes('pink') || t.includes('rose') || t.includes('love') || t.includes('sunset')) {
        applyLcStudioTheme('linear-gradient(160deg,#be185d,#f472b6,#fbcfe8)', '#db2777', '#ffffff');
    } else if (t.includes('dark') || t.includes('night') || t.includes('cyber') || t.includes('neon')) {
        applyLcStudioTheme('linear-gradient(160deg,#020617,#1e1b4b,#312e81)', '#6366f1', '#1e293b');
    } else {
        applyLcStudioTheme('linear-gradient(160deg,#1d4ed8,#60a5fa,#dbeafe)', '#2563eb', '#ffffff');
    }
}

function resetLcChatThemeStudio() {
    const scope = getLcThemeStudioScope();
    localStorage.removeItem('lc_studio_theme_' + scope);
    renderLcStudioTheme();
    closeLcChatThemeStudio();
}

window.openLcChatThemeStudio = function() {
    const el = document.getElementById('lcChatThemeStudio');
    if (el) el.style.display = 'flex';
};

function closeLcChatThemeStudio() {
    const el = document.getElementById('lcChatThemeStudio');
    if (el) el.style.display = 'none';
}

renderLcStudioTheme();
</script>
