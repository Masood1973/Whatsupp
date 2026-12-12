let recorder = null, audioChunks = new Array(), isRec = false;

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
