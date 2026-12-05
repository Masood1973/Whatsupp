import os
import sqlite3
from flask import Flask, render_template_string, request, redirect, url_for, session, jsonify
from flask_socketio import SocketIO, emit, join_room
from werkzeug.security import generate_password_hash, check_password_hash

app = Flask(__name__)
app.config['SECRET_KEY'] = 'whatsup_private_secret_key_786'
socketio = SocketIO(app, cors_allowed_origins="*", async_mode='threading')

DB_NAME = "whatsup_app.db"

def init_db():
    conn = sqlite3.connect(DB_NAME)
    c = conn.cursor()
    c.execute('''
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL
        )
    ''')
    c.execute('''
        CREATE TABLE IF NOT EXISTS contacts (
            owner TEXT NOT NULL,
            contact_username TEXT NOT NULL,
            UNIQUE(owner, contact_username)
        )
    ''')
    c.execute('''
        CREATE TABLE IF NOT EXISTS private_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            sender TEXT NOT NULL,
            receiver TEXT NOT NULL,
            text TEXT NOT NULL,
            time TEXT NOT NULL
        )
    ''')
    conn.commit()
    conn.close()

init_db()

AUTH_HTML = """<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Whatsup - Sign In</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body { background-color: #e9edef; display: flex; justify-content: center; align-items: center; height: 100vh; padding: 15px; }
        .card { width: 100%; max-width: 380px; background: #ffffff; padding: 32px 24px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); text-align: center; }
        .logo { color: #1ea952; font-size: 32px; font-weight: 800; margin-bottom: 6px; }
        .sub { color: #667781; font-size: 14px; margin-bottom: 24px; }
        .field { text-align: left; margin-bottom: 14px; }
        .field label { display: block; font-size: 13px; color: #54656f; margin-bottom: 5px; font-weight: 600; }
        .field input { width: 100%; padding: 12px 14px; border: 1px solid #d1d7db; border-radius: 10px; font-size: 15px; outline: none; }
        .field input:focus { border-color: #1ea952; }
        .btn { width: 100%; background: #1ea952; color: #fff; border: none; padding: 13px; border-radius: 10px; font-size: 16px; font-weight: 700; cursor: pointer; margin-top: 6px; }
        .btn:hover { background: #178c43; }
        .links { display: flex; justify-content: space-between; margin-top: 16px; font-size: 13.5px; }
        .links a { color: #1ea952; text-decoration: none; font-weight: 600; cursor: pointer; }
        .msg-box { padding: 10px; border-radius: 8px; font-size: 13px; margin-bottom: 16px; }
        .err { background: #fdecea; color: #d93025; }
        .ok { background: #d8fdd2; color: #0b5a28; }
    </style>
</head>
<body>
<div class="card">
    <div class="logo">Whatsup</div>
    <div class="sub" id="formSubtitle">Sign in to continue</div>

    {% if error %}<div class="msg-box err">{{ error }}</div>{% endif %}
    {% if success %}<div class="msg-box ok">{{ success }}</div>{% endif %}

    <!-- LOGIN FORM -->
    <form id="loginForm" method="POST" action="/login">
        <div class="field">
            <label>Username or Email</label>
            <input type="text" name="identifier" placeholder="Enter username or email" required>
        </div>
        <div class="field">
            <label>Password</label>
            <input type="password" name="password" placeholder="Enter password" required>
        </div>
        <button type="submit" class="btn">Sign In</button>
        <div class="links">
            <a onclick="switchView('forgot')">Forgot Password?</a>
            <a onclick="switchView('signup')">Sign Up</a>
        </div>
    </form>

    <!-- SIGN UP FORM -->
    <form id="signupForm" method="POST" action="/signup" style="display:none;">
        <div class="field">
            <label>Username</label>
            <input type="text" name="username" placeholder="Choose a unique username" required>
        </div>
        <div class="field">
            <label>Email</label>
            <input type="email" name="email" placeholder="Enter your email" required>
        </div>
        <div class="field">
            <label>Password</label>
            <input type="password" name="password" placeholder="Create password" required>
        </div>
        <button type="submit" class="btn">Sign Up</button>
        <div class="links" style="justify-content:center;">
            <a onclick="switchView('login')">Already have an account? Sign In</a>
        </div>
    </form>

    <!-- FORGOT PASSWORD FORM -->
    <form id="forgotForm" method="POST" action="/forgot" style="display:none;">
        <div class="field">
            <label>Registered Email</label>
            <input type="email" name="email" placeholder="Enter your registered email" required>
        </div>
        <div class="field">
            <label>New Password</label>
            <input type="password" name="new_password" placeholder="Enter new password" required>
        </div>
        <button type="submit" class="btn">Reset Password</button>
        <div class="links" style="justify-content:center;">
            <a onclick="switchView('login')">Back to Sign In</a>
        </div>
    </form>
</div>

<script>
    function switchView(view) {
        document.getElementById('loginForm').style.display = view === 'login' ? 'block' : 'none';
        document.getElementById('signupForm').style.display = view === 'signup' ? 'block' : 'none';
        document.getElementById('forgotForm').style.display = view === 'forgot' ? 'block' : 'none';
        const titles = { login: 'Sign in to continue', signup: 'Create your Whatsup account', forgot: 'Reset your password' };
        document.getElementById('formSubtitle').innerText = titles[view];
    }
</script>
</body>
</html>"""

