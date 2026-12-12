(function injectSettingsUI() {
  const html = `
  <div id="settings-page" style="display:none;position:fixed;inset:0;background:var(--bg,#fff);color:var(--txt,#111b21);z-index:180;flex-direction:column;overflow-y:auto">
    <div class="header" style="background:var(--hdr,#075E54)">
      <div style="display:flex;align-items:center;gap:14px">
        <span onclick="closeSettings()" style="font-size:22px;cursor:pointer">←</span>
        <strong style="font-size:19px">Settings</strong>
      </div>
    </div>

    <div style="text-align:center;padding:22px 16px 14px;border-bottom:1px solid #eee">
      <div onclick="openSetModal('set-profile')" style="width:94px;height:94px;border-radius:50%;border:3px solid #25D366;margin:0 auto 10px;position:relative;display:flex;align-items:center;justify-content:center;font-size:34px;font-weight:bold;background:#e9edef;cursor:pointer;overflow:hidden">
        <span id="set-dp-init">U</span>
        <img id="set-dp-img" style="display:none;width:100%;height:100%;object-fit:cover">
        <div style="position:absolute;bottom:2px;right:2px;background:#25D366;color:#fff;width:28px;height:28px;border-radius:50%;font-size:14px;display:flex;align-items:center;justify-content:center">📷</div>
      </div>
      <div id="set-disp-name" style="font-size:20px;font-weight:bold">User</div>
      <div style="font-size:13px;color:#667781">@<span id="set-uname">user</span> • Tap photo to change DP</div>
    </div>

    <div class="user-item" onclick="openSetModal('set-profile')"><div style="display:flex;align-items:center;gap:14px"><span style="font-size:20px">👤</span><div><b>Profile</b><div id="set-bio-sub" style="font-size:12px;color:#667781">Hey there! I am using Whatsup</div></div></div></div>
    <div class="user-item" onclick="openSetModal('set-account')"><div style="display:flex;align-items:center;gap:14px"><span style="font-size:20px">🔑</span><div><b>Account</b><div style="font-size:12px;color:#667781">Change password, delete account</div></div></div></div>
    <div class="user-item" onclick="openSetModal('set-privacy')"><div style="display:flex;align-items:center;gap:14px"><span style="font-size:20px">🔒</span><div><b>Privacy</b><div style="font-size:12px;color:#667781">Blocked accounts & online visibility</div></div></div></div>
    <div class="user-item" onclick="toggleDarkMode()"><div style="display:flex;align-items:center;gap:14px"><span style="font-size:20px">🌙</span><div><b>Dark Mode</b><div style="font-size:12px;color:#667781">Switch Light / Dark theme</div></div></div><span id="dm-badge" class="badge" style="background:#667781">OFF</span></div>
    <div class="user-item" onclick="openSetModal('set-appearance')"><div style="display:flex;align-items:center;gap:14px"><span style="font-size:20px">🎨</span><div><b>Appearance</b><div style="font-size:12px;color:#667781">20 Themes, 8 App Icons & Chat Wallpaper</div></div></div></div>
    <div class="user-item" onclick="closeSettings();goTab(0);setFilter('fav',document.querySelectorAll('.chip').item(1))"><div style="display:flex;align-items:center;gap:14px"><span style="font-size:20px">⭐</span><div><b>Starred Messages</b><div style="font-size:12px;color:#667781">View saved important messages</div></div></div></div>
    <div class="user-item" onclick="openSetModal('set-lang')"><div style="display:flex;align-items:center;gap:14px"><span style="font-size:20px">🌐</span><div><b>App language</b><div id="set-lang-sub" style="font-size:12px;color:#667781">English (device language)</div></div></div></div>
    <div class="user-item" onclick="localStorage.removeItem('wu_me');location.reload()"><div style="display:flex;align-items:center;gap:14px"><span style="font-size:20px">🚪</span><div><b style="color:#ef4444">Logout</b></div></div></div>
    <div class="user-item" onclick="openSetModal('set-tones')"><div style="display:flex;align-items:center;gap:14px"><span style="font-size:20px">🎵</span><div><b>Custom Ringtones & Tones</b><div style="font-size:12px;color:#667781">Message tone, Call ringtone & MP3 upload</div></div></div></div>
    <div class="user-item" onclick="toggleBioLock()"><div style="display:flex;align-items:center;gap:14px"><span style="font-size:20px">👆</span><div><b>Biometric App Lock</b><div style="font-size:12px;color:#667781">Fingerprint / Face ID security</div></div></div><span id="bio-badge" class="badge" style="background:#667781">OFF</span></div>
  </div>
  <div id="set-profile" class="modal"><div class="mbox"><h3>👤 Edit Profile</h3><input type="file" id="dp-inp" accept="image/*" style="display:none" onchange="saveDP(this)"><button onclick="document.getElementById('dp-inp').click()" style="background:#075E54;margin-bottom:8px">📷 Change Photo</button><input id="ed-name" placeholder="Display Name"><input id="ed-bio" placeholder="About / Bio Status"><input id="ed-phone" placeholder="Phone Number"><div style="display:flex;gap:8px;margin-top:8px"><button onclick="closeSetModal('set-profile')" style="background:#ccc;color:#111">Cancel</button><button onclick="saveProfile()">Save</button></div></div></div>

  <div id="set-account" class="modal"><div class="mbox"><h3>🔑 Account & Security</h3><input id="new-pass" type="password" placeholder="Naya password likhein"><button onclick="updatePass()" style="background:#075E54">Update Password</button><button onclick="deleteMyAcc()" style="background:#ef4444">🗑️ Delete My Account</button><button onclick="closeSetModal('set-account')" style="background:#ccc;color:#111">Cancel</button></div></div>

  <div id="set-privacy" class="modal"><div class="mbox"><h3>🔒 Privacy & Blocked Users</h3><div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0"><span>👆 Biometric App Lock</span><button onclick="toggleBioLock()" style="width:auto;padding:6px 14px;margin:0">Toggle</button></div><button onclick="closeSetModal('set-privacy')" style="background:#075E54">Close</button></div></div>

  <div id="set-appearance" class="modal"><div class="mbox"><h3>🎨 Appearance</h3><p style="font-size:13px;color:#667781">Choose Theme Color:</p><div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin:10px 0">${new Array('#075E54','#128C7E','#1d4ed8','#7c3aed','#be123c','#b45309','#0f172a','#047857').map(c=>`<div onclick="applyTheme('${c}')" style="height:34px;border-radius:8px;background:${c};cursor:pointer"></div>`).join('')}</div><button onclick="applyTheme('#075E54')" style="background:#ef4444">Reset Default</button><button onclick="closeSetModal('set-appearance')" style="background:#075E54">Done</button></div></div>

  <div id="set-lang" class="modal"><div class="mbox"><h3>🌐 App Language</h3>${new Array('English','اردو (Urdu)','العربية (Arabic)','हिन्दी (Hindi)','বাংলা (Bengali)','ਪੰਜਾਬੀ (Punjabi)').map(l=>`<div class="user-item" onclick="setAppLang('${l}')"><b>${l}</b></div>`).join('')}<button onclick="closeSetModal('set-lang')" style="background:#075E54">Close</button></div></div>

  <div id="set-tones" class="modal"><div class="mbox"><h3>🎵 Custom Tones & Ringtones</h3><select id="tone-sel"><option>WhatsApp Pop (Default)</option><option>Crystal Bell</option><option>Soft Chime</option></select><select id="ring-sel"><option>WhatsApp Marimba (Default)</option><option>Classic Ring</option><option>Digital Pulse</option></select><button onclick="closeSetModal('set-tones');toast('✅ Tones saved!')" style="background:#25D366">✓ Save Tones</button></div></div>
  `;
  document.body.insertAdjacentHTML("beforeend", html);
})();
function openSettings() {
  document.getElementById("settings-page").style.display = "flex";
  document.getElementById("set-uname").innerText = ME;
  document.getElementById("set-disp-name").innerText = localStorage.getItem("wu_dname") || ME;
  document.getElementById("set-bio-sub").innerText = localStorage.getItem("wu_bio") || "Hey there! I am using Whatsup";
  document.getElementById("ed-name").value = localStorage.getItem("wu_dname") || ME;
  document.getElementById("ed-bio").value = localStorage.getItem("wu_bio") || "Hey there! I am using Whatsup";
  document.getElementById("set-dp-init").innerText = ME.charAt(0).toUpperCase();
  const dp = localStorage.getItem("wu_dp");
  if (dp) {
    document.getElementById("set-dp-img").src = dp;
    document.getElementById("set-dp-img").style.display = "block";
    document.getElementById("set-dp-init").style.display = "none";
  }
}

