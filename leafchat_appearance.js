function openLeafChatAppearance() {
    var el = document.getElementById('lcAppearanceMain');
    if (el) el.style.display = 'flex';
    restoreLcSelectedCheckmarks();
}

function selectLcAppIcon(el) {
    var items = document.querySelectorAll('#lcAppIconGrid .lc-icon-opt');
    for (var i = 0; i < items.length; i++) {
        items[i].classList.remove('selected');
    }
    el.classList.add('selected');
    var bg = el.getAttribute('data-bg') || '#ffffff';
    var brd = el.getAttribute('data-border') || 'none';
    var flt = el.getAttribute('data-filter') || 'none';
    localStorage.setItem('lc_icon_bg', bg);
    localStorage.setItem('lc_icon_border', brd);
    localStorage.setItem('lc_icon_filter', flt);
    applyGlobalLeafChatTheme();
}

function cycleLcDarkMode() {
    var cur = localStorage.getItem('lc_dark_mode') || 'light';
    var nxt = (cur === 'light') ? 'dark' : 'light';
    localStorage.setItem('lc_dark_mode', nxt);
    applyGlobalLeafChatTheme();
}

function selectLcAccent(color, el) {
    var dots = document.querySelectorAll('#lcAppThemeScreen .lc-color-dot');
    for (var i = 0; i < dots.length; i++) {
        dots[i].classList.remove('selected');
    }
    if (el) el.classList.add('selected');
    localStorage.setItem('lc_accent_color', color);
    applyGlobalLeafChatTheme();
}

function applyChatThemePreset(bg, bubble, el) {
    var cards = document.querySelectorAll('.lc-theme-card');
    for (var i = 0; i < cards.length; i++) {
        cards[i].classList.remove('selected');
    }
    if (el) el.classList.add('selected');
    localStorage.setItem('lc_chat_bg', bg);
    localStorage.setItem('lc_bubble_color', bubble);
    applyGlobalLeafChatTheme();
    restoreLcSelectedCheckmarks();
}

function selectLcBubbleColor(color, el) {
    var dots = document.querySelectorAll('#lcBubbleColorScreen .lc-color-dot');
    for (var i = 0; i < dots.length; i++) {
        dots[i].classList.remove('selected');
    }
    if (el) el.classList.add('selected');
    localStorage.setItem('lc_bubble_color', color);
    applyGlobalLeafChatTheme();
}

function handleCustomWallpaper(input) {
    if (input.files && input.files[0]) {
        var r = new FileReader();
        r.onload = function(e) {
            localStorage.setItem('lc_chat_bg', 'url(' + e.target.result + ')');
            applyGlobalLeafChatTheme();
            alert('Custom wallpaper applied!');
        };
        r.readAsDataURL(input.files[0]);
    }
}

function generateAiChatWallpaper() {
    var p = prompt('Describe AI Chat Wallpaper (e.g. Green forest leaves, Neon night city):');
    if (!p || !p.trim()) return;
    var u = 'https://pollinations.ai' + encodeURIComponent(p) + '?width=720&height=1280&nologo=true';
    localStorage.setItem('lc_chat_bg', 'url(' + u + ')');
    applyGlobalLeafChatTheme();
    alert('AI Wallpaper generated & applied to chats!');
}

