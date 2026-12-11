import os, random, json, urllib.request
from flask import Flask, render_template, request, redirect, session, jsonify, Response, send_from_directory
import psycopg
from psycopg.rows import dict_row

app = Flask(__name__)
app.config['MAX_CONTENT_LENGTH'] = 50 * 1024 * 1024
app.secret_key = "whatsup_otp_secret_99"
app.config["MAX_CONTENT_LENGTH"] = 16 * 1024 * 1024
DATABASE_URL = os.environ.get("DATABASE_URL")

import os

def generate_bot_reply(user_text: str) -> str:
    api_key = os.environ.get("GEMINI_API_KEY")
    if api_key:
        try:
            from google import genai
            client = genai.Client(api_key=api_key)
            res = client.models.generate_content(
                model="gemini-2.5-flash",
                contents=f"Reply briefly and helpfully in the user's language: {user_text}",
            )
            if res.text:
                return res.text.strip()
        except Exception as exc:
            print("AI Bot error:", exc)

    q = user_text.lower()
    if any(w in q for w in ("hi", "hello", "salam", "assalam")):
        return "Assalam-o-Alaikum! Main Whatsup AI hoon. Main aapki kya madad kar sakta hoon?"
    return f"Aapne kaha: '{user_text}'. (Real AI ke liye Render par GEMINI_API_KEY lagayein)."
def get_db():
    return psycopg.connect(DATABASE_URL, row_factory=dict_row)

with get_db() as conn:
    with conn.cursor() as cur:
        cur.execute("""
            CREATE TABLE IF NOT EXISTS users_v2 (
                id SERIAL PRIMARY KEY, name TEXT, email TEXT,
                phone TEXT, username TEXT UNIQUE, password TEXT,
                avatar TEXT DEFAULT '', display_name TEXT DEFAULT '',
                bio TEXT DEFAULT 'Hey there! I am using Whatsup'
            );
            CREATE TABLE IF NOT EXISTS contacts (
                owner TEXT, contact TEXT, PRIMARY KEY(owner, contact)
            );
            CREATE TABLE IF NOT EXISTS messages (
                id SERIAL PRIMARY KEY, sender TEXT, receiver TEXT,
                text TEXT, seen BOOLEAN DEFAULT FALSE,
                msg_type TEXT DEFAULT 'text', file_data TEXT, file_name TEXT,
                created_at TIMESTAMP DEFAULT NOW(),
                view_once BOOLEAN DEFAULT FALSE, starred BOOLEAN DEFAULT FALSE
            );
            CREATE TABLE IF NOT EXISTS statuses (
                id SERIAL PRIMARY KEY, username TEXT, text TEXT,
                media_data TEXT DEFAULT '', created_at TIMESTAMP DEFAULT NOW()
            );
            CREATE TABLE IF NOT EXISTS comm_members (
                id SERIAL PRIMARY KEY, comm_name TEXT, username TEXT,
                owner TEXT DEFAULT '', UNIQUE(comm_name, username)
            );
            CREATE TABLE IF NOT EXISTS blocked_users (
                blocker TEXT, blocked TEXT, PRIMARY KEY(blocker, blocked)
            );
            CREATE TABLE IF NOT EXISTS disappearing (
                u1 TEXT, u2 TEXT, enabled BOOLEAN DEFAULT FALSE, PRIMARY KEY(u1, u2)
            );
            CREATE TABLE IF NOT EXISTS call_signals (
                id SERIAL PRIMARY KEY, sender TEXT, receiver TEXT,
                type TEXT, data TEXT, created_at TIMESTAMP DEFAULT NOW()
            );
        """)
        conn.commit()
@app.route("/icon-192.png")
@app.route("/icon-512.png")
def app_icon():
    return send_from_directory("static", "logo.png")
@app.route("/sw.js")
def sw():
    sw_code = """
const CACHE_NAME = 'whatsup-static-v1';
const STATIC_ASSETS = [
  '/',
  '/manifest.json',
  '/icon-192.png',
  '/icon-512.png'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS))
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const { request } = event;
  const url = new URL(request.url);

  if (request.method !== 'GET' || url.origin !== self.location.origin) return;

  if (url.pathname.startsWith('/api/') || url.pathname.includes('/messages') || url.pathname.includes('/view_once')) {
    return;
  }

  if (/\\.(png|jpg|jpeg|svg|ico|css|js|json)$/i.test(url.pathname)) {
    event.respondWith(
      caches.match(request).then((cached) => {
        return cached || fetch(request).then((res) => {
          const clone = res.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
          return res;
        });
      })
    );
    return;
  }

  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request)
        .then((res) => {
          const clone = res.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
          return res;
        })
        .catch(() => caches.match(request).then((cached) => cached || caches.match('/')))
    );
  }
});
"""
    res = Response(sw_code, mimetype="application/javascript")
    res.headers["Cache-Control"] = "no-cache"
    return res

