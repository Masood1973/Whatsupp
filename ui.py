AUTH_HTML = """<!DOCTYPE html>
<html><head><meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="manifest" href="/manifest.json"><link rel="icon" href="/icon-192.png"><meta name="theme-color" content="#25D366"><title>Whatsup</title><style>
*{box-sizing:border-box;font-family:sans-serif}body{margin:0;background:#f0f2f5;display:flex;justify-content:center;align-items:center;min-height:100vh;padding:15px}
.box{background:#fff;padding:20px;border-radius:14px;width:100%;max-width:350px;box-shadow:0 2px 10px rgba(0,0,0,0.1)}h2{color:#25D366;text-align:center;margin:0 0 12px}
.tabs{display:flex;margin-bottom:12px;border-bottom:2px solid #eee}.tab{flex:1;text-align:center;padding:8px;font-weight:bold;color:#667781;cursor:pointer}.tab.active{color:#25D366;border-bottom:2px solid #25D366}
input{width:100%;padding:10px;margin:5px 0;border:1px solid #ccc;border-radius:8px}button{width:100%;padding:11px;border:none;border-radius:8px;background:#25D366;color:#fff;font-weight:bold;margin-top:6px}
.btn-otp{background:#128C7E}.msg{background:#d9fdd3;color:#15803d;padding:8px;border-radius:8px;font-size:13px;margin-bottom:8px;text-align:center}.err{background:#fee2e2;color:#b91c1c;padding:8px;border-radius:8px;font-size:13px;margin-bottom:8px;text-align:center}
</style></head><body><div class="box"><h2>Whatsup</h2>MSG_PLACEHOLDER
<div class="tabs"><div class="tab TAB_IN" onclick="showTab('in')">Sign In</div><div class="tab TAB_UP" onclick="showTab('up')">Sign Up</div></div>
<form method="POST" id="form-in" style="display:DISP_IN"><input type="hidden" name="form_type" value="signin">
<input name="username" value="VAL_IN_U" placeholder="1. User name" required><input name="password" type="password" value="VAL_IN_P" placeholder="2. Password" required>
<button type="submit" name="step" value="send_otp" class="btn-otp">Send OTP</button><input name="otp" placeholder="3. Enter OTP"><button type="submit" name="step" value="verify">Verify & Sign In</button></form>
<form method="POST" id="form-up" style="display:DISP_UP"><input type="hidden" name="form_type" value="signup">
<input name="name" value="VAL_NAME" placeholder="1. Name" required><input name="email" type="email" value="VAL_EMAIL" placeholder="2. Email" required><input name="phone" type="tel" value="VAL_PHONE" placeholder="3. Phone" required>
<input name="username" value="VAL_UP_U" placeholder="4. User name" required><input name="password" type="password" value="VAL_UP_P" placeholder="5. Password" required><input name="confirm_password" type="password" value="VAL_UP_CP" placeholder="6. Confirm Password" required>
<button type="submit" name="step" value="send_otp" class="btn-otp">Send OTP</button><input name="otp" placeholder="7. Enter OTP"><button type="submit" name="step" value="verify">Verify & Sign Up</button></form>
</div><script>function showTab(t){document.getElementById('form-in').style.display=t==='in'?'block':'none';document.getElementById('form-up').style.display=t==='up'?'block':'none';document.querySelectorAll('.tab')[0].classList.toggle('active',t==='in');document.querySelectorAll('.tab')[1].classList.toggle('active',t==='up');}</script></body></html>"""

