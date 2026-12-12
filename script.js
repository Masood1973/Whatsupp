const PID = "ifkmvaeswrvefdlyvgdf";
const KEY = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Imlma212YWVzd3J2ZWZkbHl2Z2RmIiwicm9sZSI6ImFub24iLCJpYXQiOjE3OTY3ODc1MTEsImV4cCI6MjExMjM2MzUxMX0.qpGS9el7Um99NUjRkodPWAq8d-ucymmJOlZx01mRYyc";
const API = "https://" + PID + String.fromCharCode(46) + "supabase.co/rest/v1/";

let ME = localStorage.getItem("wu_me") || "";
let OTHER = "", curTab = 0, curFilter = "all", lastM = 0;
let usersData = new Array(), statusesData = new Array();
let favs = JSON.parse(localStorage.getItem("wu_favs") || "[]");
let comms = JSON.parse(localStorage.getItem("wu_comms") || '["Whatsup Official Community"]');
let callLogs = JSON.parse(localStorage.getItem("wu_calls") || "[]");
let recorder = null, audioChunks = new Array(), isRec = false;

const TAB_IDS = new Array("page-chats", "page-updates", "page-communities", "page-calls");
const TAB_TITLES = new Array("Whatsup", "Updates", "Communities", "Calls");

const MENUS = {
  0: new Array("New group", "New broadcast", "New community", "Broadcast lists", "Linked devices", "Starred", "Read all", "Events", "Settings", "Logout"),
  1: new Array("Create channel", "Status privacy", "Starred", "Ad preferences", "Events", "Settings"),
  2: new Array("New community", "Settings"),
  3: new Array("Clear call log", "New broadcast", "Schedule calls", "Settings")
};

async function db(path, method = "GET", body = null) {
  const r = await fetch(API + path, {
    method,
    headers: { "apikey": KEY, "Authorization": "Bearer " + KEY, "Content-Type": "application/json", "Prefer": "return=representation" },
    body: body ? JSON.stringify(body) : null
  });
  const txt = await r.text();
  const d = txt ? JSON.parse(txt) : null;
  if (!r.ok) throw new Error((d && d.message) || "HTTP " + r.status);
  return d;
}

function toast(t) {
  const el = document.getElementById("toast");
  el.innerText = t; el.style.display = "block";
  setTimeout(() => { el.style.display = "none"; }, 2800);
}

function msgBox(t, err = true) {
  const a = document.getElementById("auth-alert");
  a.className = err ? "err-alert" : "msg-alert";
  a.innerText = t; a.style.display = "block";
}

function showTab(t) {
  document.getElementById("form-in").style.display = t === "in" ? "block" : "none";
  document.getElementById("form-up").style.display = t === "up" ? "block" : "none";
  const tabs = document.querySelectorAll(".tab");
  tabs.item(0).classList.toggle("active", t === "in");
  tabs.item(1).classList.toggle("active", t === "up");
}

async function doSignUp(e) {
  e.preventDefault();
  msgBox("Creating account...", false);
  try {
    const u = document.getElementById("up-u").value.trim();
    await db("users_v2", "POST", new Array({
      name: document.getElementById("up-name").value.trim(),
      email: document.getElementById("up-email").value.trim(),
      phone: document.getElementById("up-phone").value.trim(),
      username: u,
      password: document.getElementById("up-p").value.trim()
    }));
    ME = u; localStorage.setItem("wu_me", ME); initApp();
  } catch (err) { msgBox("Error: " + err.message); }
}

