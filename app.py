import os, random, smtplib
from email.message import EmailMessage
from flask import Flask, request, redirect, session, jsonify, Response
import psycopg
from psycopg.rows import dict_row
from ui import AUTH_HTML, CHAT_HTML

app = Flask(__name__)
app.secret_key = "whatsup_otp_secret_99"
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
                text TEXT, seen BOOLEAN DEFAULT FALSE
            );
            CREATE TABLE IF NOT EXISTS statuses (
                id SERIAL PRIMARY KEY, username TEXT, text TEXT,
                created_at TIMESTAMP DEFAULT NOW()
            );
            CREATE TABLE IF NOT EXISTS calls (
                id SERIAL PRIMARY KEY, caller TEXT, receiver TEXT,
                call_type TEXT, created_at TIMESTAMP DEFAULT NOW()
            );
            ALTER TABLE messages ADD COLUMN IF NOT EXISTS seen BOOLEAN DEFAULT FALSE;
        """)
        conn.commit()

# Custom Whatsup App Icon (Green rounded bubble with 'W' & chat dot)
ICON_SVG = """<svg xmlns="http://w3.org" viewBox="0 0 512 512">
<rect width="512" height="512" rx="115" fill="#25D366"/>
<path d="M256 96c-88.4 0-160 67.2-160 150 0 33.4 11.7 64.3 31.4 89.2L104 416l86.6-22.3c20.5 7.9 42.6 12.3 65.4 12.3 88.4 0 160-67.2 160-150S344.4 96 256 96z" fill="#fff"/>
<path d="M180 215l28 85 48-65 48 65 28-85" fill="none" stroke="#128C7E" stroke-width="26" stroke-linecap="round" stroke-linejoin="round"/>
</svg>"""

@app.route("/icon.svg")
def icon():
    return Response(ICON_SVG, mimetype="image/svg+xml")

@app.route("/manifest.json")
def manifest():
    return jsonify({
        "name": "Whatsup",
        "short_name": "Whatsup",
        "start_url": "/",
        "display": "standalone",
        "background_color": "#ffffff",
        "theme_color": "#25D366",
        "icons": [{"src": "/icon.svg", "sizes": "512x512", "type": "image/svg+xml"}]
    })

def send_otp(email):
    otp = str(random.randint(100000, 999999))
    session["otp"] = otp
    mu, mp = os.environ.get("MAIL_USER"), os.environ.get("MAIL_PASS")
    if mu and mp and email:
        try:
            msg = EmailMessage()
            msg.set_content(f"Your Whatsup OTP is: {otp}")
            msg["Subject"], msg["From"], msg["To"] = "Whatsup OTP", mu, email
            with smtplib.SMTP_SSL("https://gmail.com", 465) as s:
                s.login(mu, mp)
                s.send_message(msg)
            return f"OTP sent to {email}!"
        except Exception:
            pass
    return f"Demo OTP: {otp}"

def render_auth(tab="in", msg="", is_err=False, vals=None):
    v = vals or {}
    html = AUTH_HTML
    box = f'<div class="{"err" if is_err else "msg"}">{msg}</div>' if msg else ""
    html = html.replace("MSG_PLACEHOLDER", box).replace("TAB_IN", "active" if tab == "in" else "").replace("TAB_UP", "active" if tab == "up" else "")
    html = html.replace("DISP_IN", "block" if tab == "in" else "none").replace("DISP_UP", "block" if tab == "up" else "none")
    for k, key in [("VAL_IN_U","in_u"),("VAL_IN_P","in_p"),("VAL_NAME","name"),("VAL_EMAIL","email"),("VAL_PHONE","phone"),("VAL_UP_U","up_u"),("VAL_UP_P","up_p"),("VAL_UP_CP","up_cp")]:
        html = html.replace(k, v.get(key, ""))
    return html

@app.route("/", methods=["GET", "POST"])
def index():
    if "user" in session:
        return redirect("/chat")
    if request.method == "POST":
        ftype, step = request.form.get("form_type"), request.form.get("step")
        if ftype == "signup":
            fields = [("name","name"),("email","email"),("phone","phone"),("up_u","username"),("up_p","password"),("up_cp","confirm_password")]
            vals = {k: request.form.get(f, "").strip() for k, f in fields}
            if vals["up_p"] != vals["up_cp"]:
                return render_auth("up", "Passwords match nahi kar rahe!", True, vals)
            if step == "send_otp":
                return render_auth("up", send_otp(vals["email"]), False, vals)
            if step == "verify":
                if request.form.get("otp", "").strip() != session.get("otp"):
                    return render_auth("up", "Ghalat OTP!", True, vals)
                with get_db() as conn:
                    with conn.cursor() as cur:
                        cur.execute("INSERT INTO users_v2 (name, email, phone, username, password) VALUES (%s,%s,%s,%s,%s) ON CONFLICT DO NOTHING",
                                    (vals["name"], vals["email"], vals["phone"], vals["up_u"], vals["up_p"]))
                        conn.commit()
                session["user"] = vals["up_u"]
                return redirect("/chat")
        if ftype == "signin":
            vals = {"in_u": request.form.get("username","").strip(), "in_p": request.form.get("password","").strip()}
            with get_db() as conn:
                with conn.cursor() as cur:
                    cur.execute("SELECT * FROM users_v2 WHERE username=%s AND password=%s", (vals["in_u"], vals["in_p"]))
                    user = cur.fetchone()
            if not user:
                return render_auth("in", "Username ya Password ghalat hai!", True, vals)
            if step == "send_otp":
                return render_auth("in", send_otp(user["email"]), False, vals)
            if step == "verify":
                if request.form.get("otp", "").strip() != session.get("otp"):
                    return render_auth("in", "Ghalat OTP!", True, vals)
                session["user"] = vals["in_u"]
                return redirect("/chat")
    return render_auth("in")

@app.route("/chat")
def chat():
    if "user" not in session: return redirect("/")
    return CHAT_HTML.replace("USER_PLACEHOLDER", session["user"])

@app.route("/api/users")
def get_users():
    if "user" not in session: return jsonify([])
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("""
                SELECT u.username, u.phone,
                (SELECT COUNT(*) FROM messages m WHERE m.sender = u.username AND m.receiver = %s AND m.seen = FALSE) AS unread
                FROM users_v2 u WHERE u.username != %s
            """, (me, me))
            return jsonify(cur.fetchall())

@app.route("/api/messages/<other>", methods=["GET", "POST"])
def msgs(other):
    if "user" not in session: return jsonify([])
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            if request.method == "POST":
                cur.execute("INSERT INTO messages (sender, receiver, text, seen) VALUES (%s, %s, %s, FALSE)", (me, other, request.json.get("text")))
                conn.commit()
                return jsonify({"ok": 1})
            cur.execute("UPDATE messages SET seen = TRUE WHERE sender = %s AND receiver = %s AND seen = FALSE", (other, me))
            conn.commit()
            cur.execute("SELECT sender, text, seen FROM messages WHERE (sender=%s AND receiver=%s) OR (sender=%s AND receiver=%s) ORDER BY id", (me, other, other, me))
            return jsonify(cur.fetchall())

@app.route("/api/status", methods=["GET", "POST"])
def status():
    if "user" not in session: return jsonify([])
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            if request.method == "POST":
                cur.execute("INSERT INTO statuses (username, text) VALUES (%s, %s)", (me, request.json.get("text")))
                conn.commit()
                return jsonify({"ok": 1})
            cur.execute("SELECT username, text, to_char(created_at, 'HH24:MI') as time FROM statuses ORDER BY id DESC LIMIT 30")
            return jsonify(cur.fetchall())

@app.route("/api/calls", methods=["GET", "POST"])
def calls():
    if "user" not in session: return jsonify([])
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            if request.method == "POST":
                cur.execute("INSERT INTO calls (caller, receiver, call_type) VALUES (%s, %s, %s)", (me, request.json.get("to"), request.json.get("type")))
                conn.commit()
                return jsonify({"ok": 1})
            cur.execute("SELECT caller, receiver, call_type, to_char(created_at, 'DD Mon HH24:MI') as time FROM calls WHERE caller=%s OR receiver=%s ORDER BY id DESC LIMIT 20", (me, me))
            return jsonify(cur.fetchall())

@app.route("/logout")
def logout():
    session.clear()
    return redirect("/")

if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000)
