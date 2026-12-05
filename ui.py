AUTH_HTML = """
<!DOCTYPE html>
<html>
<head><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Whatsup</title>
<style>
*{box-sizing:border-box;font-family:sans-serif}
body{margin:0;background:#f0f2f5;display:flex;justify-content:center;align-items:center;min-height:100vh;padding:15px}
.box{background:#fff;padding:22px;border-radius:14px;width:100%;max-width:360px;box-shadow:0 2px 10px rgba(0,0,0,0.1)}
h2{color:#25D366;text-align:center;margin:0 0 15px}
.tabs{display:flex;margin-bottom:15px;border-bottom:2px solid #eee}
.tab{flex:1;text-align:center;padding:10px;font-weight:bold;color:#667781;cursor:pointer}
.tab.active{color:#25D366;border-bottom:2px solid #25D366}
input{width:100%;padding:11px;margin:6px 0;border:1px solid #ccc;border-radius:8px;font-size:14px}
button{width:100%;padding:12px;border:none;border-radius:8px;background:#25D366;color:#fff;font-weight:bold;font-size:15px;margin-top:8px;cursor:pointer}
.btn-otp{background:#128C7E;margin-bottom:4px}
.msg{background:#d9fdd3;color:#15803d;padding:10px;border-radius:8px;font-size:13px;margin-bottom:10px;text-align:center}
.err{background:#fee2e2;color:#b91c1c;padding:10px;border-radius:8px;font-size:13px;margin-bottom:10px;text-align:center}
</style></head>
<body><div class="box">
<h2>Whatsup</h2>
MSG_PLACEHOLDER
<div class="tabs">
  <div class="tab TAB_IN" onclick="showTab('in')">Sign In</div>
  <div class="tab TAB_UP" onclick="showTab('up')">Sign Up</div>
</div>

<form method="POST" id="form-in" style="display:DISP_IN">
  <input type="hidden" name="form_type" value="signin">
  <input name="username" value="VAL_IN_U" placeholder="1. User name" required>
  <input name="password" type="password" value="VAL_IN_P" placeholder="2. Password" required>
  <button type="submit" name="step" value="send_otp" class="btn-otp">Send OTP (Email / Mobile)</button>
  <input name="otp" placeholder="3. Enter 6-digit OTP">
  <button type="submit" name="step" value="verify">Verify & Sign In</button>
</form>

<form method="POST" id="form-up" style="display:DISP_UP">
  <input type="hidden" name="form_type" value="signup">
  <input name="name" value="VAL_NAME" placeholder="1. Full Name" required>
  <input name="email" type="email" value="VAL_EMAIL" placeholder="2. Email Address" required>
  <input name="phone" type="tel" value="VAL_PHONE" placeholder="3. Phone Number" required>
  <input name="username" value="VAL_UP_U" placeholder="4. User name" required>
  <input name="password" type="password" value="VAL_UP_P" placeholder="5. Password" required>
  <input name="confirm_password" type="password" value="VAL_UP_CP" placeholder="6. Confirm Password" required>
  <button type="submit" name="step" value="send_otp" class="btn-otp">Send OTP (Email / Mobile)</button>
  <input name="otp" placeholder="7. Enter 6-digit OTP">
  <button type="submit" name="step" value="verify">Verify & Create Account</button>
</form>
</div>
<script>
function showTab(t){
  document.getElementById('form-in').style.display = t==='in'?'block':'none';
  document.getElementById('form-up').style.display = t==='up'?'block':'none';
  document.querySelectorAll('.tab')[0].classList.toggle('active', t==='in');
  document.querySelectorAll('.tab')[1].classList.toggle('active', t==='up');
}
</script></body></html>
"""