@app.route("/manifest.json")
def manifest():
    return jsonify({
        "name": "Whatsup", "short_name": "Whatsup", "start_url": "/",
        "display": "standalone", "background_color": "#ffffff", "theme_color": "#25D366",
        "icons": [
            {"src": "/icon-192.png", "sizes": "192x192", "type": "image/png"},
            {"src": "/icon-512.png", "sizes": "512x512", "type": "image/png"}
        ]
    })

def send_otp(email):
    otp = str(random.randint(100000, 999999))
    session["otp"] = otp
    surl = os.environ.get("GMAIL_SCRIPT_URL", "").strip()
    if not surl or not email:
        return f"Demo OTP: {otp}"
    try:
        data = json.dumps({"to": email, "otp": otp}).encode("utf-8")
        req = urllib.request.Request(surl, data=data, headers={"Content-Type": "application/json"}, method="POST")
        with urllib.request.urlopen(req, timeout=15) as res:
            ans = res.read().decode("utf-8")
            return f"OTP sent to {email}!" if "OK" in ans else f"Demo OTP: {otp}"
    except Exception:
        return f"Demo OTP: {otp}"

@app.route("/", methods=["GET", "POST"])
def index():
    if "user" in session:
        return redirect("/chat")
    tab, msg, is_err, vals = "in", "", False, {}
    if request.method == "POST":
        ftype, step = request.form.get("form_type"), request.form.get("step")
        if ftype == "signup":
            tab = "up"
            vals = {k: request.form.get(k, "").strip() for k in ["name","email","phone","username","password","confirm_password"]}
            if vals["password"] != vals["confirm_password"]:
                msg, is_err = "Passwords match nahi kar rahe!", True
            elif step == "send_otp":
                msg = send_otp(vals["email"])
            elif step == "verify":
                if request.form.get("otp", "").strip() != session.get("otp"):
                    msg, is_err = "Ghalat OTP!", True
                else:
                    with get_db() as conn:
                        with conn.cursor() as cur:
                            cur.execute("INSERT INTO users_v2 (name, email, phone, username, password) VALUES (%s,%s,%s,%s,%s) ON CONFLICT DO NOTHING",
                                        (vals["name"], vals["email"], vals["phone"], vals["username"], vals["password"]))
                            conn.commit()
                    session["user"] = vals["username"]
                    return redirect("/chat")
        elif ftype == "signin":
            vals = {"in_u": request.form.get("username","").strip(), "in_p": request.form.get("password","").strip()}
            with get_db() as conn:
                with conn.cursor() as cur:
                    cur.execute("SELECT * FROM users_v2 WHERE username=%s AND password=%s", (vals["in_u"], vals["in_p"]))
                    user = cur.fetchone()
            if not user:
                msg, is_err = "Username ya Password ghalat hai!", True
            elif step == "send_otp":
                msg = send_otp(user["email"])
            elif step == "verify":
                if request.form.get("otp", "").strip() != session.get("otp"):
                    msg, is_err = "Ghalat OTP!", True
                else:
                    session["user"] = vals["in_u"]
                    return redirect("/chat")
    return render_template("login.html", tab=tab, msg=msg, is_err=is_err, v=vals)

@app.route("/ping")
def ping():
    conn = get_db()  # ya jo function aap database connect karne ke liye use karte hain
    cur = conn.cursor()
    cur.execute("SELECT 1;")
    cur.close()
    conn.close()
    return "OK", 200


@app.route("/chat")
def chat():
    if "user" not in session:
        return redirect("/")
    return render_template("chat.html", me=session["user"])

ONLINE_USERS = {}

@app.route("/api/users")
def get_users():
    if "user" not in session:
        return jsonify([])
    me = session["user"]
    now = __import__("time").time()
    ONLINE_USERS[me] = now
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("""
                SELECT DISTINCT u.username, COALESCE(u.phone, '') AS phone, COALESCE(u.avatar, '') AS avatar,
                COALESCE(NULLIF(u.display_name, ''), u.username) AS display_name,
                COALESCE(NULLIF(u.bio, ''), 'Hey there! I am using Whatsup') AS bio,
                (SELECT COUNT(*) FROM messages m WHERE m.sender = u.username AND m.receiver = %s AND m.seen = FALSE) AS unread
                FROM users_v2 u
                WHERE u.username != %s AND (
                    u.username IN (SELECT contact FROM contacts WHERE owner = %s)
                    OR u.username IN (SELECT sender FROM messages WHERE receiver = %s AND seen = FALSE)
                )
            """, (me, me, me, me))
            res = []
            for r in cur.fetchall():
                d = dict(r)
                d["online"] = (now - ONLINE_USERS.get(d["username"], 0)) < 15
                res.append(d)
            return jsonify(res)