async function doSignIn(e) {
  e.preventDefault();
  msgBox("Signing in...", false);
  try {
    const u = encodeURIComponent(document.getElementById("in-u").value.trim());
    const p = encodeURIComponent(document.getElementById("in-p").value.trim());
    const d = await db(`users_v2?or=(username.eq.${u},phone.eq.${u})&password=eq.${p}&select=*`);
    if (!d || !d.length) return msgBox("Ghalat username ya password!");
    ME = d.at(0).username; localStorage.setItem("wu_me", ME); initApp();
  } catch (err) { msgBox("Error: " + err.message); }
}
function initApp() {
  document.getElementById("auth-screen").style.display = "none";
  document.getElementById("home").style.display = "flex";
  document.getElementById("my-st-initial").innerText = ME.charAt(0).toUpperCase();
  goTab(0); loadUsers(); loadStatuses(); renderComms(); renderCalls(); setupSwipe();
  setInterval(() => { OTHER ? loadMsgs() : loadUsers(); }, 3000);
}

function goTab(idx) {
  if (idx < 0 || idx > 3) return;
  curTab = idx;
  TAB_IDS.forEach((id, i) => document.getElementById(id).classList.toggle("active", i === idx));
  document.querySelectorAll(".nav-btn").forEach((b, i) => b.classList.toggle("active", i === idx));
  document.getElementById("header-title").innerText = TAB_TITLES.at(idx);
  renderTopMenu();
  if (idx === 1) loadStatuses();
  if (idx === 2) renderComms();
  if (idx === 3) renderCalls();
}

function setupSwipe() {
  const area = document.getElementById("swipe-area");
  let startX = 0, startY = 0;
  area.addEventListener("touchstart", e => { startX = e.touches.item(0).clientX; startY = e.touches.item(0).clientY; }, { passive: true });
  area.addEventListener("touchend", e => {
    const dx = e.changedTouches.item(0).clientX - startX;
    const dy = e.changedTouches.item(0).clientY - startY;
    if (Math.abs(dx) > 55 && Math.abs(dx) > Math.abs(dy) * 1.5) {
      if (dx < 0 && curTab < 3) goTab(curTab + 1);
      else if (dx > 0 && curTab > 0) goTab(curTab - 1);
    }
  }, { passive: true });
}

function renderTopMenu() {
  const items = MENUS[curTab] || new Array();
  document.getElementById("top-menu").innerHTML = items.map(item =>
    `<div class="menu-item" style="${item === 'Logout' ? 'color:#ef4444;border-top:1px solid #eee' : ''}" onclick="handleMenu('${item}')">${item}</div>`
  ).join("");
}

function toggleTopMenu(e) {
  e.stopPropagation();
  const m = document.getElementById("top-menu");
  m.style.display = m.style.display === "block" ? "none" : "block";
}

function closeMenus(e) {
  const m = document.getElementById("top-menu");
  if (m && !e.target.closest(".top-icons") && !e.target.closest("#top-menu")) m.style.display = "none";
}

async function handleMenu(action) {
  document.getElementById("top-menu").style.display = "none";
  if (action === "Logout") { localStorage.removeItem("wu_me"); location.reload(); }
  else if (action === "New group") { const g = prompt("Group name:"); if (g && g.trim()) openChat("Group: " + g.trim()); }
  else if (action === "New broadcast") { const b = prompt("Broadcast list name:"); if (b && b.trim()) openChat("Broadcast: " + b.trim()); }
  else if (action === "New community") { createNewCommunity(); }
  else if (action === "Read all") {
    await db(`messages?receiver=eq.${encodeURIComponent(ME)}&seen=eq.false`, "PATCH", { seen: true });
    loadUsers(); toast("✓✓ All messages marked read");
  }
  else if (action === "Starred") { goTab(0); setFilter("fav", document.querySelectorAll(".chip").item(1)); }
  else if (action === "Clear call log") { callLogs = new Array(); localStorage.setItem("wu_calls", "[]"); renderCalls(); toast("Call log cleared"); }
  else { toast("📌 " + action + " opened"); }
}

function setFilter(f, el) {
  curFilter = f;
  document.querySelectorAll(".chip").forEach(c => c.classList.remove("active"));
  if (el) el.classList.add("active");
  renderUsers();
}

