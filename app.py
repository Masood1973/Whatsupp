import os, random, smtplib, zlib, struct, json, urllib.request
from email.message import EmailMessage
from flask import Flask, render_template, request, redirect, session, jsonify, Response, send_from_directory
import psycopg
from psycopg.rows import dict_row

app = Flask(__name__)
app.secret_key = "whatsup_otp_secret_99"
app.config["MAX_CONTENT_LENGTH"] = 16 * 1024 * 1024
DATABASE_URL = os.environ.get("DATABASE_URL")

def get_db():
    return psycopg.connect(DATABASE_URL, row_factory=dict_row)

with get_db() as conn:
    with conn.cursor() as cur:
        cur.execute("""
            CREATE TABLE IF NOT EXISTS users_v2 (
                id SERIAL PRIMARY KEY, name TEXT, email TEXT,
                phone TEXT, username TEXT UNIQUE, password TEXT
            );
            CREATE TABLE IF NOT EXISTS messages (
                id SERIAL PRIMARY KEY, sender TEXT, receiver TEXT,
                text TEXT, seen BOOLEAN DEFAULT FALSE,
                msg_type TEXT DEFAULT 'text', file_data TEXT, file_name TEXT
            );
            CREATE TABLE IF NOT EXISTS statuses (
                id SERIAL PRIMARY KEY, username TEXT, text TEXT,
                created_at TIMESTAMP DEFAULT NOW()
            );
            CREATE TABLE IF NOT EXISTS calls (
                id SERIAL PRIMARY KEY, caller TEXT, receiver TEXT,
                call_type TEXT, created_at TIMESTAMP DEFAULT NOW()
            );
            CREATE TABLE IF NOT EXISTS comm_members (
                id SERIAL PRIMARY KEY, comm_name TEXT, username TEXT,
                UNIQUE(comm_name, username)
            );
        """)
        conn.commit()

@app.route("/icon-192.png")
@app.route("/icon-512.png")
def app_icon():
    return send_from_directory("static", "logo.png")

@app.route("/sw.js")
def sw():
    return Response("self.addEventListener('fetch', function(e){});", mimetype="application/javascript")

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
    if not surl:
        return f"Missing GMAIL_SCRIPT_URL! (Demo OTP: {otp})"
    if not email:
        return f"Email khali hai! (Demo OTP: {otp})"
    try:
        data = json.dumps({"to": email, "otp": otp}).encode("utf-8")
        req = urllib.request.Request(surl, data=data, headers={"Content-Type": "application/json"}, method="POST")
        with urllib.request.urlopen(req, timeout=15) as res:
            ans = res.read().decode("utf-8")
            if "OK" in ans:
                return f"OTP sent to {email}!"
            return f"Script Response: {ans[:60]} (Demo OTP: {otp})"
    except Exception as e:
        return f"Send Error: {e} (Demo OTP: {otp})"
    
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
    return "pong", 200

@app.route("/chat")
def chat():
    if "user" not in session:
        return redirect("/")
    return render_template("chat.html", me=session["user"])

@app.route("/api/users")
def get_users():
    if "user" not in session:
        return jsonify([])
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("ALTER TABLE users_v2 ADD COLUMN IF NOT EXISTS avatar TEXT DEFAULT ''")
            cur.execute("ALTER TABLE users_v2 ADD COLUMN IF NOT EXISTS display_name TEXT DEFAULT ''")
            cur.execute("ALTER TABLE users_v2 ADD COLUMN IF NOT EXISTS bio TEXT DEFAULT 'Hey there! I am using Whatsup'")
            cur.execute("CREATE TABLE IF NOT EXISTS contacts (owner TEXT, contact TEXT, PRIMARY KEY(owner, contact))")
            conn.commit()
            cur.execute("""
                SELECT DISTINCT u.username, COALESCE(u.phone, '') AS phone, COALESCE(u.avatar, '') AS avatar,
                COALESCE(NULLIF(u.display_name, ''), u.username) AS display_name,
                COALESCE(NULLIF(u.bio, ''), 'Hey there! I am using Whatsup') AS bio,
                (SELECT COUNT(*) FROM messages m WHERE m.sender = u.username AND m.receiver = %s AND m.seen = FALSE) AS unread
                FROM users_v2 u
                WHERE u.username != %s AND u.username IN (SELECT contact FROM contacts WHERE owner = %s)
            """, (me, me, me))
            return jsonify(cur.fetchall())