function restoreLcSelectedCheckmarks() {
    var accent = (localStorage.getItem('lc_accent_color') || '#008069').toLowerCase();
    var chatBg = localStorage.getItem('lc_chat_bg') || '#EDF7F1';
    var bubble = (localStorage.getItem('lc_bubble_color') || '#d9fdd3').toLowerCase();
    var iconBg = localStorage.getItem('lc_icon_bg') || '#ffffff';
    var iconBrd = localStorage.getItem('lc_icon_border') || '#10B981';

    var iconOpts = document.querySelectorAll('#lcAppIconGrid .lc-icon-opt');
    for (var i = 0; i < iconOpts.length; i++) {
        var el = iconOpts[i];
        var isMatch = (el.getAttribute('data-bg') === iconBg && el.getAttribute('data-border') === iconBrd);
        el.classList.toggle('selected', isMatch);
    }

    var themeDots = document.querySelectorAll('#lcAppThemeScreen .lc-color-dot');
    for (var j = 0; j < themeDots.length; j++) {
        var oc = (themeDots[j].getAttribute('onclick') || '').toLowerCase();
        themeDots[j].classList.toggle('selected', oc.indexOf(accent) !== -1);
    }

    var themeCards = document.querySelectorAll('#lcChatThemeScreen .lc-theme-card');
    for (var k = 0; k < themeCards.length; k++) {
        var ocCard = themeCards[k].getAttribute('onclick') || '';
        themeCards[k].classList.toggle('selected', ocCard.indexOf(chatBg) !== -1);
    }

    var bubbleDots = document.querySelectorAll('#lcBubbleColorScreen .lc-color-dot');
    for (var m = 0; m < bubbleDots.length; m++) {
        var ocBub = (bubbleDots[m].getAttribute('onclick') || '').toLowerCase();
        bubbleDots[m].classList.toggle('selected', ocBub.indexOf(bubble) !== -1);
    }
}
function applyGlobalLeafChatTheme() {
    var dark = localStorage.getItem('lc_dark_mode') || 'light';
    var accent = localStorage.getItem('lc_accent_color') || '#008069';
    var chatBg = localStorage.getItem('lc_chat_bg') || '';
    var bubble = localStorage.getItem('lc_bubble_color') || '';
    var iconFilter = localStorage.getItem('lc_icon_filter') || 'none';
    var iconBg = localStorage.getItem('lc_icon_bg') || '';
    var iconBrd = localStorage.getItem('lc_icon_border') || 'none';

    document.documentElement.style.setProperty('--lc-accent', accent);
    document.documentElement.classList.toggle('lc-dark-root', dark === 'dark');
    document.cookie = "lc_accent=" + encodeURIComponent(accent) + "; path=/; max-age=31536000";
    document.cookie = "lc_dark=" + encodeURIComponent(dark) + "; path=/; max-age=31536000";
    if (window.LeafNativeTheme && typeof window.LeafNativeTheme.setThemeColor === 'function') {
        window.LeafNativeTheme.setThemeColor(accent);
    }

    var dmLabel = document.getElementById('lcDarkModeStatus');
    if (dmLabel) dmLabel.innerText = (dark === 'dark') ? 'Dark' : 'Light';
    var accDot = document.getElementById('previewAccentDot');
    if (accDot) accDot.style.background = accent;
    var previewBgBox = document.getElementById('previewChatBgBox');
    if (previewBgBox && chatBg) previewBgBox.style.background = chatBg + ' center/cover no-repeat';

    var logos = document.querySelectorAll('img[src*="leafchat_logo.png"]:not(#lcAppIconGrid img)');
    for (var i = 0; i < logos.length; i++) {
        var im = logos[i];
        im.style.setProperty('filter', iconFilter, 'important');
        im.style.setProperty('border-radius', '50%', 'important');
        if (iconBg) {
            im.style.setProperty('background', iconBg, 'important');
            im.style.setProperty('padding', '3px', 'important');
        }
        im.style.setProperty('border', (iconBrd !== 'none') ? ('2px solid ' + iconBrd) : 'none', 'important');
    }

    var allHeaderSelectors = '.stg-bar, .wa-header, .wa-top-bar, .chat-header, .top-sticky-area, .selection-bar, .wa-bottom-nav, .page-header, .header, .comm-header, .st-top-bar, .cht-bar, .acc-bar, .prv-bar, .lst-bar, [class*="-bar"], .lc-app-head, .lc-notif-head, .modal-header, .st-modal-head';
    var bars = document.querySelectorAll(allHeaderSelectors);
    for (var h = 0; h < bars.length; h++) {
        bars[h].style.setProperty('background', accent, 'important');
        bars[h].style.setProperty('background-color', accent, 'important');
        bars[h].style.setProperty('color', '#ffffff', 'important');
    }

    var msgBoxEl = document.getElementById('msgBox');
    if (msgBoxEl && chatBg) {
        msgBoxEl.style.setProperty('background', chatBg + ' center/cover no-repeat', 'important');
    }

    var css = '';
    css += allHeaderSelectors + ' { background: ' + accent + ' !important; background-color: ' + accent + ' !important; color: #ffffff !important; border-color: ' + accent + ' !important; }';
    css += '.chat-header *, .st-top-bar *, .cht-bar *, .acc-bar *, .prv-bar *, .lst-bar *, [class*="-bar"] *, .lc-app-head *, .lc-notif-head *, .modal-header *, .st-modal-head * { color: #ffffff !important; }';
    css += '.chat-header svg, .st-top-bar svg, .cht-bar svg, [class*="-bar"] svg, .lc-app-head svg, .lc-notif-head svg { fill: #ffffff !important; }';
    css += '.fab-new-chat, .send-btn, .mic-btn:not(.recording) { background-color: ' + accent + ' !important; }';

    if (dark === 'dark') {
        css += 'html, body, .lc-app-screen, .lc-app-card, .settings-card, .my-st-card, .chats-vertical-list, .search-wrap, .tabs-scroll-container, .archived-row, .cht-group, .cht-row, .profile-hero, .st-list, .eco-section { background: #111b21 !important; background-color: #111b21 !important; color: #e9edef !important; border-color: #2a3942 !important; }';
        css += '.search-box, .filter-chip:not(.active), .chat-footer { background: #202c33 !important; background-color: #202c33 !important; color: #e9edef !important; }';
        css += '.chat-footer input[type="text"], .search-box input { background: #2a3942 !important; color: #e9edef !important; }';
        css += '.st-row:hover, .setting-item:hover, .lc-app-row:active, .chat-row:hover { background: #202c33 !important; }';
        css += '.chat-title, .st-row-title, .cht-row-title, .hero-fullname, h1, h2, strong { color: #e9edef !important; }';
        css += '.chat-preview, .chat-time:not(.unread), .st-row-sub, .cht-row-sub, .hero-handle { color: #8696a0 !important; }';
        css += '.msg-received { background: #202c33 !important; color: #e9edef !important; }';
    }

    if (chatBg) {
        css += '.messages-box, #msgBox, .chat-messages, #chatBox { background: ' + chatBg + ' center/cover no-repeat fixed !important; }';
    }

    if (bubble) {
        var darkList = ['#008069', '#1e88e5', '#8e24aa', '#212121', '#263238'];
        var isDarkB = darkList.indexOf(bubble) !== -1;
        css += '.msg-sent, .message.sent, .bubble-sent, .msg-out { background: ' + bubble + ' !important; background-color: ' + bubble + ' !important; color: ' + (isDarkB ? '#ffffff' : '#111b21') + ' !important; }';
    }

    var styleEl = document.getElementById('lcDynamicGlobalStyle');
    if (styleEl) {
        styleEl.innerHTML = css;
        document.body.appendChild(styleEl);
    }

    restoreLcSelectedCheckmarks();
}

document.addEventListener('DOMContentLoaded', applyGlobalLeafChatTheme);

window.addEventListener('pageshow', function() {
    applyGlobalLeafChatTheme();
});

document.addEventListener('visibilitychange', function() {
    if (!document.hidden) {
        applyGlobalLeafChatTheme();
    }
});

setInterval(function() {
    var savedAccent = localStorage.getItem('lc_accent_color') || '#008069';
    var anyBar = document.querySelector('.top-sticky-area, .wa-top-bar, .st-top-bar, .chat-header, .cht-bar, [class*="-bar"]');
    if (anyBar && anyBar.getAttribute('data-lc-applied') !== savedAccent) {
        applyGlobalLeafChatTheme();
        anyBar.setAttribute('data-lc-applied', savedAccent);
    }
}, 400);

applyGlobalLeafChatTheme();