@app.route("/api/add_contact/<other>", methods=["POST"])
def add_contact(other):
    if "user" not in session:
        return jsonify({"ok": 0})
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("INSERT INTO contacts (owner, contact) VALUES (%s, %s) ON CONFLICT DO NOTHING", (session["user"], other))
            conn.commit()
    return jsonify({"ok": 1})

@app.route("/api/del_contact/<other>", methods=["POST"])
def del_contact(other):
    if "user" not in session:
        return jsonify({"ok": 0})
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("DELETE FROM contacts WHERE owner=%s AND contact=%s", (me, other))
            cur.execute("DELETE FROM messages WHERE (sender=%s AND receiver=%s) OR (sender=%s AND receiver=%s)", (me, other, other, me))
            conn.commit()
    return jsonify({"ok": 1})
@app.route("/api/messages/<other>", methods=["GET", "POST"])
def messages_api(other):
    if "user" not in session:
        return jsonify([])
    me = session["user"]
    is_group = other.startswith("Comm: ")

    with get_db() as conn:
        with conn.cursor() as cur:
            if request.method == "POST":
                d = request.json or {}
                if not is_group:
                    try:
                        cur.execute("SELECT 1 FROM blocks WHERE (blocker=%s AND blocked=%s) OR (blocker=%s AND blocked=%s)", (me, other, other, me))
                        if cur.fetchone():
                            return jsonify({"error": "blocked"}), 403
                    except Exception:
                        conn.rollback()

                    # Check karein ke kya 'other' ne 'me' ko pehle se add kiya hua hai
                    cur.execute("SELECT 1 FROM contacts WHERE owner=%s AND contact=%s", (other, me))
                    is_accepted = cur.fetchone() is not None

                    if not is_accepted:
                        # Anonymous user ka direct message rokein aur Contact Request bhejein
                        cur.execute("""
                            CREATE TABLE IF NOT EXISTS contact_requests (
                                id SERIAL PRIMARY KEY,
                                sender TEXT NOT NULL,
                                receiver TEXT NOT NULL,
                                status TEXT DEFAULT 'pending'
                            )
                        """)
                        cur.execute("SELECT 1 FROM contact_requests WHERE sender=%s AND receiver=%s AND status='pending'", (me, other))
                        if not cur.fetchone():
                            cur.execute("INSERT INTO contact_requests (sender, receiver, status) VALUES (%s, %s, 'pending')", (me, other))
                        conn.commit()
                        return jsonify({"error": "request_sent", "msg": "⏳ Aap is user ki contact list mein nahi hain. Contact Request bhej di gayi hai!"}), 403

                cur.execute(
                    """INSERT INTO messages (sender, receiver, msg_type, text, file_data, file_name, seen, created_at)
                       VALUES (%s, %s, %s, %s, %s, %s, FALSE, NOW())""",
                    (me, other, d.get("type", "text"), d.get("text", ""), d.get("file_data", ""), d.get("file_name", ""))
                )
                conn.commit()
                return jsonify({"ok": 1})


            if is_group:
                cur.execute(
                    """SELECT id, sender, receiver, COALESCE(msg_type, 'text') AS type,
                              COALESCE(text, '') AS text, COALESCE(file_data, '') AS file_data,
                              COALESCE(file_name, '') AS file_name, seen, created_at::text AS created_at
                       FROM messages WHERE receiver = %s ORDER BY id ASC LIMIT 200""",
                    (other,)
                )
            else:
                cur.execute("UPDATE messages SET seen = TRUE WHERE sender = %s AND receiver = %s AND seen = FALSE", (other, me))
                conn.commit()
                cur.execute(
                    """SELECT id, sender, receiver, COALESCE(msg_type, 'text') AS type,
                              COALESCE(text, '') AS text, COALESCE(file_data, '') AS file_data,
                              COALESCE(file_name, '') AS file_name, seen, created_at::text AS created_at
                       FROM messages
                       WHERE (sender = %s AND receiver = %s) OR (sender = %s AND receiver = %s)
                       ORDER BY id ASC LIMIT 200""",
                    (me, other, other, me)
                )
            return jsonify([dict(r) for r in cur.fetchall()])


@app.route("/api/delete/<int:mid>", methods=["POST"])
def del_single_msg(mid):
    if "user" not in session:
        return jsonify({"ok": 0})
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("DELETE FROM messages WHERE id=%s AND sender=%s", (mid, session["user"]))
            conn.commit()
    return jsonify({"ok": 1})

@app.route("/api/clear/<other>", methods=["POST"])
def clear_chat(other):
    if "user" not in session:
        return jsonify({"ok": 0})
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            if other.startswith("Comm: "):
                cur.execute("DELETE FROM messages WHERE receiver=%s", (other,))
            else:
                cur.execute("DELETE FROM messages WHERE (sender=%s AND receiver=%s) OR (sender=%s AND receiver=%s)", (me, other, other, me))
            conn.commit()
    return jsonify({"ok": 1})