function toggleFav(e, u) {
  e.stopPropagation();
  favs = favs.includes(u) ? favs.filter(x => x !== u) : favs.concat(u);
  localStorage.setItem("wu_favs", JSON.stringify(favs));
  renderUsers();
}

async function loadUsers() {
  try {
    const contacts = await db(`contacts?owner=eq.${encodeURIComponent(ME)}&select=contact`);
    const unread = await db(`messages?receiver=eq.${encodeURIComponent(ME)}&seen=eq.false&select=sender`);
    const set = new Set((contacts || new Array()).map(c => c.contact));
    const uMap = {};
    (unread || new Array()).forEach(m => { set.add(m.sender); uMap[m.sender] = (uMap[m.sender] || 0) + 1; });
    usersData = Array.from(set).filter(u => u !== ME).map(u => ({ username: u, unread: uMap[u] || 0 }));
    const tot = usersData.reduce((s, x) => s + x.unread, 0);
    document.getElementById("unread-chip").innerText = tot ? `(${tot})` : "";
    renderUsers();
  } catch (e) {}
}

function renderUsers() {
  const q = (document.getElementById("search-inp").value || "").toLowerCase();
  if (curFilter === "comm") {
    document.getElementById("user-list").innerHTML = comms.map(c =>
      `<div class="user-item" onclick="openChat('Comm: ${c}')"><div style="display:flex;align-items:center;gap:12px"><div class="avatar-circle">👥</div><b>${c}</b></div></div>`
    ).join("");
    return;
  }
  let list = usersData.filter(x => x.username.toLowerCase().includes(q));
  if (curFilter === "fav") list = list.filter(x => favs.includes(x.username));
  if (curFilter === "unread") list = list.filter(x => x.unread > 0);
  if (curFilter === "people") list = list.filter(x => !x.username.startsWith("Group:"));

  document.getElementById("user-list").innerHTML = list.length
    ? list.map(x => `<div class="user-item" onclick="openChat('${x.username}')">
        <div style="display:flex;align-items:center;gap:12px">
          <div class="avatar-circle">${x.username.charAt(0).toUpperCase()}</div>
          <div><b>${x.username}</b><div style="font-size:12px;color:#667781">Tap to chat</div></div>
        </div>
        <div>
          <span onclick="toggleFav(event,'${x.username}')" style="font-size:18px;margin-right:8px">${favs.includes(x.username) ? "⭐" : "☆"}</span>
          ${x.unread ? `<span class="badge">${x.unread}</span>` : ""}
        </div>
      </div>`).join("")
    : '<p style="text-align:center;color:#667781;margin-top:40px">No chats yet. Tap + or 💬 to start!</p>';
}
function openNewChatModal() { document.getElementById("modal-new-chat").style.display = "flex"; }
function closeModal(id) { document.getElementById(id).style.display = "none"; }

async function startNewChat() {
  const u = document.getElementById("new-u").value.trim();
  if (!u || u === ME) return;
  await db("contacts?on_conflict=owner,contact", "POST", new Array({ owner: ME, contact: u }));
  closeModal("modal-new-chat"); document.getElementById("new-u").value = "";
  loadUsers(); openChat(u);
}

function openChat(u) {
  OTHER = u; lastM = 0;
  document.getElementById("home").style.display = "none";
  document.getElementById("chat-box").style.display = "flex";
  document.getElementById("ctitle").innerText = u;
  loadMsgs();
}

function backHome() {
  OTHER = "";
  document.getElementById("chat-box").style.display = "none";
  document.getElementById("home").style.display = "flex";
  loadUsers();
}

function renderMsgBody(x) {
  if (x.msg_type === "image") return `<img src="${x.file_data}" style="max-width:210px;border-radius:8px;display:block">`;
  if (x.msg_type === "audio") return `<audio controls src="${x.file_data}" style="max-width:210px;height:36px"></audio>`;
  if (x.msg_type === "file") return `<div>📄 <b>${x.file_name}</b></div><a href="${x.file_data}" download="${x.file_name}">⬇ Download</a>`;
  return x.text;
}

