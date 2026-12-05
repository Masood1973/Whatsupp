import os
from flask import Flask, render_template_string
from flask_socketio import SocketIO, send

app = Flask(__name__)
app.config['SECRET_KEY'] = 'whatsup_secret_key_123'
socketio = SocketIO(app, cors_allowed_origins="*", async_mode='threading')

HTML_TEMPLATE = """
<!DOCTYPE html>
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
        
        /* Top Bar */
        .top-header { padding: 14px 16px 8px; display: flex; justify-content: space-between; align-items: center; background: #fff; }
        .logo { color: #1ea952; font-size: 24px; font-weight: 700; letter-spacing: -0.5px; }
        .top-icons { display: flex; gap: 20px; color: #111b21; font-size: 20px; cursor: pointer; }

        /* Search Bar */
        .search-wrap { padding: 4px 16px 10px; background: #fff; }
        .search-box { background: #f0f2f5; border-radius: 24px; padding: 10px 16px; display: flex; align-items: center; gap: 12px; color: #54656f; }
        .search-box input { border: none; background: transparent; outline: none; width: 100%; font-size: 15px; color: #111b21; }

        /* Filter Chips */
        .chips { display: flex; gap: 8px; padding: 2px 16px 12px; overflow-x: auto; scrollbar-width: none; background: #fff; }
        .chips::-webkit-scrollbar { display: none; }
        .chip { background: #f0f2f5; color: #54656f; padding: 6px 14px; border-radius: 18px; font-size: 13px; font-weight: 500; white-space: nowrap; cursor: pointer; border: none; }
        .chip.active { background: #d8fdd2; color: #0b5a28; font-weight: 600; }

        /* Chat List */
        .chat-list { flex: 1; overflow-y: auto; padding-bottom: 80px; }
        .chat-item { display: flex; align-items: center; padding: 12px 16px; gap: 14px; cursor: pointer; transition: background 0.15s; }
        .chat-item:hover { background: #f5f6f6; }
        .avatar { width: 50px; height: 50px; border-radius: 50%; background: #dfe5e7; display: flex; align-items: center; justify-content: center; color: #ffffff; font-size: 22px; flex-shrink: 0; overflow: hidden; font-weight: bold; }
        .chat-info { flex: 1; min-width: 0; }
        .chat-row-top { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 3px; }
        .chat-name { font-size: 16px; font-weight: 600; color: #111b21; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .chat-time { font-size: 12px; color: #667781; }
        .chat-time.unread { color: #1ea952; font-weight: 600; }
        .chat-row-bottom { display: flex; justify-content: space-between; align-items: center; }
        .chat-sub { font-size: 14px; color: #667781; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: flex; align-items: center; gap: 5px; }
        .badge { background: #1ea952; color: white; font-size: 11px; font-weight: 700; min-width: 20px; height: 20px; border-radius: 10px; display: flex; align-items: center; justify-content: center; padding: 0 6px; }

        /* Floating Action Button */
        .fab { position: absolute; bottom: 82px; right: 18px; width: 56px; height: 56px; border-radius: 16px; background: #1ea952; color: white; display: flex; align-items: center; justify-content: center; font-size: 22px; box-shadow: 0 4px 12px rgba(30, 169, 82, 0.4); cursor: pointer; z-index: 10; border: none; }

        /* Bottom Nav */
        .bottom-nav { position: absolute; bottom: 0; width: 100%; height: 68px; background: #ffffff; border-top: 1px solid #f0f2f5; display: flex; justify-content: space-around; align-items: center; z-index: 10; }
        .nav-item { display: flex; flex-direction: column; align-items: center; gap: 4px; color: #54656f; font-size: 12px; font-weight: 500; cursor: pointer; width: 25%; }
        .nav-icon-wrap { padding: 4px 18px; border-radius: 16px; font-size: 19px; position: relative; }
        .nav-item.active .nav-icon-wrap { background: #d8fdd2; color: #0b5a28; }
        .nav-item.active { color: #111b21; font-weight: 700; }
        .nav-badge { position: absolute; top: -2px; right: 8px; background: #1ea952; color: white; font-size: 10px; font-weight: bold; padding: 1px 5px; border-radius: 10px; }

        /* Active Chat Room Overlay */
        .chat-room { position: absolute; inset: 0; background: #efeae2; display: none; flex-direction: column; z-index: 50; }
        .chat-room.open { display: flex; }
        .room-header { background: #ffffff; padding: 10px 12px; display: flex; align-items: center; gap: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
        .back-btn { font-size: 20px; color: #111b21; cursor: pointer; padding: 6px; }
        .room-messages { flex: 1; padding: 14px; overflow-y: auto; display: flex; flex-direction: column; gap: 8px; background-image: url('https://githubusercontent.com'); }
        .msg { max-width: 78%; padding: 8px 12px; border-radius: 10px; font-size: 14.5px; line-height: 1.35; box-shadow: 0 1px 1px rgba(0,0,0,0.1); word-wrap: break-word; }
        .msg.sent { background: #d9fdd3; align-self: flex-end; border-top-right-radius: 2px; }
        .msg.received { background: #ffffff; align-self: flex-start; border-top-left-radius: 2px; }
        .msg-sender { font-size: 11.5px; font-weight: 700; color: #1ea952; display: block; margin-bottom: 2px; }
        .msg-time { font-size: 10px; color: #667781; float: right; margin-left: 8px; margin-top: 5px; }
        .room-input { padding: 8px 10px; background: #f0f2f5; display: flex; align-items: center; gap: 8px; }
        .room-input input { flex: 1; background: #ffffff; border: none; padding: 11px 16px; border-radius: 24px; outline: none; font-size: 15px; }
        .send-btn { width: 44px; height: 44px; border-radius: 50%; background: #1ea952; color: white; border: none; font-size: 17px; cursor: pointer; display: flex; align-items: center; justify-content: center; }
        
        /* Placeholder Tabs */
        .tab-screen { display: none; flex: 1; align-items: center; justify-content: center; flex-direction: column; color: #667781; gap: 10px; padding: 20px; text-align: center; }
        .tab-screen.active { display: flex; }
    </style>
</head>
<body>

<div class="app-shell">
    <!-- Top Bar -->
    <div class="top-header">
        <div class="logo">Whatsup</div>
        <div class="top-icons">
            <i class="fa-solid fa-camera" onclick="alert('Camera feature jald aa raha hai!')"></i>
            <i class="fa-solid fa-ellipsis-vertical" onclick="changeName()"></i>
        </div>
    </div>

    <!-- CHATS TAB -->
    <div id="tab-chats" style="display:flex; flex-direction:column; flex:1; overflow:hidden;">
        <div class="search-wrap">
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="searchInput" placeholder="Ask Meta AI or Search" onkeyup="filterChats()">
            </div>
        </div>

        <div class="chips">
            <button class="chip active" onclick="setChip(this, 'all')">All</button>
            <button class="chip" onclick="setChip(this, 'fav')">Favorites</button>
            <button class="chip" onclick="setChip(this, 'comm')">Communities</button>
            <button class="chip" onclick="setChip(this, 'unread')">Unread 1</button>
        </div>

        <div class="chat-list" id="chatList"></div>
    </div>

    <!-- OTHER TABS -->
    <div id="tab-updates" class="tab-screen">
        <i class="fa-regular fa-circle-dot" style="font-size:48px; color:#1ea952;"></i>
        <h3>Status & Updates</h3>
        <p>Yahan aapke contacts ke status nazar aayenge.</p>
    </div>
    <div id="tab-communities" class="tab-screen">
        <i class="fa-solid fa-users" style="font-size:48px; color:#1ea952;"></i>
        <h3>Communities</h3>
        <p>Apne groups ko ek community mein jama karein.</p>
    </div>
    <div id="tab-calls" class="tab-screen">
        <i class="fa-solid fa-phone" style="font-size:48px; color:#1ea952;"></i>
        <h3>Calls</h3>
        <p>Voice aur Video calls ki history yahan dikhegi.</p>
    </div>

    <!-- Floating New Chat Button -->
    <button class="fab" onclick="addNewChat()" title="New Chat">
        <i class="fa-solid fa-comment-medical"></i>
    </button>

    <!-- Bottom Navigation -->
    <div class="bottom-nav">
        <div class="nav-item active" onclick="switchTab('chats', this)">
            <div class="nav-icon-wrap">
                <i class="fa-solid fa-message"></i>
                <span class="nav-badge">1</span>
            </div>
            <span>Chats</span>
        </div>
        <div class="nav-item" onclick="switchTab('updates', this)">
            <div class="nav-icon-wrap"><i class="fa-regular fa-circle-dot"></i></div>
            <span>Updates</span>
        </div>
        <div class="nav-item" onclick="switchTab('communities', this)">
            <div class="nav-icon-wrap"><i class="fa-solid fa-users"></i></div>
            <span>Communities</span>
        </div>
        <div class="nav-item" onclick="switchTab('calls', this)">
chats').style.display = tab === 'chats' ? 'flex' : 'none';
document.querySelectorAll('.tab-screen').forEach(s => s.classList.remove('active'));
if (tab !== 'chats') {
document.getElementById('tab-' + tab).classList.add('active');
}
}
function addNewChat() {
const name = prompt("Naye contact ka naam likhein:");
if (name && name.trim() !== "") {
const newChat = {
id: 'c_' + Date.now(),
name: name.trim(),
sub: 'Tap to start chatting',
time: 'Just now',
color: '#008069',
unread: 0,
fav: false,
comm: false,
messages: []
};
chatsData.unshift(newChat);
renderChats();
openChat(newChat.id);
}
}
function changeName() {
const n = prompt("Apna display naam tabdeel karein:", myName);
if (n && n.trim()) {
myName = n.trim();
localStorage.setItem('whatsup_name', myName);
}
}
renderChats();



"""
@app.route('/')
def index():
return render_template_string(HTML_TEMPLATE)
@socketio.on('message')
def handle_message(data):
send(data, broadcast=True)
if name == 'main':
port = int(os.environ.get("PORT", 5000))
socketio.run(app, host='0.0.0.0', port=port, allow_unsafe_werkzeug=True)