function closeSettings() { document.getElementById("settings-page").style.display = "none"; }
function openSetModal(id) { document.getElementById(id).style.display = "flex"; }
function closeSetModal(id) { document.getElementById(id).style.display = "none"; }

function saveDP(inp) {
  const f = inp.files.item(0); if (!f) return;
  const r = new FileReader();
  r.onload = e => { localStorage.setItem("wu_dp", e.target.result); openSettings(); toast("✅ DP updated!"); };
  r.readAsDataURL(f);
}

async function saveProfile() {
  const n = document.getElementById("ed-name").value.trim();
  const b = document.getElementById("ed-bio").value.trim();
  const p = document.getElementById("ed-phone").value.trim();
  if (n) localStorage.setItem("wu_dname", n);
  if (b) localStorage.setItem("wu_bio", b);
  try { await db(`users_v2?username=eq.${encodeURIComponent(ME)}`, "PATCH", { display_name: n, bio: b, phone: p }); } catch (e) {}
  closeSetModal("set-profile"); openSettings(); toast("✅ Profile saved!");
}

async function updatePass() {
  const np = document.getElementById("new-pass").value.trim();
  if (!np) return;
  await db(`users_v2?username=eq.${encodeURIComponent(ME)}`, "PATCH", { password: np });
  document.getElementById("new-pass").value = ""; closeSetModal("set-account"); toast("✅ Password updated!");
}