@app.route("/api/messages/<other>", methods=["GET", "POST"])
def msgs(other):
    if "user" not in session:
        return jsonify([])
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("CREATE TABLE IF NOT EXISTS blocked_users (blocker TEXT, blocked TEXT, PRIMARY KEY(blocker, blocked))")
            cur.execute("CREATE TABLE IF NOT EXISTS disappearing (u1 TEXT, u2 TEXT, enabled BOOLEAN DEFAULT FALSE, PRIMARY KEY(u1, u2))")
            cur.execute("ALTER TABLE messages ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT NOW()")
            cur.execute("ALTER TABLE messages ADD COLUMN IF NOT EXISTS view_once BOOLEAN DEFAULT FALSE")
            cur.execute("ALTER TABLE messages ADD COLUMN IF NOT EXISTS starred BOOLEAN DEFAULT FALSE")
            cur.execute("""
                DELETE FROM messages WHERE created_at < NOW() - INTERVAL '24 hours'
                AND EXISTS (
                    SELECT 1 FROM disappearing d WHERE d.enabled = TRUE
                    AND ((d.u1 = messages.sender AND d.u2 = messages.receiver) OR (d.u2 = messages.sender AND d.u1 = messages.receiver))
                )
            """)
                cur.execute("INSERT INTO messages (sender, receiver, text, msg_type, file_data, file_name, view_once) VALUES (%s,%s,%s,%s,%s,%s,%s)",
                            (me, other, d.get("text", ""), d.get("type", "text"), d.get("file_data", ""), d.get("file_name", ""), bool(d.get("view_once", False))))
                cur.execute("INSERT INTO contacts (owner, contact) VALUES (%s, %s) ON CONFLICT DO NOTHING", (other, me))
                conn.commit()
            if request.method == "POST":
                cur.execute("SELECT 1 FROM blocked_users WHERE (blocker=%s AND blocked=%s) OR (blocker=%s AND blocked=%s)", (me, other, other, me))
                if cur.fetchone():
                    return jsonify({"error": "Blocked"}), 403
                d = request.json
                cur.execute("INSERT INTO messages (sender, receiver, text, msg_type, file_data, file_name, view_once) VALUES (%s,%s,%s,%s,%s,%s,%s)",
                            (me, other, d.get("text", ""), d.get("type", "text"), d.get("file_data", ""), d.get("file_name", ""), bool(d.get("view_once", False))))
                cur.execute("INSERT INTO contacts (owner, contact) VALUES (%s, %s) ON CONFLICT DO NOTHING", (other, me))
                conn.commit()
                return jsonify({"ok": 1})
            cur.execute("UPDATE messages SET seen=TRUE WHERE sender=%s AND receiver=%s AND seen=FALSE", (other, me))
            conn.commit()
            if other.startswith("Comm: "):
                cur.execute("SELECT id, sender, text, msg_type, file_data, file_name, seen, COALESCE(view_once, FALSE) AS view_once, COALESCE(starred, FALSE) AS starred FROM messages WHERE receiver=%s ORDER BY id ASC", (other,))
            else:
                cur.execute("SELECT id, sender, text, msg_type, file_data, file_name, seen, COALESCE(view_once, FALSE) AS view_once, COALESCE(starred, FALSE) AS starred FROM messages WHERE (sender=%s AND receiver=%s) OR (sender=%s AND receiver=%s) ORDER BY id ASC", (me, other, other, me))
            rows = cur.fetchall()
            for r in rows:
                if r["view_once"] and r["sender"] != me:
                    r["text"] = ""
                    r["file_data"] = ""
            return jsonify(rows)

