<!-- CalyxChat Polyphonic Ringtones & Message Tones Engine -->
<div id="tonePickerModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.55); z-index:999999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#ffffff; color:#111b21; width:100%; max-width:390px; border-radius:20px; padding:20px; box-shadow:0 12px 32px rgba(0,0,0,0.28); max-height:85vh; overflow-y:auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; border-bottom:1px solid #f0f2f5; padding-bottom:10px;">
            <strong style="font-size:18px;">🔔 CalyxChat Sound Studio</strong>
            <button type="button" onclick="stopLcRingtone(); document.getElementById('tonePickerModal').style.display='none';" style="background:none; border:none; font-size:20px; cursor:pointer; color:#54656f;">✕</button>
        </div>

        <div style="font-size:13px; font-weight:700; color:#008069; margin-bottom:8px; text-transform:uppercase;">📞 Call Ringtones (12)</div>
        <div id="ringtoneList" style="display:flex; flex-direction:column; gap:8px; margin-bottom:18px;"></div>

        <div style="font-size:13px; font-weight:700; color:#008069; margin-bottom:8px; text-transform:uppercase;">💬 Message Tones (10)</div>
        <div id="msgtoneList" style="display:flex; flex-direction:column; gap:8px; margin-bottom:16px;"></div>

        <button type="button" onclick="stopLcRingtone(); document.getElementById('tonePickerModal').style.display='none';" style="width:100%; background:#10B981; color:#fff; border:none; padding:12px; border-radius:24px; font-weight:600; font-size:15px; cursor:pointer;">Save & Done</button>
    </div>
</div>

<script>
const LC_RINGTONES = [
    { id: 'mobile_default', name: '📱 Mobile Default Ringtone' },
    { id: 'marimba',        name: 'Marimba Breeze (Modern)' },
    { id: 'crystal',        name: 'CalyxChat Crystal' },
    { id: 'horizon',        name: 'Over the Horizon (Soft)' },
    { id: 'galaxy',         name: 'Galaxy Pulse' },
    { id: 'harp',           name: 'Morning Harp' },
    { id: 'arabic_oud',     name: 'Desert Oud Melody' },
    { id: 'piano_dawn',     name: 'Grand Piano Dawn' },
    { id: 'flute_zen',      name: 'Zen Bamboo Flute' },
    { id: 'nokia_retro',    name: 'Retro Classic Tune' },
    { id: 'digital_bell',   name: 'Digital Office Bell' },
    { id: 'classic',        name: 'Classic Double Ring' }
];

const LC_MSGTONES = [
    { id: 'bubble',     name: 'Pop Bubble' },
    { id: 'chime',      name: 'Double Chime' },
    { id: 'whistle',    name: 'CalyxChat Whistle' },
    { id: 'glass',      name: 'Crystal Glass' },
    { id: 'wood',       name: 'Soft Marimba Tap' },
    { id: 'droplet',    name: 'Water Droplet' },
    { id: 'note_ping',  name: 'Single Piano Ping' },
    { id: 'sparkle',    name: 'Magic Sparkle' },
    { id: 'pop_triple', name: 'Triple Soft Pop' },
    { id: 'trill',      name: 'Quick Trill' }
];

let lcAudioCtx = null;
function getLcAudioCtx() {
    if (!lcAudioCtx) {
        lcAudioCtx = new (window.AudioContext || window.webkitAudioContext)();
    }
    if (lcAudioCtx.state === 'suspended') lcAudioCtx.resume();
    return lcAudioCtx;
}

function playSynthNote(ctx, freq, startTime, duration, type = 'sine', volume = 0.25) {
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = type;
    osc.frequency.setValueAtTime(freq, startTime);

    gain.gain.setValueAtTime(0.001, startTime);
    gain.gain.exponentialRampToValueAtTime(volume, startTime + 0.02);
    gain.gain.exponentialRampToValueAtTime(0.001, startTime + duration);

    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start(startTime);
    osc.stop(startTime + duration + 0.02);
}

window.stopLcRingtone = function() {
    try {
        if (window.LeafNativeRingtone && typeof window.LeafNativeRingtone.stopDefaultRingtone === 'function') {
            window.LeafNativeRingtone.stopDefaultRingtone();
        }
    } catch (e) {}
};

