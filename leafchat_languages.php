<style>
/* RTL (Urdu/Arabic) mein 3-dots menu ko screen ke andar rakhne ke liye */
html[dir="rtl"] .dropdown-menu,
html[dir="rtl"] #dropdownMenu {
    right: auto !important;
    left: 0 !important;
}
</style>

<!-- CalyxChat 64 Languages Smart Auto-Translator -->
<div id="lcLangModal" onclick="if(event.target===this) this.style.display='none'" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.55); z-index:999999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#ffffff; color:#111b21; width:100%; max-width:400px; border-radius:20px; padding:18px; box-shadow:0 12px 32px rgba(0,0,0,0.28); max-height:85vh; display:flex; flex-direction:column;">
        <div style="display:flex; justify-content:space-between; align-items:center; padding-bottom:10px; border-bottom:1px solid #f0f2f5;">
            <strong style="font-size:18px; color:#111b21;">🌐 App Language (64)</strong>
            <button type="button" onclick="document.getElementById('lcLangModal').style.display='none'" style="background:none; border:none; font-size:20px; cursor:pointer; color:#54656f;">✕</button>
        </div>

        <input type="text" id="lcLangSearch" onkeyup="filterLcLanguages()" placeholder="Search language (Urdu, Arabic, Hindi, Spanish...)"
               style="width:100%; padding:10px 14px; margin:12px 0; border-radius:20px; border:1px solid #d1d7db; background:#f0f2f5; color:#111b21; font-size:14px; outline:none;">

        <div id="lcLangList" style="overflow-y:auto; flex:1; display:flex; flex-direction:column; gap:6px; padding-right:4px;"></div>
    </div>
</div>

