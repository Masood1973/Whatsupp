import os
from flask import Flask, request, redirect, session, jsonify
import psycopg
from psycopg.rows import dict_row

app = Flask(__name__)
app.secret_key = "whatsup_key_123"
DATABASE_URL = os.environ.get("DATABASE_URL")

def get_db():
    return psycopg.connect(DATABASE_URL, row_factory=dict_row)

with get_db() as conn:
    with conn.cursor() as cur:
        cur.execute("""
            CREATE TABLE IF NOT EXISTS users (id SERIAL PRIMARY KEY, username TEXT UNIQUE, password TEXT);
            CREATE TABLE IF NOT EXISTS messages (id SERIAL PRIMARY KEY, sender TEXT, receiver TEXT, text TEXT);
        """)
        conn.commit()

LOGIN_HTML = """
<!DOCTYPE html>
<html>
<head><meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
body{font-family:sans-serif;background:#fff;display:flex;justify-content:center;align-items:center;height:100vh;margin:0}
.box{width:85%;max-width:320px;text-align:center}
h2{color:#25D366;font-size:28px}
input{width:100%;padding:12px;margin:8px 0;border:1px solid #ccc;border-radius:8px;box-sizing:border-box}
button{width:48%;padding:12px;border:none;border-radius:8px;background:#25D366;color:#fff;font-weight:bold;margin-top:8px}
</style></head>
<body><div class="box"><h2>WhatsApp</h2>
<form method="POST">
<input name="username" placeholder="Username" required>
<input name="password" type="password" placeholder="Password" required>
<button name="action" value="login">Login</button>
<button name="action" value="register" style="background:#128C7E">Sign Up</button>
</form></div></body></html>
"""

CHAT_HTML = """
<!DOCTYPE html>
<html>
<head><meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
*{box-sizing:border-box;font-family:sans-serif}
body{margin:0;background:#fff;height:100vh;display:flex;flex-direction:column}
.header{padding:14px 16px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #eee}
.logo{color:#25D366;font-size:22px;font-weight:bold}
.chips{display:flex;gap:8px;padding:10px 16px}
.chip{background:#f0f2f5;padding:6px 14px;border-radius:20px;font-size:13px}
.chip.active{background:#d9fdd3;color:#15803d;font-weight:bold}
#user-list{flex:1;overflow-y:auto}
.user-item{padding:14px 16px;border-bottom:1px solid #f5f5f5;font-weight:bold}
.fab{position:fixed;bottom:70px;right:18px;width:56px;height:56px;background:#25D366;color:#fff;border-radius:16px;border:none;font-size:28px;box-shadow:0 4px 10px rgba(0,0,0,0.2)}
.nav{display:flex;justify-content:space-around;padding:10px 0;border-top:1px solid #eee;background:#fff}
#modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);justify-content:center;align-items:center}
.mbox{background:#fff;padding:20px;border-radius:12px;width:85%;max-width:300px;text-align:center}
.mbox input{width:100%;padding:10px;margin:10px 0;border:1px solid #ccc;border-radius:6px}
#chat-box{display:none;flex-direction:column;height:100vh;background:#efeae2}
#messages{flex:1;padding:12px;overflow-y:auto;display:flex;flex-direction:column}
.msg{padding:8px 12px;margin:4px 0;border-radius:8px;max-width:75%}
.me{background:#d9fdd3;align-self:flex-end}
.other{background:#fff;align-self:flex-start}
.inp{display:flex;padding:8px;background:#f0f2f5;gap:8px}
.inp input{flex:1;padding:10px;border-radius:20px;border:none}
</style></head>
<body>
<div id="home" style="display:flex;flex-direction:column;height:100vh">
  <div class="header"><span class="logo">WhatsApp</span><a href="/logout" style="color:#111;text-decoration:none;font-weight:bold">Logout</a></div>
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
  <div class="header"><span onclick="back()" style="font-size:20px">←</span><strong id="ctitle"></strong><span></span></div>
  <div id="messages"></div>
  <div class="inp"><input id="minput" placeholder="Message"><button onclick="send()" style="background:#25D366;color:#fff;border:none;border-radius:50%;width:40px">➤</button></div>
</div>

<script>
const ME = "USER_PLACEHOLDER";
let active = null;
function loadUsers(){
  fetch('/api/users').then(r=>r.json()).then(u=>{
    document.getElementById('user-list').innerHTML = u.length ? u.map(x=>`<div class="user-item" onclick="openChat('${x}')">👤 ${x}</div>`).join('') : '<p style="text-align:center;color:#777;margin-top:40px">Koi chat nahi hai. + dabayein</p>';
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
  if(!active) return;
  fetch('/api/messages/'+active).then(r=>r.json()).then(m=>{
    document.getElementById('messages').innerHTML = m.map(x=>`<div class="msg ${x.sender===ME?'me':'other'}">${x.text}</div>`).join('');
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

@app.route("/", methods=["GET", "POST"])
def index():
    if request.method == "POST":
        u = request.form["username"].strip()
        p = request.form["password"].strip()
        act = request.form["action"]
        with get_db() as conn:
            with conn.cursor() as cur:
                if act == "register":
                    cur.execute("INSERT INTO users (username, password) VALUES (%s, %s) ON CONFLICT DO NOTHING", (u, p))
                    conn.commit()
                    session["user"] = u
                    return redirect("/chat")
                cur.execute("SELECT * FROM users WHERE username=%s AND password=%s", (u, p))
                if cur.fetchone():
                    session["user"] = u
                    return redirect("/chat")
    return LOGIN_HTML

@app.route("/chat")
def chat():
    if "user" not in session: return redirect("/")
    return CHAT_HTML.replace("USER_PLACEHOLDER", session["user"])

@app.route("/api/users")
def get_users():
    if "user" not in session: return jsonify([])
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("SELECT username FROM users WHERE username != %s", (session["user"],))
            return jsonify([r["username"] for r in cur.fetchall()])

@app.route("/api/messages/<other>", methods=["GET", "POST"])
def msgs(other):
    if "user" not in session: return jsonify([])
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            if request.method == "POST":
                cur.execute("INSERT INTO messages (sender, receiver, text) VALUES (%s, %s, %s)", (me, other, request.json.get("text")))
                conn.commit()
                return jsonify({"ok": 1})
            cur.execute("SELECT sender, text FROM messages WHERE (sender=%s AND receiver=%s) OR (sender=%s AND receiver=%s) ORDER BY id", (me, other, other, me))
            return jsonify(cur.fetchall())

@app.route("/logout")
def logout():
    session.clear()
    return redirect("/")

if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000)
