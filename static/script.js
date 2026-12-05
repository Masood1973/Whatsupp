let activeUser = null;
let allUsers = [];

function loadUsers() {
    fetch('/api/users')
        .then(res => res.json())
        .then(users => {
            allUsers = users;
            renderUsers(users);
        });
}

function renderUsers(users) {
    const list = document.getElementById('user-list');
    if (!users.length) {
        list.innerHTML = '<p style="text-align:center; color:#667781; margin-top:40px;">Koi chat nahi hai. Neeche + button dabayein.</p>';
        return;
    }
    list.innerHTML = users.map(u => `
        <div class="user-item" onclick="openChat('${u}')">
            <div class="avatar">${u[0].toUpperCase()}</div>
            <div class="user-info"><h4>${u}</h4><p>Tap to chat</p></div>
        </div>
    `).join('');
}

function filterUsers() {
    const q = document.getElementById('search-input').value.toLowerCase();
    renderUsers(allUsers.filter(u => u.toLowerCase().includes(q)));
}

function openModal() { document.getElementById('modal').style.display = 'flex'; }
function closeModal() { document.getElementById('modal').style.display = 'none'; }

function startNewChat() {
    const name = document.getElementById('new-user-input').value.trim();
    if (name) {
        document.getElementById('new-user-input').value = '';
        closeModal();
        openChat(name);
    }
}

function setChip(el) {
    document.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
    el.classList.add('active');
}

function setNav(el, tab) {
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    el.classList.add('active');
    if (tab !== 'Chats') alert(tab + ' section jald aa raha hai!');
}

function openChat(user) {
    activeUser = user;
    document.getElementById('home-screen').style.display = 'none';
    document.getElementById('chat-box').style.display = 'flex';
    document.getElementById('chat-title').innerText = user;
    document.getElementById('chat-avatar').innerText = user[0].toUpperCase();
    loadMessages();
}

function closeChat() {
    activeUser = null;
    document.getElementById('chat-box').style.display = 'none';
    document.getElementById('home-screen').style.display = 'flex';
    loadUsers();
}

function loadMessages() {
    if (!activeUser) return;
    fetch(`/api/messages/${activeUser}`)
        .then(res => res.json())
        .then(msgs => {
            const box = document.getElementById('messages');
            box.innerHTML = msgs.map(m => `<div class="msg ${m.sender === ME ? 'me' : 'other'}">${m.text}</div>`).join('');
        });
}

function sendMsg() {
    const input = document.getElementById('msg-input');
    if (!input.value.trim() || !activeUser) return;
    fetch(`/api/messages/${activeUser}`, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({text: input.value})
    }).then(() => {
        input.value = '';
        loadMessages();
    });
}

setInterval(loadMessages, 3000);
loadUsers();