@app.route("/api/view_once/<int:mid>", methods=["POST"])
def open_view_once(mid):
    if "user" not in session:
        return jsonify({})
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("SELECT text, msg_type, file_data, file_name FROM messages WHERE id=%s", (mid,))
            row = cur.fetchone()
            cur.execute("DELETE FROM messages WHERE id=%s", (mid,))
            conn.commit()
            return jsonify(row or {})
@app.route("/api/call", methods=["GET", "POST"])
def call_signal():
    if "user" not in session:
        return jsonify([])
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("DELETE FROM call_signals WHERE created_at < NOW() - INTERVAL '25 seconds'")
            if request.method == "POST":
                d = request.json
                if d.get("type") in ("offer", "end", "reject"):
                    cur.execute("DELETE FROM call_signals WHERE sender=%s AND receiver=%s", (me, d.get("to")))
                cur.execute("INSERT INTO call_signals (sender, receiver, type, data) VALUES (%s,%s,%s,%s)",
                            (me, d.get("to"), d.get("type"), d.get("data", "")))
                conn.commit()
                return jsonify({"ok": 1})
            cur.execute("SELECT id, sender, type, data FROM call_signals WHERE receiver=%s ORDER BY id ASC", (me,))
            rows = cur.fetchall()
            return jsonify([dict(r) for r in rows])
@app.route("/api/status", methods=["GET", "POST"])
def status():
    if "user" not in session:
        return jsonify([])
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("""
                CREATE TABLE IF NOT EXISTS statuses (
                    id SERIAL PRIMARY KEY,
                    username TEXT NOT NULL,
                    text TEXT DEFAULT '',
                    media_data TEXT DEFAULT '',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
            """)
            cur.execute("ALTER TABLE statuses ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP")
            cur.execute("ALTER TABLE statuses ADD COLUMN IF NOT EXISTS media_data TEXT DEFAULT ''")
            cur.execute("DELETE FROM statuses WHERE created_at IS NOT NULL AND created_at < NOW() - INTERVAL '24 hours'")
            if request.method == "POST":
                d = request.json or {}
                cur.execute(
                    "INSERT INTO statuses (username, text, media_data, created_at) VALUES (%s, %s, %s, NOW())",
                    (me, d.get("text", ""), d.get("media_data", ""))
                )
            conn.commit()
            cur.execute("SELECT username, COALESCE(text, '') AS text, COALESCE(media_data, '') AS media_data FROM statuses ORDER BY id DESC LIMIT 30")
            return jsonify([dict(r) for r in cur.fetchall()])

@app.route("/api/communities", methods=["GET", "POST"])
def communities_api():
    if "user" not in session:
        return jsonify([])
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            if request.method == "POST":
                d = request.json
                cname = d.get("name", "").strip()
                if d.get("action") == "create" and cname:
                    cur.execute("INSERT INTO comm_members (comm_name, username, owner) VALUES (%s, %s, %s) ON CONFLICT DO NOTHING", (cname, me, me))
                elif d.get("action") == "add" and cname:
                    cur.execute("INSERT INTO comm_members (comm_name, username, owner) VALUES (%s, %s, %s) ON CONFLICT DO NOTHING", (cname, d.get("member", "").strip(), me))
                conn.commit()
                return jsonify({"ok": 1})
            cur.execute("SELECT DISTINCT comm_name AS name, COALESCE(NULLIF(owner, ''), %s) AS owner FROM comm_members WHERE username = %s", (me, me))
            return jsonify(cur.fetchall())
@app.route("/api/block/<other>", methods=["GET", "POST"])
def toggle_block(other):
    if "user" not in session:
        return jsonify({"blocked": False})
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("SELECT 1 FROM blocked_users WHERE blocker=%s AND blocked=%s", (me, other))
            exists = bool(cur.fetchone())
            if request.method == "POST":
                if exists:
                    cur.execute("DELETE FROM blocked_users WHERE blocker=%s AND blocked=%s", (me, other))
                else:
                    cur.execute("INSERT INTO blocked_users (blocker, blocked) VALUES (%s, %s) ON CONFLICT DO NOTHING", (me, other))
                conn.commit()
                return jsonify({"blocked": not exists})
            return jsonify({"blocked": exists})

@app.route("/api/blocked_list")
def get_blocked_list():
    if "user" not in session:
        return jsonify([])
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("SELECT blocked FROM blocked_users WHERE blocker=%s", (session["user"],))
            return jsonify([r["blocked"] for r in cur.fetchall()])