CHAT_HTML = """<!DOCTYPE html>
<html><head><meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="manifest" href="/manifest.json"><link rel="icon" href="/icon-192.png"><link rel="stylesheet" href="/static/style.css"><title>Whatsup</title>
</head><body onclick="handleBodyClick(event)"><div id="toast"></div>
<input type="file" id="cam-inp" accept="image/*" capture="environment" style="display:none" onchange="previewCam(this)">
<div id="home" style="display:flex;flex-direction:column;height:100vh">
  <div class="header">
    <span class="logo">Whatsup</span>
    <div class="top-icons"><span onclick="openCamera()">📷</span><span onclick="toggleMenu(event)" style="font-weight:bold;padding:0 4px">⋮</span></div>
    <div id="top-menu" class="menu-drop">
      <div class="menu-item" onclick="menuAction('New group')">New group</div>
      <div class="menu-item" onclick="menuAction('New community')">New community</div>
      <div class="menu-item" onclick="menuAction('Broadcast lists')">Broadcast lists</div>
      <div class="menu-item" onclick="menuAction('Linked devices')">Linked devices</div>
      <div class="menu-item" onclick="menuAction('Starred')">Starred</div>
      <div class="menu-item" onclick="menuAction('Read all')">Read all</div>
      <div class="menu-item" onclick="menuAction('Events')">Events</div>
      <div class="menu-item" onclick="menuAction('Settings')">Settings</div>
      <a class="menu-item" href="/logout" style="color:#ef4444;border-top:1px solid #eee">Logout</a>
    </div>
  </div>
  <div id="tab-chats" style="display:flex;flex-direction:column;flex:1;overflow:hidden">
    <div class="search-wrap"><input type="text" id="search-inp" onkeyup="renderUsers()" placeholder="🔍  Search users..."></div>
    <div class="chips">
      <div class="chip active" onclick="setFilter('all',this)">All</div>
      <div class="chip" onclick="setFilter('fav',this)">Favorites ⭐</div>
      <div class="chip" onclick="setFilter('comm',this)">Communities</div>
      <div class="chip" onclick="setFilter('unread',this)">Unread <span id="unread-chip"></span></div>
      <div class="chip" onclick="document.getElementById('modal').style.display='flex'">+</div>
    </div>
    <div id="user-list" class="list-area"></div>
    <button class="fab" onclick="document.getElementById('modal').style.display='flex'">+</button>
  </div>
  <div id="tab-updates" class="list-area" style="display:none;padding:12px">
    <div style="display:flex;gap:8px;margin-bottom:14px">
      <input id="st-input" placeholder="Apna status likhein..." style="flex:1;padding:10px;border:1px solid #ccc;border-radius:20px">
      <button onclick="postStatus()" style="background:#25D366;color:#fff;border:none;padding:0 16px;border-radius:20px;font-weight:bold">Post</button>
    </div>
    <h4 style="margin:6px 0;color:#54656f">Recent Updates (24h)</h4><div id="status-list"></div>
  </div>
  <div id="tab-communities" class="list-area" style="display:none;padding:14px">
    <div class="user-item" onclick="menuAction('New community')" style="background:#f0f2f5;border-radius:12px">
      <div><b>👥 New Community</b><div style="font-size:12px;color:#667781">Apni community aur groups banayein</div></div>
      <span style="font-size:20px;color:#25D366;font-weight:bold">+</span>
    </div>
    <h4 style="margin:14px 0 6px;color:#54656f">Your Communities</h4><div id="comm-list"></div>
  </div>
  <div id="tab-calls" class="list-area" style="display:none;padding:12px">
    <h4 style="margin:6px 0;color:#54656f">Select User to Call</h4><div id="call-users"></div>
    <h4 style="margin:14px 0 6px;color:#54656f">Recent Call History</h4><div id="call-logs"></div>
  </div>
  <div class="nav">
    <div class="nav-btn active" onclick="switchTab('chats',this)"><div class="nav-ic">💬</div><span>Chats</span></div>
    <div class="nav-btn" onclick="switchTab('updates',this)"><div class="nav-ic">⭕<span id="st-badge" class="badge" style="display:none">0</span></div><span>Updates</span></div>
    <div class="nav-btn" onclick="switchTab('communities',this)"><div class="nav-ic">👥</div><span>Communities</span></div>
    <div class="nav-btn" onclick="switchTab('calls',this)"><div class="nav-ic">📞</div><span>Calls</span></div>
  </div>
</div>
<div id="modal" class="modal"><div class="mbox"><h3>Nayi Chat</h3><input id="new-u" placeholder="Username likhein"><button onclick="document.getElementById('modal').style.display='none'">Cancel</button><button onclick="startChat()" style="background:#25D366;color:#fff;border:none;padding:8px 14px;border-radius:6px">Chat</button></div></div>
<div id="cam-modal" class="modal"><div class="mbox"><h3>📷 Camera Photo</h3><img id="cam-preview" style="max-width:100%;max-height:200px;border-radius:8px;margin:8px 0"><select id="cam-user"></select><div style="display:flex;gap:8px;justify-content:center;margin-top:8px"><button onclick="document.getElementById('cam-modal').style.display='none'" style="padding:8px 14px;border:none;border-radius:6px">Cancel</button><button onclick="sendCamPhoto()" style="background:#25D366;color:#fff;border:none;padding:8px 14px;border-radius:6px;font-weight:bold">Send Photo ➤</button></div></div></div>
<div id="call-modal" class="modal"><div class="mbox" style="background:#111b21;color:#fff"><div style="font-size:40px">📞</div><h3 id="calling-name">Calling...</h3><p style="color:#25D366">Ringing...</p><button onclick="document.getElementById('call-modal').style.display='none'" style="background:#ef4444;color:#fff;border:none;padding:10px 24px;border-radius:24px;font-weight:bold">End Call</button></div></div>
<div id="chat-box">
  <div class="header"><span onclick="back()" style="font-size:20px;cursor:pointer">←</span><strong id="ctitle"></strong><span onclick="makeCall(active,'Audio')" style="font-size:20px;cursor:pointer">📞</span></div>
  <div id="messages"></div>
  <div class="inp">
    <input type="file" id="file-inp" style="display:none" onchange="sendFile(this)">
    <button class="cbtn" style="background:#54656f" onclick="document.getElementById('file-inp').click()">📎</button>
    <input type="text" id="minput" placeholder="Message" oninput="toggleBtn()">
    <button id="mic-btn" class="cbtn" onclick="toggleRec()">🎤</button>
    <button id="send-btn" class="cbtn" style="display:none" onclick="send()">➤</button>
  </div>
</div>
<script>
const ME = "USER_PLACEHOLDER";
let active = null, lastU = 0, lastM = 0, ctx = null, usersData = new Array(), curFilter = 'all';
let favs = JSON.parse(localStorage.getItem('favs') || '[]');
let comms = JSON.parse(localStorage.getItem('comms') || '["Whatsup Official Community"]');
let recorder = null, audioChunks = new Array(), isRec = false, capturedPhoto = null;

function fmtTime(ts){ return new Date(ts).toLocaleTimeString(undefined,{hour:'2-digit',minute:'2-digit'}); }
function handleBodyClick(e){ unlock(); let m=document.getElementById('top-menu'); if(m && !e.target.closest('.top-icons') && !e.target.closest('#top-menu')) m.style.display='none'; }
function toggleMenu(e){ e.stopPropagation(); let m=document.getElementById('top-menu'); m.style.display=m.style.display==='block'?'none':'block'; }
function menuAction(n){
  document.getElementById('top-menu').style.display='none';
  if(n==='New community'){ let c=prompt('Nayi Community ka naam:'); if(c&&c.trim()){ comms.push(c.trim()); localStorage.setItem('comms',JSON.stringify(comms)); renderComms(); toast('✅ Community ban gayi!'); } }
  else if(n==='Read all'){ usersData.forEach(u=>{ if(u.unread>0) fetch('/api/messages/'+u.username); }); setTimeout(loadUsers,500); toast('✓✓ All read'); }
  else if(n==='Starred'){ setFilter('fav',document.querySelectorAll('.chip').item(1)); }
  else if(n==='New group'){ let g=prompt('Group ka naam:'); if(g&&g.trim()) openChat('Group: '+g.trim()); }
  else toast('📌 '+n+' open ho gaya');
}
function openCamera(){ document.getElementById('cam-inp').click(); }
function previewCam(inp){
  let f=inp.files.item(0); if(!f) return;
  let r=new FileReader(); r.onload=e=>{ capturedPhoto=e.target.result; document.getElementById('cam-preview').src=capturedPhoto;
    document.getElementById('cam-user').innerHTML=usersData.map(u=>`<option value="${u.username}">${u.username}</option>`).join('');
    document.getElementById('cam-modal').style.display='flex'; }; r.readAsDataURL(f);
}
function sendCamPhoto(){
  let t=document.getElementById('cam-user').value; if(!t||!capturedPhoto) return;
  fetch('/api/messages/'+t,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({type:'image',file_data:capturedPhoto,file_name:'cam.jpg'})}).then(()=>{document.getElementById('cam-modal').style.display='none';openChat(t);});
}
function unlock(){ if(!ctx) ctx=new(window.AudioContext||window.webkitAudioContext)(); if(ctx.state==='suspended') ctx.resume(); }
function ding(){ try{unlock();let o=ctx.createOscillator(),g=ctx.createGain();o.frequency.setValueAtTime(900,ctx.currentTime);o.frequency.exponentialRampToValueAtTime(1350,ctx.currentTime+0.15);g.gain.setValueAtTime(0.3,ctx.currentTime);g.gain.exponentialRampToValueAtTime(0.01,ctx.currentTime+0.3);o.connect(g);g.connect(ctx.destination);o.start();o.stop(ctx.currentTime+0.3);}catch(e){} if(navigator.vibrate)navigator.vibrate(200); }
function toast(t){ let e=document.getElementById('toast'); e.innerText=t; e.style.display='block'; ding(); setTimeout(()=>{e.style.display='none';},3500); }
function toggleBtn(){ let h=document.getElementById('minput').value.trim().length>0; document.getElementById('mic-btn').style.display=h?'none':'flex'; document.getElementById('send-btn').style.display=h?'flex':'none'; }
function switchTab(t,el){
  new Array('chats','updates','communities','calls').forEach(x=>document.getElementById('tab-'+x).style.display=x===t?(x==='chats'?'flex':'block'):'none');
  document.querySelectorAll('.nav-btn').forEach(b=>b.classList.remove('active')); el.classList.add('active');
  if(t==='updates')loadStatus(); if(t==='communities')renderComms(); if(t==='calls')loadCalls();
}
function renderComms(){ document.getElementById('comm-list').innerHTML=comms.map(c=>`<div class="user-item" onclick="openChat('${c}')"><span>👥 <b>${c}</b></span><span style="color:#25D366">Open ›</span></div>`).join(''); }
function setFilter(f,el){ curFilter=f; document.querySelectorAll('.chip').forEach(c=>c.classList.remove('active')); if(el)el.classList.add('active'); renderUsers(); }
function toggleFav(e,u){ e.stopPropagation(); favs=favs.includes(u)?favs.filter(x=>x!==u):favs.concat(u); localStorage.setItem('favs',JSON.stringify(favs)); renderUsers(); }
function renderUsers(){
  let q=(document.getElementById('search-inp').value||'').toLowerCase();
  if(curFilter==='comm'){ document.getElementById('user-list').innerHTML=comms.map(c=>`<div class="user-item" onclick="openChat('${c}')"><span>👥 <b>${c}</b></span></div>`).join(''); return; }
  let list=usersData.filter(x=>x.username.toLowerCase().includes(q));
  if(curFilter==='fav') list=list.filter(x=>favs.includes(x.username));
  if(curFilter==='unread') list=list.filter(x=>x.unread>0);
  document.getElementById('user-list').innerHTML=list.length?list.map(x=>`<div class="user-item" onclick="openChat('${x.username}')"><span>👤 <b>${x.username}</b></span><div><span onclick="toggleFav(event,'${x.username}')" style="font-size:18px;margin-right:8px">${favs.includes(x.username)?'⭐':'☆'}</span>${x.unread?`<span class="badge">${x.unread}</span>`:''}</div></div>`).join(''):'<p style="text-align:center;color:#777;margin-top:40px">Koi user nahi mila.</p>';
}
function loadUsers(){ fetch('/api/users').then(r=>r.json()).then(u=>{ usersData=u; let tot=u.reduce((s,x)=>s+x.unread,0); if(tot>lastU)toast('📩 Naya message aaya hai!'); lastU=tot; document.getElementById('unread-chip').innerText=tot?`(${tot})`:''; renderUsers(); }); }
function loadStatus(){ fetch('/api/status').then(r=>r.json()).then(s=>{ let sb=document.getElementById('st-badge'); sb.style.display=s.length?'inline':'none'; sb.innerText=s.length; document.getElementById('status-list').innerHTML=s.length?s.map(x=>`<div class="user-item"><div><b>⭕ ${x.username}</b><div style="font-size:14px;margin-top:4px">${x.text}</div></div><small style="color:#777">${fmtTime(x.ts)}</small></div>`).join(''):'<p style="color:#777">Koi status nahi.</p>'; }); }
function postStatus(){ let i=document.getElementById('st-input'); if(!i.value.trim())return; fetch('/api/status',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({text:i.value})}).then(()=>{i.value='';loadStatus();}); }
function loadCalls(){
  document.getElementById('call-users').innerHTML=usersData.map(x=>`<div class="user-item"><span>👤 <b>${x.username}</b></span><div><button onclick="makeCall('${x.username}','Audio')" style="background:#25D366;color:#fff;border:none;padding:6px 12px;border-radius:14px;margin-right:6px">📞 Audio</button><button onclick="makeCall('${x.username}','Video')" style="background:#128C7E;color:#fff;border:none;padding:6px 12px;border-radius:14px">📹 Video</button></div></div>`).join('');
  fetch('/api/calls').then(r=>r.json()).then(c=>{ document.getElementById('call-logs').innerHTML=c.map(x=>`<div class="user-item"><span>${x.call_type==='Video'?'📹':'📞'} ${x.caller===ME?'Outgoing: '+x.receiver:'Incoming: '+x.caller}</span><small style="color:#777">${fmtTime(x.ts)}</small></div>`).join(''); });
}
function makeCall(u,t){ document.getElementById('calling-name').innerText=t+' Calling '+u+'...'; document.getElementById('call-modal').style.display='flex'; ding(); fetch('/api/calls',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({to:u,type:t})}); }
function startChat(){ let u=document.getElementById('new-u').value.trim(); if(u){document.getElementById('modal').style.display='none';openChat(u);} }
function openChat(u){ active=u; lastM=0; document.getElementById('home').style.display='none'; document.getElementById('chat-box').style.display='flex'; document.getElementById('ctitle').innerText=u; loadMsgs(); }
function back(){ active=null; document.getElementById('chat-box').style.display='none'; document.getElementById('home').style.display='flex'; loadUsers(); }
function renderMsgBody(x){
  if(x.msg_type==='image') return `<img src="${x.file_data}" style="max-width:200px;border-radius:6px;display:block"><a class="dl-btn" href="${x.file_data}" download="${x.file_name||'photo.png'}">⬇ Download</a>`;
  if(x.msg_type==='audio') return `<audio controls src="${x.file_data}" style="max-width:210px;height:36px"></audio>`;
  if(x.msg_type==='file') return `<div>📄 <b>${x.file_name}</b></div><a class="dl-btn" href="${x.file_data}" download="${x.file_name}">⬇ Download</a>`;
  return x.text;
}
function loadMsgs(){
  if(!active){loadUsers();loadStatus();return;}
  fetch('/api/messages/'+active).then(r=>r.json()).then(m=>{
    if(m.length>lastM&&lastM>0&&m.at(-1).sender!==ME)ding();
    if(m.length!==lastM){ lastM=m.length; let b=document.getElementById('messages');
      b.innerHTML=m.map(x=>`<div class="msg ${x.sender===ME?'me':'other'}">${renderMsgBody(x)}${x.sender===ME?`<span class="tick ${x.seen?'seen':''}">✓✓</span>`:''}</div>`).join(''); b.scrollTop=b.scrollHeight; }
  });
}
function send(){ let i=document.getElementById('minput'); if(!i.value.trim()||!active)return; fetch('/api/messages/'+active,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({text:i.value,type:'text'})}).then(()=>{i.value='';toggleBtn();loadMsgs();}); }
function sendFile(inp){ let f=inp.files.item(0); if(!f||!active)return; let r=new FileReader(); r.onload=e=>{ fetch('/api/messages/'+active,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({type:f.type.startsWith('image/')?'image':'file',file_data:e.target.result,file_name:f.name})}).then(()=>{inp.value='';loadMsgs();}); }; r.readAsDataURL(f); }
async function toggleRec(){
  let btn=document.getElementById('mic-btn');
  if(!isRec){
    try{ let s=await navigator.mediaDevices.getUserMedia({audio:true}); recorder=new MediaRecorder(s); audioChunks=new Array();
      recorder.ondataavailable=e=>audioChunks.push(e.data);
recorder.onstop=()=>{ let b=new Blob(audioChunks,{type:'audio/webm'}); let r=new FileReader(); r.onload=e=>fetch('/api/messages/'+active,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({type:'audio',file_data:e.target.result,file_name:'voice.webm'})}).then(()=>loadMsgs()); r.readAsDataURL(b); s.getTracks().forEach(t=>t.stop()); };
recorder.start(); isRec=true; btn.style.background='#ef4444'; btn.innerText='⏹';
}catch(e){alert('Mic permission allow karein!');}
}else{ recorder.stop(); isRec=false; btn.style.background='#25D366'; btn.innerText='🎤'; }
}
if('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js');
setInterval(loadMsgs,3000); loadUsers(); loadStatus(); renderComms();
"""
