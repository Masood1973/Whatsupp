// 20 WhatsApp Themes + Chat Wallpapers + Global Languages
const THEMES_20 = new Array(
  { name: "WhatsApp Classic", main: "#075E54", accent: "#25D366" },
  { name: "Emerald Forest", main: "#064e3b", accent: "#10b981" },
  { name: "Ocean Blue", main: "#1e3a8a", accent: "#3b82f6" },
  { name: "Royal Purple", main: "#4c1d95", accent: "#8b5cf6" },
  { name: "Crimson Rose", main: "#881337", accent: "#f43f5e" },
  { name: "Sunset Orange", main: "#7c2d12", accent: "#f97316" },
  { name: "Midnight Slate", main: "#0f172a", accent: "#38bdf8" },
  { name: "Teal Breeze", main: "#115e59", accent: "#14b8a6" },
  { name: "Golden Amber", main: "#78350f", accent: "#f59e0b" },
  { name: "Indigo Night", main: "#312e81", accent: "#6366f1" },
  { name: "Pink Blossom", main: "#831843", accent: "#ec4899" },
  { name: "Charcoal Gold", main: "#18181b", accent: "#eab308" },
  { name: "Sky Cyan", main: "#164e63", accent: "#06b6d4" },
  { name: "Olive Garden", main: "#365314", accent: "#84cc16" },
  { name: "Deep Maroon", main: "#450a0a", accent: "#ef4444" },
  { name: "Violet Dream", main: "#581c87", accent: "#a855f7" },
  { name: "Coffee Mocha", main: "#422006", accent: "#d97706" },
  { name: "Steel Gray", main: "#1f2937", accent: "#9ca3af" },
  { name: "Mint Fresh", main: "#065f46", accent: "#34d399" },
  { name: "Dark Amoled", main: "#000000", accent: "#25D366" }
);

const CHAT_WALLPAPERS = new Array(
  { name: "Default Beige", bg: "#efeae2" },
  { name: "Soft Mint", bg: "#dcfce7" },
  { name: "Sky Mist", bg: "#e0f2fe" },
  { name: "Lavender Soft", bg: "#f3e8ff" },
  { name: "Warm Peach", bg: "#ffedd5" },
  { name: "Rose Blush", bg: "#ffe4e6" },
  { name: "Dark Night", bg: "#0b141a" },
  { name: "Slate Dark", bg: "#1e293b" }
);

