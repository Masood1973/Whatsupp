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
  var box = document.getElementById("comm-list");
  var page = document.getElementById("page-communities");
  if (!box) return;
  if (page && page.querySelector(".user-item")) {
    page.querySelector(".user-item").style.display = "none";
  }

  var customComms = (comms || new Array()).filter(function(c) {
    return c !== "Whatsup Official Community";
  });

  var introHTML =
    '<div style="display:flex;flex-direction:column;align-items:center;text-align:center;padding:34px 24px 20px;font-family:sans-serif;">' +
      '<svg width="160" height="140" viewBox="0 0 180 150" fill="none" xmlns="http://w3.org">' +
        '<rect x="26" y="18" width="62" height="58" rx="14" fill="#D9FDD3" stroke="#111B21" stroke-width="2.5"/>' +
        '<circle cx="48" cy="40" r="6" stroke="#111B21" stroke-width="2.2"/>' +
        '<circle cx="62" cy="40" r="6" stroke="#111B21" stroke-width="2.2"/>' +
        '<path d="M38 56C38 51 43 48 48 48C53 48 58 51 58 56" stroke="#111B21" stroke-width="2.2" stroke-linecap="round"/>' +
        '<path d="M54 56C54 52 58 49 62 49C66 49 70 52 70 56" stroke="#111B21" stroke-width="2.2" stroke-linecap="round"/>' +
        '<path d="M96 54L126 16L138 25L108 63L92 67L96 54Z" fill="#A3E635" stroke="#111B21" stroke-width="2.5" stroke-linejoin="round"/>' +
        '<path d="M26 98C26 83 38 74 52 78C66 74 78 83 78 98C78 114 66 126 52 126C38 126 26 114 26 98Z" fill="#4ADE80" stroke="#111B21" stroke-width="2.5"/>' +
        '<path d="M52 78C53 70 59 66 65 66" stroke="#111B21" stroke-width="2.5" stroke-linecap="round"/>' +
        '<rect x="78" y="64" width="68" height="68" rx="14" fill="#25D366" stroke="#111B21" stroke-width="2.5"/>' +
        '<line x1="112" y1="64" x2="112" y2="132" stroke="#111B21" stroke-width="2.5"/>' +
        '<line x1="78" y1="98" x2="146" y2="98" stroke="#111B21" stroke-width="2.5"/>' +
        '<line x1="88" y1="81" x2="102" y2="81" stroke="#111B21" stroke-width="2.5" stroke-linecap="round"/>' +
        '<line x1="129" y1="74" x2="129" y2="88" stroke="#111B21" stroke-width="2.5" stroke-linecap="round"/>' +
        '<line x1="122" y1="81" x2="136" y2="81" stroke="#111B21" stroke-width="2.5" stroke-linecap="round"/>' +
        '<line x1="89" y1="111" x2="101" y2="111" stroke="#111B21" stroke-width="2.5" stroke-linecap="round"/>' +
        '<line x1="89" y1="118" x2="101" y2="118" stroke="#111B21" stroke-width="2.5" stroke-linecap="round"/>' +
        '<line x1="123" y1="109" x2="135" y2="121" stroke="#111B21" stroke-width="2.5" stroke-linecap="round"/>' +
        '<line x1="135" y1="109" x2="123" y2="121" stroke="#111B21" stroke-width="2.5" stroke-linecap="round"/>' +
      '</svg>' +
      '<h2 style="margin:18px 0 10px;font-size:21px;font-weight:700;color:#111B21;">Stay connected with a community</h2>' +
      '<p style="margin:0 0 26px;font-size:14px;line-height:1.45;color:#54656F;max-width:320px;">' +
        'Communities bring members together in topic-based groups, and make it easy to get admin announcements. Any community you\'re added to will appear here.' +
      '</p>' +
      '<button onclick="createNewCommunity()" style="width:100%;max-width:320px;background:#1DAA61;color:#FFFFFF;border:none;border-radius:24px;padding:12px 20px;font-size:15px;font-weight:600;cursor:pointer;">' +
        'Start your community' +
      '</button>' +
      '<div style="margin-top:24px;font-size:13px;color:#54656F;display:flex;align-items:center;justify-content:center;gap:5px;">' +
        '<span>Tap</span>' +
        '<span style="display:inline-flex;align-items:center;justify-content:center;width:16px;height:16px;background:#54656F;color:#fff;border-radius:3px;font-size:12px;font-weight:bold;">+</span>' +
        '<span>on the Chats tab to create a new community.</span>' +
      '</div>' +
    '</div>';

  var listHTML = customComms.length ? '<div style="padding:8px 16px 4px;font-size:13px;font-weight:bold;color:#667781;">Your communities</div>' + customComms.map(function(c) {
    return '<div class="user-item" onclick="openChat(\'Comm: ' + c + '\')"><div style="display:flex;align-items:center;gap:12px"><div class="avatar-circle" style="border-radius:12px;background:#d9fdd3;color:#075E54">👥</div><b>' + c + '</b></div><span style="color:#1DAA61">Open ›</span></div>';
  }).join("") : "";

  box.innerHTML = introHTML + listHTML;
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