APP_HTML = """<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Whatsup</title>
    <script src="https://cloudflare.com"></script>
    <link rel="stylesheet" href="https://cloudflare.com">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
        body { background-color: #e9edef; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .app-shell { width: 100%; max-width: 430px; height: 100vh; max-height: 900px; background: #ffffff; display: flex; flex-direction: column; position: relative; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.15); }
        .top-header { padding: 14px 16px 8px; display: flex; justify-content: space-between; align-items: center; background: #fff; }
        .logo { color: #1ea952; font-size: 24px; font-weight: 700; letter-spacing: -0.5px; }
        .top-icons { display: flex; gap: 20px; color: #111b21; font-size: 20px; cursor: pointer; align-items: center; }
        .search-wrap { padding: 4px 16px 10px; background: #fff; }
        .search-box { background: #f0f2f5; border-radius: 24px; padding: 10px 16px; display: flex; align-items: center; gap: 12px; color: #54656f; }
        .search-box input { border: none; background: transparent; outline: none; width: 100%; font-size: 15px; color: #111b21; }
        .chips { display: flex; gap: 8px; padding: 2px 16px 12px; overflow-x: auto; scrollbar-width: none; background: #fff; }
        .chips::-webkit-scrollbar { display: none; }
        .chip { background: #f0f2f5; color: #54656f; padding: 6px 14px; border-radius: 18px; font-size: 13px; font-weight: 500; white-space: nowrap; cursor: pointer; border: none; }
        .chip.active { background: #d8fdd2; color: #0b5a28; font-weight: 600; }
        .chat-list { flex: 1; overflow-y: auto; padding-bottom: 80px; }
        .empty-state { text-align: center; color: #8696a0; margin-top: 80px; padding: 0 30px; font-size: 14px; line-height: 1.5; }
        .chat-item { display: flex; align-items: center; padding: 12px 16px; gap: 14px; cursor: pointer; }
        .chat-item:hover { background: #f5f6f6; }
        .avatar { width: 50px; height: 50px; border-radius: 50%; background: #1ea952; display: flex; align-items: center; justify-content: center; color: #ffffff; font-size: 20px; flex-shrink: 0; font-weight: bold; }
        .chat-info { flex: 1; min-width: 0; }
        .chat-row-top { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 3px; }
        .chat-name { font-size: 16px; font-weight: 600; color: #111b21; }
        .chat-time { font-size: 12px; color: #667781; }
        .chat-sub { font-size: 14px; color: #667781; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .badge { background: #1ea952; color: white; font-size: 11px; font-weight: 700; min-width: 20px; height: 20px; border-radius: 10px; display: flex; align-items: center; justify-content: center; padding: 0 6px; }
        .fab { position: absolute; bottom: 82px; right: 18px; width: 56px; height: 56px; border-radius: 16px; background: #1ea952; color: white; display: flex; align-items: center; justify-content: center; font-size: 22px; box-shadow: 0 4px 12px rgba(30, 169, 82, 0.4); cursor: pointer; z-index: 10; border: none; }
        .bottom-nav { position: absolute; bottom: 0; width: 100%; height: 68px; background: #ffffff; border-top: 1px solid #f0f2f5; display: flex; justify-content: space-around; align-items: center; z-index: 10; }
.nav-item { display: flex; flex-direction: column; align-items: center; gap: 4px; color: #54656f; font-size: 12px; font-weight: 500; cursor: pointer; width: 25%; }
.nav-icon-wrap { padding: 4px 18px; border-radius: 16px; font-size: 19px; position: relative; }
.nav-item.active .nav-icon-wrap { background: #d8fdd2; color: #0b5a28; }
.nav-item.active { color: #111b21; font-weight: 700; }
.nav-badge { position: absolute; top: -2px; right: 8px; background: #1ea952; color: white; font-size: 10px; font-weight: bold; padding: 1px 5px; border-radius: 10px; }
.chat-room { position: absolute; inset: 0; background: #efeae2; display: none; flex-direction: column; z-index: 50; }
.chat-room.open { display: flex; }
.room-header { background: #ffffff; padding: 10px 12px; display: flex; align-items: center; gap: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
.back-btn { font-size: 20px; color: #111b21; cursor: pointer; padding: 6px; }
.room-messages { flex: 1; padding: 14px; overflow-y: auto; display: flex; flex-direction: column; gap: 8px; background-color: #efeae2; }
.msg { max-width: 78%; padding: 8px 12px; border-radius: 10px; font-size: 14.5px; line-height: 1.35; box-shadow: 0 1px 1px rgba(0,0,0,0.1); word-wrap: break-word; }
.msg.sent { background: #d9fdd3; align-self: flex-end; border-top-right-radius: 2px; }
.msg.received { background: #ffffff; align-self: flex-start; border-top-left-radius: 2px; }
.msg-time { font-size: 10px; color: #667781; float: right; margin-left: 8px; margin-top: 5px; }
.room-input { padding: 8px 10px; background: #f0f2f5; display: flex; align-items: center; gap: 8px; }
.room-input input { flex: 1; background: #ffffff; border: none; padding: 11px 16px; border-radius: 24px; outline: none; font-size: 15px; }
.send-btn { width: 44px; height: 44px; border-radius: 50%; background: #1ea952; color: white; border: none; font-size: 17px; cursor: pointer; display: flex; align-items: center; justify-content: center; }
.modal-bg { position: absolute; inset: 0; background: rgba(0,0,0,0.45); display: none; justify-content: center; align-items: center; z-index: 60; padding: 20px; }
.modal-bg.open { display: flex; }
.modal-card { background: #fff; width: 100%; max-width: 340px; padding: 22px; border-radius: 16px; }
.modal-card h3 { margin-bottom: 12px; color: #111b21; font-size: 18px; }
.modal-card input { width: 100%; padding: 11px 14px; border: 1px solid #d1d7db; border-radius: 10px; margin-bottom: 14px; outline: none; font-size: 14px; }
.modal-btns { display: flex; justify-content: flex-end; gap: 10px; }
.m-btn { padding: 9px 16px; border-radius: 8px; border: none; font-weight: 600; cursor: pointer; }
.tab-screen { display: none; flex: 1; align-items: center; justify-content: center; flex-direction: column; color: #667781; gap: 10px; padding: 20px; text-align: center; }
.tab-screen.active { display: flex; }





Whatsup









All
Favorites
Communities
Unread



Updates
No status updates right now.

Communities
Create and manage communities here.

Calls
No recent calls.


0

Chats



Updates



Communities



Calls

Add New Contact



Cancel
Add & Chat



U


online










const socket = io();
const myUsername = {{ username | tojson }};
let contactsList = {{ contacts | tojson }};
let activePeer = null;
socket.on('connect', () => {
socket.emit('register_user', { username: myUsername });
});
function renderChats(list = contactsList) {
const container = document.getElementById('chatList');
container.innerHTML = '';
let totalUnread = 0;
if (list.length === 0) {
container.innerHTML = 'Abhi koi contact nahi hai.
Neeche green + button daba kar friend ko add karein!';
}
list.forEach(c => {
totalUnread += (c.unread || 0);
const div = document.createElement('div');
div.className = 'chat-item';
div.onclick = () => openChat(c.username);
const badge = c.unread ? <span class="badge">${c.unread}</span> : '';
div.innerHTML = <div class="avatar">${c.username.charAt(0).toUpperCase()}</div> <div class="chat-info"> <div class="chat-row-top"> <span class="chat-name">${c.username}</span> <span class="chat-time">${c.time || ''}</span> </div> <div style="display:flex; justify-content:space-between; align-items:center;"> <span class="chat-sub">${c.last_msg || 'Tap to start individual chat'}</span> ${badge} </div> </div>;
container.appendChild(div);
});
const navBadge = document.getElementById('navBadge');
if (totalUnread > 0) {
navBadge.style.display = 'block';
navBadge.innerText = totalUnread;
document.getElementById('unreadChip').innerText = 'Unread ' + totalUnread;
} else {
navBadge.style.display = 'none';
document.getElementById('unreadChip').innerText = 'Unread';
}
}
async function openChat(peerUsername) {
activePeer = peerUsername;
const c = contactsList.find(x => x.username === peerUsername);
if (c) c.unread = 0;
renderChats();
document.getElementById('roomTitle').innerText = peerUsername;
document.getElementById('roomAvatar').innerText = peerUsername.charAt(0).toUpperCase();
const box = document.getElementById('roomMessages');
box.innerHTML = '';
document.getElementById('chatRoom').classList.add('open');
const res = await fetch('/api/messages/' + encodeURIComponent(peerUsername));
const msgs = await res.json();
msgs.forEach(m => appendMsg(m.sender, m.text, m.time));
}
function closeChat() {
activePeer = null;
document.getElementById('chatRoom').classList.remove('open');
}
function appendMsg(sender, text, timeStr) {
const isMe = sender === myUsername;
const div = document.createElement('div');
div.className = 'msg ' + (isMe ? 'sent' : 'received');
div.innerHTML = ${text}<span class="msg-time">${timeStr}</span>;
const box = document.getElementById('roomMessages');
box.appendChild(div);
box.scrollTop = box.scrollHeight;
}
function sendMessage() {
const input = document.getElementById('msgInput');
const text = input.value.trim();
if (!text || !activePeer) return;
const now = new Date();
const timeStr = now.getHours().toString().padStart(2, '0') + ':' + now.getMinutes().toString().padStart(2, '0');
socket.emit('private_message', {
sender: myUsername,
receiver: activePeer,
text: text,
time: timeStr
});
appendMsg(myUsername, text, timeStr);
const c = contactsList.find(x => x.username === activePeer);
if (c) {
c.last_msg = text;
c.time = timeStr;
}
renderChats();
input.value = '';
}
socket.on('new_private_message', (data) => {
let c = contactsList.find(x => x.username === data.sender);
if (!c) {
c = { username: data.sender, last_msg: data.text, time: data.time, unread: 0 };
contactsList.unshift(c);
}
c.last_msg = data.text;
c.time = data.time;
if (activePeer === data.sender) {
appendMsg(data.sender, data.text, data.time);
} else {
c.unread = (c.unread || 0) + 1;
}
renderChats();
});
function openAddModal() {
document.getElementById('addError').style.display = 'none';
document.getElementById('contactQuery').value = '';
document.getElementById('addModal').classList.add('open');
}
function closeAddModal() {
document.getElementById('addModal').classList.remove('open');
}
async function submitAddContact() {
const q = document.getElementById('contactQuery').value.trim();
if (!q) return;
const res = await fetch('/api/add_contact', {
method: 'POST',
headers: { 'Content-Type': 'application/json' },
body: JSON.stringify({ query: q })
});
const data = await res.json();
if (data.error) {
const err = document.getElementById('addError');
err.innerText = data.error;
err.style.display = 'block';
} else {
closeAddModal();
if (!contactsList.find(x => x.username === data.username)) {
contactsList.unshift({ username: data.username, last_msg: '', time: '', unread: 0 });
}
renderChats();
openChat(data.username);
}
}
function filterChats() {
const q = document.getElementById('searchInput').value.toLowerCase();
renderChats(contactsList.filter(c => c.username.toLowerCase().includes(q)));
}
function setChip(btn, type) {
document.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
btn.classList.add('active');
if (type === 'unread') renderChats(contactsList.filter(c => c.unread > 0));
else renderChats(contactsList);
}
function switchTab(tab, el) {
document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
el.classList.add('active');
document.getElementById('tab-chats').style.display = tab === 'chats' ? 'flex' : 'none';
document.querySelectorAll('.tab-screen').forEach(s => s.classList.remove('active'));
if (tab !== 'chats') document.getElementById('tab-' + tab).classList.add('active');
}
renderChats();


"""
@app.route('/')
def home():
if 'username' not in session:
return render_template_string(AUTH_HTML)
me = session['username']
conn = sqlite3.connect(DB_NAME)
c = conn.cursor()
c.execute("SELECT contact_username FROM contacts WHERE owner = ?", (me,))
rows = c.fetchall()
contacts = []
for (peer,) in rows:
c.execute('''
SELECT text, time FROM private_messages
WHERE (sender = ? AND receiver = ?) OR (sender = ? AND receiver = ?)
ORDER BY id DESC LIMIT 1
''', (me, peer, peer, me))
last = c.fetchone()
contacts.append({
"username": peer,
"last_msg": last[0] if last else "",
"time": last[1] if last else "",
"unread": 0
})
conn.close()
return render_template_string(APP_HTML, username=me, contacts=contacts)
@app.route('/signup', methods=['POST'])
def signup():
username = request.form.get('username', '').strip()
email = request.form.get('email', '').strip().lower()
password = request.form.get('password', '')
if not username or not email or not password:
return render_template_string(AUTH_HTML, error="All fields are required.")
try:
conn = sqlite3.connect(DB_NAME)
c = conn.cursor()
c.execute("INSERT INTO users (username, email, password) VALUES (?, ?, ?)",
(username, email, generate_password_hash(password)))
conn.commit()
conn.close()
session['username'] = username
return redirect(url_for('home'))
except sqlite3.IntegrityError:
return render_template_string(AUTH_HTML, error="Username or Email already exists.")
@app.route('/login', methods=['POST'])
def login():
identifier = request.form.get('identifier', '').strip()
password = request.form.get('password', '')
conn = sqlite3.connect(DB_NAME)
c = conn.cursor()
c.execute("SELECT username, password FROM users WHERE username = ? OR email = ?",
(identifier, identifier.lower()))
user = c.fetchone()
conn.close()
if user and check_password_hash(user[1], password):
session['username'] = user[0]
return redirect(url_for('home'))
return render_template_string(AUTH_HTML, error="Invalid username/email or password.")
@app.route('/forgot', methods=['POST'])
def forgot():
email = request.form.get('email', '').strip().lower()
new_pw = request.form.get('new_password', '')
conn = sqlite3.connect(DB_NAME)
c = conn.cursor()
c.execute("SELECT id FROM users WHERE email = ?", (email,))
user = c.fetchone()
if not user:
conn.close()
return render_template_string(AUTH_HTML, error="No account found with this email.")
c.execute("UPDATE users SET password = ? WHERE email = ?", (generate_password_hash(new_pw), email))
conn.commit()
conn.close()
return render_template_string(AUTH_HTML, success="Password updated! Now please Sign In.")
@app.route('/logout')
def logout():
session.clear()
return redirect(url_for('home'))
@app.route('/api/add_contact', methods=['POST'])
def add_contact():
if 'username' not in session:
return jsonify({"error": "Unauthorized"}), 401
me = session['username']
query = request.json.get('query', '').strip()
conn = sqlite3.connect(DB_NAME)
c = conn.cursor()
c.execute("SELECT username FROM users WHERE username = ? OR email = ?", (query, query.lower()))
target = c.fetchone()
if not target:
conn.close()
return jsonify({"error": "User not found! Ask your friend to Sign Up first."})
target_user = target[0]
if target_user == me:
conn.close()
return jsonify({"error": "You cannot add yourself."})
c.execute("INSERT OR IGNORE INTO contacts (owner, contact_username) VALUES (?, ?)", (me, target_user))
c.execute("INSERT OR IGNORE INTO contacts (owner, contact_username) VALUES (?, ?)", (target_user, me))
conn.commit()
conn.close()
return jsonify({"username": target_user})
@app.route('/api/messages/')
def get_messages(peer):
if 'username' not in session:
return jsonify([])
me = session['username']
conn = sqlite3.connect(DB_NAME)
c = conn.cursor()
c.execute('''
SELECT sender, text, time FROM private_messages
WHERE (sender = ? AND receiver = ?) OR (sender = ? AND receiver = ?)
ORDER BY id ASC
''', (me, peer, peer, me))
rows = c.fetchall()
conn.close()
return jsonify([{"sender": r[0], "text": r[1], "time": r[2]} for r in rows])
@socketio.on('register_user')
def on_register(data):
join_room(data['username'])
@socketio.on('private_message')
def on_private_message(data):
conn = sqlite3.connect(DB_NAME)
c = conn.cursor()
c.execute("INSERT INTO private_messages (sender, receiver, text, time) VALUES (?, ?, ?, ?)",
(data['sender'], data['receiver'], data['text'], data['time']))
c.execute("INSERT OR IGNORE INTO contacts (owner, contact_username) VALUES (?, ?)",
(data['receiver'], data['sender']))
conn.commit()
conn.close()
emit('new_private_message', data, room=data['receiver'])
if name == 'main':
port = int(os.environ.get("PORT", 5000))
socketio.run(app, host='0.0.0.0', port=port, allow_unsafe_werkzeug=True)