const GLOBAL_LANGS = {
  "English": { chats: "Chats", updates: "Updates", comm: "Communities", calls: "Calls", search: "🔍 Search", settings: "Settings", dir: "ltr" },
  "اردو (Urdu)": { chats: "چیٹس", updates: "اسٹیٹس", comm: "کمیونٹیز", calls: "کالز", search: "🔍 تلاش کریں", settings: "سیٹنگز", dir: "rtl" },
  "العربية (Arabic)": { chats: "الدردشات", updates: "المستجدات", comm: "المجتمعات", calls: "المكالمات", search: "🔍 بحث", settings: "الإعدادات", dir: "rtl" },
  "हिन्दी (Hindi)": { chats: "चैट्स", updates: "अपडेट्स", comm: "कम्युनिटी", calls: "कॉल", search: "🔍 खोजें", settings: "सेटिंग्स", dir: "ltr" },
  "Español (Spanish)": { chats: "Chats", updates: "Novedades", comm: "Comunidades", calls: "Llamadas", search: "🔍 Buscar", settings: "Ajustes", dir: "ltr" },
  "Français (French)": { chats: "Discussions", updates: "Actus", comm: "Communautés", calls: "Appels", search: "🔍 Rechercher", settings: "Paramètres", dir: "ltr" },
  "Türkçe (Turkish)": { chats: "Sohbetler", updates: "Güncellemeler", comm: "Topluluklar", calls: "Aramalar", search: "🔍 Ara", settings: "Ayarlar", dir: "ltr" },
  "বাংলা (Bengali)": { chats: "চ্যাট", updates: "আপডেট", comm: "কমিউনিটি", calls: "কল", search: "🔍 অনুসন্ধান", settings: "সেটিংস", dir: "ltr" }
};
(function injectAppearanceAndLangModals() {
  const mHtml = `
  <div id="modal-20-themes" class="modal" style="z-index:250"><div class="mbox" style="max-height:85vh;overflow-y:auto">
    <h3>🎨 20 App Themes</h3>
    <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:8px;margin:10px 0">
      ${THEMES_20.map((t, i) => `<div onclick="applyFullTheme(${i})" style="padding:10px;border-radius:10px;background:${t.main};color:#fff;font-size:12px;font-weight:bold;cursor:pointer;border-left:6px solid ${t.accent}">${t.name}</div>`).join("")}
    </div>
    <h3>🖼️ Chat Background</h3>
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin:10px 0">
      ${CHAT_WALLPAPERS.map((w, i) => `<div onclick="applyChatWall(${i})" title="${w.name}" style="height:38px;border-radius:8px;background:${w.bg};border:1px solid #ccc;cursor:pointer"></div>`).join("")}
    </div>
    <button onclick="document.getElementById('modal-20-themes').style.display='none'" style="background:#075E54">Done</button>
  </div></div>

  <div id="modal-global-lang" class="modal" style="z-index:250"><div class="mbox">
    <h3>🌐 Global Languages</h3>
    ${Object.keys(GLOBAL_LANGS).map(l => `<div class="user-item" onclick="applyGlobalLang('${l}')"><b>${l}</b></div>`).join("")}
    <button onclick="document.getElementById('modal-global-lang').style.display='none'" style="background:#075E54">Close</button>
  </div></div>`;
  document.body.insertAdjacentHTML("beforeend", mHtml);

  const savedTheme = localStorage.getItem("wu_theme_idx");
  if (savedTheme !== null) applyFullTheme(parseInt(savedTheme, 10), false);
  const savedWall = localStorage.getItem("wu_wall_bg");
  if (savedWall) document.getElementById("messages").style.background = savedWall;
  const savedLang = localStorage.getItem("wu_lang");
  if (savedLang && GLOBAL_LANGS[savedLang]) applyGlobalLang(savedLang, false);
})();

function applyFullTheme(idx, notify = true) {
  const t = THEMES_20.at(idx);
  if (!t) return;
  localStorage.setItem("wu_theme_idx", idx);
  document.querySelectorAll(".header").forEach(el => el.style.background = t.main);
  document.querySelectorAll(".fab, .badge, .plus-badge, .cbtn").forEach(el => { if (!el.style.background.includes("54656f")) el.style.background = t.accent; });
  if (notify) toast("🎨 Theme: " + t.name);
}

function applyChatWall(idx) {
  const w = CHAT_WALLPAPERS.at(idx);
  if (!w) return;
  localStorage.setItem("wu_wall_bg", w.bg);
  document.getElementById("messages").style.background = w.bg;
  toast("🖼️ Wallpaper: " + w.name);
}

function applyGlobalLang(lang, notify = true) {
  const d = GLOBAL_LANGS[lang];
  if (!d) return;
  localStorage.setItem("wu_lang", lang);
  document.body.dir = d.dir;
  const navSpans = document.querySelectorAll(".nav-btn span");
  if (navSpans.length >= 4) {
    navSpans.item(0).innerText = d.chats;
    navSpans.item(1).innerText = d.updates;
    navSpans.item(2).innerText = d.comm;
    navSpans.item(3).innerText = d.calls;
  }
  const sInp = document.getElementById("search-inp");
  if (sInp) sInp.placeholder = d.search;
  const sub = document.getElementById("set-lang-sub");
  if (sub) sub.innerText = lang;
  document.getElementById("modal-global-lang").style.display = "none";
  if (notify) toast("🌐 Language: " + lang);
}

// Connect Settings buttons to new Visual Modals
const _origOpenSetModal = window.openSetModal;
window.openSetModal = function(id) {
  if (id === "set-appearance") { document.getElementById("modal-20-themes").style.display = "flex"; }
  else if (id === "set-lang") { document.getElementById("modal-global-lang").style.display = "flex"; }
  else if (_origOpenSetModal) { _origOpenSetModal(id); }
};
