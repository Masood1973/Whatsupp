import os
import psycopg
from flask import Flask, render_template_string, request, redirect, url_for, session, jsonify
from flask_socketio import SocketIO, emit, join_room
from werkzeug.security import generate_password_hash, check_password_hash

app = Flask(__name__)
app.config['SECRET_KEY'] = 'whatsup_private_secret_key_786'
socketio = SocketIO(app, cors_allowed_origins="*", async_mode='threading')

DATABASE_URL = os.environ.get("DATABASE_URL")

def get_db():
    return psycopg.connect(DATABASE_URL)

def init_db():
    conn = get_db()
    c = conn.cursor()
    c.execute('''
        CREATE TABLE IF NOT EXISTS users (
            id SERIAL PRIMARY KEY,
            username VARCHAR(100) UNIQUE NOT NULL,
            email VARCHAR(150) UNIQUE NOT NULL,
            password TEXT NOT NULL
        )
    ''')
    c.execute('''
        CREATE TABLE IF NOT EXISTS contacts (
            owner VARCHAR(100) NOT NULL,
            contact_username VARCHAR(100) NOT NULL,
            UNIQUE(owner, contact_username)
        )
    ''')
    c.execute('''
        CREATE TABLE IF NOT EXISTS private_messages (
            id SERIAL PRIMARY KEY,
            sender VARCHAR(100) NOT NULL,
            receiver VARCHAR(100) NOT NULL,
            text TEXT NOT NULL,
            time VARCHAR(20) NOT NULL
        )
    ''')
    conn.commit()
    c.close()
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
    <form id="loginForm" method="POST" action="/login">
        <div class="field"><label>Username or Email</label><input type="text" name="identifier" placeholder="Enter username or email" required></div>
        <div class="field"><label>Password</label><input type="password" name="password" placeholder="Enter password" required></div>
        <button type="submit" class="btn">Sign In</button>
        <div class="links"><a onclick="switchView('forgot')">Forgot Password?</a><a onclick="switchView('signup')">Sign Up</a></div>
    </form>
    <form id="signupForm" method="POST" action="/signup" style="display:none;">
        <div class="field"><label>Username</label><input type="text" name="username" placeholder="Choose unique username" required></div>
        <div class="field"><label>Email</label><input type="email" name="email" placeholder="Enter email" required></div>
        <div class="field"><label>Password</label><input type="password" name="password" placeholder="Create password" required></div>
        <button type="submit" class="btn">Sign Up</button>
        <div class="links" style="justify-content:center;"><a onclick="switchView('login')">Already have an account? Sign In</a></div>
    </form>
    <form id="forgotForm" method="POST" action="/forgot" style="display:none;">
        <div class="field"><label>Registered Email</label><input type="email" name="email" placeholder="Enter registered email" required></div>
        <div class="field"><label>New Password</label><input type="password" name="new_password" placeholder="Enter new password" required></div>
        <button type="submit" class="btn">Reset Password</button>
        <div class="links" style="justify-content:center;"><a onclick="switchView('login')">Back to Sign In</a></div>
    </form>
