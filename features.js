let recorder = null, audioChunks = [], isRec = false;

async function menuAction(n) {
  document.getElementById('top-menu').style.display = 'none';
  if (n === 'New community') {
    let c = prompt('Nayi Community ka naam:');
    if (c && c.trim()) {
      comms.push(c.trim());
      localStorage.setItem('comms', JSON.stringify(comms));
      renderComms();
      toast('✅ Community ban gayi!');
    }
  } else if (n === 'New group') {
    let g = prompt('Group ka naam:');
    if (g && g.trim()) openChat('Comm: ' + g.trim());
  } else if (n === 'Read all') {
    await sbReq(`messages?receiver=eq.${encodeURIComponent(ME)}&seen=eq.false`, "PATCH", { seen: true });
    loadUsers();
    toast('✓✓ All read');
  }
}

function sendFile(inp) {
  let f = inp.files[0];
  if (!f || !active) return;
  let r = new FileReader();
  r.onload = async e => {
    await sbReq("messages", "POST", [{
      sender: ME, receiver: active,
      msg_type: f.type.startsWith('image/') ? 'image' : 'file',
      file_data: e.target.result, file_name: f.name
    }]);
    inp.value = '';
    loadMsgs();
  };
  r.readAsDataURL(f);
}

async function toggleRec() {
  let btn = document.getElementById('mic-btn');
  if (!isRec) {
    try {
      let s = await navigator.mediaDevices.getUserMedia({ audio: true });
      recorder = new MediaRecorder(s);
      audioChunks = [];
      recorder.ondataavailable = e => audioChunks.push(e.data);
      recorder.onstop = () => {
        let b = new Blob(audioChunks, { type: 'audio/webm' });
        let r = new FileReader();
        r.onload = async e => {
          await sbReq("messages", "POST", [{
            sender: ME, receiver: active,
            msg_type: 'audio', file_data: e.target.result, file_name: 'voice.webm'
          }]);
          loadMsgs();
        };
        r.readAsDataURL(b);
        s.getTracks().forEach(t => t.stop());
      };
      recorder.start();
      isRec = true;
      btn.style.background = '#ef4444';
      btn.innerText = '⏹';
    } catch (e) { alert('Mic permission allow karein!'); }
  } else {
    recorder.stop();
    isRec = false;
    btn.style.background = '#25D366';
    btn.innerText = '🎤';
  }
}

async function clearChat() {
  if (!active || !confirm("Chat clear karein?")) return;
  if (active.startsWith("Comm: ")) {
    await sbReq(`messages?receiver=eq.${encodeURIComponent(active)}`, "DELETE");
  } else {
    const u1 = encodeURIComponent(ME), u2 = encodeURIComponent(active);
    await sbReq(`messages?or=(and(sender.eq.${u1},receiver.eq.${u2}),and(sender.eq.${u2},receiver.eq.${u1}))`, "DELETE");
  }
  lastM = -1;
  loadMsgs();
}

async function loadStatus() {
  try {
    const s = await sbReq("statuses?order=id.desc&limit=30");
    document.getElementById('status-list').innerHTML = (s && s.length)
      ? s.map(x => `<div class="user-item"><div><b>⭕ ${x.username}</b><div style="font-size:14px;margin-top:4px">${x.text}</div></div></div>`).join('')
      : '<p style="color:#777">Koi status nahi.</p>';
  } catch (e) {}
}

async function postStatus() {
  let i = document.getElementById('st-input');
  if (!i.value.trim()) return;
  await sbReq("statuses", "POST", [{ username: ME, text: i.value.trim() }]);
  i.value = '';
  loadStatus();
}

function renderComms() {
  document.getElementById('comm-list').innerHTML = comms.map(c =>
    `<div class="user-item" onclick="openChat('Comm: ${c}')"><span>👥 <b>${c}</b></span><span style="color:#25D366">Open ›</span></div>`
  ).join('');
}
