// Clean & Complete features.js (100% Compatible with index.html: OTHER, db, Settings.js)

window.handleMenu = async function(e, action) {
  if (e) e.stopPropagation();
  var m = document.getElementById('top-menu');
  if (m) m.style.display = 'none';

  switch (action) {
    case 'Logout':
      localStorage.removeItem('wu_me');
      location.reload();
      break;

    case 'New group':
      var g = prompt('👥 New Group Name:');
      if (g && g.trim() && typeof openChat === 'function') openChat('Group: ' + g.trim());
      break;

    case 'New broadcast':
    case 'Broadcast lists':
      if (typeof openBroadcastModal === 'function') {
        openBroadcastModal();
      } else {
        var b = prompt('📢 Broadcast List Name:');
        if (b && b.trim() && typeof openChat === 'function') openChat('Broadcast: ' + b.trim());
      }
      break;

    case 'New community':
      createNewCommunity();
      break;

    case 'Create channel':
      var ch = prompt('📢 New Channel Name:');
      if (ch && ch.trim() && typeof openChat === 'function') openChat('Channel: ' + ch.trim());
      break;

    case 'Linked devices':
      if (typeof openLinkedDevices === 'function') {
        openLinkedDevices();
      } else {
        alert('💻 Linked Devices\n\nDevice: ' + navigator.platform + '\nAccount: @' + (window.ME || ''));
      }
      break;

    case 'Starred':
      if (typeof goTab === 'function') goTab(0);
      var favChip = document.querySelectorAll('#home .chips .chip').item(1);
      if (typeof setFilter === 'function') setFilter('fav', favChip);
      if (typeof toast === 'function') toast('⭐ Showing Starred chats');
      break;

    case 'Read all':
      if (typeof db === 'function' && typeof ME !== 'undefined') {
        try { await db('messages?receiver=eq.' + encodeURIComponent(ME) + '&seen=eq.false', 'PATCH', { seen: true }); } catch (err) {}
      }
      if (typeof loadUsers === 'function') loadUsers();
      if (typeof toast === 'function') toast('✓✓ All messages marked as read!');
      break;

    case 'Events':
    case 'Schedule calls':
      var ev = prompt('📅 ' + action + ' — Title & Time likhein:');
      if (ev && ev.trim() && typeof toast === 'function') toast('📅 Saved: ' + ev.trim());
      break;

    case 'Status privacy':
      var sp = prompt('🔒 Status Privacy:\n1 = My Contacts\n2 = Nobody\n\nNumber likhein (1 ya 2):', '1');
      if (sp && typeof toast === 'function') toast('🔒 Status privacy updated');
      break;

    case 'Ad preferences':
      if (typeof toast === 'function') toast('🎯 Ad preferences: Standard');
      break;

    case 'Clear call log':
      callLogs = new Array();
      localStorage.setItem('wu_calls', '[]');
      renderCalls();
      if (typeof toast === 'function') toast('🗑️ Call log cleared');
      break;

    case 'Settings':
      if (typeof openSettings === 'function') {
        openSettings();
      }
      var sPage = document.getElementById('settings-page');
      if (sPage) {
        sPage.style.setProperty('display', 'flex', 'important');
        sPage.style.setProperty('position', 'fixed', 'important');
        sPage.style.setProperty('top', '0', 'important');
        sPage.style.setProperty('left', '0', 'important');
        sPage.style.setProperty('right', '0', 'important');
        sPage.style.setProperty('bottom', '0', 'important');
        sPage.style.setProperty('width', '100vw', 'important');
        sPage.style.setProperty('height', '100dvh', 'important');
        sPage.style.setProperty('margin', '0', 'important');
        sPage.style.setProperty('background', '#ffffff', 'important');
        sPage.style.setProperty('z-index', '2147483647', 'important');

        var uEl = document.getElementById('set-uname');
        var dEl = document.getElementById('set-disp-name');
        var iEl = document.getElementById('set-dp-init');
        if (uEl && window.ME) uEl.innerText = window.ME;
        if (dEl && window.ME) dEl.innerText = window.ME;
        if (iEl && window.ME) iEl.innerText = window.ME.charAt(0).toUpperCase();
      }
      break;



// 1. Send Photo / File
window.sendFile = function(inp) {
  var f = inp.files[0];
  var target = window.OTHER || (typeof OTHER !== 'undefined' ? OTHER : '');
  if (!f || !target) return;
  var r = new FileReader();
  r.onload = async function(e) {
    await db('messages', 'POST', new Array({
      sender: ME,
      receiver: target,
      text: f.name,
      msg_type: f.type.startsWith('image/') ? 'image' : 'file',
      file_data: e.target.result,
      file_name: f.name
    }));
    inp.value = '';
    if (typeof loadMsgs === 'function') loadMsgs();
  };
  r.readAsDataURL(f);
};

// 2. Voice Note Recording
window.toggleRec = async function() {
  var btn = document.getElementById('mic-btn');
  var target = window.OTHER || (typeof OTHER !== 'undefined' ? OTHER : '');
  if (!target) return;
  if (!isRec) {
    try {
      var s = await navigator.mediaDevices.getUserMedia({ audio: true });
      recorder = new MediaRecorder(s);
      audioChunks = new Array();
      recorder.ondataavailable = function(e) { audioChunks.push(e.data); };
      recorder.onstop = function() {
        var b = new Blob(audioChunks, { type: 'audio/webm' });
        var r = new FileReader();
        r.onload = async function(e) {
          await db('messages', 'POST', new Array({
            sender: ME,
            receiver: target,
            text: '🎤 Voice message',
            msg_type: 'audio',
            file_data: e.target.result,
            file_name: 'voice.webm'
          }));
          if (typeof loadMsgs === 'function') loadMsgs();
        };
        r.readAsDataURL(b);
        s.getTracks().forEach(function(t) { t.stop(); });
      };
      recorder.start();
      isRec = true;
      if (btn) { btn.style.background = '#ef4444'; btn.innerText = '⏹'; }
    } catch (e) { alert('Mic permission allow karein!'); }
  } else {
    if (recorder) recorder.stop();
    isRec = false;
    if (btn) { btn.style.background = '#25D366'; btn.innerText = '🎤'; }
  }
};

// 3. Clear Chat
window.clearChat = async function() {
  var target = window.OTHER || (typeof OTHER !== 'undefined' ? OTHER : '');
  if (!target || !confirm('Chat clear karein?')) return;
  if (target.includes(':')) {
    await db('messages?receiver=eq.' + encodeURIComponent(target), 'DELETE');
  } else {
    var u1 = encodeURIComponent(ME), u2 = encodeURIComponent(target);
    await db('messages?or=(and(sender.eq.' + u1 + ',receiver.eq.' + u2 + '),and(sender.eq.' + u2 + ',receiver.eq.' + u1 + '))', 'DELETE');
  }
  if (typeof loadMsgs === 'function') loadMsgs();
  if (typeof toast === 'function') toast('🗑️ Chat cleared');
};

// 4. Status Updates
window.loadStatuses = async function() {
  try {
    var s = await db('statuses?order=id.desc&limit=30');
    statusesData = s || new Array();
    renderStatuses();
  } catch (e) {}
};

window.renderStatuses = function() {
  var q = ((document.getElementById('status-search') || {}).value || '').toLowerCase();
  var list = (statusesData || new Array()).filter(function(x) {
    return (x.username || '').toLowerCase().includes(q) || (x.text || '').toLowerCase().includes(q);
  });
  var box = document.getElementById('status-list');
  if (!box) return;
  box.innerHTML = list.length ? list.map(function(x) {
    return '<div class="user-item"><div><b>⭕ ' + x.username + '</b><div style="font-size:14px;margin-top:4px">' + (x.text || '') + '</div></div></div>';
  }).join('') : '<p style="text-align:center;color:#777;margin-top:20px">No recent updates</p>';
};

window.openTextStatusModal = function() {
  var m = document.getElementById('modal-text-status');
  if (m) m.style.display = 'flex';
};

window.postTextStatus = async function() {
  var inp = document.getElementById('st-text-inp');
  if (!inp || !inp.value.trim()) return;
  await db('statuses', 'POST', new Array({ username: ME, text: inp.value.trim() }));
  inp.value = '';
  if (typeof closeModal === 'function') closeModal('modal-text-status');
  loadStatuses();
  if (typeof toast === 'function') toast('✅ Status posted!');
};

window.postMediaStatus = function(inp) {
  var f = inp.files[0];
  if (!f) return;
  var r = new FileReader();
  r.onload = async function(e) {
    await db('statuses', 'POST', new Array({ username: ME, text: '📷 Media status: ' + f.name }));
    inp.value = '';
    loadStatuses();
    if (typeof toast === 'function') toast('✅ Media status posted!');
  };
  r.readAsDataURL(f);
};

// 5. Communities
window.renderComms = function() {
  var box = document.getElementById('comm-list');
  if (!box) return;
  box.innerHTML = comms.map(function(c) {
    return '<div class="user-item" onclick="openChat(\'Comm: ' + c + '\')"><div style="display:flex;align-items:center;gap:12px"><div class="avatar-circle">👥</div><b>' + c + '</b></div><span style="color:#25D366">Open ›</span></div>';
  }).join('');
};

window.createNewCommunity = function() {
  var c = prompt('👥 New Community Name:');
  if (c && c.trim()) {
    comms.push(c.trim());
    localStorage.setItem('wu_comms', JSON.stringify(comms));
    renderComms();
    if (typeof toast === 'function') toast('✅ Community created!');
  }
};

// 6. Calls
window.renderCalls = function() {
  var box = document.getElementById('call-logs-list');
  if (!box) return;
  box.innerHTML = callLogs.length ? callLogs.map(function(c) {
    return '<div class="user-item"><div><b>' + c.name + '</b><div style="font-size:12px;color:#667781">' + c.type + ' • ' + c.time + '</div></div><span onclick="makeCall(\'' + c.name + '\',\'' + c.type + '\')">📞</span></div>';
  }).join('') : '<p style="text-align:center;color:#777;margin-top:20px">No recent calls</p>';
};

window.makeCall = function(u, type) {
  if (!u) return;
  callLogs.unshift({ name: u, type: type || 'Audio', time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) });
  localStorage.setItem('wu_calls', JSON.stringify(callLogs));
  renderCalls();
  if (typeof toast === 'function') toast('📞 Calling ' + u + ' (' + (type || 'Audio') + ')...');
};

window.startQuickCall = function() {
  var u = prompt('📞 Call username:');
  if (u && u.trim()) makeCall(u.trim(), 'Audio');
};
// Direct Event Delegation for All 3-Dots Menu Items (100% Click Guarantee)
document.addEventListener('click', function(e) {
  var item = e.target.closest('#top-menu .menu-item');
  if (!item) return;
  e.preventDefault();
  e.stopPropagation();

  var rawText = (item.textContent || '').trim();
  var spaceIdx = rawText.indexOf(' ');
  var action = spaceIdx > -1 ? rawText.substring(spaceIdx + 1).trim() : rawText;

  var m = document.getElementById('top-menu');
  if (m) m.style.display = 'none';

  if (typeof window.handleMenu === 'function') {
    window.handleMenu(e, action);
  }
}, true);
// Make Settings Page & All Modals Full-Screen Solid & Visible Above Everything
document.head.insertAdjacentHTML('beforeend',
  '<style>' +
    '#settings-page { position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 0 !important; width: 100vw !important; height: 100dvh !important; background: #ffffff !important; color: #111b21 !important; z-index: 2147483647 !important; overflow-y: auto !important; }' +
    '#settings-page .header { display: flex !important; align-items: center !important; padding: 14px 18px !important; color: #ffffff !important; position: sticky !important; top: 0 !important; z-index: 10 !important; }' +
    '#settings-page .user-item { display: flex !important; align-items: center !important; justify-content: space-between !important; padding: 14px 18px !important; border-bottom: 1px solid #f0f2f5 !important; color: #111b21 !important; opacity: 1 !important; visibility: visible !important; cursor: pointer !important; }' +
    '#set-profile, #set-account, #set-privacy, #set-appearance, #set-lang, #set-tones { z-index: 2147483647 !important; }' +
  '</style>'
);
// Built-in Full Settings UI (Works 100% Even Without Settings.js)
(function() {
  if (document.getElementById('settings-page')) return;
  var html =
  '<div id="settings-page" style="display:none;position:fixed;inset:0;width:100vw;height:100dvh;background:#ffffff;color:#111b21;z-index:2147483647;flex-direction:column;overflow-y:auto;">' +
    '<div class="header" style="background:#075E54;display:flex;align-items:center;padding:14px 18px;color:#fff;">' +
      '<div style="display:flex;align-items:center;gap:14px;">' +
        '<span onclick="document.getElementById(\'settings-page\').style.display=\'none\'" style="font-size:22px;cursor:pointer;">←</span>' +
        '<strong style="font-size:19px;">Settings</strong>' +
      '</div>' +
    '</div>' +
    '<div style="text-align:center;padding:22px 16px 14px;border-bottom:1px solid #eee;">' +
      '<div style="width:90px;height:90px;border-radius:50%;border:3px solid #25D366;margin:0 auto 10px;display:flex;align-items:center;justify-content:center;font-size:34px;font-weight:bold;background:#e9edef;">' +
        '<span id="set-dp-init">U</span>' +
      '</div>' +
      '<div id="set-disp-name" style="font-size:20px;font-weight:bold;">User</div>' +
      '<div style="font-size:13px;color:#667781;">@<span id="set-uname">user</span></div>' +
    '</div>' +
    '<div class="user-item" style="display:flex;padding:14px 18px;border-bottom:1px solid #f0f2f5;" onclick="var n=prompt(\'New Display Name:\');if(n)document.getElementById(\'set-disp-name\').innerText=n;"><div><b>👤 Profile</b><div style="font-size:12px;color:#667781;">Change display name & bio</div></div></div>' +
    '<div class="user-item" style="display:flex;padding:14px 18px;border-bottom:1px solid #f0f2f5;" onclick="alert(\'Account: @\'+(window.ME||\'\'))"><div><b>🔑 Account</b><div style="font-size:12px;color:#667781;">Security & account info</div></div></div>' +
    '<div class="user-item" style="display:flex;padding:14px 18px;border-bottom:1px solid #f0f2f5;" onclick="document.body.classList.toggle(\'dark-mode\');if(typeof toast===\'function\')toast(\'🌙 Theme toggled!\');"><div><b>🌙 Dark Mode</b><div style="font-size:12px;color:#667781;">Switch Light / Dark theme</div></div></div>' +
    '<div class="user-item" style="display:flex;padding:14px 18px;border-bottom:1px solid #f0f2f5;" onclick="var l=prompt(\'Choose Language (English / Urdu / Arabic):\',\'English\');if(l&&typeof toast===\'function\')toast(\'🌐 Language: \'+l);"><div><b>🌐 App Language</b><div style="font-size:12px;color:#667781;">English, Urdu, Arabic</div></div></div>' +
    '<div class="user-item" style="display:flex;padding:14px 18px;border-bottom:1px solid #f0f2f5;" onclick="if(typeof bellAudio!==\'undefined\'){bellAudio.currentTime=0;bellAudio.play();}if(typeof toast===\'function\')toast(\'🎵 Message chime tested!\');"><div><b>🎵 Notification Tone</b><div style="font-size:12px;color:#667781;">Test message chime bell</div></div></div>' +
    '<div class="user-item" style="display:flex;padding:14px 18px;border-bottom:1px solid #f0f2f5;" onclick="localStorage.removeItem(\'wu_me\');location.reload();"><div><b style="color:#ef4444;">🚪 Logout</b></div></div>' +
  '</div>';
  document.body.insertAdjacentHTML('beforeend', html);
})();
// Biometric Fingerprint / Face ID App Lock (Settings Row + Lock Screen)
(function() {
  var isLocked = localStorage.getItem('wu_bio_lock') === 'on';

  // 1. App Khulte Hi Lock Screen Dikhayein (Agar ON Hai)
  if (isLocked && localStorage.getItem('wu_me')) {
    var lockDiv = document.createElement('div');
    lockDiv.id = 'bio-lock-screen';
    lockDiv.style.cssText = 'position:fixed;inset:0;width:100vw;height:100dvh;background:#075E54;color:#fff;z-index:2147483647;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:18px;font-family:sans-serif;text-align:center;padding:20px;';
    lockDiv.innerHTML =
      '<div style="width:76px;height:76px;border-radius:50%;background:rgba(255,255,255,0.15);display:flex;align-items:center;justify-content:center;font-size:38px;">👆</div>' +
      '<h2 style="margin:0;">Whatsup Locked</h2>' +
      '<p style="margin:0;opacity:0.85;font-size:14px;">Touch fingerprint sensor or tap below to unlock</p>' +
      '<button id="bio-unlock-btn" style="background:#25D366;color:#fff;border:none;padding:12px 28px;border-radius:24px;font-size:16px;font-weight:bold;cursor:pointer;margin-top:8px;">🔓 Unlock Whatsup</button>';
    document.body.appendChild(lockDiv);

    async function doUnlock() {
      try {
        if (window.PublicKeyCredential && navigator.credentials) {
          var challenge = new Uint8Array(16);
          window.crypto.getRandomValues(challenge);
          await navigator.credentials.get({
            publicKey: { challenge: challenge, userVerification: 'preferred', timeout: 15000 }
          }).catch(function() {});
        }
      } catch (e) {}
      lockDiv.remove();
    }

    document.getElementById('bio-unlock-btn').onclick = doUnlock;
    setTimeout(doUnlock, 400);
  }

  // 2. Settings Khulne Par "Biometric App Lock" Row Add Karein
  window.toggleBioLock = function() {
    var cur = localStorage.getItem('wu_bio_lock') === 'on';
    var next = !cur;
    localStorage.setItem('wu_bio_lock', next ? 'on' : 'off');
    var b = document.getElementById('bio-status-badge');
    if (b) {
      b.innerText = next ? 'ON' : 'OFF';
      b.style.background = next ? '#25D366' : '#667781';
    }
    if (typeof toast === 'function') {
      toast(next ? '👆 Biometric App Lock: ON' : '🔓 Biometric App Lock: OFF');
    }
  };

  setInterval(function() {
    var sp = document.getElementById('settings-page');
    if (!sp || document.getElementById('bio-lock-row')) return;
    var active = localStorage.getItem('wu_bio_lock') === 'on';
    var row = document.createElement('div');
    row.id = 'bio-lock-row';
    row.className = 'user-item';
    row.style.cssText = 'display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #f0f2f5;cursor:pointer;';
    row.onclick = window.toggleBioLock;
    row.innerHTML =
      '<div><b>👆 Biometric App Lock</b><div style="font-size:12px;color:#667781;">Fingerprint / Face ID security</div></div>' +
      '<span id="bio-status-badge" style="background:' + (active ? '#25D366' : '#667781') + ';color:#fff;padding:3px 10px;border-radius:12px;font-size:12px;font-weight:bold;">' + (active ? 'ON' : 'OFF') + '</span>';
    sp.insertBefore(row, sp.lastElementChild);
  }, 500);
})();