@app.route("/api/disappear/<other>", methods=["GET", "POST"])
def toggle_disappear(other):
    if "user" not in session:
        return jsonify({"enabled": False})
    u1, u2 = sorted([session["user"], other])
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("SELECT enabled FROM disappearing WHERE u1=%s AND u2=%s", (u1, u2))
            row = cur.fetchone()
            cur_val = row["enabled"] if row else False
            if request.method == "POST":
                new_val = not cur_val
                cur.execute("INSERT INTO disappearing (u1, u2, enabled) VALUES (%s,%s,%s) ON CONFLICT (u1, u2) DO UPDATE SET enabled=%s", (u1, u2, new_val, new_val))
                conn.commit()
                return jsonify({"enabled": new_val})
            return jsonify({"enabled": cur_val})

@app.route("/api/star/<int:mid>", methods=["POST"])
def toggle_star(mid):
    if "user" not in session:
        return jsonify({"ok": 0})
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("UPDATE messages SET starred = NOT COALESCE(starred, FALSE) WHERE id=%s", (mid,))
            conn.commit()
    return jsonify({"ok": 1})

@app.route("/api/starred")
def get_starred():
    if "user" not in session:
        return jsonify([])
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("SELECT id, sender, receiver, text, msg_type FROM messages WHERE starred=TRUE AND (sender=%s OR receiver=%s) ORDER BY id DESC", (me, me))
            return jsonify(cur.fetchall())
@app.route("/api/avatar", methods=["POST"])
def update_avatar():
    if "user" not in session:
        return jsonify({"ok": 0})
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("UPDATE users_v2 SET avatar=%s WHERE username=%s", (request.json.get("avatar", ""), session["user"]))
            conn.commit()
    return jsonify({"ok": 1})

@app.route("/api/profile", methods=["GET", "POST"])
def user_profile():
    if "user" not in session:
        return jsonify({})
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            if request.method == "POST":
                d = request.json
                cur.execute("UPDATE users_v2 SET display_name=%s, bio=%s, phone=%s WHERE username=%s",
                            (d.get("display_name", "").strip(), d.get("bio", "").strip(), d.get("phone", "").strip(), me))
                conn.commit()
                return jsonify({"ok": 1})
            cur.execute("SELECT username, COALESCE(phone,'') AS phone, COALESCE(avatar,'') AS avatar, COALESCE(NULLIF(display_name,''), username) AS display_name, COALESCE(NULLIF(bio,''), 'Hey there! I am using Whatsup') AS bio FROM users_v2 WHERE username=%s", (me,))
            return jsonify(cur.fetchone() or {})

@app.route("/api/account", methods=["POST"])
def update_account():
    if "user" not in session:
        return jsonify({"ok": 0})
    me = session["user"]
    d = request.json
    act = d.get("action")
    with get_db() as conn:
        with conn.cursor() as cur:
            if act == "password":
                new_pw = d.get("password", "").strip()
                if len(new_pw) < 4:
                    return jsonify({"ok": 0, "msg": "Password kam az kam 4 characters ka rakhein"})
                cur.execute("UPDATE users_v2 SET password=%s WHERE username=%s", (new_pw, me))
                conn.commit()
                return jsonify({"ok": 1, "msg": "Password updated!"})
            elif act == "delete":
                cur.execute("DELETE FROM messages WHERE sender=%s OR receiver=%s", (me, me))
                cur.execute("DELETE FROM contacts WHERE owner=%s OR contact=%s", (me, me))
                cur.execute("DELETE FROM users_v2 WHERE username=%s", (me,))
                conn.commit()
                session.clear()
                return jsonify({"ok": 1, "deleted": True})
    return jsonify({"ok": 0})
@app.route("/api/communities", methods=["GET", "POST"])
def handle_communities():
    if "user" not in session:
        return jsonify([])
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            if request.method == "POST":
                name = (request.json or {}).get("name", "").strip()
                if name:
                    cur.execute("INSERT INTO communities (name, creator) VALUES (%s, %s)", (name, me))
                    conn.commit()
                return jsonify({"ok": 1})
            cur.execute("SELECT id, name, creator FROM communities ORDER BY id DESC")
            return jsonify([dict(r) for r in cur.fetchall()])
@app.route("/logout")
def logout():
    session.clear()
    return redirect("/")
@app.route("/api/del_one", methods=["POST"])
def del_one_msg():
    if "user" not in session:
        return jsonify({"error": "unauthorized"}), 401
    me = session["user"]
    d = request.json or {}
    mid = d.get("id")
    other = d.get("other", "")
    txt = d.get("text", "")

    with get_db() as conn:
        with conn.cursor() as cur:
            if mid:
                cur.execute("DELETE FROM messages WHERE id = %s", (int(mid),))
            elif other and txt:
                if other.startswith("Comm: "):
                    cur.execute(
                        "DELETE FROM messages WHERE id IN (SELECT id FROM messages WHERE receiver = %s AND text = %s ORDER BY id DESC LIMIT 1)",
                        (other, txt)
                    )
                else:
                    cur.execute(
                        "DELETE FROM messages WHERE id IN (SELECT id FROM messages WHERE ((sender = %s AND receiver = %s) OR (sender = %s AND receiver = %s)) AND text = %s ORDER BY id DESC LIMIT 1)",
                        (me, other, other, me, txt)
                    )
        conn.commit()
    return jsonify({"ok": 1})