@app.route("/api/status", methods=["GET", "POST"])
def status():
    if "user" not in session:
        return jsonify([])
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("DELETE FROM statuses WHERE created_at < NOW() - INTERVAL '24 hours'")
            if request.method == "POST":
                cur.execute("INSERT INTO statuses (username, text) VALUES (%s, %s)", (me, request.json.get("text")))
            conn.commit()
            cur.execute("SELECT username, text, EXTRACT(EPOCH FROM created_at) * 1000 AS ts FROM statuses ORDER BY id DESC LIMIT 30")
            return jsonify(cur.fetchall())

@app.route("/api/calls", methods=["GET", "POST"])
def calls():
    if "user" not in session:
        return jsonify([])
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            if request.method == "POST":
                cur.execute("INSERT INTO calls (caller, receiver, call_type) VALUES (%s, %s, %s)", (me, request.json.get("to"), request.json.get("type")))
                conn.commit()
                return jsonify({"ok": 1})
            cur.execute("SELECT caller, receiver, call_type, EXTRACT(EPOCH FROM created_at) * 1000 AS ts FROM calls WHERE caller=%s OR receiver=%s ORDER BY id DESC LIMIT 20", (me, me))
            return jsonify(cur.fetchall())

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
                    cur.execute("INSERT INTO comm_members (comm_name, username) VALUES (%s, %s) ON CONFLICT DO NOTHING", (cname, me))
                elif d.get("action") == "add_member" and cname:
                    cur.execute("INSERT INTO comm_members (comm_name, username) VALUES (%s, %s) ON CONFLICT DO NOTHING", (cname, d.get("member", "").strip()))
                conn.commit()
                return jsonify({"ok": 1})
            cur.execute("SELECT DISTINCT comm_name FROM comm_members WHERE username = %s", (me,))
            return jsonify([r["comm_name"] for r in cur.fetchall()])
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
                cur.execute(
                    "DELETE FROM messages WHERE (sender=%s AND receiver=%s) OR (sender=%s AND receiver=%s)",
                    (me, other, other, me)
                )
            conn.commit()
    return jsonify({"ok": 1})
@app.route("/api/rtc", methods=["GET", "POST"])
def rtc_signal():
    if "user" not in session:
        return jsonify({})
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("""
                CREATE TABLE IF NOT EXISTS rtc_calls (
                    id SERIAL PRIMARY KEY, caller TEXT, receiver TEXT,
                    ctype TEXT, status TEXT, offer TEXT, answer TEXT,
                    updated_at TIMESTAMP DEFAULT NOW()
                )
            """)
            if request.method == "POST":
                d = request.json
                act = d.get("action")
                if act == "call":
                    cur.execute("DELETE FROM rtc_calls WHERE caller=%s OR receiver=%s", (me, me))
                    cur.execute("INSERT INTO rtc_calls (caller, receiver, ctype, status, offer) VALUES (%s,%s,%s,'ringing',%s)",
                                (me, d.get("to"), d.get("ctype"), d.get("offer")))
                elif act == "answer":
                    cur.execute("UPDATE rtc_calls SET status='connected', answer=%s, updated_at=NOW() WHERE id=%s",
                                (d.get("answer"), d.get("id")))
                elif act == "end":
                    cur.execute("DELETE FROM rtc_calls WHERE caller=%s OR receiver=%s", (me, me))
                conn.commit()
                return jsonify({"ok": 1})
            cur.execute("SELECT * FROM rtc_calls WHERE (receiver=%s OR caller=%s) AND updated_at > NOW() - INTERVAL '2 minutes' ORDER BY id DESC LIMIT 1", (me, me))
            row = cur.fetchone()
            return jsonify(row or {})
LIVE_AUDIO = {}

LIVE_MEDIA = {}

