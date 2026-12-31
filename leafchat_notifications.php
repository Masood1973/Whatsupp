<style>
    .lc-notif-screen { display:none; position:fixed; inset:0; background:#ffffff; color:#111b21; z-index:99990; flex-direction:column; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; overflow-y:auto; padding-bottom:30px; }
    .lc-notif-head { display:flex; align-items:center; justify-content:space-between; padding:14px 16px; position:sticky; top:0; background: var(--lc-accent, #008069) !important; color: #ffffff !important; z-index:10; border-bottom:1px solid rgba(0,0,0,0.12); }
    .lc-notif-head * { color: #ffffff !important; }
    .lc-notif-back { background:none; border:none; cursor:pointer; color:#ffffff !important; padding:0; display:inline-flex; align-items:center; justify-content:center; width:24px; height:24px; flex-shrink:0; }
    .lc-notif-back svg { width:24px !important; height:24px !important; fill:none !important; stroke:#ffffff !important; stroke-width:2.2px !important; stroke-linecap:round !important; stroke-linejoin:round !important; }
    .lc-notif-sec { padding:16px 20px 6px; font-size:13.5px; font-weight:600; color:#54656f; border-top:1px solid #f0f2f5; margin-top:6px; }
    .lc-notif-row { display:flex; align-items:center; justify-content:space-between; padding:14px 20px; cursor:pointer; gap:14px; }
    .lc-notif-row:active { background:#f5f6f6; }
    .lc-notif-main { font-size:16px; font-weight:400; color:#111b21; }
    .lc-notif-sub { font-size:13.5px; color:#667781; margin-top:2px; }
    .lc-switch { position:relative; display:inline-block; width:46px; height:26px; flex-shrink:0; }
    .lc-switch input { opacity:0; width:0; height:0; }
    .lc-slider { position:absolute; cursor:pointer; inset:0; background:#cbd5e1; border-radius:26px; transition:.25s; }
    .lc-slider:before { position:absolute; content:""; height:20px; width:20px; left:3px; bottom:3px; background:#ffffff; border-radius:50%; transition:.25s; box-shadow:0 1px 3px rgba(0,0,0,0.3); }
    .lc-switch input:checked + .lc-slider { background: var(--lc-accent, #10B981); }
    .lc-switch input:checked + .lc-slider:before { transform:translateX(20px); }
    .lc-choice-modal { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.55); z-index:2147483647; align-items:center; justify-content:center; padding:20px; }
    .lc-choice-box { background:#ffffff; color:#111b21; border-radius:20px; width:100%; max-width:320px; padding:20px; box-shadow:0 15px 40px rgba(0,0,0,0.3); }
    .lc-choice-opt { display:flex; align-items:center; gap:12px; padding:12px 6px; font-size:15.5px; cursor:pointer; }
</style>


<!-- FULL WHATSAPP-STYLE NOTIFICATIONS SCREEN -->
<div id="lcNotificationsFullScreen" class="lc-notif-screen">
<div class="lc-notif-head">
        <div style="display:flex; align-items:center; gap:16px;">
            <button type="button" class="lc-notif-back" onclick="document.getElementById('lcNotificationsFullScreen').style.display='none';" style="background:none; border:none; cursor:pointer; color:#ffffff; padding:0; display:inline-flex; align-items:center; justify-content:center; width:24px; height:24px; flex-shrink:0;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            </button>
            <span style="font-size:20px; font-weight:600; color:#ffffff;">Notifications</span>
        </div>
        <button type="button" onclick="resetLcNotificationSettings()" title="Reset notification settings" style="background:none; border:none; font-size:13.5px; font-weight:600; color:#ffffff; cursor:pointer;">Reset</button>
    </div>


    <!-- General Toggles -->
    <div class="lc-notif-row">
        <div>
            <div class="lc-notif-main">Conversation tones</div>
            <div class="lc-notif-sub">Play sounds for incoming and outgoing messages.</div>
        </div>
        <label class="lc-switch"><input type="checkbox" id="chk_conv_tones" checked onchange="saveLcNotifToggle('conv_tones', this.checked)"><span class="lc-slider"></span></label>
    </div>
    <div class="lc-notif-row">
        <div>
            <div class="lc-notif-main">Reminders</div>
            <div class="lc-notif-sub">Get occasional reminders about messages, calls or status updates you haven't seen</div>
        </div>
        <label class="lc-switch"><input type="checkbox" id="chk_reminders" checked onchange="saveLcNotifToggle('reminders', this.checked)"><span class="lc-slider"></span></label>
    </div>

    <!-- 1. MESSAGES -->
    <div class="lc-notif-sec">Messages</div>
    <div class="lc-notif-row" onclick="openLcCategoryTone('msg')">
        <div><div class="lc-notif-main">Notification tone</div><div class="lc-notif-sub" id="lbl_msg_tone">Pop Bubble (Default)</div></div>
    </div>
    <div class="lc-notif-row" onclick="openLcRadioModal('msg_vibrate', 'Vibrate', ['Off', 'Default', 'Short', 'Long'])">
        <div><div class="lc-notif-main">Vibrate</div><div class="lc-notif-sub" id="lbl_msg_vibrate">Default</div></div>
    </div>
    <div class="lc-notif-row" style="opacity:0.55;">
        <div><div class="lc-notif-main">Popup notification</div><div class="lc-notif-sub">Not available</div></div>
    </div>
    <div class="lc-notif-row" onclick="openLcRadioModal('msg_light', 'Light', ['None', 'White', 'Red', 'Yellow', 'Green', 'Cyan', 'Blue', 'Purple'])">
        <div><div class="lc-notif-main">Light</div><div class="lc-notif-sub" id="lbl_msg_light">White</div></div>
    </div>
    <div class="lc-notif-row">
        <div><div class="lc-notif-main">Use high priority notifications</div><div class="lc-notif-sub">Show previews of notifications at the top of the screen</div></div>
        <label class="lc-switch"><input type="checkbox" id="chk_msg_priority" checked onchange="saveLcNotifToggle('msg_priority', this.checked)"><span class="lc-slider"></span></label>
    </div>
    <div class="lc-notif-row">
        <div><div class="lc-notif-main">Reaction notifications</div><div class="lc-notif-sub">Show notifications for reactions to messages you send</div></div>
        <label class="lc-switch"><input type="checkbox" id="chk_msg_reaction" checked onchange="saveLcNotifToggle('msg_reaction', this.checked)"><span class="lc-slider"></span></label>
    </div>

    <!-- 2. GROUPS -->
    <div class="lc-notif-sec">Groups</div>
    <div class="lc-notif-row" onclick="openLcCategoryTone('group')">
        <div><div class="lc-notif-main">Notification tone</div><div class="lc-notif-sub" id="lbl_group_tone">Double Chime</div></div>
    </div>
    <div class="lc-notif-row" onclick="openLcRadioModal('group_vibrate', 'Vibrate', ['Off', 'Default', 'Short', 'Long'])">
        <div><div class="lc-notif-main">Vibrate</div><div class="lc-notif-sub" id="lbl_group_vibrate">Default</div></div>
    </div>
    <div class="lc-notif-row" onclick="openLcRadioModal('group_light', 'Light', ['None', 'White', 'Red', 'Yellow', 'Green', 'Cyan', 'Blue', 'Purple'])">
        <div><div class="lc-notif-main">Light</div><div class="lc-notif-sub" id="lbl_group_light">White</div></div>
    </div>
    <div class="lc-notif-row">
        <div><div class="lc-notif-main">Use high priority notifications</div><div class="lc-notif-sub">Show previews of notifications at the top of the screen</div></div>
        <label class="lc-switch"><input type="checkbox" id="chk_group_priority" checked onchange="saveLcNotifToggle('group_priority', this.checked)"><span class="lc-slider"></span></label>
    </div>
    <div class="lc-notif-row">
        <div><div class="lc-notif-main">Reaction notifications</div><div class="lc-notif-sub">Show notifications for reactions to messages you send</div></div>
        <label class="lc-switch"><input type="checkbox" id="chk_group_reaction" checked onchange="saveLcNotifToggle('group_reaction', this.checked)"><span class="lc-slider"></span></label>
    </div>

    <!-- 3. CALLS -->
    <div class="lc-notif-sec">Calls</div>
    <div class="lc-notif-row" onclick="openLcCategoryTone('call')">
        <div><div class="lc-notif-main">Ringtone</div><div class="lc-notif-sub" id="lbl_call_tone">Mobile Default Ringtone</div></div>
    </div>
    <div class="lc-notif-row" onclick="openLcRadioModal('call_vibrate', 'Vibrate', ['Off', 'Default', 'Short', 'Long'])">
        <div><div class="lc-notif-main">Vibrate</div><div class="lc-notif-sub" id="lbl_call_vibrate">Default</div></div>
    </div>

    <!-- 4. STATUS -->
    <div class="lc-notif-sec">Status</div>
    <div class="lc-notif-row" onclick="openLcCategoryTone('status')">
        <div><div class="lc-notif-main">Notification tone</div><div class="lc-notif-sub" id="lbl_status_tone">Water Droplet</div></div>
    </div>
    <div class="lc-notif-row" onclick="openLcRadioModal('status_vibrate', 'Vibrate', ['Off', 'Default', 'Short', 'Long'])">
        <div><div class="lc-notif-main">Vibrate</div><div class="lc-notif-sub" id="lbl_status_vibrate">Default</div></div>
    </div>
    <div class="lc-notif-row">
        <div><div class="lc-notif-main">Use high priority notifications</div><div class="lc-notif-sub">Show previews of notifications at the top of the screen</div></div>
        <label class="lc-switch"><input type="checkbox" id="chk_status_priority" checked onchange="saveLcNotifToggle('status_priority', this.checked)"><span class="lc-slider"></span></label>
    </div>
    <div class="lc-notif-row">
        <div><div class="lc-notif-main">Reactions</div><div class="lc-notif-sub">Show notifications when you get likes on a status</div></div>
        <label class="lc-switch"><input type="checkbox" id="chk_status_reaction" checked onchange="saveLcNotifToggle('status_reaction', this.checked)"><span class="lc-slider"></span></label>
    </div>
    <div class="lc-notif-row">
        <div><div class="lc-notif-main">App icon badge</div><div class="lc-notif-sub">Clears when you open CalyxChat</div></div>
        <label class="lc-switch"><input type="checkbox" id="chk_app_badge" checked onchange="saveLcNotifToggle('app_badge', this.checked)"><span class="lc-slider"></span></label>
    </div>
</div>

<!-- RADIO CHOICE MODAL (FOR VIBRATE & LIGHT) -->
<div id="lcNotifRadioModal" class="lc-choice-modal" onclick="if(event.target===this) this.style.display='none'">
    <div class="lc-choice-box">
        <strong id="lcRadioModalTitle" style="font-size:18px; display:block; margin-bottom:12px;">Vibrate</strong>
        <div id="lcRadioModalList"></div>
        <div style="text-align:right; margin-top:10px;">
            <button type="button" onclick="document.getElementById('lcNotifRadioModal').style.display='none'" style="background:none; border:none; color:#008069; font-weight:700; font-size:14px; cursor:pointer; padding:6px 12px;">Cancel</button>
        </div>
    </div>
</div>
<!-- CalyxChat Ringtone & Message Tone Picker Modal -->
<div id="tonePickerModal" onclick="if(event.target===this) this.style.display='none'"
     style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.68); backdrop-filter:blur(6px); z-index:2147483647; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#ffffff; color:#111b21; border-radius:24px; width:100%; max-width:375px; padding:20px; box-shadow:0 20px 50px rgba(0,0,0,0.35);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
            <strong id="lcToneModalHeading" style="font-size:17.5px;">🔔 Notification Tone</strong>
            <button type="button" onclick="document.getElementById('tonePickerModal').style.display='none'" style="border:none; background:none; font-size:22px; color:#64748b; cursor:pointer;">✕</button>
        </div>

        <button type="button" onclick="requestLcWakeNotifications()" id="lcNotifPermBtn"
                style="width:100%; padding:10px; border-radius:12px; border:none; background:#fef3c7; color:#92400e; font-size:12.5px; font-weight:700; margin-bottom:14px; cursor:pointer;">
            📲 Tap to Enable Lock-Screen Wakeup &amp; Sound
        </button>

        <div id="lcMsgToneBox">
            <label id="lcMsgToneLabel" style="display:block; font-size:12.5px; font-weight:700; color:#0B3D2E; margin-bottom:5px;">💬 Notification Tone:</label>
            <div style="display:flex; gap:8px; margin-bottom:14px;">
                <select id="lcMsgToneSel" onchange="onLcCategoryToneChange(this.value)" style="flex:1; padding:10px; border-radius:12px; border:1px solid #cbd5e1; font-size:13.5px; background:#ffffff; color:#111b21;">
                    <option value="bubble">Pop Bubble (Default)</option>
                    <option value="chime">Double Chime</option>
                    <option value="whistle">CalyxChat Whistle</option>
                    <option value="glass">Crystal Glass</option>
                    <option value="wood">Soft Marimba Tap</option>
                    <option value="droplet">Water Droplet</option>
                    <option value="note_ping">Single Piano Ping</option>
                    <option value="sparkle">Magic Sparkle</option>
                    <option value="pop_triple">Triple Soft Pop</option>
                    <option value="trill">Quick Trill</option>
                    <option value="none">🔇 Silent</option>
                </select>
                <button type="button" onclick="var v=document.getElementById('lcMsgToneSel').value; if(v!=='none') playLcMessageTone(v);" style="padding:0 14px; border-radius:12px; border:none; background:#10B981; color:#fff; font-weight:700; cursor:pointer;">▶ Test</button>
            </div>
        </div>

        <div id="lcCallToneBox">
            <label style="display:block; font-size:12.5px; font-weight:700; color:#0B3D2E; margin-bottom:5px;">📞 Incoming Call Ringtone:</label>
            <div style="display:flex; gap:8px; margin-bottom:18px;">
                <select id="lcCallToneSel" onchange="localStorage.setItem('lc_ringtone', this.value); localStorage.setItem('lc_call_tone', this.value); syncLcNotifLabels(); playLcCallRingtone(true);" style="flex:1; padding:10px; border-radius:12px; border:1px solid #cbd5e1; font-size:13.5px; background:#ffffff; color:#111b21;">
                    <option value="mobile_default">📱 Mobile Default Ringtone</option>
                    <option value="marimba">Marimba Breeze (Modern)</option>
                    <option value="crystal">CalyxChat Crystal</option>
                    <option value="horizon">Over the Horizon (Soft)</option>
                    <option value="galaxy">Galaxy Pulse</option>
                    <option value="harp">Morning Harp</option>
                    <option value="arabic_oud">Desert Oud Melody</option>
                    <option value="piano_dawn">Grand Piano Dawn</option>
                    <option value="flute_zen">Zen Bamboo Flute</option>
                    <option value="nokia_retro">Retro Classic Tune</option>
                    <option value="digital_bell">Digital Office Bell</option>
                    <option value="classic">Classic Double Ring</option>
                </select>
                <button type="button" onclick="playLcCallRingtone(true);" style="padding:0 14px; border-radius:12px; border:none; background:#10B981; color:#fff; font-weight:700; cursor:pointer;">▶ Test</button>
            </div>
        </div>

        <button type="button" onclick="document.getElementById('tonePickerModal').style.display='none'; syncLcNotifLabels();"
                style="width:100%; padding:11px; border-radius:14px; border:none; background:#0B3D2E; color:#ffffff; font-weight:700; font-size:14px; cursor:pointer;">
            Save Settings ✓
        </button>
    </div>
</div>
<script>
let lcAudioEngine = null;
let lcLastKnownUnread = null;
let lcLastCallId = 0;
let lcActiveToneCategory = 'msg';

function openLeafChatNotifications() {
    syncLcNotifLabels();
    const el = document.getElementById('lcNotificationsFullScreen');
    if (el) el.style.display = 'flex';
}

function saveLcNotifToggle(key, isChecked) {
    localStorage.setItem('lc_notif_' + key, isChecked ? '1' : '0');
}

function openLcRadioModal(key, title, options) {
    const modal = document.getElementById('lcNotifRadioModal');
    const titleEl = document.getElementById('lcRadioModalTitle');
    const listEl = document.getElementById('lcRadioModalList');
    if (!modal || !listEl) return;

    titleEl.innerText = title;
    const currentVal = localStorage.getItem('lc_notif_' + key) || (key.includes('light') ? 'White' : 'Default');
    listEl.innerHTML = '';

    options.forEach(opt => {
        const row = document.createElement('label');
        row.className = 'lc-choice-opt';
        row.innerHTML = `<input type="radio" name="lcRadioChoice" value="${opt}" ${currentVal === opt ? 'checked' : ''} style="accent-color:#10B981; width:18px; height:18px;"> <span>${opt}</span>`;
        row.onclick = function() {
            localStorage.setItem('lc_notif_' + key, opt);
            if (key.includes('vibrate')) triggerLcCustomVibrate(key);
            syncLcNotifLabels();
            modal.style.display = 'none';
        };
        listEl.appendChild(row);
    });
    modal.style.display = 'flex';
}

function openLcCategoryTone(cat) {
    lcActiveToneCategory = cat;
    const modal = document.getElementById('tonePickerModal');
    const msgBox = document.getElementById('lcMsgToneBox');
    const callBox = document.getElementById('lcCallToneBox');
    const heading = document.getElementById('lcToneModalHeading');
    const sel = document.getElementById('lcMsgToneSel');

    if (cat === 'call') {
        heading.innerText = '📞 Call Ringtone';
        msgBox.style.display = 'none';
        callBox.style.display = 'block';
    } else {
        msgBox.style.display = 'block';
        callBox.style.display = 'none';
        if (cat === 'group') {
            heading.innerText = '👥 Group Notification Tone';
            sel.value = localStorage.getItem('lc_group_tone') || 'chime';
        } else if (cat === 'status') {
            heading.innerText = '⭕ Status Notification Tone';
            sel.value = localStorage.getItem('lc_status_tone') || 'droplet';
        } else {
            heading.innerText = '💬 Message Notification Tone';
            sel.value = localStorage.getItem('lc_msg_tone') || 'bubble';
        }
    }
    modal.style.display = 'flex';
}

function onLcCategoryToneChange(val) {
    if (lcActiveToneCategory === 'group') {
        localStorage.setItem('lc_group_tone', val);
    } else if (lcActiveToneCategory === 'status') {
        localStorage.setItem('lc_status_tone', val);
    } else {
        localStorage.setItem('lc_msg_tone', val);
        localStorage.setItem('lc_msgtone', val);
    }
    syncLcNotifLabels();
    if (val !== 'none') playLcMessageTone(val);
}

function syncLcNotifLabels() {
    const toggleKeys = ['conv_tones', 'reminders', 'msg_priority', 'msg_reaction', 'group_priority', 'group_reaction', 'status_priority', 'status_reaction', 'app_badge'];
    toggleKeys.forEach(k => {
        const chk = document.getElementById('chk_' + k);
        const saved = localStorage.getItem('lc_notif_' + k);
        if (chk) chk.checked = (saved === null) ? true : (saved === '1');
    });

    const radioKeys = ['msg_vibrate', 'msg_light', 'group_vibrate', 'group_light', 'call_vibrate', 'status_vibrate'];
    radioKeys.forEach(k => {
        const lbl = document.getElementById('lbl_' + k);
        if (lbl) lbl.innerText = localStorage.getItem('lc_notif_' + k) || (k.includes('light') ? 'White' : 'Default');
    });

    const msgSel = document.getElementById('lcMsgToneSel');
    const callSel = document.getElementById('lcCallToneSel');
    const getOptText = (sel, val) => {
        if (!sel) return val;
        const opt = Array.from(sel.options).find(o => o.value === val);
        return opt ? opt.text : val;
    };

    const mTone = localStorage.getItem('lc_msg_tone') || 'bubble';
    const gTone = localStorage.getItem('lc_group_tone') || 'chime';
    const sTone = localStorage.getItem('lc_status_tone') || 'droplet';
    const cTone = localStorage.getItem('lc_call_tone') || localStorage.getItem('lc_ringtone') || 'mobile_default';

    if (document.getElementById('lbl_msg_tone')) document.getElementById('lbl_msg_tone').innerText = getOptText(msgSel, mTone);
    if (document.getElementById('lbl_group_tone')) document.getElementById('lbl_group_tone').innerText = getOptText(msgSel, gTone);
    if (document.getElementById('lbl_status_tone')) document.getElementById('lbl_status_tone').innerText = getOptText(msgSel, sTone);
    if (document.getElementById('lbl_call_tone')) document.getElementById('lbl_call_tone').innerText = getOptText(callSel, cTone);
}
function resetLcNotificationSettings() {
    if (!confirm('Reset all notification settings to default?')) return;
    Object.keys(localStorage).forEach(k => {
        if (k.startsWith('lc_notif_') || k.includes('_tone') || k === 'lc_ringtone' || k === 'lc_msgtone') {
            localStorage.removeItem(k);
        }
    });
    syncLcNotifLabels();
}

function triggerLcCustomVibrate(key) {
    const mode = localStorage.getItem('lc_notif_' + key) || 'Default';
    if (mode === 'Off' || !navigator.vibrate) return;
    if (mode === 'Short') navigator.vibrate(90);
    else if (mode === 'Long') navigator.vibrate(450);
    else navigator.vibrate(Array.of(150, 70, 150));
}

function getLcAudioCtx() {
    if (!lcAudioEngine) {
        const AC = window.AudioContext || window.webkitAudioContext;
        if (AC) lcAudioEngine = new AC();
    }
    if (lcAudioEngine && lcAudioEngine.state === 'suspended') {
        lcAudioEngine.resume().catch(() => {});
    }
    return lcAudioEngine;
}

document.addEventListener('touchstart', () => getLcAudioCtx(), { once: true, passive: true });
document.addEventListener('click', () => getLcAudioCtx(), { once: true, passive: true });

function playLcMessageTone(customTone) {
    if (localStorage.getItem('lc_notif_conv_tones') === '0' && !customTone) return;
    const tone = customTone || localStorage.getItem('lc_msg_tone') || 'bubble';
    if (tone === 'none') return;
    triggerLcCustomVibrate('msg_vibrate');

    const ctx = getLcAudioCtx();
    if (!ctx) return;
    const now = ctx.currentTime;
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();

    if (tone === 'chime') {
        osc.type = 'sine';
        osc.frequency.setValueAtTime(880, now);
        osc.frequency.setValueAtTime(1318, now + 0.12);
        gain.gain.setValueAtTime(0.45, now);
        gain.gain.exponentialRampToValueAtTime(0.01, now + 0.45);
        osc.connect(gain); gain.connect(ctx.destination);
        osc.start(now); osc.stop(now + 0.45);
    } else if (tone === 'droplet' || tone === 'drop') {
        osc.type = 'sine';
        osc.frequency.setValueAtTime(420, now);
        osc.frequency.exponentialRampToValueAtTime(980, now + 0.22);
        gain.gain.setValueAtTime(0.45, now);
        gain.gain.exponentialRampToValueAtTime(0.01, now + 0.26);
        osc.connect(gain); gain.connect(ctx.destination);
        osc.start(now); osc.stop(now + 0.26);
    } else {
        osc.type = 'sine';
        osc.frequency.setValueAtTime(660, now);
        osc.frequency.setValueAtTime(990, now + 0.09);
        gain.gain.setValueAtTime(0.45, now);
        gain.gain.exponentialRampToValueAtTime(0.01, now + 0.3);
        osc.connect(gain); gain.connect(ctx.destination);
        osc.start(now); osc.stop(now + 0.3);
    }
}

function playLcCallRingtone(isTest = false) {
    const sel = document.getElementById('lcCallToneSel');
    const tone = (sel && sel.value) ? sel.value : (localStorage.getItem('lc_ringtone') || localStorage.getItem('lc_call_tone') || 'mobile_default');
    localStorage.setItem('lc_ringtone', tone);
    localStorage.setItem('lc_call_tone', tone);
    triggerLcCustomVibrate('call_vibrate');

    if (tone === 'mobile_default') {
        if (window.LeafNativeRingtone && typeof window.LeafNativeRingtone.playDefaultRingtone === 'function') {
            window.LeafNativeRingtone.playDefaultRingtone();
            if (isTest) {
                setTimeout(() => {
                    if (typeof stopLcRingtone === 'function') stopLcRingtone();
                    else if (window.LeafNativeRingtone.stopDefaultRingtone) window.LeafNativeRingtone.stopDefaultRingtone();
                }, 3000);
            }
            return;
        }
    }
    if (typeof window.playLcRingtone === 'function') {
        window.playLcRingtone(tone, isTest);
    }
}

async function requestLcWakeNotifications() {
    if (!('Notification' in window)) {
        alert('Notifications not supported in this browser.');
        return;
    }
    const perm = await Notification.requestPermission();
    const btn = document.getElementById('lcNotifPermBtn');
    if (perm === 'granted') {
        if (btn) {
            btn.style.background = '#d1fae5';
            btn.style.color = '#065f46';
            btn.innerText = '✅ Lock-Screen Wakeup & Sound Enabled!';
        }
        playLcMessageTone();
    } else {
        alert('Please allow Notifications in your browser/phone Settings.');
    }
}

async function showSystemWakeNotification(title, body, url, isCall) {
    if (!('Notification' in window) || Notification.permission !== 'granted') return;
    try {
        const reg = await navigator.serviceWorker.getRegistration();
        const opts = {
            body: body,
            icon: '/leafchat_logo.png',
            badge: '/leafchat_logo.png',
            vibrate: isCall ? Array.of(500, 200, 500, 200, 500) : Array.of(200, 100, 200),
            tag: isCall ? 'leafchat-call' : 'leafchat-msg',
            renotify: true,
            requireInteraction: isCall,
            silent: false,
            data: { url: url }
        };
        if (reg && reg.showNotification) {
            await reg.showNotification(title, opts);
        } else {
            new Notification(title, opts);
        }
    } catch (e) {}
}

(function startLcAlertWatcher() {
    syncLcNotifLabels();
    if ('Notification' in window && Notification.permission === 'granted') {
        const btn = document.getElementById('lcNotifPermBtn');
        if (btn) {
            btn.style.background = '#d1fae5';
            btn.style.color = '#065f46';
            btn.innerText = '✅ Lock-Screen Wakeup & Sound Active';
        }
    }

    setInterval(() => {
        fetch('check_incoming_call.php')
            .then(r => r.json())
            .then(data => {
                if (data && data.has_call) {
                    playLcCallRingtone();
                    if (lcLastCallId !== data.call_id) {
                        lcLastCallId = data.call_id;
                        showSystemWakeNotification(
                            '📞 Incoming ' + (data.call_type || 'Voice') + ' Call',
                            (data.caller_name || 'Someone') + ' is calling you on CalyxChat',
                            'call_screen.php?user_id=' + data.caller_id + '&type=' + data.call_type + '&call_id=' + data.call_id + '&answer=1',
                            true
                        );
                    }
                } else {
                    lcLastCallId = 0;
                }
            }).catch(() => {});

        fetch('check_unread_count.php')
            .then(r => r.json())
            .then(d => {
                if (!d || typeof d.unread === 'undefined') return;
                const count = parseInt(d.unread, 10);
                if (lcLastKnownUnread !== null && count > lcLastKnownUnread) {
                    playLcMessageTone();
                    if (localStorage.getItem('lc_notif_msg_priority') !== '0') {
                        showSystemWakeNotification(
                            '💬 New CalyxChat Message',
                            d.last_sender ? ('New message from ' + d.last_sender) : ('You have ' + count + ' unread message(s)'),
                            d.last_sender_id ? ('chat.php?chat_with=' + d.last_sender_id) : 'index.php',
                            false
                        );
                    }
                }
                lcLastKnownUnread = count;
            }).catch(() => {});
    }, 2500);
})();
</script>