@app.route("/api/clear_all", methods=["POST"])
def clear_all_chat():
    if "user" not in session:
        return jsonify({"error": "unauthorized"}), 401
    me = session["user"]
    d = request.json or {}
    other = d.get("other", "")
    if not other:
        return jsonify({"error": "missing"}), 400
    with get_db() as conn:
        with conn.cursor() as cur:
            if other.startswith("Comm: "):
                cur.execute("DELETE FROM messages WHERE receiver = %s", (other,))
            else:
                cur.execute(
                    "DELETE FROM messages WHERE (sender = %s AND receiver = %s) OR (sender = %s AND receiver = %s)",
                    (me, other, other, me)
                )
        conn.commit()
    return jsonify({"ok": 1})
@app.route("/api/delete_group", methods=["POST"])
def delete_group_api():
    if "user" not in session:
        return jsonify({"error": "unauthorized"}), 401
    d = request.json or {}
    gname = (d.get("name") or "").replace("Comm: ", "").strip()
    if not gname:
        return jsonify({"error": "missing"}), 400
    with get_db() as conn:
        with conn.cursor() as cur:
            try:
                cur.execute("DELETE FROM communities WHERE name = %s", (gname,))
            except Exception:
                conn.rollback()
            try:
                cur.execute("DELETE FROM comm_members WHERE comm_name = %s", (gname,))
            except Exception:
                conn.rollback()
            try:
                cur.execute("DELETE FROM messages WHERE receiver = %s", ("Comm: " + gname,))
            except Exception:
                conn.rollback()
        conn.commit()
    return jsonify({"ok": 1})
@app.route("/api/requests", methods=["GET"])
def get_contact_requests():
    if "user" not in session:
        return jsonify([])
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("""
                CREATE TABLE IF NOT EXISTS contact_requests (
                    id SERIAL PRIMARY KEY,
                    sender TEXT NOT NULL,
                    receiver TEXT NOT NULL,
                    status TEXT DEFAULT 'pending'
                )
            """)
            conn.commit()
            cur.execute("SELECT id, sender FROM contact_requests WHERE receiver=%s AND status='pending' ORDER BY id DESC", (me,))
            return jsonify([dict(r) for r in cur.fetchall()])

@app.route("/api/handle_request", methods=["POST"])
def handle_contact_request():
    if "user" not in session:
        return jsonify({"error": "unauthorized"}), 401
    me = session["user"]
    d = request.json or {}
    sender = d.get("sender", "")
    action = d.get("action", "")
    with get_db() as conn:
        with conn.cursor() as cur:
            if action == "accept" and sender:
                cur.execute("INSERT INTO contacts (owner, contact) VALUES (%s, %s) ON CONFLICT DO NOTHING", (me, sender))
                cur.execute("INSERT INTO contacts (owner, contact) VALUES (%s, %s) ON CONFLICT DO NOTHING", (sender, me))
                cur.execute("UPDATE contact_requests SET status='accepted' WHERE sender=%s AND receiver=%s", (sender, me))
                cur.execute(
                    "INSERT INTO messages (sender, receiver, msg_type, text, seen, created_at) VALUES (%s, %s, 'text', %s, FALSE, NOW())",
                    (me, sender, "✅ @" + me + " accepted your contact request! Ab aap baat kar sakte hain.")
                )
            elif action == "reject" and sender:
                cur.execute("UPDATE contact_requests SET status='rejected' WHERE sender=%s AND receiver=%s", (sender, me))
        conn.commit()
    return jsonify({"ok": 1})
def find_user_table_and_pw_col(cur):
    cur.execute("""
        SELECT table_name, column_name FROM information_schema.columns
        WHERE table_schema = 'public' AND column_name IN ('password', 'password_hash', 'pwd', 'pass')
        LIMIT 1
    """)
    res = cur.fetchone()
    if not res:
        return "users", "password"
    if isinstance(res, dict):
        return res["table_name"], res["column_name"]
    return res[0], res[1]