@app.route("/api/voice_relay/<other>", methods=["GET", "POST"])
def voice_relay(other):
    if "user" not in session:
        return jsonify({})
    me = session["user"]
    if request.method == "POST":
        d = request.json
        if d.get("chunk"):
            LIVE_MEDIA[f"a:{me}->{other}"] = d.get("chunk")
        if d.get("frame"):
            LIVE_MEDIA[f"v:{me}->{other}"] = d.get("frame")
        return jsonify({"ok": 1})
    return jsonify({
        "chunk": LIVE_MEDIA.pop(f"a:{other}->{me}", ""),
        "frame": LIVE_MEDIA.pop(f"v:{other}->{me}", "")
    })
@app.route("/api/avatar", methods=["POST"])
def set_avatar():
    if "user" not in session:
        return jsonify({"ok": 0})
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("ALTER TABLE users_v2 ADD COLUMN IF NOT EXISTS avatar TEXT DEFAULT ''")
            cur.execute("UPDATE users_v2 SET avatar=%s WHERE username=%s", (request.json.get("avatar", ""), session["user"]))
            conn.commit()
    return jsonify({"ok": 1})

@app.route("/api/del_msg/<int:mid>", methods=["POST"])
def del_single_msg(mid):
    if "user" not in session:
        return jsonify({"ok": 0})
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("DELETE FROM messages WHERE id=%s AND sender=%s", (mid, session["user"]))
            conn.commit()
    return jsonify({"ok": 1})

@app.route("/api/add_contact/<other>", methods=["POST"])
def add_contact(other):
    if "user" not in session:
        return jsonify({"ok": 0})
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("CREATE TABLE IF NOT EXISTS contacts (owner TEXT, contact TEXT, PRIMARY KEY(owner, contact))")
            cur.execute("INSERT INTO contacts (owner, contact) VALUES (%s, %s) ON CONFLICT DO NOTHING", (session["user"], other))
            conn.commit()
    return jsonify({"ok": 1})

@app.route("/api/block/<other>", methods=["GET", "POST"])
def toggle_block(other):
    if "user" not in session:
        return jsonify({})
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("CREATE TABLE IF NOT EXISTS blocked_users (blocker TEXT, blocked TEXT, PRIMARY KEY(blocker, blocked))")
            cur.execute("SELECT 1 FROM blocked_users WHERE blocker=%s AND blocked=%s", (me, other))
            exists = cur.fetchone()
            if request.method == "POST":
                if exists:
                    cur.execute("DELETE FROM blocked_users WHERE blocker=%s AND blocked=%s", (me, other))
                else:
                    cur.execute("INSERT INTO blocked_users VALUES (%s, %s)", (me, other))
                conn.commit()
                return jsonify({"blocked": not bool(exists)})
            return jsonify({"blocked": bool(exists)})

@app.route("/api/disappear/<other>", methods=["GET", "POST"])
def toggle_disappear(other):
    if "user" not in session:
        return jsonify({})
    u1, u2 = sorted([session["user"], other])
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("CREATE TABLE IF NOT EXISTS disappearing (u1 TEXT, u2 TEXT, enabled BOOLEAN DEFAULT FALSE, PRIMARY KEY(u1, u2))")
            cur.execute("SELECT enabled FROM disappearing WHERE u1=%s AND u2=%s", (u1, u2))
            row = cur.fetchone()
            cur_val = row["enabled"] if row else False
            if request.method == "POST":
                new_val = not cur_val
                cur.execute("INSERT INTO disappearing (u1, u2, enabled) VALUES (%s,%s,%s) ON CONFLICT (u1, u2) DO UPDATE SET enabled=%s", (u1, u2, new_val, new_val))
                conn.commit()
                return jsonify({"enabled": new_val})
            return jsonify({"enabled": cur_val})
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