window.playLcRingtone = function(forceId, isTest = false) {
    try {
        const tone = forceId || localStorage.getItem('lc_ringtone') || 'marimba';

        if (tone === 'mobile_default') {
            if (window.LeafNativeRingtone && typeof window.LeafNativeRingtone.playDefaultRingtone === 'function') {
                window.LeafNativeRingtone.playDefaultRingtone();
                if (isTest) {
                    setTimeout(() => stopLcRingtone(), 3000);
                }
            } else {
                const ctx = getLcAudioCtx();
                playSynthNote(ctx, 640, ctx.currentTime, 0.35, 'sine', 0.25);
            }
            return;
        }

        stopLcRingtone();

        const ctx = getLcAudioCtx();
        const now = ctx.currentTime;

        if (tone === 'marimba') {
            const notes = [523.25, 659.25, 783.99, 1046.50, 783.99, 1046.50];
            notes.forEach((f, i) => playSynthNote(ctx, f, now + i * 0.14, 0.22, 'triangle', 0.3));
        } else if (tone === 'crystal') {
            const notes = [587.33, 880.00, 739.99, 1174.66];
            notes.forEach((f, i) => playSynthNote(ctx, f, now + i * 0.18, 0.35, 'sine', 0.28));
        } else if (tone === 'horizon') {
            const notes = [392.00, 523.25, 659.25, 587.33, 783.99, 1046.50];
            notes.forEach((f, i) => playSynthNote(ctx, f, now + i * 0.18, 0.38, 'sine', 0.26));
        } else if (tone === 'galaxy') {
            const notes = [440, 554.37, 659.25, 880, 659.25, 880];
            notes.forEach((f, i) => playSynthNote(ctx, f, now + i * 0.12, 0.2, 'sine', 0.28));
        } else if (tone === 'harp') {
            const notes = [392.00, 493.88, 587.33, 783.99, 987.77];
            notes.forEach((f, i) => playSynthNote(ctx, f, now + i * 0.11, 0.4, 'triangle', 0.25));
        } else if (tone === 'arabic_oud') {
            const notes = [440.00, 466.16, 554.37, 587.33, 659.25, 587.33, 554.37, 440.00];
            notes.forEach((f, i) => playSynthNote(ctx, f, now + i * 0.15, 0.26, 'triangle', 0.28));
        } else if (tone === 'piano_dawn') {
            const notes = [261.63, 329.63, 392.00, 493.88, 523.25, 659.25];
            notes.forEach((f, i) => playSynthNote(ctx, f, now + i * 0.16, 0.45, 'sine', 0.28));
        } else if (tone === 'flute_zen') {
            const notes = [523.25, 587.33, 659.25, 783.99, 659.25];
            notes.forEach((f, i) => playSynthNote(ctx, f, now + i * 0.22, 0.45, 'sine', 0.24));
        } else if (tone === 'nokia_retro') {
            const notes = [659.25, 587.33, 369.99, 415.30, 554.37, 493.88, 293.66, 329.63, 493.88, 440.00];
            notes.forEach((f, i) => playSynthNote(ctx, f, now + i * 0.12, 0.16, 'triangle', 0.28));
        } else if (tone === 'digital_bell') {
            [987.77, 1318.51, 987.77, 1318.51].forEach((f, i) => playSynthNote(ctx, f, now + i * 0.13, 0.18, 'sine', 0.25));
        } else {
            playSynthNote(ctx, 640, now, 0.35, 'sine', 0.25);
            playSynthNote(ctx, 640, now + 0.45, 0.35, 'sine', 0.25);
        }
    } catch (e) {}
};
window.playLcMessageTone = function(forceId) {
    try {
        const ctx = getLcAudioCtx();
        const now = ctx.currentTime;
        const tone = forceId || localStorage.getItem('lc_msgtone') || 'bubble';

        if (tone === 'bubble') {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(420, now);
            osc.frequency.exponentialRampToValueAtTime(880, now + 0.12);
            gain.gain.setValueAtTime(0.25, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.15);
            osc.connect(gain); gain.connect(ctx.destination);
            osc.start(now); osc.stop(now + 0.16);
        } else if (tone === 'chime') {
            playSynthNote(ctx, 783.99, now, 0.18, 'sine', 0.25);
            playSynthNote(ctx, 1046.50, now + 0.11, 0.28, 'sine', 0.25);
        } else if (tone === 'whistle') {
            playSynthNote(ctx, 987.77, now, 0.10, 'sine', 0.24);
            playSynthNote(ctx, 1318.51, now + 0.09, 0.12, 'sine', 0.24);
            playSynthNote(ctx, 1567.98, now + 0.19, 0.22, 'sine', 0.24);
        } else if (tone === 'glass') {
            playSynthNote(ctx, 1318.51, now, 0.35, 'sine', 0.22);
        } else if (tone === 'wood') {
            playSynthNote(ctx, 587.33, now, 0.12, 'triangle', 0.32);
            playSynthNote(ctx, 880.00, now + 0.08, 0.14, 'triangle', 0.28);
        } else if (tone === 'droplet') {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(600, now);
            osc.frequency.exponentialRampToValueAtTime(1400, now + 0.09);
            gain.gain.setValueAtTime(0.28, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.12);
            osc.connect(gain); gain.connect(ctx.destination);
            osc.start(now); osc.stop(now + 0.13);
        } else if (tone === 'note_ping') {
            playSynthNote(ctx, 1046.50, now, 0.40, 'triangle', 0.28);
        } else if (tone === 'sparkle') {
            [1046.50, 1318.51, 1567.98, 2093.00].forEach((f, i) => playSynthNote(ctx, f, now + i * 0.05, 0.16, 'sine', 0.2));
        } else if (tone === 'pop_triple') {
            [659.25, 659.25, 880.00].forEach((f, i) => playSynthNote(ctx, f, now + i * 0.08, 0.09, 'triangle', 0.26));
        } else {
            [659.25, 783.99, 987.77].forEach((f, i) => playSynthNote(ctx, f, now + i * 0.07, 0.14, 'sine', 0.22));
        }
    } catch (e) {}
};

