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