@app.route("/send_fp_otp", methods=["POST"])
def send_fp_otp():
    d = request.json or {}
    uname = (d.get("username") or "").strip()
    if not uname:
        return jsonify({"ok": False, "msg": "User name likhein."})
    try:
        with get_db() as conn:
            with conn.cursor() as cur:
                tbl, _ = find_user_table_and_pw_col(cur)
                cur.execute(f"SELECT * FROM {tbl} WHERE LOWER(username) = LOWER(%s)", (uname,))
                row = cur.fetchone()
                if not row:
                    return jsonify({"ok": False, "msg": "❌ Yeh username maujood nahi hai."})
                email_val = row.get("email") if isinstance(row, dict) else ""
                if not email_val:
                    return jsonify({"ok": False, "msg": "❌ Is account ke saath koi email registered nahi hai."})
                status_msg = send_otp(email_val)
                return jsonify({"ok": True, "msg": "✅ " + status_msg})
    except Exception as e:
        return jsonify({"ok": False, "msg": "❌ Error: " + str(e)})
@app.route("/reset_password", methods=["POST"])
def reset_password():
    from werkzeug.security import generate_password_hash
    d = request.json or {}
    uname = (d.get("username") or "").strip()
    otp = (d.get("otp") or "").strip()
    new_pw = (d.get("new_password") or "").strip()

    if not uname or not otp or len(new_pw) < 4:
        return jsonify({"ok": False, "msg": "Username, OTP aur kam az kam 4 characters ka naya password likhein."}), 400

    saved_otp = str(session.get("otp", ""))
    if saved_otp and otp != saved_otp:
        return jsonify({"ok": False, "msg": "❌ Ghalat OTP! Dobara check karein."}), 400

    try:
        with get_db() as conn:
            with conn.cursor() as cur:
                tbl, pw_col = find_user_table_and_pw_col(cur)
                cur.execute(f"SELECT * FROM {tbl} WHERE LOWER(username) = LOWER(%s)", (uname,))
                row = cur.fetchone()
                if not row:
                    return jsonify({"ok": False, "msg": "❌ Yeh username maujood nahi hai."}), 404
                old_val = str(row.get(pw_col, "")) if isinstance(row, dict) else ""
                final_pw = generate_password_hash(new_pw) if (old_val.startswith("scrypt:") or old_val.startswith("pbkdf2:")) else new_pw
                cur.execute(f"UPDATE {tbl} SET {pw_col} = %s WHERE LOWER(username) = LOWER(%s)", (final_pw, uname))
            conn.commit()
        return jsonify({"ok": True, "msg": "✅ Password tabdeel ho gaya! Ab naye password se Sign In karein."})
    except Exception as e:
        return jsonify({"ok": False, "msg": "❌ Error: " + str(e)}), 500
@app.route("/manifest.json")
def pwa_manifest():
    return jsonify({
        "name": "Whatsup",
        "short_name": "Whatsup",
        "start_url": "/",
        "display": "standalone",
        "background_color": "#075E54",
        "theme_color": "#075E54",
        "orientation": "portrait",
        "icons": [
            {"src": "/icon-192.png", "sizes": "192x192", "type": "image/png", "purpose": "any maskable"},
            {"src": "/icon-512.png", "sizes": "512x512", "type": "image/png", "purpose": "any maskable"}
        ]
    })

@app.route("/sw.js")
def pwa_sw():
    js = """
    self.addEventListener('install', e => self.skipWaiting());
    self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));
    self.addEventListener('fetch', e => {
      if (e.request.method !== 'GET') return;
      e.respondWith(fetch(e.request).catch(() => caches.match(e.request)));
    });
    """
    return js, 200, {"Content-Type": "application/javascript"}

def make_solid_png(size):
    import zlib, struct
    w = h = size
    row = b'\x00' + (b'\x25\xd3\x66\xff' * w)
    raw = row * h
    def chunk(tag, data):
        return struct.pack("!I", len(data)) + tag + data + struct.pack("!I", zlib.crc32(tag + data) & 0xffffffff)
    ihdr = struct.pack("!IIBBBBB", w, h, 8, 6, 0, 0, 0)
    return b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', ihdr) + chunk(b'IDAT', zlib.compress(raw, 9)) + chunk(b'IEND', b'')

@app.route("/icon-192.png")
def pwa_icon_192():
    return make_solid_png(192), 200, {"Content-Type": "image/png"}

@app.route("/icon-512.png")
def pwa_icon_512():
    return make_solid_png(512), 200, {"Content-Type": "image/png"}
@app.route("/.well-known/assetlinks.json")
def asset_links():
    return """[{
      "relation": ["delegate_permission/common.handle_all_urls"],
      "target": {
        "namespace": "android_app",
        "package_name": "com.onrender.whatsup_udah.twa",
        "sha256_cert_fingerprints": ["3F:D7:E4:94:36:D0:3B:66:FA:3C:BC:E6:1C:69:12:BF:47:9A:43:21:7F:E9:63:85:DD:75:EA:E2:18:B4:C5:47"]
      }
    }]""", 200, {"Content-Type": "application/json"}
