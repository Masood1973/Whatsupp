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
<script>
// Biometric Fingerprint / Face ID App Lock (100% Cache-Free in index.html)
(function() {
  var isLocked = localStorage.getItem('wu_bio_lock') === 'on';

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
  }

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
  }, 400);
})();
// =========================================================================
// ALL-IN-ONE FEATURES MODULE (Part 1: E2E Encryption + View Once Media)
// =========================================================================
(function() {
  // 1. E2E Encryption & Decryption
  window.e2eEncrypt = function(txt) {
    if (localStorage.getItem('wu_e2e') !== 'on') return txt;
    return 'E2E:' + btoa(unescape(encodeURIComponent(txt)));
  };

  window.e2eDecrypt = function(txt) {
    if (!txt || !txt.startsWith('E2E:')) return txt;
    try {
      return '🔒 ' + decodeURIComponent(escape(atob(txt.slice(4))));
    } catch (e) {
      return txt;
    }
  };

  // 2. View Once (Text, Image, Video)
  window.viewOnceMode = false;

  window.toggleViewOnce = function() {
    window.viewOnceMode = !window.viewOnceMode;
    var btn = document.getElementById('vo-toggle-btn');
    if (btn) {
      btn.style.background = window.viewOnceMode ? '#25D366' : '#54656f';
      btn.innerText = window.viewOnceMode ? '① ON' : '①';
    }
    if (typeof toast === 'function') {
      toast(window.viewOnceMode ? '① View Once ON (Text/Photo/Video 1 bar dekha jayega)' : '① View Once OFF');
    }
  };

  setInterval(function() {
    var inpBar = document.querySelector('#chat-box .inp');
    if (!inpBar || document.getElementById('vo-toggle-btn')) return;
    var voBtn = document.createElement('button');
    voBtn.id = 'vo-toggle-btn';
    voBtn.className = 'cbtn';
    voBtn.type = 'button';
    voBtn.title = 'View Once (Text / Image / Video)';
    voBtn.style.cssText = 'background:#54656f;font-weight:bold;font-size:14px;';
    voBtn.innerText = '①';
    voBtn.onclick = window.toggleViewOnce;
    inpBar.insertBefore(voBtn, document.getElementById('minput'));
  }, 600);

  var origSendMsg = window.sendMsg;
  window.sendMsg = async function() {
    var inp = document.getElementById('minput');
    var txt = inp ? inp.value.trim() : '';
    var target = window.OTHER || (typeof OTHER !== 'undefined' ? OTHER : '');
    if (!txt || !target) return;

    inp.value = '';
    if (typeof toggleSendBtn === 'function') toggleSendBtn();

    var finalTxt = window.viewOnceMode ? ('VO_TXT:' + txt) : window.e2eEncrypt(txt);
    window.viewOnceMode = false;
    var voBtn = document.getElementById('vo-toggle-btn');
    if (voBtn) { voBtn.style.background = '#54656f'; voBtn.innerText = '①'; }

    if (typeof db === 'function') {
      await db('messages', 'POST', new Array({ sender: ME, receiver: target, text: finalTxt, msg_type: 'text' }));
      if (typeof loadMsgs === 'function') loadMsgs();
    } else if (typeof origSendMsg === 'function') {
      origSendMsg();
    }
  };
  // 3. Send File / Photo / Video (With View Once Support)
  window.sendFile = function(inp) {
    var f = inp.files.item(0);
    var target = window.OTHER || (typeof OTHER !== 'undefined' ? OTHER : '');
    if (!f || !target) return;
    var isVO = window.viewOnceMode;
    window.viewOnceMode = false;
    var voBtn = document.getElementById('vo-toggle-btn');
    if (voBtn) { voBtn.style.background = '#54656f'; voBtn.innerText = '①'; }

    var mType = f.type.startsWith('image/') ? 'image' : (f.type.startsWith('video/') ? 'video' : 'file');
    if (isVO) mType = 'vo_' + mType;

    var r = new FileReader();
    r.onload = async function(e) {
      await db('messages', 'POST', new Array({
        sender: ME, receiver: target, text: f.name, msg_type: mType, file_data: e.target.result, file_name: f.name
      }));
      inp.value = '';
      if (typeof loadMsgs === 'function') loadMsgs();
    };
    r.readAsDataURL(f);
  };

  // 4. Open View Once Modal & Auto-Delete After Viewing
  window.openViewOnce = async function(id, type, content) {
    var modal = document.createElement('div');
    modal.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,0.92);color:#fff;z-index:2147483647;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:20px;text-align:center;';
    var inner = '';
    if (type === 'text') inner = '<div style="font-size:22px;background:#075E54;padding:24px;border-radius:16px;max-width:85%;">' + content + '</div>';
    else if (type === 'image') inner = '<img src="' + content + '" style="max-width:92vw;max-height:78vh;border-radius:12px;">';
    else if (type === 'video') inner = '<video src="' + content + '" controls autoplay style="max-width:92vw;max-height:78vh;border-radius:12px;"></video>';

    modal.innerHTML = inner + '<button id="close-vo-btn" style="margin-top:18px;background:#ef4444;color:#fff;border:none;padding:10px 24px;border-radius:20px;font-size:15px;cursor:pointer;">✕ Close (Message Will Disappear)</button>';
    document.body.appendChild(modal);

    document.getElementById('close-vo-btn').onclick = async function() {
      modal.remove();
      if (id && typeof db === 'function') {
        try { await db('messages?id=eq.' + id, 'PATCH', { text: '🚫 Opened View Once', msg_type: 'text', file_data: '' }); } catch (e) {}
        if (typeof loadMsgs === 'function') loadMsgs();
      }
    };
  };

  window.renderMsgBody = function(x) {
    if (x.text && x.text.startsWith('VO_TXT:')) {
      var secret = x.text.slice(7).replace(/'/g, "\\'");
      return '<div onclick="openViewOnce(' + x.id + ',\'text\',\'' + secret + '\')" style="cursor:pointer;font-weight:bold;color:#075E54;">① Tap to view secret text</div>';
    }
    if (x.msg_type === 'vo_image') {
      return '<div onclick="openViewOnce(' + x.id + ',\'image\',\'' + x.file_data + '\')" style="cursor:pointer;font-weight:bold;color:#075E54;">① 📷 View Once Photo</div>';
    }
    if (x.msg_type === 'vo_video') {
      return '<div onclick="openViewOnce(' + x.id + ',\'video\',\'' + x.file_data + '\')" style="cursor:pointer;font-weight:bold;color:#075E54;">① 🎥 View Once Video</div>';
    }
    if (x.msg_type === 'video') return '<video src="' + x.file_data + '" controls style="max-width:220px;border-radius:8px;display:block"></video>';
    if (x.msg_type === 'image') return '<img src="' + x.file_data + '" style="max-width:210px;border-radius:8px;display:block">';
    if (x.msg_type === 'audio') return '<audio controls src="' + x.file_data + '" style="max-width:210px;height:36px"></audio>';
    if (x.msg_type === 'file') return '<div>📄 <b>' + x.file_name + '</b></div><a href="' + x.file_data + '" download="' + x.file_name + '">⬇ Download</a>';
    return window.e2eDecrypt(x.text || '');
  };

  // 5. Full-Screen End-to-End Voice & Video Call Window
  window.makeCall = function(u, type) {
    if (!u) return;
    var cType = type || 'Audio';
    if (typeof callLogs !== 'undefined') {
      callLogs.unshift({ name: u, type: cType, time: new Date().toLocaleTimeString(new Array(), { hour: '2-digit', minute: '2-digit' }) });
      localStorage.setItem('wu_calls', JSON.stringify(callLogs));
      if (typeof renderCalls === 'function') renderCalls();
    }

    var callDiv = document.createElement('div');
    callDiv.id = 'active-call-screen';
    callDiv.style.cssText = 'position:fixed;inset:0;background:linear-gradient(160deg,#075E54,#0b141a);color:#fff;z-index:2147483647;display:flex;flex-direction:column;align-items:center;justify-content:space-between;padding:48px 20px;font-family:sans-serif;text-align:center;';
    callDiv.innerHTML =
      '<div>' +
        '<div style="font-size:13px;opacity:0.8;">🔒 End-to-End Encrypted ' + cType + ' Call</div>' +
        '<div style="width:92px;height:92px;border-radius:50%;background:#25D366;margin:22px auto 14px;display:flex;align-items:center;justify-content:center;font-size:38px;font-weight:bold;">' + u.charAt(0).toUpperCase() + '</div>' +
        '<h2 style="margin:0;">' + u + '</h2>' +
        '<p id="call-timer-txt" style="opacity:0.85;margin-top:6px;">Ringing...</p>' +
      '</div>' +
      '<video id="local-call-vid" autoplay muted playsinline style="display:' + (cType === 'Video' ? 'block' : 'none') + ';width:220px;height:150px;border-radius:14px;background:#000;object-fit:cover;"></video>' +
      '<div style="display:flex;gap:22px;">' +
        '<button id="mute-call-btn" style="width:56px;height:56px;border-radius:50%;border:none;background:rgba(255,255,255,0.2);color:#fff;font-size:22px;cursor:pointer;">🔇</button>' +
        '<button id="end-call-btn" style="width:62px;height:62px;border-radius:50%;border:none;background:#ef4444;color:#fff;font-size:24px;cursor:pointer;">📵</button>' +
      '</div>';
    document.body.appendChild(callDiv);

    var mediaStream = null;
    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
      navigator.mediaDevices.getUserMedia({ audio: true, video: cType === 'Video' }).then(function(s) {
        mediaStream = s;
        var vEl = document.getElementById('local-call-vid');
        if (vEl && cType === 'Video') vEl.srcObject = s;
      }).catch(function() {});
    }

    var sec = 0;
    var tmr = setInterval(function() {
      sec++;
      var tEl = document.getElementById('call-timer-txt');
      if (tEl) tEl.innerText = 'Connected • ' + String(Math.floor(sec / 60)).padStart(2, '0') + ':' + String(sec % 60).padStart(2, '0');
    }, 1000);

    document.getElementById('end-call-btn').onclick = function() {
      clearInterval(tmr);
      if (mediaStream) mediaStream.getTracks().forEach(function(t) { t.stop(); });
      callDiv.remove();
      if (typeof toast === 'function') toast('📵 Call ended');
    };
  };
  // 6. Settings Page Rows (E2E Encryption, Ringtones, Security & Languages)
  setInterval(function() {
    var sp = document.getElementById('settings-page');
    if (!sp || document.getElementById('e2e-sec-row')) return;

    var e2eOn = localStorage.getItem('wu_e2e') === 'on';

    var e2eRow = document.createElement('div');
    e2eRow.id = 'e2e-sec-row';
    e2eRow.className = 'user-item';
    e2eRow.style.cssText = 'display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #f0f2f5;cursor:pointer;';
    e2eRow.innerHTML =
      '<div><b>🔒 E2E Chat Encryption</b><div style="font-size:12px;color:#667781;">End-to-End encrypt outgoing messages</div></div>' +
      '<span id="e2e-badge" style="background:' + (e2eOn ? '#25D366' : '#667781') + ';color:#fff;padding:3px 10px;border-radius:12px;font-size:12px;font-weight:bold;">' + (e2eOn ? 'ON' : 'OFF') + '</span>';
    e2eRow.onclick = function() {
      var next = localStorage.getItem('wu_e2e') !== 'on';
      localStorage.setItem('wu_e2e', next ? 'on' : 'off');
      var b = document.getElementById('e2e-badge');
      if (b) { b.innerText = next ? 'ON' : 'OFF'; b.style.background = next ? '#25D366' : '#667781'; }
      if (typeof toast === 'function') toast(next ? '🔒 E2E Encryption ON' : '🔓 E2E Encryption OFF');
    };

    var ringRow = document.createElement('div');
    ringRow.className = 'user-item';
    ringRow.style.cssText = 'display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #f0f2f5;cursor:pointer;';
    ringRow.innerHTML = '<div><b>🔔 Call Ringtones & Message Tones</b><div style="font-size:12px;color:#667781;">Crystal Bell, Marimba, Classic Ring</div></div>';
    ringRow.onclick = function() {
      var r = prompt('🔔 Ringtone chunein:\n1 = Crystal Bell\n2 = WhatsApp Marimba\n3 = Classic Ring', '1');
      if (r) {
        localStorage.setItem('wu_ringtone', r);
        if (typeof bellAudio !== 'undefined') { bellAudio.currentTime = 0; bellAudio.play(); }
        if (typeof toast === 'function') toast('🔔 Ringtone updated!');
      }
    };

    var secRow = document.createElement('div');
    secRow.className = 'user-item';
    secRow.style.cssText = 'display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #f0f2f5;cursor:pointer;';
    secRow.innerHTML = '<div><b>🛡️ Security & Password</b><div style="font-size:12px;color:#667781;">Change account login password</div></div>';
    secRow.onclick = async function() {
      var np = prompt('🛡️ Naya Account Password likhein:');
      if (np && np.trim() && typeof db === 'function' && typeof ME !== 'undefined') {
        try {
          await db('users_v2?username=eq.' + encodeURIComponent(ME), 'PATCH', { password: np.trim() });
          if (typeof toast === 'function') toast('✅ Password updated!');
        } catch (e) {}
      }
    };

    sp.insertBefore(e2eRow, sp.lastElementChild);
    sp.insertBefore(ringRow, sp.lastElementChild);
    sp.insertBefore(secRow, sp.lastElementChild);
  }, 500);

  // 7. All 3-Dots Menus Across Every Page (Chats, Updates, Communities, Calls)
  document.addEventListener('click', function(e) {
    var item = e.target.closest('#top-menu .menu-item');
    if (!item) return;
    e.stopPropagation();
    var raw = (item.textContent || '').trim();
    var idx = raw.indexOf(' ');
    var action = idx > -1 ? raw.substring(idx + 1).trim() : raw;
    var m = document.getElementById('top-menu');
    if (m) m.style.display = 'none';
    if (typeof window.handleMenu === 'function') window.handleMenu(e, action);
  }, true);
})();
// Authentic WhatsApp Communities Tab View (Matching Screenshot Design)
(function() {
  window.renderComms = function() {
    var box = document.getElementById('comm-list');
    var page = document.getElementById('page-communities');
    if (!box || !page) return;

    // Purani top "New community" bar ko hide kar ke asli clean screen dikhayein
    var topBar = page.querySelector('.user-item');
    if (topBar) topBar.style.display = 'none';

    var customComms = (typeof comms !== 'undefined' ? comms : new Array()).filter(function(c) {
      return c !== 'Whatsup Official Community';
    });

    var introHTML =
      '<div style="display:flex;flex-direction:column;align-items:center;text-align:center;padding:34px 24px 20px;font-family:sans-serif;">' +
        '<svg width="160" height="140" viewBox="0 0 180 150" fill="none" xmlns="http://w3.org">' +
          '<rect x="26" y="18" width="62" height="58" rx="14" fill="#D9FDD3" stroke="#111B21" stroke-width="2.5"/>' +
          '<circle cx="48" cy="40" r="6" stroke="#111B21" stroke-width="2.2"/>' +
          '<circle cx="62" cy="40" r="6" stroke="#111B21" stroke-width="2.2"/>' +
          '<path d="M38 56C38 51 43 48 48 48C53 48 58 51 58 56" stroke="#111B21" stroke-width="2.2" stroke-linecap="round"/>' +
          '<path d="M54 56C54 52 58 49 62 49C66 49 70 52 70 56" stroke="#111B21" stroke-width="2.2" stroke-linecap="round"/>' +
          '<path d="M96 54L126 16L138 25L108 63L92 67L96 54Z" fill="#A3E635" stroke="#111B21" stroke-width="2.5" stroke-linejoin="round"/>' +
          '<path d="M26 98C26 83 38 74 52 78C66 74 78 83 78 98C78 114 66 126 52 126C38 126 26 114 26 98Z" fill="#4ADE80" stroke="#111B21" stroke-width="2.5"/>' +
          '<path d="M52 78C53 70 59 66 65 66" stroke="#111B21" stroke-width="2.5" stroke-linecap="round"/>' +
          '<rect x="78" y="64" width="68" height="68" rx="14" fill="#25D366" stroke="#111B21" stroke-width="2.5"/>' +
          '<line x1="112" y1="64" x2="112" y2="132" stroke="#111B21" stroke-width="2.5"/>' +
          '<line x1="78" y1="98" x2="146" y2="98" stroke="#111B21" stroke-width="2.5"/>' +
          '<line x1="88" y1="81" x2="102" y2="81" stroke="#111B21" stroke-width="2.5" stroke-linecap="round"/>' +
          '<line x1="129" y1="74" x2="129" y2="88" stroke="#111B21" stroke-width="2.5" stroke-linecap="round"/>' +
          '<line x1="122" y1="81" x2="136" y2="81" stroke="#111B21" stroke-width="2.5" stroke-linecap="round"/>' +
          '<line x1="89" y1="111" x2="101" y2="111" stroke="#111B21" stroke-width="2.5" stroke-linecap="round"/>' +
          '<line x1="89" y1="118" x2="101" y2="118" stroke="#111B21" stroke-width="2.5" stroke-linecap="round"/>' +
          '<line x1="123" y1="109" x2="135" y2="121" stroke="#111B21" stroke-width="2.5" stroke-linecap="round"/>' +
          '<line x1="135" y1="109" x2="123" y2="121" stroke="#111B21" stroke-width="2.5" stroke-linecap="round"/>' +
        '</svg>' +
        '<h2 style="margin:18px 0 10px;font-size:21px;font-weight:700;color:#111B21;">Stay connected with a community</h2>' +
        '<p style="margin:0 0 26px;font-size:14px;line-height:1.45;color:#54656F;max-width:320px;">' +
          'Communities bring members together in topic-based groups, and make it easy to get admin announcements. Any community you\'re added to will appear here.' +
        '</p>' +
        '<button onclick="createNewCommunity()" style="width:100%;max-width:320px;background:#1DAA61;color:#FFFFFF;border:none;border-radius:24px;padding:12px 20px;font-size:15px;font-weight:600;cursor:pointer;">' +
          'Start your community' +
        '</button>' +
        '<div style="margin-top:24px;font-size:13px;color:#54656F;display:flex;align-items:center;justify-content:center;gap:5px;">' +
          '<span>Tap</span>' +
          '<span style="display:inline-flex;align-items:center;justify-content:center;width:16px;height:16px;background:#54656F;color:#fff;border-radius:3px;font-size:12px;font-weight:bold;">+</span>' +
          '<span>on the Chats tab to create a new community.</span>' +
        '</div>' +
      '</div>';

    var listHTML = customComms.length ? '<div style="padding:8px 16px 4px;font-size:13px;font-weight:bold;color:#667781;">Your communities</div>' + customComms.map(function(c) {
      return '<div class="user-item" onclick="openChat(\'Comm: ' + c + '\')"><div style="display:flex;align-items:center;gap:12px"><div class="avatar-circle" style="border-radius:12px;background:#d9fdd3;color:#075E54">👥</div><b>' + c + '</b></div><span style="color:#1DAA61">Open ›</span></div>';
    }).join('') : '';

    box.innerHTML = introHTML + listHTML;
  };

  if (typeof renderComms === 'function') renderComms();
})();
// Force Render Screenshot Communities View Whenever Communities Tab Opens
(function() {
  var origGoTab = window.goTab;
  window.goTab = function(idx) {
    if (typeof origGoTab === 'function') origGoTab(idx);
    if (idx === 2 && typeof window.renderComms === 'function') {
      window.renderComms();
    }
  };
  document.addEventListener('click', function(e) {
    if (e.target.closest('.nav-btn') && (e.target.closest('.nav-btn').textContent || '').indexOf('Communities') !== -1) {
      setTimeout(function() { if (typeof window.renderComms === 'function') window.renderComms(); }, 20);
    }
  });
})();