<script>
const LC_LANGUAGES_LIST = [
    { code: 'en', name: 'English', native: 'English (Default)', dir: 'ltr' },
    { code: 'ur', name: 'Urdu', native: 'اردو', dir: 'rtl' },
    { code: 'ar', name: 'Arabic', native: 'العربية', dir: 'rtl' },
    { code: 'hi', name: 'Hindi', native: 'हिन्दी', dir: 'ltr' },
    { code: 'bn', name: 'Bengali', native: 'বাংলা', dir: 'ltr' },
    { code: 'pa', name: 'Punjabi', native: 'ਪੰਜਾਬੀ / پنجابی', dir: 'ltr' },
    { code: 'ps', name: 'Pashto', native: 'پښتو', dir: 'rtl' },
    { code: 'sd', name: 'Sindhi', native: 'سنڌي', dir: 'rtl' },
    { code: 'fa', name: 'Persian', native: 'فارسی', dir: 'rtl' },
    { code: 'tr', name: 'Turkish', native: 'Türkçe', dir: 'ltr' },
    { code: 'es', name: 'Spanish', native: 'Español', dir: 'ltr' },
    { code: 'fr', name: 'French', native: 'Français', dir: 'ltr' },
    { code: 'de', name: 'German', native: 'Deutsch', dir: 'ltr' },
    { code: 'it', name: 'Italian', native: 'Italiano', dir: 'ltr' },
    { code: 'pt', name: 'Portuguese', native: 'Português', dir: 'ltr' },
    { code: 'ru', name: 'Russian', native: 'Русский', dir: 'ltr' },
    { code: 'zh-CN', name: 'Chinese', native: '中文', dir: 'ltr' },
    { code: 'ja', name: 'Japanese', native: '日本語', dir: 'ltr' },
    { code: 'ko', name: 'Korean', native: '한국어', dir: 'ltr' },
    { code: 'id', name: 'Indonesian', native: 'Bahasa Indonesia', dir: 'ltr' },
    { code: 'ms', name: 'Malay', native: 'Bahasa Melayu', dir: 'ltr' },
    { code: 'tl', name: 'Filipino / Tagalog', native: 'Tagalog', dir: 'ltr' },
    { code: 'th', name: 'Thai', native: 'ไทย', dir: 'ltr' },
    { code: 'vi', name: 'Vietnamese', native: 'Tiếng Việt', dir: 'ltr' },
    { code: 'ta', name: 'Tamil', native: 'தமிழ்', dir: 'ltr' },
    { code: 'te', name: 'Telugu', native: 'తెలుగు', dir: 'ltr' },
    { code: 'mr', name: 'Marathi', native: 'मराठी', dir: 'ltr' },
    { code: 'gu', name: 'Gujarati', native: 'ગુજરાતી', dir: 'ltr' },
    { code: 'kn', name: 'Kannada', native: 'ಕನ್ನಡ', dir: 'ltr' },
    { code: 'ml', name: 'Malayalam', native: 'മലയാളം', dir: 'ltr' },
    { code: 'ne', name: 'Nepali', native: 'नेपाली', dir: 'ltr' },
    { code: 'si', name: 'Sinhala', native: 'සිංහල', dir: 'ltr' },
    { code: 'nl', name: 'Dutch', native: 'Nederlands', dir: 'ltr' },
    { code: 'pl', name: 'Polish', native: 'Polski', dir: 'ltr' },
    { code: 'uk', name: 'Ukrainian', native: 'Українська', dir: 'ltr' },
    { code: 'ro', name: 'Romanian', native: 'Română', dir: 'ltr' },
    { code: 'el', name: 'Greek', native: 'Ελληνικά', dir: 'ltr' },
    { code: 'cs', name: 'Czech', native: 'Čeština', dir: 'ltr' },
    { code: 'hu', name: 'Hungarian', native: 'Magyar', dir: 'ltr' },
    { code: 'sv', name: 'Swedish', native: 'Svenska', dir: 'ltr' },
    { code: 'da', name: 'Danish', native: 'Dansk', dir: 'ltr' },
    { code: 'fi', name: 'Finnish', native: 'Suomi', dir: 'ltr' },
    { code: 'no', name: 'Norwegian', native: 'Norsk', dir: 'ltr' },
    { code: 'he', name: 'Hebrew', native: 'עברית', dir: 'rtl' },
    { code: 'sw', name: 'Swahili', native: 'Kiswahili', dir: 'ltr' },
    { code: 'am', name: 'Amharic', native: 'አማርኛ', dir: 'ltr' },
    { code: 'ha', name: 'Hausa', native: 'Hausa', dir: 'ltr' },
    { code: 'yo', name: 'Yoruba', native: 'Yorùbá', dir: 'ltr' },
    { code: 'ig', name: 'Igbo', native: 'Igbo', dir: 'ltr' },
    { code: 'zu', name: 'Zulu', native: 'isiZulu', dir: 'ltr' },
    { code: 'so', name: 'Somali', native: 'Soomaali', dir: 'ltr' },
    { code: 'uz', name: 'Uzbek', native: 'Oʻzbek', dir: 'ltr' },
    { code: 'kk', name: 'Kazakh', native: 'Қазақ', dir: 'ltr' },
    { code: 'az', name: 'Azerbaijani', native: 'Azərbaycan', dir: 'ltr' },
    { code: 'ka', name: 'Georgian', native: 'ქართული', dir: 'ltr' },
    { code: 'hy', name: 'Armenian', native: 'Հայերեն', dir: 'ltr' },
    { code: 'sq', name: 'Albanian', native: 'Shqip', dir: 'ltr' },
    { code: 'sr', name: 'Serbian', native: 'Српски', dir: 'ltr' },
    { code: 'hr', name: 'Croatian', native: 'Hrvatski', dir: 'ltr' },
    { code: 'bg', name: 'Bulgarian', native: 'Български', dir: 'ltr' },
    { code: 'sk', name: 'Slovak', native: 'Slovenčina', dir: 'ltr' },
    { code: 'ku', name: 'Kurdish', native: 'Kurdî', dir: 'rtl' },
    { code: 'my', name: 'Burmese', native: 'မြန်မာစာ', dir: 'ltr' },
    { code: 'km', name: 'Khmer', native: 'ខ្មែរ', dir: 'ltr' }
];
window.openLeafChatLanguages = function() {
    renderLcLanguages(LC_LANGUAGES_LIST);
    document.getElementById('lcLangModal').style.display = 'flex';
};

function renderLcLanguages(list) {
    const activeCode = localStorage.getItem('lc_lang') || 'en';
    const box = document.getElementById('lcLangList');
    if (!box) return;
    box.innerHTML = list.map(l => `
        <div onclick="setLeafChatLanguage('${l.code}')"
             style="display:flex; justify-content:space-between; align-items:center; padding:10px 14px; border-radius:12px; cursor:pointer; background:${activeCode === l.code ? '#d8fdd2' : '#f8fafc'};">
            <div>
                <div style="font-size:14.5px; font-weight:${activeCode === l.code ? '700' : '600'}; color:#111b21;">${l.name}</div>
                <div style="font-size:12px; color:#64748b;">${l.native}</div>
            </div>
            <span style="color:#10B981; font-weight:bold;">${activeCode === l.code ? '✓' : ''}</span>
        </div>
    `).join('');
}

function filterLcLanguages() {
    const q = document.getElementById('lcLangSearch').value.toLowerCase();
    const filtered = LC_LANGUAGES_LIST.filter(l => l.name.toLowerCase().includes(q) || l.native.toLowerCase().includes(q));
    renderLcLanguages(filtered);
}

