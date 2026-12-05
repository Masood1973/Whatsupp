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
<link rel="manifest" href="/manifest.json"><link rel="icon" href="/icon-192.png"><meta name="theme-color" content="#25D366"><title>Whatsup</title><style>
*{box-sizing:border-box;font-family:sans-serif}body{margin:0;background:#fff;height:100vh;display:flex;flex-direction:column}
.header{padding:14px 16px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #eee}.logo{color:#25D366;font-size:22px;font-weight:bold}
.chips{display:flex;gap:8px;padding:10px 16px}.chip{background:#f0f2f5;padding:6px 14px;border-radius:20px;font-size:13px;cursor:pointer}.chip.active{background:#d9fdd3;color:#15803d;font-weight:bold}
.list-area{flex:1;overflow-y:auto;padding-bottom:75px}.user-item{padding:13px 16px;border-bottom:1px solid #f5f5f5;display:flex;justify-content:space-between;align-items:center}
.badge{background:#25D366;color:#fff;font-size:11px;font-weight:bold;padding:2px 7px;border-radius:12px;margin-left:5px}
.fab{position:fixed;bottom:72px;right:18px;width:56px;height:56px;background:#25D366;color:#fff;border-radius:16px;border:none;font-size:26px;box-shadow:0 4px 10px rgba(0,0,0,0.2);z-index:20}
.nav{position:fixed;bottom:0;width:100%;display:flex;justify-content:space-around;padding:8px 0;border-top:1px solid #eee;background:#fff;z-index:20}
.nav-btn{display:flex;flex-direction:column;align-items:center;font-size:12px;color:#54656f;cursor:pointer}.nav-btn.active{color:#111;font-weight:bold}
.nav-ic{padding:2px 14px;border-radius:14px;font-size:17px}.nav-btn.active .nav-ic{background:#d9fdd3}
#modal,#call-modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);justify-content:center;align-items:center;z-index:99}
.mbox{background:#fff;padding:20px;border-radius:12px;width:85%;max-width:300px;text-align:center}.mbox input{width:100%;padding:10px;margin:10px 0;border:1px solid #ccc;border-radius:6px}
#chat-box{display:none;flex-direction:column;height:100vh;background:#efeae2;z-index:50}#messages{flex:1;padding:12px;overflow-y:auto;display:flex;flex-direction:column}
.msg{padding:8px 12px;margin:4px 0;border-radius:8px;max-width:78%;word-wrap:break-word}.me{background:#d9fdd3;align-self:flex-end}.other{background:#fff;align-self:flex-start}
.tick{font-size:12px;margin-left:6px;color:#8696a0;font-weight:bold}.tick.seen{color:#53bdeb}
.inp{display:flex;padding:8px;background:#f0f2f5;gap:6px;align-items:center}
.inp input[type=text]{flex:1;padding:10px 14px;border-radius:20px;border:none;outline:none}
.cbtn{width:40px;height:40px;border-radius:50%;border:none;background:#25D366;color:#fff;font-size:17px;cursor:pointer;display:flex;align-items:center;justify-content:center}
.dl-btn{display:inline-block;margin-top:5px;padding:4px 10px;background:#128C7E;color:#fff;text-decoration:none;border-radius:12px;font-size:12px}
#toast{display:none;position:fixed;top:12px;left:50%;transform:translateX(-50%);background:#111b21;color:#fff;padding:10px 18px;border-radius:20px;font-size:13px;z-index:999}
</style></head><body onclick="unlock()"><div id="toast"></div>
<div id="home" style="display:flex;flex-direction:column;height:100vh">
  <div class="header"><span class="logo">Whatsup</span><a href="/logout" style="color:#111;text-decoration:none;font-weight:bold">Logout</a></div>
  <div id="tab-chats" style="display:flex;flex-direction:column;flex:1;overflow:hidden">
    <div class="chips">
      <div class="chip active" onclick="setFilter('all',this)">All</div>
      <div class="chip" onclick="setFilter('fav',this)">Favorites ⭐</div>
      <div class="chip" onclick="setFilter('unread',this)">Unread <span id="unread-chip"></span></div>
    </div>
    <div id="user-list" class="list-area"></div>
    <button class="fab" onclick="document.getElementById('modal').style.display='flex'">+</button>
  </div>
  <div id="tab-updates" class="list-area" style="display:none;padding:12px">
    <div style="display:flex;gap:8px;margin-bottom:14px">
      <input id="st-input" placeholder="Apna status likhein..." style="flex:1;padding:10px;border:1px solid #ccc;border-radius:20px">
      <button onclick="postStatus()" style="background:#25D366;color:#fff;border:none;padding:0 16px;border-radius:20px;font-weight:bold">Post</button>
    </div>
    <h4 style="margin:6px 0;color:#54656f">Recent Updates (24h)</h4>
    <div id="status-list"></div>
  </div>
  <div id="tab-calls" class="list-area" style="display:none;padding:12px">
    <h4 style="margin:6px 0;color:#54656f">Select User to Call</h4>
    <div id="call-users"></div>
    <h4 style="margin:14px 0 6px;color:#54656f">Recent Call History</h4>
    <div id="call-logs"></div>
  </div>
  <div class="nav">
    <div class="nav-btn active" onclick="switchTab('chats',this)"><div class="nav-ic">💬</div><span>Chats</span></div>
    <div class="nav-btn" onclick="switchTab('updates',this)"><div class="nav-ic">⭕<span id="st-badge" class="badge" style="display:none">0</span></div><span>Updates</span></div>
    <div class="nav-btn" onclick="switchTab('calls',this)"><div class="nav-ic">📞</div><span>Calls</span></div>
  </div>
</div>
<div id="modal"><div class="mbox"><h3>Nayi Chat</h3><input id="new-u" placeholder="Username likhein"><button onclick="document.getElementById('modal').style.display='none'">Cancel</button><button onclick="startChat()" style="background:#25D366;color:#fff;border:none;padding:8px 14px;border-radius:6px">Chat</button></div></div>
<div id="call-modal"><div class="mbox" style="background:#111b21;color:#fff"><div style="font-size:40px">📞</div><h3 id="calling-name">Calling...</h3><p style="color:#25D366">Ringing...</p><button onclick="document.getElementById('call-modal').style.display='none'" style="background:#ef4444;color:#fff;border:none;padding:10px 24px;border-radius:24px;font-weight:bold">End Call</button></div></div>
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
<script>const ME = "USER_PLACEHOLDER";</script>
<script src="/static/script.js"></script>
</body></html>"""
<script src="/static/app1.js"></script>
<script src="/static/app2.js"></script>