async function deleteMyAcc() {
  if (!confirm("Delete your account permanently?")) return;
  await db(`users_v2?username=eq.${encodeURIComponent(ME)}`, "DELETE");
  localStorage.clear(); location.reload();
}

function toggleDarkMode() {
  const isDark = document.body.classList.toggle("dark-theme");
  document.getElementById("dm-badge").innerText = isDark ? "ON" : "OFF";
  document.getElementById("settings-page").style.background = isDark ? "#111b21" : "#fff";
  document.getElementById("settings-page").style.color = isDark ? "#e9edef" : "#111b21";
  document.getElementById("home").style.background = isDark ? "#111b21" : "#fff";
}

function applyTheme(color) {
  document.querySelectorAll(".header").forEach(h => h.style.background = color);
  toast("🎨 Theme applied!");
}

function setAppLang(l) {
  document.getElementById("set-lang-sub").innerText = l;
  closeSetModal("set-lang"); toast("🌐 Language: " + l);
}

function toggleBioLock() {
  const cur = localStorage.getItem("wu_biolock") === "ON" ? "OFF" : "ON";
  localStorage.setItem("wu_biolock", cur);
  document.getElementById("bio-badge").innerText = cur;
  toast("👆 Biometric App Lock: " + cur);
}
// Make Settings Page Full-Screen & Visible When Opened
(function() {
  var origOpen = window.openSettings;
  window.openSettings = function() {
    if (typeof origOpen === 'function') {
      try { origOpen.apply(this, arguments); } catch (e) {}
    }
    var sp = document.getElementById('settings-page');
    if (sp) {
      sp.style.cssText = 'display:flex !important;position:fixed !important;inset:0 !important;width:100vw !important;height:100dvh !important;background:#ffffff !important;color:#111b21 !important;z-index:2147483647 !important;flex-direction:column !important;overflow-y:auto !important;';
      sp.querySelectorAll('.user-item').forEach(function(row) {
        row.style.cssText = 'display:flex !important;align-items:center !important;justify-content:space-between !important;padding:14px 18px !important;border-bottom:1px solid #f0f2f5 !important;color:#111b21 !important;opacity:1 !important;visibility:visible !important;cursor:pointer !important;';
      });
    }
  };
})();
// Open Settings Automatically When Mouse Hovers Over "Settings" in 3-Dots Menu
document.addEventListener('mouseover', function(e) {
  var item = e.target.closest('#top-menu .menu-item');
  if (!item) return;
  if ((item.textContent || '').indexOf('Settings') !== -1) {
    var m = document.getElementById('top-menu');
    if (m) m.style.display = 'none';
    if (typeof window.openSettings === 'function') {
      window.openSettings();
    } else if (typeof window.handleMenu === 'function') {
      window.handleMenu(e, 'Settings');
    }
  }
});