async function loadMsgs() {
  if (!OTHER) return;
  try {
    let m;
    if (OTHER.includes(":")) {
      m = await db(`messages?receiver=eq.${encodeURIComponent(OTHER)}&order=id.asc&limit=200`);
    } else {
      await db(`messages?sender=eq.${encodeURIComponent(OTHER)}&receiver=eq.${encodeURIComponent(ME)}&seen=eq.false`, "PATCH", { seen: true });
      const u1 = encodeURIComponent(ME), u2 = encodeURIComponent(OTHER);
      m = await db(`messages?or=(and(sender.eq.${u1},receiver.eq.${u2}),and(sender.eq.${u2},receiver.eq.${u1}))&order=id.asc&limit=200`);
    }
    if (m && m.length !== lastM) {
      lastM = m.length;
      const b = document.getElementById("messages");
      b.innerHTML = m.map(x => `<div class="msg ${x.sender === ME ? "me" : "other"}">${renderMsgBody(x)}${x.sender === ME ? `<span class="tick ${x.seen ? "seen" : ""}">✓✓</span>` : ""}</div>`).join("");
      b.scrollTop = b.scrollHeight;
    }
  } catch (e) {}
}

function toggleSendBtn() {
  const h = document.getElementById("minput").value.trim().length > 0;
  document.getElementById("mic-btn").style.display = h ? "none" : "flex";
  document.getElementById("send-btn").style.display = h ? "flex" : "none";
}

async function sendMsg() {
  const i = document.getElementById("minput");
  const txt = i.value.trim();
  if (!txt || !OTHER) return;
  i.value = ""; toggleSendBtn();
  await db("messages", "POST", new Array({ sender: ME, receiver: OTHER, msg_type: "text", text: txt }));
  if (!OTHER.includes(":")) await db("contacts?on_conflict=owner,contact", "POST", new Array({ owner: OTHER, contact: ME }));
  loadMsgs();
}

function sendFile(inp) {
  const f = inp.files.item(0); if (!f || !OTHER) return;
  const r = new FileReader();
  r.onload = async e => {
    await db("messages", "POST", new Array({ sender: ME, receiver: OTHER, msg_type: f.type.startsWith("image/") ? "image" : "file", file_data: e.target.result, file_name: f.name }));
    inp.value = ""; loadMsgs();
  };
  r.readAsDataURL(f);
}

async function toggleRec() {
  const btn = document.getElementById("mic-btn");
  if (!isRec) {
    try {
      const s = await navigator.mediaDevices.getUserMedia({ audio: true });
      recorder = new MediaRecorder(s); audioChunks = new Array();
      recorder.ondataavailable = e => audioChunks.push(e.data);
      recorder.onstop = () => {
        const b = new Blob(audioChunks, { type: "audio/webm" });
        const r = new FileReader();
        r.onload = async e => { await db("messages", "POST", new Array({ sender: ME, receiver: OTHER, msg_type: "audio", file_data: e.target.result, file_name: "voice.webm" })); loadMsgs(); };
        r.readAsDataURL(b); s.getTracks().forEach(t => t.stop());
      };
      recorder.start(); isRec = true; btn.style.background = "#ef4444"; btn.innerText = "⏹";
    } catch (e) { alert("Allow mic permission"); }
  } else { recorder.stop(); isRec = false; btn.style.background = "#25D366"; btn.innerText = "🎤"; }
}

async function clearChat() {
  if (!OTHER || !confirm("Clear chat?")) return;
  const u1 = encodeURIComponent(ME), u2 = encodeURIComponent(OTHER);
  await db(`messages?or=(and(sender.eq.${u1},receiver.eq.${u2}),and(sender.eq.${u2},receiver.eq.${u1}))`, "DELETE");
  lastM = -1; loadMsgs();
}

