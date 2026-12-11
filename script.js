const SUPABASE_URL = "https://ifkmvaeswrvefdlyvgdf.supabase.co";
const SUPABASE_ANON_KEY = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Imlma212YWVzd3J2ZWZkbHl2Z2RmIiwicm9sZSI6ImFub24iLCJpYXQiOjE3OTY3ODc1MTEsImV4cCI6MjExMjM2MzUxMX0.qpGS9el7Um99NUjRkodPWAq8d-ucymmJOlZx01mRYyc";

let sb = null;
function initSupabase(cb) {
  if (sb) return cb();
  if (window.supabase) { sb = window.supabase.createClient(SUPABASE_URL, SUPABASE_ANON_KEY); return cb(); }
  const s = document.createElement('script');
  s.src = "https://unpkg.com" + "@supabase/supabase-js@2";
  s.onload = () => { sb = window.supabase.createClient(SUPABASE_URL, SUPABASE_ANON_KEY); cb(); };
  s.onerror = () => showAlert("Internet ya Supabase CDN load nahi hua!");
  document.head.appendChild(s);
}

let ME = localStorage.getItem("whatsup_user") || "";
let active = null, lastM = 0, usersData = [], curFilter = 'all';
let favs = JSON.parse(localStorage.getItem('favs') || '[]');
let comms = JSON.parse(localStorage.getItem('comms') || '["Whatsup Official Community"]');

window.onload = () => { initSupabase(() => { if (ME) initApp(); }); };

function showAlert(msg, isErr = true) {
  const el = document.getElementById("auth-alert");
  el.className = isErr ? "err-alert" : "msg-alert";
  el.innerText = msg;
  el.style.display = "block";
}

function showAuthTab(t) {
  document.getElementById('form-in').style.display = t === 'in' ? 'block' : 'none';
  document.getElementById('form-up').style.display = t === 'up' ? 'block' : 'none';
  document.querySelectorAll('.tab')[0].classList.toggle('active', t === 'in');
  document.querySelectorAll('.tab')[1].classList.toggle('active', t === 'up');
}

function handleSignUp(e) {
  e.preventDefault();
  initSupabase(async () => {
    const name = document.getElementById('up-name').value.trim();
    const email = document.getElementById('up-email').value.trim();
    const phone = document.getElementById('up-phone').value.trim();
    const username = document.getElementById('up-u').value.trim();
    const password = document.getElementById('up-p').value.trim();

    const { error } = await sb.from('users_v2').insert([{ name, email, phone, username, password }]);
    if (error) { showAlert("Error: " + error.message); return; }
    ME = username;
    localStorage.setItem("whatsup_user", ME);
    initApp();
  });
}

function handleSignIn(e) {
  e.preventDefault();
  initSupabase(async () => {
    const u = document.getElementById('in-u').value.trim();
    const p = document.getElementById('in-p').value.trim();

    const { data, error } = await sb.from('users_v2')
      .select('*')
      .or(`username.eq.${u},phone.eq.${u}`)
      .eq('password', p)
      .maybeSingle();

    if (error) { showAlert("Error: " + error.message); return; }
    if (!data) { showAlert("Username ya Password ghalat hai!"); return; }
    ME = data.username;
    localStorage.setItem("whatsup_user", ME);
    initApp();
  });
}

function logout() { localStorage.removeItem("whatsup_user"); location.reload(); }

function initApp() {
  document.getElementById('auth-screen').style.display = 'none';
  document.getElementById('home').style.display = 'flex';
  document.getElementById('me-label').innerText = ME;
  loadUsers(); loadStatus(); renderComms();
  setInterval(() => { active ? loadMsgs() : loadUsers(); }, 3000);
}

function toast(t) {
  let e = document.getElementById('toast');
  e.innerText = t; e.style.display = 'block';
  setTimeout(() => { e.style.display = 'none'; }, 3000);
}

function handleBodyClick(e) {
  let m = document.getElementById('top-menu');
  if (m && !e.target.closest('.top-icons') && !e.target.closest('#top-menu')) m.style.display = 'none';
}

function toggleMenu(e) {
  e.stopPropagation();
  let m = document.getElementById('top-menu');
  m.style.display = m.style.display === 'block' ? 'none' : 'block';
}

function switchTab(t, el) {
  ['chats', 'updates', 'communities'].forEach(x => {
    document.getElementById('tab-' + x).style.display = x === t ? (x === 'chats' ? 'flex' : 'block') : 'none';
  });
  document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
  el.classList.add('active');
  if (t === 'updates') loadStatus();
  if (t === 'communities') renderComms();
}

function setFilter(f, el) {
  curFilter = f;
  document.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
  if (el) el.classList.add('active');
  renderUsers();
}

function toggleFav(e, u) {
  e.stopPropagation();
  favs = favs.includes(u) ? favs.filter(x => x !== u) : favs.concat(u);
  localStorage.setItem('favs', JSON.stringify(favs));
  renderUsers();
}

