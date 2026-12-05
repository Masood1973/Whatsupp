from flask import Flask, render_template_string
from flask_socketio import SocketIO, send

import os

if __name__ == '__main__':
    port = int(os.environ.get("PORT", 5000))
    socketio.run(app, host='0.0.0.0', port=port, allow_unsafe_werkzeug=True)
    app = Flask(__name__)
app.config['SECRET_KEY'] = 'whatsup_secret_key_123'
socketio = SocketIO(app, cors_allowed_origins="*")

HTML_TEMPLATE = """
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Whatsup</title>
    <script src="https://cloudflare.com"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #d1d7db; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .chat-container { width: 420px; height: 90vh; background: #efeae2; display: flex; flex-direction: column; box-shadow: 0 4px 15px rgba(0,0,0,0.2); border-radius: 10px; overflow: hidden; }
        .header { background-color: #008069; color: white; padding: 15px 20px; display: flex; align-items: center; justify-content: space-between; }
        .header h2 { font-size: 20px; font-weight: 600; }
        .header span { font-size: 12px; opacity: 0.9; }
        .messages { flex: 1; padding: 15px; overflow-y: auto; display: flex; flex-direction: column; gap: 10px; background-image: url('https://githubusercontent.com'); }
        .msg { max-width: 75%; padding: 8px 12px; border-radius: 8px; font-size: 14px; line-height: 1.4; position: relative; word-wrap: break-word; box-shadow: 0 1px 1px rgba(0,0,0,0.1); }
        .msg.sent { background-color: #d9fdd3; align-self: flex-end; border-top-right-radius: 0; }
        .msg.received { background-color: #ffffff; align-self: flex-start; border-top-left-radius: 0; }
        .sender-name { font-size: 11px; font-weight: bold; color: #008069; margin-bottom: 3px; display: block; }
        .time { font-size: 10px; color: #667781; float: right; margin-left: 8px; margin-top: 4px; }
        .input-area { background-color: #f0f2f5; padding: 10px; display: flex; gap: 10px; align-items: center; }
        .input-area input { flex: 1; padding: 12px 15px; border: none; border-radius: 20px; outline: none; font-size: 14px; }
        .input-area button { background-color: #008069; color: white; border: none; padding: 10px 18px; border-radius: 20px; cursor: pointer; font-weight: bold; }
        .input-area button:hover { background-color: #006d59; }
    </style>
</head>
<body>

<div class="chat-container">
    <div class="header">
        <div>
            <h2>Whatsup</h2>
            <span id="status">Online</span>
        </div>
    </div>
    <div class="messages" id="messages"></div>
    <div class="input-area">
        <input type="text" id="msgInput" placeholder="Message likhein..." onkeypress="handleKeyPress(event)">
        <button onclick="sendMessage()">Send</button>
    </div>
</div>

<script>
    const socket = io();
    let username = prompt("Apna naam likhein (Whatsup Chat ke liye):") || "User";

    socket.on('message', function(data) {
        const msgDiv = document.createElement('div');
        const isMe = data.user === username;
        msgDiv.className = 'msg ' + (isMe ? 'sent' : 'received');
        
        const now = new Date();
        const timeStr = now.getHours().toString().padStart(2, '0') + ':' + now.getMinutes().toString().padStart(2, '0');

        msgDiv.innerHTML = `
            ${!isMe ? `<span class="sender-name">${data.user}</span>` : ''}
            ${data.text}
            <span class="time">${timeStr}</span>
        `;
        
        const messagesBox = document.getElementById('messages');
        messagesBox.appendChild(msgDiv);
        messagesBox.scrollTop = messagesBox.scrollHeight;
    });

    function sendMessage() {
        const input = document.getElementById('msgInput');
        const text = input.value.trim();
        if (text !== "") {
            socket.send({ user: username, text: text });
            input.value = "";
        }
    }

    function handleKeyPress(event) {
        if (event.key === "Enter") {
            sendMessage();
        }
    }
</script>

</body>
</html>
"""

@app.route('/')
def index():
    return render_template_string(HTML_TEMPLATE)

@socketio.on('message')
def handle_message(data):
    send(data, broadcast=True)

if __name__ == '__main__':
    print("Whatsup server chal raha hai! Browser mein kholein: http://127.0.0.1:5000")
    socketio.run(app, debug=True, allow_unsafe_werkzeug=True)