function openTextStatusModal() { document.getElementById("modal-text-status").style.display = "flex"; }

async function postTextStatus() {
  const txt = document.getElementById("st-text-inp").value.trim();
  if (!txt) return;
  await db("statuses", "POST", new Array({ username: ME, text: txt }));
  document.getElementById("st-text-inp").value = "";
  closeModal("modal-text-status"); loadStatuses(); toast("✅ Status posted!");
}

function postMediaStatus(inp) {
  const f = inp.files.item(0); if (!f) return;
  const r = new FileReader();
  r.onload = async e => {
    await db("statuses", "POST", new Array({ username: ME, text: f.type.startsWith("video/") ? "🎥 Video Status" : "📷 Photo Status", media_data: e.target.result }));
    inp.value = ""; goTab(1); loadStatuses(); toast("✅ Media status posted!");
  };
  r.readAsDataURL(f);
}

async function loadStatuses() {
  try { statusesData = await db("statuses?order=id.desc&limit=30") || new Array(); renderStatuses(); } catch (e) {}
}

function renderStatuses() {
  const q = (document.getElementById("status-search").value || "").toLowerCase();
  const list = statusesData.filter(s => s.username.toLowerCase().includes(q) || (s.text || "").toLowerCase().includes(q));
  document.getElementById("status-list").innerHTML = list.length
    ? list.map(s => `<div class="user-item"><div style="display:flex;align-items:center;gap:12px">
        <div class="status-ring"><div class="avatar-circle">${s.username.charAt(0).toUpperCase()}</div></div>
        <div><b>${s.username}</b><div style="font-size:13px;color:#54656f">${s.text || ""}</div>
        ${s.media_data && s.media_data.startsWith("data:image") ? `<img src="${s.media_data}" style="max-width:120px;border-radius:6px;margin-top:4px">` : ""}</div>
      </div></div>`).join("")
    : '<p style="padding:16px;color:#667781">No recent status updates.</p>';
}

function createNewCommunity() {
  const c = prompt("Community name:");
  if (c && c.trim()) { comms.push(c.trim()); localStorage.setItem("wu_comms", JSON.stringify(comms)); renderComms(); toast("✅ Community created!"); }
}

function renderComms() {
  document.getElementById("comm-list").innerHTML = comms.map(c =>
    `<div class="user-item" onclick="openChat('Comm: ${c}')"><div style="display:flex;align-items:center;gap:12px"><div class="avatar-circle" style="border-radius:12px">👥</div><b>${c}</b></div><span style="color:#25D366">Open ›</span></div>`
  ).join("");
}

function makeCall(user, type) {
  if (!user) return;
  callLogs.unshift({ user, type, time: new Date().toLocaleTimeString(undefined, { hour: "2-digit", minute: "2-digit" }) });
  localStorage.setItem("wu_calls", JSON.stringify(callLogs));
  toast(`📞 ${type} calling ${user}...`);
}

function startQuickCall() {
  const u = prompt("Enter username to call:");
  if (u && u.trim()) { makeCall(u.trim(), "Audio"); renderCalls(); }
}

function renderCalls() {
  document.getElementById("call-logs-list").innerHTML = callLogs.length
    ? callLogs.map(c => `<div class="user-item" onclick="makeCall('${c.user}','${c.type}')">
        <div style="display:flex;align-items:center;gap:12px"><div class="avatar-circle">${c.user.charAt(0).toUpperCase()}</div>
        <div><b>${c.user}</b><div style="font-size:12px;color:#667781">↗ Outgoing • ${c.time}</div></div></div>
        <span style="color:#25D366;font-size:18px">${c.type === "Video" ? "📹" : "📞"}</span>
      </div>`).join("")
    : '<p style="padding:16px;color:#667781">No recent calls.</p>';
}

if (ME) initApp();