@app.route("/api/e2e_key", methods=["GET", "POST"])
def e2e_key_api():
    if "user" not in session:
        return jsonify({"error": "unauthorized"}), 401
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("CREATE TABLE IF NOT EXISTS user_e2e_keys (username TEXT PRIMARY KEY, pub_key TEXT NOT NULL)")
            if request.method == "POST":
                pk = (request.json or {}).get("pub_key", "")
                if pk:
                    cur.execute(
                        "INSERT INTO user_e2e_keys (username, pub_key) VALUES (%s, %s) ON CONFLICT (username) DO UPDATE SET pub_key = EXCLUDED.pub_key",
                        (me, pk)
                    )
                conn.commit()
                return jsonify({"ok": 1})
            target = request.args.get("user", "")
            cur.execute("SELECT pub_key FROM user_e2e_keys WHERE username = %s", (target,))
            row = cur.fetchone()
            conn.commit()
            if not row:
                return jsonify({"pub_key": ""})
            return jsonify({"pub_key": row["pub_key"] if isinstance(row, dict) else row[0]})
@app.before_request
def allow_mobile_signin():
    if request.method == "POST" and request.form.get("form_type") == "signin":
        raw_input = (request.form.get("username") or "").strip()
        if raw_input:
            try:
                with get_db() as conn:
                    with conn.cursor() as cur:
                        tbl, _ = find_user_table_and_pw_col(cur)
                        cur.execute(
                            f"SELECT username FROM {tbl} WHERE LOWER(username) = LOWER(%s) OR REPLACE(TRIM(phone), ' ', '') = REPLACE(TRIM(%s), ' ', '') LIMIT 1",
                            (raw_input, raw_input)
                        )
                        row = cur.fetchone()
                        if row:
                            real_user = row["username"] if isinstance(row, dict) else row[0]
                            from werkzeug.datastructures import ImmutableMultiDict
                            new_form = request.form.to_dict(flat=True)
                            new_form["username"] = real_user
                            request.form = ImmutableMultiDict(new_form)
            except Exception:
                pass
@app.route("/api/linked_devices", methods=["GET", "POST", "DELETE"])
def linked_devices_api():
    if "user" not in session:
        return jsonify({"error": "unauthorized"}), 401
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("""
                CREATE TABLE IF NOT EXISTS linked_devices (
                    id SERIAL PRIMARY KEY,
                    username TEXT NOT NULL,
                    device_name TEXT NOT NULL,
                    link_code TEXT,
                    is_active BOOLEAN DEFAULT FALSE,
                    last_active TIMESTAMP DEFAULT NOW()
                )
            """)
            if request.method == "POST":
                import random
                code = str(random.randint(100000, 999999))
                cur.execute("DELETE FROM linked_devices WHERE username=%s AND is_active=FALSE", (me,))
                cur.execute("INSERT INTO linked_devices (username, device_name, link_code, is_active) VALUES (%s, %s, %s, FALSE)",
                            (me, "Pending Device", code))
                conn.commit()
                return jsonify({"ok": True, "code": code})

            if request.method == "DELETE":
                did = (request.json or {}).get("id")
                if did:
                    cur.execute("DELETE FROM linked_devices WHERE id=%s AND username=%s", (did, me))
                else:
                    cur.execute("DELETE FROM linked_devices WHERE username=%s", (me,))
                conn.commit()
                return jsonify({"ok": True})

            cur.execute("SELECT id, device_name, is_active, TO_CHAR(last_active, 'DD Mon, HH12:MI AM') AS seen FROM linked_devices WHERE username=%s AND is_active=TRUE ORDER BY id DESC", (me,))
            rows = cur.fetchall()
            conn.commit()
            return jsonify([dict(r) for r in rows])

@app.route("/link_login", methods=["POST"])
def link_login():
    d = request.json or {}
    code = (d.get("code") or "").strip()
    ua = request.headers.get("User-Agent", "")
    dev_name = "Windows / Mac Browser" if ("Windows" in ua or "Macintosh" in ua) else ("Android Device" if "Android" in ua else "Web Browser")
    if not code:
        return jsonify({"ok": False, "msg": "6-Digit Link Code darj karein."})
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("SELECT id, username FROM linked_devices WHERE link_code=%s AND is_active=FALSE LIMIT 1", (code,))
            row = cur.fetchone()
            if not row:
                return jsonify({"ok": False, "msg": "❌ Ghalat ya expire shuda Link Code!"})
            did = row["id"] if isinstance(row, dict) else row[0]
            uname = row["username"] if isinstance(row, dict) else row[1]
            cur.execute("UPDATE linked_devices SET is_active=TRUE, device_name=%s, link_code=NULL, last_active=NOW() WHERE id=%s", (dev_name, did))
        conn.commit()
    session["user"] = uname
    return jsonify({"ok": True})
if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000)