CHAT_HTML = """
<!DOCTYPE html>
<html>
<head><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Whatsup</title>
<style>
*{box-sizing:border-box;font-family:sans-serif}
body{margin:0;background:#fff;height:100vh;display:flex;flex-direction:column}
.header{padding:14px 16px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #eee}
.logo{color:#25D366;font-size:22px;font-weight:bold}
.chips{display:flex;gap:8px;padding:10px 16px}
.chip{background:#f0f2f5;padding:6px 14px;border-radius:20px;font-size:13px;cursor:pointer}
.chip.active{background:#d9fdd3;color:#15803d;font-weight:bold}
#user-list{flex:1;overflow-y:auto}
.user-item{padding:14px 16px;border-bottom:1px solid #f5f5f5;display:flex;justify-content:space-between;align-items:center;cursor:pointer}
.badge{background:#25D366;color:#fff;font-size:12px;font-weight:bold;padding:2px 8px;border-radius:12px}
.fab{position:fixed;bottom:70px;right:18px;width:56px;height:56px;background:#25D366;color:#fff;border-radius:16px;border:none;font-size:28px;box-shadow:0 4px 10px rgba(0,0,0,0.2);cursor:pointer}
.nav{display:flex;justify-content:space-around;padding:10px 0;border-top:1px solid #eee;background:#fff}
#modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);justify-content:center;align-items:center}
.mbox{background:#fff;padding:20px;border-radius:12px;width:85%;max-width:300px;text-align:center}
.mbox input{width:100%;padding:10px;margin:10px 0;border:1px solid #ccc;border-radius:6px}
#chat-box{display:none;flex-direction:column;height:100vh;background:#efeae2}
#messages{flex:1;padding:12px;overflow-y:auto;display:flex;flex-direction:column}
.msg{padding:8px 12px;margin:4px 0;border-radius:8px;max-width:75%;font-size:15px}
.me{background:#d9fdd3;align-self:flex-end}
.other{background:#fff;align-self:flex-start}
.tick{font-size:12px;margin-left:6px;color:#8696a0;font-weight:bold}
.tick.seen{color:#53bdeb}
.inp{display:flex;padding:8px;background:#f0f2f5;gap:8px}
.inp input{flex:1;padding:10px;border-radius:20px;border:none;outline:none}
#toast{display:none;position:fixed;top:12px;left:50%;transform:translateX(-50%);background:#111b21;color:#fff;padding:10px 18px;border-radius:20px;font-size:13px;z-index:999;box-shadow:0 4px 12px rgba(0,0,0,0.2)}
</style></head>
<body>
<div id="toast"></div>
<div id="home" style="display:flex;flex-direction:column;height:100vh">
  <div class="header"><span class="logo">Whatsup</span><a href="/logout" style="color:#111;text-decoration:none;font-weight:bold">Logout</a></div>
  <div class="chips">
    <div class="chip active" onclick="chip(this)">All</div>
    <div class="chip" onclick="chip(this)">Favorites</div>
    <div class="chip" onclick="chip(this)">Unread</div>
  </div>
  <div id="user-list"></div>
  <button class="fab" onclick="document.getElementById('modal').style.display='flex'">+</button>
  <div class="nav">
    <span onclick="alert('Chats')">💬 Chats</span>
    <span onclick="alert('Updates')">⭕ Updates</span>
    <span onclick="alert('Calls')">📞 Calls</span>
  </div>
</div>
<div id="modal"><div class="mbox">
  <h3>Nayi Chat</h3>
  <input id="new-u" placeholder="Username likhein">
  <button onclick="document.getElementById('modal').style.display='none'">Cancel</button>
  <button onclick="startChat()" style="background:#25D366;color:#fff;border:none;padding:8px 14px;border-radius:6px">Chat</button>
</div></div>
<div id="chat-box">
  <div class="header"><span onclick="back()" style="font-size:20px;cursor:pointer">←</span><strong id="ctitle"></strong><span></span></div>
  <div id="messages"></div>
  <div class="inp"><input id="minput" placeholder="Message"><button onclick="send()" style="background:#25D366;color:#fff;border:none;border-radius:50%;width:40px">➤</button></div>
</div>
<script>
const ME = "USER_PLACEHOLDER";
let active = null, lastUnread = 0;

function showToast(txt){
  let t = document.getElementById('toast');
  t.innerText = txt; t.style.display = 'block';
  if(navigator.vibrate) navigator.vibrate(200);
  setTimeout(()=>{ t.style.display = 'none'; }, 3500);
}

function loadUsers(){
  fetch('/api/users').then(r=>r.json()).then(u=>{
    let total = u.reduce((s,x)=>s+x.unread, 0);
    if(total > lastUnread) showToast('📩 Naya message aaya hai!');
    lastUnread = total;
    document.title = total ? `(${total}) Whatsup` : 'Whatsup';
    document.getElementById('user-list').innerHTML = u.length ? u.map(x=>`
      <div class="user-item" onclick="openChat('${x.username}')">
        <span>👤 ${x.username}</span>
        ${x.unread ? `<span class="badge">${x.unread}</span>` : ''}
      </div>`).join('') : '<p style="text-align:center;color:#777;margin-top:40px">Koi chat nahi hai. + dabayein</p>';
  });
}
function chip(el){ document.querySelectorAll('.chip').forEach(c=>c.classList.remove('active')); el.classList.add('active'); }
function startChat(){
  let u = document.getElementById('new-u').value.trim();
  if(u){ document.getElementById('modal').style.display='none'; openChat(u); }
}
function openChat(u){
  active = u;
  document.getElementById('home').style.display='none';
  document.getElementById('chat-box').style.display='flex';
  document.getElementById('ctitle').innerText = u;
  loadMsgs();
}
function back(){
  active = null;
  document.getElementById('chat-box').style.display='none';
  document.getElementById('home').style.display='flex';
  loadUsers();
}
function loadMsgs(){
  if(!active){ loadUsers(); return; }
  fetch('/api/messages/'+active).then(r=>r.json()).then(m=>{
    document.getElementById('messages').innerHTML = m.map(x=>{
      let ticks = x.sender===ME ? `<span class="tick ${x.seen?'seen':''}">✓✓</span>` : '';
      return `<div class="msg ${x.sender===ME?'me':'other'}">${x.text}${ticks}</div>`;
    }).join('');
  });
}
function send(){
  let inp = document.getElementById('minput');
  if(!inp.value.trim() || !active) return;
  fetch('/api/messages/'+active, {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({text:inp.value})}).then(()=>{inp.value='';loadMsgs();});
}
setInterval(loadMsgs, 3000);
loadUsers();
</script></body></html>
"""
