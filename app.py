import os
from flask import Flask, render_template, request, redirect, session, jsonify
import psycopg2
from psycopg2.extras import RealDictCursor

app = Flask(__name__)
app.secret_key = "whatsup_secret_key"

DATABASE_URL = os.environ.get("DATABASE_URL")

def get_db():
    return psycopg2.connect(DATABASE_URL, cursor_factory=RealDictCursor)

# Database tables khud banane ke liye
with get_db() as conn:
    with conn.cursor() as cur:
        cur.execute("""
            CREATE TABLE IF NOT EXISTS users (
                id SERIAL PRIMARY KEY,
                username TEXT UNIQUE NOT NULL,
                password TEXT NOT NULL
            );
            CREATE TABLE IF NOT EXISTS messages (
                id SERIAL PRIMARY KEY,
                sender TEXT NOT NULL,
                receiver TEXT NOT NULL,
                text TEXT NOT NULL
            );
        """)
        conn.commit()

@app.route("/", methods=["GET", "POST"])
def login():
    if "user" in session:
        return redirect("/chat")
    if request.method == "POST":
        username = request.form["username"].strip()
        password = request.form["password"].strip()
        action = request.form["action"]
        
        with get_db() as conn:
            with conn.cursor() as cur:
                if action == "register":
                    cur.execute("INSERT INTO users (username, password) VALUES (%s, %s) ON CONFLICT DO NOTHING", (username, password))
                    conn.commit()
                    session["user"] = username
                    return redirect("/chat")
                else:
                    cur.execute("SELECT * FROM users WHERE username=%s AND password=%s", (username, password))
                    if cur.fetchone():
                        session["user"] = username
                        return redirect("/chat")
    return render_template("login.html")

@app.route("/chat")
def chat():
    if "user" not in session:
        return redirect("/")
    return render_template("index.html", current_user=session["user"])

@app.route("/api/users")
def get_users():
    if "user" not in session: return jsonify([])
    with get_db() as conn:
        with conn.cursor() as cur:
            cur.execute("SELECT username FROM users WHERE username != %s", (session["user"],))
            return jsonify([row["username"] for row in cur.fetchall()])

@app.route("/api/messages/<other_user>", methods=["GET", "POST"])
def messages(other_user):
    if "user" not in session: return jsonify([])
    me = session["user"]
    with get_db() as conn:
        with conn.cursor() as cur:
            if request.method == "POST":
                text = request.json.get("text")
                cur.execute("INSERT INTO messages (sender, receiver, text) VALUES (%s, %s, %s)", (me, other_user, text))
                conn.commit()
                return jsonify({"status": "sent"})
            cur.execute("""
                SELECT sender, text FROM messages 
                WHERE (sender=%s AND receiver=%s) OR (sender=%s AND receiver=%s) 
                ORDER BY id ASC
            """, (me, other_user, other_user, me))
            return jsonify(cur.fetchall())

@app.route("/logout")
def logout():
    session.pop("user", None)
    return redirect("/")

if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000)