</div>
<script>
    function switchView(v) {
        document.getElementById('loginForm').style.display = v === 'login' ? 'block' : 'none';
        document.getElementById('signupForm').style.display = v === 'signup' ? 'block' : 'none';
        document.getElementById('forgotForm').style.display = v === 'forgot' ? 'block' : 'none';
        var t = { login: 'Sign in to continue', signup: 'Create your Whatsup account', forgot: 'Reset your password' };
        document.getElementById('formSubtitle').innerText = t[v];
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
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body { background-color: #e9edef; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .app-shell { width: 100%; max-width: 430px; height: 100vh; max-height: 900px; background: #ffffff; display: flex; flex-direction: column; position: relative; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.15); }
        .top-header { padding: 14px 16px 8px; display: flex; justify-content: space-between; align-items: center; background: #fff; }
        .logo { color: #1ea952; font-size: 24px; font-weight: 700; }
        .top-icons { display: flex; gap: 20px; color: #111b21; font-size: 20px; cursor: pointer; align-items: center; }
        .search-wrap { padding: 4px 16px 10px; background: #fff; }
        .search-box { background: #f0f2f5; border-radius: 24px; padding: 10px 16px; display: flex; align-items: center; gap: 12px; color: #54656f; }
        .search-box input { border: none; background: transparent; outline: none; width: 100%; font-size: 15px; }
        .chips { display: flex; gap: 8px; padding: 2px 16px 12px; overflow-x: auto; scrollbar-width: none; background: #fff; }
        .chip { background: #f0f2f5; color: #54656f; padding: 6px 14px; border-radius: 18px; font-size: 13px; font-weight: 500; white-space: nowrap; cursor: pointer; border: none; }
        .chip.active { background: #d8fdd2; color: #0b5a28; font-weight: 600; }
        .chat-list { flex: 1; overflow-y: auto; padding-bottom: 80px; }
        .empty-state { text-align: center; color: #8696a0; margin-top: 80px; padding: 0 30px; font-size: 14px; line-height: 1.5; }
        .chat-item { display: flex; align-items: center; padding: 12px 16px; gap: 14px; cursor: pointer; }
        .chat-item:hover { background: #f5f6f6; }
        .avatar { width: 50px; height: 50px; border-radius: 50%; background: #1ea952; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 20px; flex-shrink: 0; font-weight: bold; }
        .chat-info { flex: 1; min-width: 0; }
        .chat-row-top { display: flex; justify-content: space-between; margin-bottom: 3px; }
        .chat-name { font-size: 16px; font-weight: 600; color: #111b21; }
        .chat-time { font-size: 12px; color: #667781; }
        .chat-sub { font-size: 14px; color: #667781; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .badge { background: #1ea952; color: white; font-size: 11px; font-weight: 700; min-width: 20px; height: 20px; border-radius: 10px; display: flex; align-items: center; justify-content: center; padding: 0 6px; }
        .fab { position: absolute; bottom: 82px; right: 18px; width: 56px; height: 56px; border-radius: 16px; background: #1ea952; color: white; display: flex; align-items: center; justify-content: center; font-size: 22px; box-shadow: 0 4px 12px rgba(30,169,82,0.4); cursor: pointer; z-index: 10; border: none; }
        .bottom-nav { position: absolute; bottom: 0; width: 100%; height: 68px; background: #fff; border-top: 1px solid #f0f2f5; display: flex; justify-content: space-around; align-items: center; z-index: 10; }
        .nav-item { display: flex; flex-direction: column; align-items: center; gap: 4px; color: #54656f; font-size: 12px; font-weight: 500; cursor: pointer; width: 25%; }
        .nav-icon-wrap { padding: 4px 18px; border-radius: 16px; font-size: 19px; position: relative; }
        .nav-item.active .nav-icon-wrap { background: #d8fdd2; color: #0b5a28; }
        .nav-item.active { color: #111b21; font-weight: 700; }
        .nav-badge { position: absolute; top: -2px; right: 8px; background: #1ea952; color: white; font-size: 10px; font-weight: bold; padding: 1px 5px; border-radius: 10px; }
        .chat-room { position: absolute; inset: 0; background: #efeae2; display: none; flex-direction: column; z-index: 50; }
        .chat-room.open { display: flex; }
        .room-header { background: #fff; padding: 10px 12px; display: flex; align-items: center; gap: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
        .back-btn { font-size: 20px; color: #111b21; cursor: pointer; padding: 6px; }
        .room-messages { flex: 1; padding: 14px; overflow-y: auto; display: flex; flex-direction: column; gap: 8px; }
        .msg { max-width: 78%; padding: 8px 12px; border-radius: 10px; font-size: 14.5px; box-shadow: 0 1px 1px rgba(0,0,0,0.1); word-wrap: break-word; }
        .msg.sent { background: #d9fdd3; align-self: flex-end; border-top-right-radius: 2px; }
        .msg.received { background: #fff; align-self: flex-start; border-top-left-radius: 2px; }
        .msg-time { font-size: 10px; color: #667781; float: right; margin-left: 8px; margin-top: 5px; }
        .room-input { padding: 8px 10px; background: #f0f2f5; display: flex; align-items: center; gap: 8px; }
        .room-input input { flex: 1; background: #fff; border: none; padding: 11px 16px; border-radius: 24px; outline: none; font-size: 15px; }
        .send-btn { width: 44px; height: 44px; border-radius: 50%; background: #1ea952; color: white; border: none; font-size: 17px; cursor: pointer; }
        .modal-bg { position: absolute; inset: 0; background: rgba(0,0,0,0.45); display: none; justify-content: center; align-items: center; z-index: 60; padding: 20px; }
        .modal-bg.open { display: flex; }
        .modal-card { background: #fff; width: 100%; max-width: 340px; padding: 22px; border-radius: 16px; }
        .modal-card input { width: 100%; padding: 11px 14px; border: 1px solid #d1d7db; border-radius: 10px; margin: 12px 0; outline: none; }
        .modal-btns { display: flex; justify-content: flex-end; gap: 10px; }
        .m-btn { padding: 9px 16px; border-radius: 8px; border: none; font-weight: 600; cursor: pointer; }
        .tab-screen { display: none; flex: 1; align-items: center; justify-content: center; flex-direction: column; color: #667781; gap: 10px; padding: 20px; text-align: center; }
        .tab-screen.active { display: flex; }
    </style>
</head>
<body>
<div class="app-shell">
    <div class="top-header">
        <div class="logo">Whatsup</div>
        <div class="top-icons">
            <i class="fa-solid fa-camera"></i>
            <a href="/logout" title="Logout" style="color:#111b21; font-size:18px;"><i class="fa-solid fa-right-from-bracket"></i></a>
        </div>
    </div>
    <div id="tab-chats" style="display:flex; flex-direction:column; flex:1; overflow:hidden;">
        <div class="search-wrap"><div class="search-box"><i class="fa-solid fa-magnifying-glass"></i><input type="text" id="searchInput" placeholder="Ask Meta AI or Search" onkeyup="filterChats()"></div></div>
        <div class="chips">
            <button class="chip active" onclick="setChip(this, 'all')">All</button>
            <button class="chip" onclick="setChip(this, 'fav')">Favorites</button>
            <button class="chip" onclick="setChip(this, 'comm')">Communities</button>
            <button class="chip" id="unreadChip" onclick="setChip(this, 'unread')">Unread</button>
        </div>
        <div class="chat-list" id="chatList"></div>
    </div>
    <div id="tab-updates" class="tab-screen"><i class="fa-regular fa-circle-dot" style="font-size:48px; color:#1ea952;"></i><h3>Updates</h3><p>No status updates right now.</p></div>
    <div id="tab-communities" class="tab-screen"><i class="fa-solid fa-users" style="font-size:48px; color:#1ea952;"></i><h3>Communities</h3><p>Manage your communities here.</p></div>
    <div id="tab-calls" class="tab-screen"><i class="fa-solid fa-phone" style="font-size:48px; color:#1ea952;"></i><h3>Calls</h3><p>No recent calls.</p></div>
    <button class="fab" onclick="openAddModal()" title="Add Contact" style="font-size:32px; font-weight:bold;">+</button>
    <div class="bottom-nav">
        <div class="nav-item active" onclick="switchTab('chats', this)"><div class="nav-icon-wrap"><i class="fa-solid fa-message"></i><span class="nav-badge" id="navBadge" style="display:none;">0</span></div><span>Chats</span></div>
        <div class="nav-item" onclick="switchTab('updates', this)"><div class="nav-icon-wrap"><i class="fa-regular fa-circle-dot"></i></div><span>Updates</span></div>
        <div class="nav-item" onclick="switchTab('communities', this)"><div class="nav-icon-wrap"><i class="fa-solid fa-users"></i></div><span>Communities</span></div>
        <div class="nav-item" onclick="switchTab('calls', this)"><div class="nav-icon-wrap"><i class="fa-solid fa-phone"></i></div><span>Calls</span></div>
    </div>
    <div class="modal-bg" id="addModal">
        <div class="modal-card">
            <h3>Add New Contact</h3>
            <p id="addError" style="color:#d93025; font-size:13px; display:none;"></p>
            <input type="text" id="contactQuery" placeholder="Friend's username or email">
            <div class="modal-btns">
                <button class="m-btn" style="background:#f0f2f5;" onclick="closeAddModal()">Cancel</button>
                <button class="m-btn" style="background:#1ea952; color:#fff;" onclick="submitAddContact()">Add &amp; Chat</button>
            </div>
        </div>
    </div>
    <div class="chat-room" id="chatRoom">
        <div class="room-header">
            <i class="fa-solid fa-arrow-left back-btn" onclick="closeChat()"></i>
            <div class="avatar" id="roomAvatar" style="width:40px; height:40px; font-size:17px;">U</div>
            <div style="flex:1;">
                <div id="roomTitle" style="font-weight:700; font-size:16px; color:#111b21;">User</div>
                <div style="font-size:12px; color:#1ea952;">online</div>
            </div>
        </div>
        <div class="room-messages" id="roomMessages"></div>
        <div class="room-input">
            <input type="text" id="msgInput" placeholder="Message" onkeypress="if(event.key==='Enter') sendMessage()">
            <button class="send-btn" onclick="sendMessage()"><i class="fa-solid fa-paper-plane"></i></button>
        </div>
    </div>
</div>

<script>
    var socket = io();
    var myUsername = {{ username | tojson }};
    var contactsList = {{ contacts | tojson }};
    var activePeer = null;

    socket.on('connect', function() {
        socket.emit('register_user', { username: myUsername });
    });

    function renderChats(list) {
        if (!list) list = contactsList;
        var container = document.getElementById('chatList');
        container.innerHTML = '';
        var totalUnread = 0;

        if (list.length === 0) {
            container.innerHTML = '<div class="empty-state">Abhi koi contact nahi hai.<br>Neeche green <b>+</b> button daba kar friend ko add karein!</div>';
        }

        list.forEach(function(c) {
            totalUnread += (c.unread || 0);
            var div = document.createElement('div');
            div.className = 'chat-item';
            div.onclick = function() { openChat(c.username); };
            var badge = c.unread ? '<span class="badge">' + c.unread + '</span>' : '';
            div.innerHTML = '<div class="avatar">' + c.username.charAt(0).toUpperCase() + '</div>' +
                '<div class="chat-info">' +
                    '<div class="chat-row-top">' +
                        '<span class="chat-name">' + c.username + '</span>' +
                        '<span class="chat-time">' + (c.time || '') + '</span>' +
                    '</div>' +
                    '<div style="display:flex; justify-content:space-between; align-items:center;">' +
                        '<span class="chat-sub">' + (c.last_msg || 'Tap to start individual chat') + '</span>' +
                        badge +
                    '</div>' +
                '</div>';
            container.appendChild(div);
        });

        var navBadge = document.getElementById('navBadge');
        if (totalUnread > 0) {
            navBadge.style.display = 'block';
            navBadge.innerText = totalUnread;
            document.getElementById('unreadChip').innerText = 'Unread ' + totalUnread;
        } else {
            navBadge.style.display = 'none';
            document.getElementById('unreadChip').innerText = 'Unread';
        }
    }

    function openChat(peerUsername) {
        activePeer = peerUsername;
        var c = contactsList.find(function(x) { return x.username === peerUsername; });
        if (c) c.unread = 0;
        renderChats();

        document.getElementById('roomTitle').innerText = peerUsername;
        document.getElementById('roomAvatar').innerText = peerUsername.charAt(0).toUpperCase();
        var box = document.getElementById('roomMessages');
        box.innerHTML = '';
        document.getElementById('chatRoom').classList.add('open');

        fetch('/api/messages/' + encodeURIComponent(peerUsername))
            .then(function(res) { return res.json(); })
            .then(function(msgs) {
                msgs.forEach(function(m) { appendMsg(m.sender, m.text, m.time); });
            });
    }

    function closeChat() {
        activePeer = null;
        document.getElementById('chatRoom').classList.remove('open');
    }

    function appendMsg(sender, text, timeStr) {
        var isMe = sender === myUsername;
        var div = document.createElement('div');
        div.className = 'msg ' + (isMe ? 'sent' : 'received');
        div.innerHTML = text + '<span class="msg-time">' + timeStr + '</span>';
        var box = document.getElementById('roomMessages');
        box.appendChild(div);
        box.scrollTop = box.scrollHeight;
    }

    function sendMessage() {
        var input = document.getElementById('msgInput');
        var text = input.value.trim();
        if (!text || !activePeer) return;

        var now = new Date();
        var timeStr = now.getHours().toString().padStart(2, '0') + ':' + now.getMinutes().toString().padStart(2, '0');

        socket.emit('private_message', {
            sender: myUsername,
            receiver: activePeer,
            text: text,
            time: timeStr
        });

        appendMsg(myUsername, text, timeStr);
        var c = contactsList.find(function(x) { return x.username === activePeer; });
        if (c) {
            c.last_msg = text;
            c.time = timeStr;
        }
        renderChats();
        input.value = '';
    }

    socket.on('new_private_message', function(data) {
        var c = contactsList.find(function(x) { return x.username === data.sender; });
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
        var listBox = document.getElementById('registeredUsersList');
        listBox.innerHTML = '<div style="padding:10px; color:#667781; font-size:13px;">Loading users...</div>';
        document.getElementById('addModal').classList.add('open');

        fetch('/api/all_users')
            .then(function(res) { return res.json(); })
            .then(function(users) {
                listBox.innerHTML = '';
                if (users.length === 0) {
                    listBox.innerHTML = '<div style="padding:10px; color:#667781; font-size:13px;">Abhi koi aur user register nahi hua.</div>';
                }
                users.forEach(function(u) {
                    var item = document.createElement('div');
                    item.style.cssText = 'padding:10px; border-bottom:1px solid #f0f2f5; cursor:pointer; font-weight:600; color:#111b21; display:flex; align-items:center; gap:10px;';
                    item.innerHTML = '<span style="width:30px; height:30px; border-radius:50%; background:#1ea952; color:#fff; display:inline-flex; align-items:center; justify-content:center; font-size:14px;">' + u.charAt(0).toUpperCase() + '</span>' + u;
                    item.onclick = function() {
                        document.getElementById('contactQuery').value = u;
                        submitAddContact();
                    };
                    listBox.appendChild(item);
                });
            });
    }

    function closeAddModal() {
        document.getElementById('addModal').classList.remove('open');
    }

    function submitAddContact() {
        var q = document.getElementById('contactQuery').value.trim();
        if (!q) return;
        fetch('/api/add_contact', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ query: q })
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.error) {
                var err = document.getElementById('addError');
                err.innerText = data.error;
                err.style.display = 'block';
            } else {
                closeAddModal();
                if (!contactsList.find(function(x) { return x.username === data.username; })) {
                    contactsList.unshift({ username: data.username, last_msg: '', time: '', unread: 0 });
                }
                renderChats();
                openChat(data.username);
            }
        });
    }

    function filterChats() {
        var q = document.getElementById('searchInput').value.toLowerCase();
        renderChats(contactsList.filter(function(c) { return c.username.toLowerCase().indexOf(q) !== -1; }));
    }

    function setChip(btn, type) {
        document.querySelectorAll('.chip').forEach(function(c) { c.classList.remove('active'); });
        btn.classList.add('active');
        if (type === 'unread') renderChats(contactsList.filter(function(c) { return c.unread > 0; }));
        else renderChats(contactsList);
    }

    function switchTab(tab, el) {
        document.querySelectorAll('.nav-item').forEach(function(n) { n.classList.remove('active'); });
        el.classList.add('active');
        document.getElementById('tab-chats').style.display = tab === 'chats' ? 'flex' : 'none';
        document.querySelectorAll('.tab-screen').forEach(function(s) { s.classList.remove('active'); });
        if (tab !== 'chats') document.getElementById('tab-' + tab).classList.add('active');
    }

    renderChats();
</script>
</body>
</html>"""
@app.route('/')
def home():
    if 'username' not in session:
        return render_template_string(AUTH_HTML)
    me = session['username']
    conn = get_db()
    c = conn.cursor()
    c.execute("SELECT contact_username FROM contacts WHERE owner = %s", (me,))
    rows = c.fetchall()
    contacts = []
    for (peer,) in rows:
        c.execute("SELECT text, time FROM private_messages WHERE (sender = %s AND receiver = %s) OR (sender = %s AND receiver = %s) ORDER BY id DESC LIMIT 1", (me, peer, peer, me))
        last = c.fetchone()
        contacts.append({"username": peer, "last_msg": last[0] if last else "", "time": last[1] if last else "", "unread": 0})
    c.close()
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
        conn = get_db()
        c = conn.cursor()
        c.execute("INSERT INTO users (username, email, password) VALUES (%s, %s, %s)", (username, email, generate_password_hash(password)))
        conn.commit()
        c.close()
        conn.close()
        session['username'] = username
        return redirect(url_for('home'))
    except psycopg.IntegrityError:
        return render_template_string(AUTH_HTML, error="Username or Email already exists.")

@app.route('/login', methods=['POST'])
def login():
    identifier = request.form.get('identifier', '').strip()
    password = request.form.get('password', '')
    conn = get_db()
    c = conn.cursor()
    c.execute("SELECT username, password FROM users WHERE LOWER(username) = %s OR LOWER(email) = %s", (identifier.lower(), identifier.lower()))
    user = c.fetchone()
    c.close()
    conn.close()
    if user and check_password_hash(user[1], password):
        session['username'] = user[0]
        return redirect(url_for('home'))
    return render_template_string(AUTH_HTML, error="Invalid username/email or password.")

@app.route('/forgot', methods=['POST'])
def forgot():
    email = request.form.get('email', '').strip().lower()
    new_pw = request.form.get('new_password', '')
    conn = get_db()
    c = conn.cursor()
    c.execute("SELECT id FROM users WHERE LOWER(email) = %s", (email,))
    if not c.fetchone():
        c.close()
        conn.close()
        return render_template_string(AUTH_HTML, error="No account found with this email.")
    c.execute("UPDATE users SET password = %s WHERE LOWER(email) = %s", (generate_password_hash(new_pw), email))
    conn.commit()
    c.close()
    conn.close()
    return render_template_string(AUTH_HTML, success="Password updated! Now please Sign In.")

@app.route('/logout')
def logout():
    session.clear()
    return redirect(url_for('home'))

@app.route('/api/all_users')
def all_users():
    if 'username' not in session:
        return jsonify([])
    me = session['username']
    conn = get_db()
    c = conn.cursor()
    c.execute("SELECT username FROM users WHERE username != %s ORDER BY username ASC", (me,))
    rows = c.fetchall()
    c.close()
    conn.close()
    return jsonify([r[0] for r in rows])

@app.route('/api/add_contact', methods=['POST'])
def add_contact():
    if 'username' not in session:
        return jsonify({"error": "Unauthorized"}), 401
    me = session['username']
    query = request.json.get('query', '').strip()
    conn = get_db()
    c = conn.cursor()
    c.execute("SELECT username FROM users WHERE LOWER(username) = %s OR LOWER(email) = %s", (query.lower(), query.lower()))
    target = c.fetchone()
    if not target:
        c.close()
        conn.close()
        return jsonify({"error": "User not found!"})
    target_user = target[0]
    if target_user == me:
        c.close()
        conn.close()
        return jsonify({"error": "Aap khud ko add nahi kar sakte."})
    c.execute("INSERT INTO contacts (owner, contact_username) VALUES (%s, %s) ON CONFLICT DO NOTHING", (me, target_user))
    c.execute("INSERT INTO contacts (owner, contact_username) VALUES (%s, %s) ON CONFLICT DO NOTHING", (target_user, me))
    conn.commit()
    c.close()
    conn.close()
    return jsonify({"username": target_user})
    
@app.route('/api/messages/<peer>')
def get_messages(peer):
    if 'username' not in session:
        return jsonify([])
    me = session['username']
    conn = get_db()
    c = conn.cursor()
    c.execute("SELECT sender, text, time FROM private_messages WHERE (sender = %s AND receiver = %s) OR (sender = %s AND receiver = %s) ORDER BY id ASC", (me, peer, peer, me))
    rows = c.fetchall()
    c.close()
    conn.close()
    return jsonify([{"sender": r[0], "text": r[1], "time": r[2]} for r in rows])

@socketio.on('register_user')
def on_register(data):
    join_room(data['username'])

@socketio.on('private_message')
def on_private_message(data):
    conn = get_db()
    c = conn.cursor()
    c.execute("INSERT INTO private_messages (sender, receiver, text, time) VALUES (%s, %s, %s, %s)", (data['sender'], data['receiver'], data['text'], data['time']))
    c.execute("INSERT INTO contacts (owner, contact_username) VALUES (%s, %s) ON CONFLICT DO NOTHING", (data['receiver'], data['sender']))
    conn.commit()
    c.close()
    conn.close()
    emit('new_private_message', data, room=data['receiver'])

if __name__ == '__main__':
    port = int(os.environ.get("PORT", 5000))
    socketio.run(app, host='0.0.0.0', port=port, allow_unsafe_werkzeug=True)
