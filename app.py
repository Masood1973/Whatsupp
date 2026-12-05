import zlib, struct

def make_png(size):
    # Green (#25D366) rounded app icon PNG generator
    raw = bytearray()
    c = size // 2
    r_outer = (size * 0.36) ** 2
    r_inner = (size * 0.22) ** 2
    for y in range(size):
        raw.append(0)
        for x in range(size):
            d = (x - c) ** 2 + (y - c) ** 2
            if r_inner < d < r_outer:
                raw.extend([255, 255, 255, 255])  # White ring
            else:
                raw.extend([37, 211, 102, 255])   # Whatsup Green
    def chunk(tag, data):
        return struct.pack("!I", len(data)) + tag + data + struct.pack("!I", zlib.crc32(tag + data))
    ihdr = struct.pack("!IIBBBBB", size, size, 8, 6, 0, 0, 0)
    return b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", ihdr) + chunk(b"IDAT", zlib.compress(bytes(raw))) + chunk(b"IEND", b"")

@app.route("/icon-192.png")
def icon192():
    return Response(make_png(192), mimetype="image/png")

@app.route("/icon-512.png")
def icon512():
    return Response(make_png(512), mimetype="image/png")

@app.route("/sw.js")
def sw():
    return Response("self.addEventListener('fetch', function(e){});", mimetype="application/javascript")

@app.route("/manifest.json")
def manifest():
    return jsonify({
        "name": "Whatsup",
        "short_name": "Whatsup",
        "start_url": "/",
        "display": "standalone",
        "background_color": "#ffffff",
        "theme_color": "#25D366",
        "icons": [
            {"src": "/icon-192.png", "sizes": "192x192", "type": "image/png"},
            {"src": "/icon-512.png", "sizes": "512x512", "type": "image/png"}
        ]
    })
