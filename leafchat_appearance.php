<style id="lcDynamicGlobalStyle"></style>
<style>
    .lc-app-screen { display:none; position:fixed; inset:0; background:#ffffff; color:#111b21; z-index:99990; flex-direction:column; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; overflow-y:auto; }
    .lc-app-head { display:flex; align-items:center; gap:16px; padding:14px 16px; position:sticky; top:0; background:inherit; z-index:10; border-bottom:1px solid rgba(0,0,0,0.06); }
    .lc-app-back { background:none; border:none; cursor:pointer; color:#ffffff !important; padding:0; display:inline-flex; align-items:center; justify-content:center; width:24px; height:24px; flex-shrink:0; }
    .lc-app-back svg { width:24px !important; height:24px !important; fill:none !important; stroke:#ffffff !important; stroke-width:2.2px !important; stroke-linecap:round !important; stroke-linejoin:round !important; }
    .lc-app-title { font-size:20px; font-weight:600; color:#ffffff !important; }
    .lc-app-card { margin:12px 16px; border:1px solid #e9edef; border-radius:16px; overflow:hidden; background:#fff; }
    .lc-app-row { display:flex; align-items:center; justify-content:space-between; padding:15px 16px; cursor:pointer; border-bottom:1px solid #f0f2f5; }
    .lc-app-row:last-child { border-bottom:none; }
    .lc-circle-grid { display:grid; grid-template-columns:repeat(4, 1fr); gap:18px; padding:20px; justify-items:center; }
    .lc-color-dot { width:56px; height:56px; border-radius:50%; cursor:pointer; position:relative; border:2px solid rgba(0,0,0,0.08); }
    .lc-color-dot.selected::after { content:'✓'; position:absolute; bottom:-2px; right:-2px; width:20px; height:20px; border-radius:50%; background:#111b21; color:#fff; font-size:11px; display:flex; align-items:center; justify-content:center; border:2px solid #fff; }
    .lc-icon-opt { width:60px; height:60px; border-radius:50%; padding:5px; cursor:pointer; position:relative; border:2px solid transparent; }
    .lc-icon-opt.selected { border-color:#111b21; }
    .lc-icon-opt.selected::after { content:'✓'; position:absolute; bottom:-2px; right:-2px; width:20px; height:20px; border-radius:50%; background:#111b21; color:#fff; font-size:11px; display:flex; align-items:center; justify-content:center; border:2px solid #fff; }
    .lc-theme-strip { display:flex; gap:12px; overflow-x:auto; padding:8px 16px 16px; }
    .lc-theme-card { min-width:105px; height:175px; border-radius:16px; padding:12px 10px; display:flex; flex-direction:column; justify-content:space-between; cursor:pointer; position:relative; border:2px solid rgba(0,0,0,0.08); flex-shrink:0; }
    .lc-theme-card.selected::after { content:'✓'; position:absolute; bottom:10px; left:50%; transform:translateX(-50%); width:24px; height:24px; border-radius:50%; background:#111b21; color:#fff; font-size:13px; display:flex; align-items:center; justify-content:center; }
    .lc-mini-b1 { width:65%; height:22px; border-radius:4px 12px 12px 12px; background:#ffffff; box-shadow:0 1px 2px rgba(0,0,0,0.15); }
    .lc-mini-b2 { width:65%; height:22px; border-radius:12px 4px 12px 12px; align-self:flex-end; box-shadow:0 1px 2px rgba(0,0,0,0.15); margin-bottom:26px; }
    /* Account, Privacy, Lists, Chats, Appearance, aur Notifications ki top bars ko 56px par barabar rakhne ke liye */
    html body .acc-bar,
    html body .lst-bar,
    html body .prv-bar,
    html body .cht-bar,
    html body .st-top-bar,
    html body .lc-app-head,
    html body .lc-notif-head {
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

<!-- 1. MAIN APPEARANCE MENU -->
<div id="lcAppearanceMain" class="lc-app-screen">
    <div class="lc-app-head">
        <button type="button" class="lc-app-back" onclick="document.getElementById('lcAppearanceMain').style.display='none';">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        </button>
        <span class="lc-app-title">Appearance</span>
    </div>

    <div class="lc-app-card">
        <div class="lc-app-row" onclick="document.getElementById('lcChatThemeScreen').style.display='flex';">
            <div style="display:flex; align-items:center; gap:14px;"><span style="font-size:20px;">💬</span><span style="font-size:16px; font-weight:500;">Default chat theme</span></div>
            <div id="previewChatBgBox" style="width:24px; height:32px; border-radius:6px; background:#EDF7F1; border:1px solid #d1d7db;"></div>
        </div>
    </div>
    <div style="padding:8px 20px 2px; font-size:13px; font-weight:600; color:#54656f;">🍃 CalyxChat Plus</div>
    <div class="lc-app-card">
        <div class="lc-app-row" onclick="document.getElementById('lcAppIconScreen').style.display='flex';">
            <div style="display:flex; align-items:center; gap:14px;"><span style="font-size:20px;">⊞</span><span style="font-size:16px; font-weight:500;">App icon</span></div>
            <img id="previewAppIconImg" src="leafchat_logo.png" style="width:28px; height:28px; border-radius:50%; object-fit:cover;">
        </div>
        <div class="lc-app-row" onclick="document.getElementById('lcAppThemeScreen').style.display='flex';">
            <div style="display:flex; align-items:center; gap:14px;"><span style="font-size:20px;">🎨</span><span style="font-size:16px; font-weight:500;">App theme</span></div>
            <div id="previewAccentDot" style="width:24px; height:24px; border-radius:50%; background:#10B981;"></div>
        </div>
    </div>
</div>
<!-- 2. APP ICON SCREEN -->
<div id="lcAppIconScreen" class="lc-app-screen">
<div class="lc-app-head">
    <button type="button" class="lc-app-back" onclick="document.getElementById('lcAppIconScreen').style.display='none';">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
    </button>
    <span class="lc-app-title">App icon</span>
</div>

    <div class="lc-circle-grid" id="lcAppIconGrid">
        <!-- 1. Classic White Ring -->
        <div class="lc-icon-opt selected" data-bg="#ffffff" data-border="#10B981" data-filter="none" onclick="selectLcAppIcon(this)">
            <div style="width:100%; height:100%; border-radius:50%; background:#ffffff; border:3px solid #10B981; padding:4px; display:flex; align-items:center; justify-content:center;">
                <img src="leafchat_logo.png" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
            </div>
        </div>

        <!-- 2. Solid WhatsApp/Leaf Green -->
        <div class="lc-icon-opt" data-bg="#10B981" data-border="none" data-filter="none" onclick="selectLcAppIcon(this)">
            <div style="width:100%; height:100%; border-radius:50%; background:#10B981; padding:6px; display:flex; align-items:center; justify-content:center;">
                <img src="leafchat_logo.png" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
            </div>
        </div>

        <!-- 3. Deep Forest Dark -->
        <div class="lc-icon-opt" data-bg="#073b3a" data-border="#10b981" data-filter="none" onclick="selectLcAppIcon(this)">
            <div style="width:100%; height:100%; border-radius:50%; background:#073b3a; border:2px solid #10b981; padding:6px; display:flex; align-items:center; justify-content:center;">
                <img src="leafchat_logo.png" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
            </div>
        </div>

        <!-- 4. Emerald Gradient -->
        <div class="lc-icon-opt" data-bg="linear-gradient(135deg,#008069,#10B981)" data-border="none" data-filter="none" onclick="selectLcAppIcon(this)">
            <div style="width:100%; height:100%; border-radius:50%; background:linear-gradient(135deg,#008069,#10B981); padding:6px; display:flex; align-items:center; justify-content:center;">
                <img src="leafchat_logo.png" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
            </div>
        </div>

        <!-- 5. Midnight Black -->
        <div class="lc-icon-opt" data-bg="#111b21" data-border="#374151" data-filter="none" onclick="selectLcAppIcon(this)">
            <div style="width:100%; height:100%; border-radius:50%; background:#111b21; border:2px solid #374151; padding:6px; display:flex; align-items:center; justify-content:center;">
                <img src="leafchat_logo.png" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
            </div>
        </div>

        <!-- 6. Coral Red / Orange -->
        <div class="lc-icon-opt" data-bg="linear-gradient(135deg,#ff512f,#dd2476)" data-border="none" data-filter="none" onclick="selectLcAppIcon(this)">
            <div style="width:100%; height:100%; border-radius:50%; background:linear-gradient(135deg,#ff512f,#dd2476); padding:6px; display:flex; align-items:center; justify-content:center;">
                <img src="leafchat_logo.png" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
            </div>
        </div>

        <!-- 7. Soft Rose Pink -->
        <div class="lc-icon-opt" data-bg="#fce7f3" data-border="#f472b6" data-filter="none" onclick="selectLcAppIcon(this)">
            <div style="width:100%; height:100%; border-radius:50%; background:#fce7f3; border:2px solid #f472b6; padding:6px; display:flex; align-items:center; justify-content:center;">
                <img src="leafchat_logo.png" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
            </div>
        </div>

        <!-- 8. Royal Purple -->
        <div class="lc-icon-opt" data-bg="linear-gradient(135deg,#6a11cb,#2575fc)" data-border="none" data-filter="none" onclick="selectLcAppIcon(this)">
            <div style="width:100%; height:100%; border-radius:50%; background:linear-gradient(135deg,#6a11cb,#2575fc); padding:6px; display:flex; align-items:center; justify-content:center;">
                <img src="leafchat_logo.png" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
            </div>
        </div>

        <!-- 9. Sunset Orange -->
        <div class="lc-icon-opt" data-bg="#ff6b35" data-border="#ffd166" data-filter="none" onclick="selectLcAppIcon(this)">
            <div style="width:100%; height:100%; border-radius:50%; background:#ff6b35; border:2px solid #ffd166; padding:6px; display:flex; align-items:center; justify-content:center;">
                <img src="leafchat_logo.png" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
            </div>
        </div>

        <!-- 10. Lavender Pastel -->
        <div class="lc-icon-opt" data-bg="#ede9fe" data-border="#8b5cf6" data-filter="none" onclick="selectLcAppIcon(this)">
            <div style="width:100%; height:100%; border-radius:50%; background:#ede9fe; border:2px solid #8b5cf6; padding:6px; display:flex; align-items:center; justify-content:center;">
                <img src="leafchat_logo.png" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
            </div>
        </div>

        <!-- 11. Sky Blue -->
        <div class="lc-icon-opt" data-bg="#e0f2fe" data-border="#0284c7" data-filter="none" onclick="selectLcAppIcon(this)">
            <div style="width:100%; height:100%; border-radius:50%; background:#e0f2fe; border:2px solid #0284c7; padding:6px; display:flex; align-items:center; justify-content:center;">
                <img src="leafchat_logo.png" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
            </div>
        </div>

        <!-- 12. Monochrome Black & White -->
        <div class="lc-icon-opt" data-bg="#ffffff" data-border="#111b21" data-filter="grayscale(100%) contrast(130%)" onclick="selectLcAppIcon(this)">
            <div style="width:100%; height:100%; border-radius:50%; background:#ffffff; border:3px solid #111b21; padding:4px; display:flex; align-items:center; justify-content:center;">
                <img src="leafchat_logo.png" style="width:100%; height:100%; border-radius:50%; object-fit:cover; filter:grayscale(100%) contrast(130%);">
            </div>
        </div>
    </div>
</div>
<!-- 3. APP THEME SCREEN -->
<div id="lcAppThemeScreen" class="lc-app-screen">
<div class="lc-app-head">
    <button type="button" class="lc-app-back" onclick="document.getElementById('lcAppThemeScreen').style.display='none';">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
    </button>
    <span class="lc-app-title">App theme</span>
</div>

    <div class="lc-app-card">
        <div class="lc-app-row" onclick="cycleLcDarkMode()">
            <div style="display:flex; align-items:center; gap:14px;">
                <span style="font-size:20px;">🌓</span>
                <div><div style="font-size:16px; font-weight:500;">Dark mode</div><div id="lcDarkModeStatus" style="font-size:13px; color:#667781;">Light</div></div>
            </div>
            <span style="color:#008069; font-weight:600; font-size:13px;">Switch</span>
        </div>
    </div>
    <div style="padding:10px 20px 0; font-size:14px; font-weight:600; color:#54656f;">Color</div>
    <div class="lc-circle-grid">
        <div class="lc-color-dot selected" style="background:#008069;" onclick="selectLcAccent('#008069', this)"></div>
        <div class="lc-color-dot" style="background:#202124;" onclick="selectLcAccent('#202124', this)"></div>
        <div class="lc-color-dot" style="background:#1e88e5;" onclick="selectLcAccent('#1e88e5', this)"></div>
        <div class="lc-color-dot" style="background:#8e24aa;" onclick="selectLcAccent('#8e24aa', this)"></div>
        <div class="lc-color-dot" style="background:#e91e63;" onclick="selectLcAccent('#e91e63', this)"></div>
        <div class="lc-color-dot" style="background:#00695c;" onclick="selectLcAccent('#00695c', this)"></div>
        <div class="lc-color-dot" style="background:#e65100;" onclick="selectLcAccent('#e65100', this)"></div>
        <div class="lc-color-dot" style="background:#455a64;" onclick="selectLcAccent('#455a64', this)"></div>
    </div>
</div>

<!-- 4. CHAT THEME SCREEN -->
<div id="lcChatThemeScreen" class="lc-app-screen">
<div class="lc-app-head">
    <button type="button" class="lc-app-back" onclick="document.getElementById('lcChatThemeScreen').style.display='none';">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
    </button>
    <span class="lc-app-title">Chat theme</span>
</div>

    <div style="display:flex; justify-content:space-around; padding:16px 20px 10px;">
        <div onclick="document.getElementById('lcBubbleColorScreen').style.display='flex';" style="display:flex; flex-direction:column; align-items:center; cursor:pointer;">
            <div style="width:56px; height:56px; border-radius:50%; background:#f0f2f5; display:flex; align-items:center; justify-content:center;"><div style="width:24px; height:16px; background:#b9f6ca; border-radius:4px 10px 4px 10px;"></div></div>
            <span style="font-size:13px; margin-top:6px;">Chat bubble</span>
        </div>
        <div onclick="document.getElementById('lcWallpaperScreen').style.display='flex';" style="display:flex; flex-direction:column; align-items:center; cursor:pointer;">
            <div style="width:56px; height:56px; border-radius:50%; background:#f0f2f5; display:flex; align-items:center; justify-content:center; font-size:22px;">🖼️</div>
            <span style="font-size:13px; margin-top:6px;">Wallpaper</span>
        </div>
        <div onclick="generateAiChatWallpaper()" style="display:flex; flex-direction:column; align-items:center; cursor:pointer;">
            <div style="width:56px; height:56px; border-radius:50%; background:#f0f2f5; display:flex; align-items:center; justify-content:center; font-size:22px;">✨</div>
            <span style="font-size:13px; margin-top:6px;">Use AI</span>
        </div>
    </div>

    <div style="padding:12px 16px 4px; font-weight:600; font-size:15px;">Featured</div>
    <div class="lc-theme-strip">
        <div class="lc-theme-card selected" style="background:#EDF7F1;" onclick="applyChatThemePreset('#EDF7F1', '#d9fdd3', this)"><div class="lc-mini-b1"></div><div class="lc-mini-b2" style="background:#d9fdd3;"></div></div>
        <div class="lc-theme-card" style="background:linear-gradient(135deg,#e0c3fc,#8ec5fc);" onclick="applyChatThemePreset('linear-gradient(135deg,#e0c3fc,#8ec5fc)', '#e1bee7', this)"><div class="lc-mini-b1"></div><div class="lc-mini-b2" style="background:#e1bee7;"></div></div>
        <div class="lc-theme-card" style="background:linear-gradient(135deg,#1e3c72,#2a5298);" onclick="applyChatThemePreset('linear-gradient(135deg,#1e3c72,#2a5298)', '#bbdefb', this)"><div class="lc-mini-b1"></div><div class="lc-mini-b2" style="background:#bbdefb;"></div></div>
        <div class="lc-theme-card" style="background:linear-gradient(135deg,#ff9a9e,#fecfef);" onclick="applyChatThemePreset('linear-gradient(135deg,#ff9a9e,#fecfef)', '#f8bbd0', this)"><div class="lc-mini-b1"></div><div class="lc-mini-b2" style="background:#f8bbd0;"></div></div>
    </div>

    <div style="padding:8px 16px 4px; font-weight:600; font-size:15px;">Nature</div>
    <div class="lc-theme-strip">
        <div class="lc-theme-card" style="background:linear-gradient(180deg,#d7ccc8,#8d6e63);" onclick="applyChatThemePreset('linear-gradient(180deg,#d7ccc8,#8d6e63)', '#efebe9', this)"><div class="lc-mini-b1"></div><div class="lc-mini-b2" style="background:#efebe9;"></div></div>
        <div class="lc-theme-card" style="background:linear-gradient(180deg,#1b4332,#40916c);" onclick="applyChatThemePreset('linear-gradient(180deg,#1b4332,#40916c)', '#d8f3dc', this)"><div class="lc-mini-b1"></div><div class="lc-mini-b2" style="background:#d8f3dc;"></div></div>
        <div class="lc-theme-card" style="background:linear-gradient(180deg,#006d77,#83c5be);" onclick="applyChatThemePreset('linear-gradient(180deg,#006d77,#83c5be)', '#edf6f9', this)"><div class="lc-mini-b1"></div><div class="lc-mini-b2" style="background:#edf6f9;"></div></div>
    </div>
</div>
<!-- 5. CHAT BUBBLE COLOR SCREEN -->
<div id="lcBubbleColorScreen" class="lc-app-screen">
<div class="lc-app-head">
    <button type="button" class="lc-app-back" onclick="document.getElementById('lcBubbleColorScreen').style.display='none';">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
    </button>
    <span class="lc-app-title">Chat bubble</span>
</div>

    <div class="lc-circle-grid">
        <div class="lc-color-dot selected" style="background:#d9fdd3;" onclick="selectLcBubbleColor('#d9fdd3', this)"></div>
        <div class="lc-color-dot" style="background:#008069;" onclick="selectLcBubbleColor('#008069', this)"></div>
        <div class="lc-color-dot" style="background:#bbdefb;" onclick="selectLcBubbleColor('#bbdefb', this)"></div>
        <div class="lc-color-dot" style="background:#1e88e5;" onclick="selectLcBubbleColor('#1e88e5', this)"></div>
        <div class="lc-color-dot" style="background:#e1bee7;" onclick="selectLcBubbleColor('#e1bee7', this)"></div>
        <div class="lc-color-dot" style="background:#8e24aa;" onclick="selectLcBubbleColor('#8e24aa', this)"></div>
        <div class="lc-color-dot" style="background:#ffccbc;" onclick="selectLcBubbleColor('#ffccbc', this)"></div>
        <div class="lc-color-dot" style="background:#263238;" onclick="selectLcBubbleColor('#263238', this)"></div>
    </div>
</div>

<!-- 6. WALLPAPER SCREEN -->
<div id="lcWallpaperScreen" class="lc-app-screen">
<div class="lc-app-head">
    <button type="button" class="lc-app-back" onclick="document.getElementById('lcWallpaperScreen').style.display='none';">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
    </button>
    <span class="lc-app-title">Wallpaper</span>
</div>

    <div style="display:flex; justify-content:space-around; padding:16px;">
        <label for="lcCustomWallInput" style="display:flex; flex-direction:column; align-items:center; cursor:pointer;">
            <div style="width:56px; height:56px; border-radius:50%; background:#f0f2f5; display:flex; align-items:center; justify-content:center; font-size:22px;">🖼️</div>
            <span style="font-size:13px; margin-top:6px;">Gallery</span>
        </label>
        <input type="file" id="lcCustomWallInput" accept="image/*" style="display:none;" onchange="handleCustomWallpaper(this)">
        <div onclick="localStorage.setItem('lc_chat_bg','#EDF7F1'); applyGlobalLeafChatTheme(); alert('Reset to default!');" style="display:flex; flex-direction:column; align-items:center; cursor:pointer;">
            <div style="width:56px; height:56px; border-radius:50%; background:#f0f2f5; display:flex; align-items:center; justify-content:center; font-size:22px;">🔄</div>
            <span style="font-size:13px; margin-top:6px;">Reset</span>
        </div>
    </div>
    <div class="lc-circle-grid">
        <div class="lc-color-dot" style="background:#EDF7F1;" onclick="localStorage.setItem('lc_chat_bg','#EDF7F1'); applyGlobalLeafChatTheme();"></div>
        <div class="lc-color-dot" style="background:#071511;" onclick="localStorage.setItem('lc_chat_bg','#071511'); applyGlobalLeafChatTheme();"></div>
        <div class="lc-color-dot" style="background:#d8f3dc;" onclick="localStorage.setItem('lc_chat_bg','#d8f3dc'); applyGlobalLeafChatTheme();"></div>
        <div class="lc-color-dot" style="background:#e3f2fd;" onclick="localStorage.setItem('lc_chat_bg','#e3f2fd'); applyGlobalLeafChatTheme();"></div>
    </div>
</div>

<script src="leafchat_appearance.js?v=18">
</script>
<style id="lcForceGreenTopBars">
    /* Har page ki top bar ko white honay se bachane ke liye */
    html body .chat-header,
    html body .st-top-bar,
    html body .cht-bar,
    html body .acc-bar,
    html body .prv-bar,
    html body .lst-bar,
    html body [class*="-bar"],
    html body .top-bar {
        background: var(--lc-theme-color, #008069) !important;
        background-color: var(--lc-theme-color, #008069) !important;
        color: #ffffff !important;
    }

    html body .chat-header *,
    html body .st-top-bar *,
    html body .cht-bar *,
    html body [class*="-bar"] *,
    html body .top-bar * {
        color: #ffffff !important;
    }

    html body .chat-header svg,
    html body .st-top-bar svg,
    html body .cht-bar svg,
    html body [class*="-bar"] svg,
    html body .top-bar svg {
        fill: #ffffff !important;
    }
</style>


