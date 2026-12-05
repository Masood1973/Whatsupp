let active = null, lastU = 0, lastM = 0, ctx = null, usersData = [], curFilter = 'all';
let favs = JSON.parse(localStorage.getItem('favs') || '[]');

function unlock() {
    if (!ctx) ctx = new (window.AudioContext || window.webkitAudioContext)();
    if (ctx.state === 'suspended') ctx.resume();
}

function ding() {
    try {
        unlock();
        let o = ctx.createOscillator(), g = ctx.createGain();
        o.frequency.setValueAtTime(900, ctx.currentTime);
        o.frequency.exponentialRampToValueAtTime(1350, ctx.currentTime + 0.15);
        g.gain.setValueAtTime(0.3, ctx.currentTime);
        g.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);
        o.connect(g); g.connect(ctx.destination);
        o.start(); o.stop(ctx.currentTime + 0.3);
    } catch (e) {}
    if (navigator.vibrate) navigator.vibrate([200, 100, 200]);
}

function toast(t) {
    let e = document.getElementById('toast');
    e.innerText = t; e.style.display = 'block';
    ding();
    setTimeout(() => { e.style.display = 'none'; }, 3500);
}

function switchTab(t, el) {
    ['chats', 'updates', 'calls'].forEach(x => {
        document.getElementById('tab-' + x).style.display = x === t ? (x === 'chats' ? 'flex' : 'block') : 'none';
    });
    document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
    el.classList.add('active');
    if (t === 'updates') loadStatus();
    if (t === 'calls') loadCalls();
}

function setFilter(f, el) {
    curFilter = f;
    document.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
    el.classList.add('active');
    renderUsers();
}

function toggleFav(e, u) {
    e.stopPropagation();
    favs = favs.includes(u) ? favs.filter(x => x !== u) : [...favs, u];
    localStorage.setItem('favs', JSON.stringify(favs));
    renderUsers();
}

function renderUsers() {
    let list = usersData;
    if (curFilter === 'fav') list = list.filter(x => favs.includes(x.username));
    if (curFilter === 'unread') list = list.filter(x => x.unread > 0);
    document.getElementById('user-list').innerHTML = list.length ? list.map(x => `
        <div class="user-item" onclick="openChat('${x.username}')">
            <span>👤 <b>${x.username}</b></span>
            <div>
                <span onclick="toggleFav(event,'${x.username}')" style="font-size:18px;margin-right:8px">${favs.includes(x.username) ? '⭐' : '☆'}</span>
                ${x.unread ? `<span class="badge">${x.unread}</span>` : ''}
            </div>
        </div>`).join('') : '<p style="text-align:center;color:#777;margin-top:40px">Koi user nahi mila.</p>';
}

function loadUsers() {
    fetch('/api/users').then(r => r.json()).then(u => {
        usersData = u;
        let tot = u.reduce((s, x) => s + x.unread, 0);
        if (tot > lastU) toast('📩 Naya message aaya hai!');
        lastU = tot;
        document.getElementById('unread-chip').innerText = tot ? `(${tot})` : '';
        renderUsers();
    });
}

function loadStatus() {
    fetch('/api/status').then(r => r.json()).then(s => {
        let sb = document.getElementById('st-badge');
        sb.style.display = s.length ? 'inline' : 'none';
        sb.innerText = s.length;
        document.getElementById('status-list').innerHTML = s.length ? s.map(x => `
            <div class="user-item">
                <div><b>⭕ ${x.username}</b><div style="font-size:14px;margin-top:4px">${x.text}</div></div>
                <small style="color:#777">${x.time}</small>
            </div>`).join('') : '<p style="color:#777">Abhi koi status nahi hai.</p>';
    });
}

function postStatus() {
    let i = document.getElementById('st-input');
    if (!i.value.trim()) return;
    fetch('/api/status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ text: i.value })
    }).then(() => { i.value = ''; loadStatus(); });
}

function loadCalls() {
    document.getElementById('call-users').innerHTML = usersData.map(x => `
        <div class="user-item">
            <span>👤 <b>${x.username}</b></span>
            <div>
                <button onclick="makeCall('${x.username}','Audio')" style="background:#25D366;color:#fff;border:none;padding:6px 12px;border-radius:14px;margin-right:6px">📞 Audio</button>
                <button onclick="makeCall('${x.username}','Video')" style="background:#128C7E;color:#fff;border:none;padding:6px 12px;border-radius:14px">📹 Video</button>
            </div>
        </div>`).join('');
    fetch('/api/calls').then(r => r.json()).then(c => {
        document.getElementById('call-logs').innerHTML = c.map(x => `
            <div class="user-item">
                <span>${x.call_type === 'Video' ? '📹' : '📞'} ${x.caller === ME ? 'Outgoing: ' + x.receiver : 'Incoming: ' + x.caller}</span>
                <small style="color:#777">${x.time}</small>
            </div>`).join('');
    });
}

function makeCall(u, t) {
    document.getElementById('calling-name').innerText = t + ' Calling ' + u + '...';
    document.getElementById('call-modal').style.display = 'flex';
    ding();
    fetch('/api/calls', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ to: u, type: t })
    });
}

function startChat() {
    let u = document.getElementById('new-u').value.trim();
    if (u) { document.getElementById('modal').style.display = 'none'; openChat(u); }
}

function openChat(u) {
    active = u; lastM = 0;
    document.getElementById('home').style.display = 'none';
    document.getElementById('chat-box').style.display = 'flex';
    document.getElementById('ctitle').innerText = u;
    loadMsgs();
}

function back() {
    active = null;
    document.getElementById('chat-box').style.display = 'none';
    document.getElementById('home').style.display = 'flex';
    loadUsers();
}

function loadMsgs() {
    if (!active) { loadUsers(); loadStatus(); return; }
    fetch('/api/messages/' + active).then(r => r.json()).then(m => {
        if (m.length > lastM && lastM > 0 && m[m.length - 1].sender !== ME) ding();
        lastM = m.length;
        document.getElementById('messages').innerHTML = m.map(x => {
            let ticks = x.sender === ME ? `<span class="tick ${x.seen ? 'seen' : ''}">✓✓</span>` : '';
            return `<div class="msg ${x.sender === ME ? 'me' : 'other'}">${x.text}${ticks}</div>`;
        }).join('');
    });
}

function send() {
    let i = document.getElementById('minput');
    if (!i.value.trim() || !active) return;
    fetch('/api/messages/' + active, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ text: i.value })
    }).then(() => { i.value = ''; loadMsgs(); });
}

setInterval(loadMsgs, 3000);
loadUsers();
loadStatus();
if ('serviceWorker' in navigator) { navigator.serviceWorker.register('/sw.js'); }