@app.route("/api/profile", methods=["GET", "POST"])
def user_profile():
    if "user" not in session:
        return jsonify({})
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("ALTER TABLE users_v2 ADD COLUMN IF NOT EXISTS avatar TEXT DEFAULT ''")
            cur.execute("ALTER TABLE users_v2 ADD COLUMN IF NOT EXISTS display_name TEXT DEFAULT ''")
            cur.execute("ALTER TABLE users_v2 ADD COLUMN IF NOT EXISTS bio TEXT DEFAULT 'Hey there! I am using Whatsup'")
            conn.commit()
            if request.method == "POST":
                d = request.json
                cur.execute("UPDATE users_v2 SET display_name=%s, bio=%s, phone=%s WHERE username=%s",
                            (d.get("display_name", "").strip(), d.get("bio", "").strip(), d.get("phone", "").strip(), me))
                conn.commit()
                return jsonify({"ok": 1})
            cur.execute("SELECT username, COALESCE(phone,'') AS phone, COALESCE(avatar,'') AS avatar, COALESCE(NULLIF(display_name,''), username) AS display_name, COALESCE(NULLIF(bio,''), 'Hey there! I am using Whatsup') AS bio FROM users_v2 WHERE username=%s", (me,))
            return jsonify(cur.fetchone() or {})
@app.route("/api/blocked_list")
def get_blocked_list():
    if "user" not in session:
        return jsonify([])
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("CREATE TABLE IF NOT EXISTS blocked_users (blocker TEXT, blocked TEXT, PRIMARY KEY(blocker, blocked))")
            cur.execute("SELECT blocked FROM blocked_users WHERE blocker=%s", (session["user"],))
            return jsonify([r["blocked"] for r in cur.fetchall()])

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
@app.route("/api/star/<int:mid>", methods=["POST"])
def toggle_star(mid):
    if "user" not in session:
        return jsonify({"ok": 0})
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("ALTER TABLE messages ADD COLUMN IF NOT EXISTS starred BOOLEAN DEFAULT FALSE")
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
            cur.execute("ALTER TABLE messages ADD COLUMN IF NOT EXISTS starred BOOLEAN DEFAULT FALSE")
            cur.execute("SELECT id, sender, receiver, text, msg_type FROM messages WHERE starred=TRUE AND (sender=%s OR receiver=%s) ORDER BY id DESC", (me, me))
            return jsonify(cur.fetchall())

ICONS_MAP = {
    "1": ("#25C16F", "#B91C1C"), "2": ("#1D4ED8", "#FACC15"), "3": ("#7C3AED", "#34D399"),
    "4": ("#E11D48", "#FDE047"), "5": ("#D97706", "#1E293B"), "6": ("#0D9488", "#FB7185"),
    "7": ("#4F46E5", "#38BDF8"), "8": ("#111827", "#22C55E")
}

@app.route("/custom-icon/<num>.svg")
def custom_icon_svg(num):
    bg, fg = ICONS_MAP.get(num, ("#25C16F", "#B91C1C"))
    svg = f'''<svg xmlns="http://w3.org" viewBox="0 0 100 100">
      <rect width="100" height="100" rx="24" fill="{bg}"/>
      <polygon points="22,26 78,26 78,66 44,66 26,80 26,66 22,66" fill="none" stroke="{fg}" stroke-width="7" stroke-linejoin="round"/>
      <circle cx="40" cy="46" r="5" fill="{fg}"/><circle cx="50" cy="46" r="5" fill="{fg}"/><circle cx="60" cy="46" r="5" fill="{fg}"/>
    </svg>'''
    return Response(svg, mimetype="image/svg+xml")

@app.route("/api/del_contact/<other>", methods=["POST"])
def del_contact(other):
    if "user" not in session:
        return jsonify({"ok": 0})
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("DELETE FROM contacts WHERE owner=%s AND contact=%s", (me, other))
            conn.commit()
    return jsonify({"ok": 1})

@app.route("/api/clear/<other>", methods=["POST"])
def clear_chat_msgs(other):
    if "user" not in session:
        return jsonify({"ok": 0})
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("DELETE FROM messages WHERE (sender=%s AND receiver=%s) OR (sender=%s AND receiver=%s)", (me, other, other, me))
            conn.commit()
    return jsonify({"ok": 1})

@app.route("/logout")
def logout():
    session.clear()
    return redirect("/")

if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000)