async function loadUsers() {
  const { data: contacts } = await sb.from('contacts').select('contact').eq('owner', ME);
  const { data: unreadMsgs } = await sb.from('messages').select('sender').eq('receiver', ME).eq('seen', false);

  const contactSet = new Set((contacts || []).map(c => c.contact));
  const unreadMap = {};
  (unreadMsgs || []).forEach(m => {
    contactSet.add(m.sender);
    unreadMap[m.sender] = (unreadMap[m.sender] || 0) + 1;
  });

  usersData = Array.from(contactSet).filter(u => u !== ME).map(u => ({ username: u, unread: unreadMap[u] || 0 }));
  let tot = usersData.reduce((s, x) => s + x.unread, 0);
  document.getElementById('unread-chip').innerText = tot ? `(${tot})` : '';
  renderUsers();
}

function renderUsers() {
  let q = (document.getElementById('search-inp').value || '').toLowerCase();
  if (curFilter === 'comm') {
    document.getElementById('user-list').innerHTML = comms.map(c => `<div class="user-item" onclick="openChat('Comm: ${c}')"><span>👥 <b>${c}</b></span></div>`).join('');
    return;
  }
  let list = usersData.filter(x => x.username.toLowerCase().includes(q));
  if (curFilter === 'fav') list = list.filter(x => favs.includes(x.username));
  if (curFilter === 'unread') list = list.filter(x => x.unread > 0);

  document.getElementById('user-list').innerHTML = list.length
    ? list.map(x => `<div class="user-item" onclick="openChat('${x.username}')"><span>👤 <b>${x.username}</b></span><div><span onclick="toggleFav(event,'${x.username}')" style="font-size:18px;margin-right:8px">${favs.includes(x.username) ? '⭐' : '☆'}</span>${x.unread ? `<span class="badge">${x.unread}</span>` : ''}</div></div>`).join('')
    : '<p style="text-align:center;color:#777;margin-top:40px">Koi contact nahi. + daba kar chat shuru karein.</p>';
}

async function startChat() {
  let u = document.getElementById('new-u').value.trim();
  if (!u || u === ME) return;
  await sb.from('contacts').upsert([{ owner: ME, contact: u }]);
  document.getElementById('modal').style.display = 'none';
  document.getElementById('new-u').value = '';
  loadUsers(); openChat(u);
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

function renderMsgBody(x) {
  if (x.msg_type === 'image') return `<img src="${x.file_data}" style="max-width:200px;border-radius:6px;display:block">`;
  if (x.msg_type === 'audio') return `<audio controls src="${x.file_data}" style="max-width:210px;height:36px"></audio>`;
  if (x.msg_type === 'file') return `<div>📄 <b>${x.file_name}</b></div><a href="${x.file_data}" download="${x.file_name}">⬇ Download</a>`;
  return x.text;
}

async function loadMsgs() {
  if (!active) return;
  let query;
  if (active.startsWith("Comm: ")) {
    query = sb.from('messages').select('*').eq('receiver', active).order('id', { ascending: true }).limit(200);
  } else {
    await sb.from('messages').update({ seen: true }).eq('sender', active).eq('receiver', ME).eq('seen', false);
    query = sb.from('messages').select('*').or(`and(sender.eq.${ME},receiver.eq.${active}),and(sender.eq.${active},receiver.eq.${ME})`).order('id', { ascending: true }).limit(200);
  }

  const { data: m } = await query;
  if (!m) return;

  if (m.length !== lastM) {
    lastM = m.length;
    let b = document.getElementById('messages');
    b.innerHTML = m.map(x => `<div class="msg ${x.sender === ME ? 'me' : 'other'}">${active.startsWith("Comm: ") && x.sender !== ME ? `<div style="font-size:11px;color:#075E54;font-weight:bold">${x.sender}</div>` : ''}${renderMsgBody(x)}${x.sender === ME ? `<span class="tick ${x.seen ? 'seen' : ''}">✓✓</span>` : ''}</div>`).join('');
    b.scrollTop = b.scrollHeight;
  }
}

function toggleBtn() {
  let h = document.getElementById('minput').value.trim().length > 0;
  document.getElementById('mic-btn').style.display = h ? 'none' : 'flex';
  document.getElementById('send-btn').style.display = h ? 'flex' : 'none';
}

async function send() {
  let i = document.getElementById('minput');
  let txt = i.value.trim();
  if (!txt || !active) return;
  i.value = ''; toggleBtn();
  await sb.from('messages').insert([{ sender: ME, receiver: active, msg_type: 'text', text: txt }]);
  if (!active.startsWith("Comm: ")) {
    await sb.from('contacts').upsert([{ owner: active, contact: ME }]);
  }
  loadMsgs();
}
