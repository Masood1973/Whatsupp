let active = null, lastU = 0, lastM = 0, ctx = null, usersData = new Array(), curFilter = 'all';
let favs = JSON.parse(localStorage.getItem('favs') || '[]');
let comms = JSON.parse(localStorage.getItem('comms') || '["Whatsup Official Community"]');
let capturedPhoto = null;

function fmtTime(ts) {
    return new Date(ts).toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
}

function handleBodyClick(e) {
    unlock();
    let menu = document.getElementById('top-menu');
    if (menu && !e.target.closest('.top-icons') && !e.target.closest('#top-menu')) {
        menu.style.display = 'none';
    }
}

function toggleMenu(e) {
    e.stopPropagation();
    let m = document.getElementById('top-menu');
    m.style.display = m.style.display === 'block' ? 'none' : 'block';
}

function menuAction(name) {
    document.getElementById('top-menu').style.display = 'none';
    if (name === 'New community') {
        let c = prompt('Nayi Community ka naam likhein:');
        if (c && c.trim()) {
            comms.push(c.trim());
            localStorage.setItem('comms', JSON.stringify(comms));
            renderComms();
            toast('✅ Community ban gayi!');
        }
    } else if (name === 'Read all') {
        usersData.forEach(u => { if (u.unread > 0) fetch('/api/messages/' + u.username); });
        setTimeout(loadUsers, 500);
        toast('✓✓ Tamam messages read mark ho gaye');
    } else if (name === 'Starred') {
        setFilter('fav', document.querySelectorAll('.chip').item(1));
    } else if (name === 'New group') {
        let g = prompt('Group ka naam likhein:');
        if (g && g.trim()) openChat('Group: ' + g.trim());
    } else {
        toast('📌 ' + name + ' open ho gaya');
    }
}

function openCamera() {
    document.getElementById('cam-inp').click();
}

function previewCam(inp) {
    let f = inp.files.item(0);
    if (!f) return;
    let reader = new FileReader();
    reader.onload = function(e) {
        capturedPhoto = e.target.result;
        document.getElementById('cam-preview').src = capturedPhoto;
        let sel = document.getElementById('cam-user');
        sel.innerHTML = usersData.length ? usersData.map(u => `<option value="${u.username}">${u.username}</option>`).join('') : '<option value="">Koi user nahi</option>';
        document.getElementById('cam-modal').style.display = 'flex';
    };
    reader.readAsDataURL(f);
}

function sendCamPhoto() {
    let target = document.getElementById('cam-user').value;
    if (!target || !capturedPhoto) return;
    fetch('/api/messages/' + target, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ type: 'image', file_data: capturedPhoto, file_name: 'camera_photo.jpg' })
    }).then(() => {
        document.getElementById('cam-modal').style.display = 'none';
        document.getElementById('cam-inp').value = '';
        openChat(target);
    });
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
    if (navigator.vibrate) navigator.vibrate(200);
}

function toast(t) {
    let e = document.getElementById('toast');
    e.innerText = t; e.style.display = 'block';
    ding();
    setTimeout(() => { e.style.display = 'none'; }, 3500);
}

function switchTab(t, el) {
    new Array('chats', 'updates', 'communities', 'calls').forEach(x => {
        document.getElementById('tab-' + x).style.display = x === t ? (x === 'chats' ? 'flex' : 'block') : 'none';
    });
    document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
    el.classList.add('active');
    if (t === 'updates') loadStatus();
    if (t === 'communities') renderComms();
    if (t === 'calls') loadCalls();
}
