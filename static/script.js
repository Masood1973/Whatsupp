let active = null, lastU = 0, lastM = 0, ctx = null, usersData = [], curFilter = 'all';
let favs = JSON.parse(localStorage.getItem('favs') || '[]');
let recorder = null, audioChunks = [], isRec = false;

function fmtTime(ts) {
    return new Date(ts).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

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

function toggleBtn() {
    let hasTxt = document.getElementById('minput').value.trim().length > 0;
    document.getElementById('mic-btn').style.display = hasTxt ? 'none' : 'flex';
    document.getElementById('send-btn').style.display = hasTxt ? 'flex' : 'none';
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
                <small style="color:#777">${fmtTime(x.ts)}</small>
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
                <small style="color:#777">${fmtTime(x.ts)}</small>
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
    document.getElementById('add-mem-btn').style.display = u.startsWith('Comm: ') ? 'inline-block' : 'none';
    function loadComms(){
  fetch('/api/communities').then(r=>r.json()).then(c=>{
    comms = c;
    document.getElementById('comm-list').innerHTML = comms.length ? comms.map(x=>`<div class="user-item" onclick="openChat('Comm: ${x}')"><span>👥 <b>${x}</b></span><span style="color:#25D366">Open ›</span></div>`).join('') : '<p style="color:#777">Koi community nahi hai.</p>';
  });
}
function inviteMember(){
  let cname = active.replace('Comm: ', '');
  let u = prompt('Kis user ko "' + cname + '" mein add karna hai? (Username likhein):');
  if(u && u.trim()){
    fetch('/api/communities', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({action:'add_member', name:cname, member:u.trim()})})
      .then(()=>{ toast('✅ ' + u.trim() + ' ko community mein add kar diya!'); });
  }
}

    loadMsgs();
}

function back() {
    active = null;
    document.getElementById('chat-box').style.display = 'none';
    document.getElementById('home').style.display = 'flex';
    loadUsers();
}
function saveChat(){
  if(!active) return;
  fetch('/api/messages/' + active).then(r => r.json()).then(m => {
    let txt = m.map(x => x.sender + ': ' + (x.text || '(' + x.msg_type + ')')).join('\n');
    let a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob(new Array(txt || 'Empty chat'), {type: 'text/plain'}));
    a.download = active.replace('Comm: ', '') + '_chat.txt';
    a.click();
    toast('💾 Chat file save ho gayi!');
  });
}

function clearChat(){
  if(!active || !confirm('Kya aap waqai poori chat clear karna chahte hain?')) return;
  fetch('/api/clear/' + active, {method: 'POST'}).then(() => {
    lastM = -1;
    loadMsgs();
    toast('🗑️ Chat clear ho gayi!');
  });
}

function renderMsgBody(x) {
    if (x.msg_type === 'image') {
        return `<img src="${x.file_data}" style="max-width:200px;border-radius:6px;display:block"><a class="dl-btn" href="${x.file_data}" download="${x.file_name || 'photo.png'}">⬇ Download Photo</a>`;
    }
    if (x.msg_type === 'audio') {
        return `<audio controls src="${x.file_data}" style="max-width:210px;height:36px"></audio>`;
    }
    if (x.msg_type === 'file') {
        return `<div>📄 <b>${x.file_name}</b></div><a class="dl-btn" href="${x.file_data}" download="${x.file_name}">⬇ Download File</a>`;
    }
    return x.text;
}

function loadMsgs() {
    if (!active) { loadUsers(); loadStatus(); return; }
    fetch('/api/messages/' + active).then(r => r.json()).then(m => {
        if (m.length > lastM && lastM > 0 && m[m.length - 1].sender !== ME) ding();
        if (m.length !== lastM) {
            lastM = m.length;
            let box = document.getElementById('messages');
            box.innerHTML = m.map(x => {
                let ticks = x.sender === ME ? `<span class="tick ${x.seen ? 'seen' : ''}">✓✓</span>` : '';
                return `<div class="msg ${x.sender === ME ? 'me' : 'other'}">${renderMsgBody(x)}${ticks}</div>`;
            }).join('');
            box.scrollTop = box.scrollHeight;
        }
    });
}

function send() {
    let i = document.getElementById('minput');
    if (!i.value.trim() || !active) return;
    fetch('/api/messages/' + active, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ text: i.value, type: 'text' })
    }).then(() => { i.value = ''; toggleBtn(); loadMsgs(); });
}

function sendFile(inp) {
    let f = inp.files[0];
    if (!f || !active) return;
    let reader = new FileReader();
    reader.onload = function(e) {
        let type = f.type.startsWith('image/') ? 'image' : 'file';
        fetch('/api/messages/' + active, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ type: type, file_data: e.target.result, file_name: f.name })
        }).then(() => { inp.value = ''; loadMsgs(); });
    };
    reader.readAsDataURL(f);
}

async function toggleRec() {
    let btn = document.getElementById('mic-btn');
    if (!isRec) {
        try {
            let stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            recorder = new MediaRecorder(stream);
            audioChunks = [];
            recorder.ondataavailable = e => audioChunks.push(e.data);
            recorder.onstop = () => {
                let blob = new Blob(audioChunks, { type: 'audio/webm' });
                let reader = new FileReader();
                reader.onload = e => {
                    fetch('/api/messages/' + active, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ type: 'audio', file_data: e.target.result, file_name: 'voice.webm' })
                    }).then(() => loadMsgs());
                };
                reader.readAsDataURL(blob);
                stream.getTracks().forEach(t => t.stop());
            };
            recorder.start();
            isRec = true;
            btn.style.background = '#ef4444';
            btn.innerText = '⏹';
        } catch (err) {
            alert('Mic permission allow karein!');
        }
    } else {
        recorder.stop();
        isRec = false;
        btn.style.background = '#25D366';
        btn.innerText = '🎤';
    }
}

if ('serviceWorker' in navigator) { navigator.serviceWorker.register('/sw.js'); }
setInterval(loadMsgs, 3000);
loadUsers();
loadStatus();