function renderTonePickerUI() {
    const savedRing = localStorage.getItem('lc_ringtone') || 'marimba';
    const savedMsg  = localStorage.getItem('lc_msgtone') || 'bubble';

    const rBox = document.getElementById('ringtoneList');
    const mBox = document.getElementById('msgtoneList');
    if (!rBox || !mBox) return;

    rBox.innerHTML = LC_RINGTONES.map(t => `<div onclick="localStorage.setItem('lc_ringtone','${t.id}'); playLcRingtone('${t.id}', true); renderTonePickerUI();" style="display:flex; justify-content:space-between; align-items:center; padding:10px 14px; border-radius:12px; cursor:pointer; background:${savedRing === t.id ? '#d8fdd2' : '#f5f6f6'}; font-weight:${savedRing === t.id ? '700' : '500'};"><span>${savedRing === t.id ? '✅ ' : '🎵 '}${t.name}</span><button type="button" style="background:#10B981; color:#fff; border:none; padding:4px 10px; border-radius:12px; font-size:12px; cursor:pointer;">▶ Test</button></div>`).join('');

    mBox.innerHTML = LC_MSGTONES.map(t => `<div onclick="localStorage.setItem('lc_msgtone','${t.id}'); playLcMessageTone('${t.id}'); renderTonePickerUI();" style="display:flex; justify-content:space-between; align-items:center; padding:10px 14px; border-radius:12px; cursor:pointer; background:${savedMsg === t.id ? '#d8fdd2' : '#f5f6f6'}; font-weight:${savedMsg === t.id ? '700' : '500'};"><span>${savedMsg === t.id ? '✅ ' : '🔔 '}${t.name}</span><button type="button" style="background:#10B981; color:#fff; border:none; padding:4px 10px; border-radius:12px; font-size:12px; cursor:pointer;">▶ Test</button></div>`).join('');
}
renderTonePickerUI();
document.addEventListener('DOMContentLoaded', renderTonePickerUI);
</script>