async function lcFetchBatchTranslation(texts, targetLang) {
    const cacheKey = 'lc_dict_' + targetLang;
    let dict = {};
    try { dict = JSON.parse(localStorage.getItem(cacheKey) || '{}'); } catch (e) {}

    const missing = [...new Set(texts)].filter(t => t && !dict[t]);
    if (missing.length === 0) return dict;

    const gtDomain = ['translate', 'googleapis', 'com'].join('.');
    const chunks = [];
    for (let i = 0; i < missing.length; i += 35) {
        chunks.push(missing.slice(i, i + 35));
    }

    await Promise.all(chunks.map(async (chunk) => {
        const joined = chunk.join('\n');
        try {
            const url = 'https://' + gtDomain + '/translate_a/single?client=gtx&sl=en&tl=' + encodeURIComponent(targetLang) + '&dt=t&q=' + encodeURIComponent(joined);
            const res = await fetch(url);
            const data = await res.json();
            let fullText = '';
            if (data && Array.isArray(data[0])) {
                data[0].forEach(part => { if (part[0]) fullText += part[0]; });
            }
            const lines = fullText.split('\n');
            chunk.forEach((orig, idx) => {
                dict[orig] = (lines[idx] && lines[idx].trim()) ? lines[idx].trim() : orig;
            });
        } catch (err) {
            chunk.forEach(orig => { dict[orig] = orig; });
        }
    }));

    try { localStorage.setItem(cacheKey, JSON.stringify(dict)); } catch (e) {}
    return dict;
}

function lcCollectPageNodes() {
    const textNodes = [];
    const placeholders = [];
    const skipTags = new Set(['SCRIPT', 'STYLE', 'NOSCRIPT', 'TEXTAREA', 'CODE', 'PRE']);

    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
        acceptNode: function(node) {
            const parent = node.parentElement;
            if (!parent || skipTags.has(parent.tagName)) return NodeFilter.FILTER_REJECT;
            if (parent.closest('#lcLangModal, .wa-logo-text, .chat-title, .chat-preview, .notranslate')) {
                return NodeFilter.FILTER_REJECT;
            }
            const raw = node.nodeValue;
            if (!raw || !raw.trim() || /^[\d\s\W]+$/.test(raw.trim())) return NodeFilter.FILTER_REJECT;
            return NodeFilter.FILTER_ACCEPT;
        }
    });

    let current;
    while ((current = walker.nextNode())) {
        if (!current._lcOrig) current._lcOrig = current.nodeValue.trim();
        textNodes.push(current);
    }

    document.querySelectorAll('input[placeholder], textarea[placeholder]').forEach(el => {
        if (el.closest('#lcLangModal, .notranslate')) return;
        if (!el.dataset.lcOrigPh) el.dataset.lcOrigPh = el.placeholder.trim();
        if (el.dataset.lcOrigPh) placeholders.push(el);
    });

    return { textNodes, placeholders };
}

window.applyLeafChatAutoTranslation = async function(code) {
    const langObj = LC_LANGUAGES_LIST.find(l => l.code === code) || LC_LANGUAGES_LIST[0];
    const sub = document.getElementById('currentAppLangSub');
    if (sub) sub.innerText = langObj.native + ' (' + langObj.name + ')';

    document.documentElement.dir = langObj.dir || 'ltr';
    const { textNodes, placeholders } = lcCollectPageNodes();

    if (code === 'en') {
        textNodes.forEach(n => { if (n._lcOrig) n.nodeValue = n._lcOrig; });
        placeholders.forEach(el => { if (el.dataset.lcOrigPh) el.placeholder = el.dataset.lcOrigPh; });
        return;
    }

    const allStrings = [
        ...textNodes.map(n => n._lcOrig),
        ...placeholders.map(el => el.dataset.lcOrigPh)
    ];

    const dict = await lcFetchBatchTranslation(allStrings, code);

    textNodes.forEach(n => {
        if (n._lcOrig && dict[n._lcOrig]) n.nodeValue = dict[n._lcOrig];
    });
    placeholders.forEach(el => {
        if (el.dataset.lcOrigPh && dict[el.dataset.lcOrigPh]) el.placeholder = dict[el.dataset.lcOrigPh];
    });
};

window.setLeafChatLanguage = async function(code) {
    localStorage.setItem('lc_lang', code);
    const modal = document.getElementById('lcLangModal');
    if (modal) modal.style.display = 'none';

    let toast = document.getElementById('lcTransToast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'lcTransToast';
        toast.style.cssText = 'position:fixed; bottom:85px; left:50%; transform:translateX(-50%); background:#111b21; color:#fff; padding:8px 16px; border-radius:20px; font-size:13px; z-index:999999; box-shadow:0 4px 12px rgba(0,0,0,0.25); transition:opacity 0.2s;';
        document.body.appendChild(toast);
    }
    toast.innerText = '🌐 Updating language...';
    toast.style.opacity = '1';
    toast.style.display = 'block';

    await window.applyLeafChatAutoTranslation(code);

    toast.style.opacity = '0';
    setTimeout(() => { toast.style.display = 'none'; }, 200);
};

(function() {
    const saved = localStorage.getItem('lc_lang') || 'en';
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => window.applyLeafChatAutoTranslation(saved));
    } else {
        window.applyLeafChatAutoTranslation(saved);
    }
})();
</script>
