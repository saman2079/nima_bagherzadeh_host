"""Drives the stand-in host over HTTP: install, public pages, admin, uploads. Stdlib only."""
import xml.etree.ElementTree as ElementTree
import http.cookiejar
import json
import os
import re
import struct
import urllib.error
import urllib.parse
import urllib.request
import uuid
import zlib

BASE = "http://127.0.0.1:8080"
KEY = "stand-in-host-key-123"
ADMIN = ("admin@example.com", "correct-horse-battery")
failures = []


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args):
        return None


class Client:
    def __init__(self):
        self.opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()), NoRedirect)

    def request(self, path, data=None, headers=None):
        req = urllib.request.Request(BASE + path, data=data, headers=headers or {})
        try:
            with self.opener.open(req, timeout=30) as res:
                return res.status, res.read().decode("utf-8", "replace"), res.headers
        except urllib.error.HTTPError as err:
            return err.code, err.read().decode("utf-8", "replace"), err.headers

    def get(self, path):
        return self.request(path)

    def form(self, path, fields):
        return self.request(path, urllib.parse.urlencode(fields, doseq=True).encode(),
                            {"Content-Type": "application/x-www-form-urlencoded"})

    def multipart(self, path, fields, name, filename, content):
        boundary = uuid.uuid4().hex
        parts = [f'--{boundary}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode()
                 for k, v in fields.items()]
        parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{name}"; filename="{filename}"\r\n'
                     f'Content-Type: application/json\r\n\r\n'.encode() + content + b"\r\n")
        parts.append(f"--{boundary}--\r\n".encode())
        return self.request(path, b"".join(parts), {"Content-Type": f"multipart/form-data; boundary={boundary}"})

    def csrf(self, path):
        body = self.get(path)[1]
        found = re.search(r'name="_csrf" value="([0-9a-f]+)"', body)
        return found.group(1) if found else ""


def check(label, condition, detail=""):
    print(("ok    " if condition else "FAIL  ") + label)
    if not condition:
        failures.append(label)
        if detail:
            print("      " + detail[:600].replace("\n", " "))


def png(width=240, height=300):
    """A valid gradient PNG, so the hero and uploads have a real image."""
    rows = b"".join(b"\x00" + bytes(v for x in range(width) for v in (x % 256, y % 256, 160)) for y in range(height))

    def chunk(kind, data):
        return struct.pack(">I", len(data)) + kind + data + struct.pack(">I", zlib.crc32(kind + data))

    header = struct.pack(">IIBBBBB", width, height, 8, 2, 0, 0, 0)
    return b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", header) + chunk(b"IDAT", zlib.compress(rows)) + chunk(b"IEND", b"")


visitor, admin = Client(), Client()

status, body, _ = visitor.get("/health")
check("health page", status == 200 and "وصل" in body and "وصل نشد" not in body, body)
check("health: folders writable", "ندارد" not in body)

status, body, _ = visitor.form("/setup", {"setup_key": "wrong"})
check("setup rejects a wrong key", status == 403)
content = open(os.path.join(os.path.dirname(__file__), "fixtures", "content.json"), "rb").read()
status, body, _ = admin.multipart("/setup", {"setup_key": KEY, "email": ADMIN[0], "password": ADMIN[1]},
                                  "content", "content.json", content)
check("setup creates tables, admin and imports", status == 200 and "۱ مقاله و ۲ ویدیو" in body, body)
status, body, _ = admin.multipart("/setup", {"setup_key": KEY}, "content", "content.json", content)
check("a second import is refused", "از قبل محتوا دارد" in body, body)

for path, expected in [("/", "اولین نور"), ("/work", "ساعت آبی"), ("/articles", "۱۰ آذر ۱۴۰۵"),
                       ("/articles/first-light", "<strong>پررنگ</strong>"), ("/watch/v1", "خروج از سالن"),
                       ("/about", "درباره‌ی من")]:
    status, body, _ = visitor.get(path)
    check(f"GET {path}", status == 200 and expected in body, f"{status} {body}")
article = visitor.get("/articles/first-light")[1]
check("article text is escaped", "<script>alert(1)" not in article and "&lt;script&gt;" in article)
check("javascript: links are dropped", "javascript:" not in article)
for path in ["/nope", "/articles/nope", "/watch/nope"]:
    check(f"404 {path}", visitor.get(path)[0] == 404)
for path in ["/assets/app.css", "/assets/js/site.js", "/assets/js/editor.js", "/assets/fonts/TRYVesterbro-Regular.ttf"]:
    check(f"asset {path}", visitor.request(path)[0] == 200)

# --- admin ---
status, _, headers = visitor.get("/admin")
check("admin needs a login", status == 303 and headers["Location"] == "/admin/login")
check("upload needs a login", visitor.request("/admin/upload", b"x")[0] == 401)
token = admin.csrf("/admin/login")
status, body, _ = admin.form("/admin/login", {"_csrf": token, "email": ADMIN[0], "password": "wrong-password"})
check("wrong password refused", status == 200 and "درست نیست" in body, body)
status, _, headers = admin.form("/admin/login", {"_csrf": token, "email": ADMIN[0], "password": ADMIN[1]})
check("login", status == 303 and headers["Location"] == "/admin")
for path in ["/admin", "/admin/posts", "/admin/posts/new", "/admin/videos", "/admin/videos/new",
             "/admin/videos/v1", "/admin/settings"]:
    status, body, _ = admin.get(path)
    check(f"GET {path}", status == 200, f"{status} {body}")
token = admin.csrf("/admin/settings")

post = {"_csrf": token, "title": "مقاله‌ی <تازه>", "slug": "new-post", "excerpt": "چکیده", "cover_url": "",
        "tags": "یک، دو", "tone": "2", "status": "DRAFT", "video_ids": '["v1"]',
        "body": json.dumps({"type": "doc", "content": [{"type": "paragraph", "content": [{"type": "text", "text": "سلام"}]}]})}
check("CSRF token is required", admin.form("/admin/posts/new", {**post, "_csrf": "x"})[0] == 403)
status, body, _ = admin.form("/admin/posts/new", post)
check("create a draft", status == 303, body)
check("draft is hidden", visitor.get("/articles/new-post")[0] == 404)
post_id = re.findall(r'href="/admin/posts/(\d+)"', admin.get("/admin/posts")[1])
newest = max(post_id, key=int) if post_id else "0"
status, body, _ = admin.form(f"/admin/posts/{newest}", {**post, "status": "PUBLISHED"})
check("publish it", status == 303, body)
status, body, _ = visitor.get("/articles/new-post")
check("published post is visible and escaped", status == 200 and "&lt;تازه&gt;" in body and "ساعت آبی" in body, body)
status, body, _ = admin.form("/admin/posts/new", post)
check("duplicate slug keeps the form", status == 200 and "قبلاً استفاده شده" in body and "چکیده" in body, body)
status, _, _ = admin.form(f"/admin/posts/{newest}/delete", {"_csrf": token})
check("delete the post", status == 303 and visitor.get("/articles/new-post")[0] == 404)

video = {"_csrf": token, "title": "ویدیوی تست", "description": "", "minutes": "1", "seconds": "5", "provider": "embed",
         "embed_url": "https://example.com/embed", "poster_url": "", "tone": "0", "is_published": "on", "qualities": "[]"}
status, body, _ = admin.form("/admin/videos/new", video)
check("create a video", status == 303, body)
check("video is visible", "ویدیوی تست" in visitor.get("/work")[1])
status, body, _ = admin.form("/admin/videos/new", {**video, "embed_url": "javascript:alert(1)"})
check("bad video address refused", status == 200 and "معتبر نیست" in body)

contact = {k: "" for k in ["instagram", "telegram", "youtube", "whatsapp", "aparat", "phone", "email"]}
for section, fields in {
    "contact": {**contact, "telegram": "https://t.me/example"},
    "profile": {"bio": "متن درباره‌ی تازه"},
    "cinematic": {"videoUrl": ""},
    "hero": {"photo": "/uploads/hero-test.png", "focusX": "50", "focusY": "13", "zoom": "1.2", "lightX": "45",
             "lightY": "32", "spread": "74", "side": "right"},
    "content": {"brandName": "نیما باقرزاده", "heroBefore": "داستان‌ها رو با", "heroHighlight": "نور و تصویر",
                "heroAfter": "تعریف می‌کنم.", "showSteps": "on", "featuredTitle": "کارهای منتخب",
                "articlesTitle": "تازه‌ترین مقالات", "aboutTitle": "درباره‌ی من", "heroEyebrow": "FILMMAKER",
                "heroSubtitle": "زیرتیتر آزمایشی", "ctaPrimary": "تماشای کارها", "ctaSecondary": "خواندن مقالات",
                **{f"steps[{i}][title]": f"مرحله {i}" for i in range(3)},
                **{f"steps[{i}][text]": "توضیح" for i in range(3)}},
}.items():
    status, body, _ = admin.form(f"/admin/settings/{section}", {"_csrf": token, **fields})
    check(f"save settings: {section}", status == 303, body)
about = visitor.get("/about")[1]
check("settings show on the site", "متن درباره‌ی تازه" in about and "t.me/example" in about)


def send(data, offset, total, upload_id):
    return admin.request(f"/admin/upload?id={upload_id}&offset={offset}&total={total}", data,
                         {"Content-Type": "application/octet-stream", "X-CSRF-Token": token})


image, upload_id = png(), uuid.uuid4().hex
half = len(image) // 2
status, body, _ = send(image[:half], 0, len(image), upload_id)
check("first chunk", status == 200 and json.loads(body)["size"] == half, body)
status, body, _ = send(image[:half], 0, len(image), upload_id)
check("repeated chunk reports the size", status == 409 and json.loads(body)["size"] == half, body)
status, body, _ = send(image[half:], half, len(image), upload_id)
url = json.loads(body).get("url", "") if status == 200 else ""
check("last chunk returns the file", url.endswith(".png") and visitor.request(url)[0] == 200, body)
fake = b"<?php echo 1;"
status, body, _ = send(fake, 0, len(fake), uuid.uuid4().hex)
check("a PHP file is refused", status == 415, body)

# The browser test needs a photo for the hero.
upload_id = uuid.uuid4().hex
url = json.loads(send(image, 0, len(image), upload_id)[1])["url"]
admin.form("/admin/settings/hero", {"_csrf": token, "photo": url, "focusX": "50", "focusY": "13", "zoom": "1",
                                    "lightX": "45", "lightY": "32", "spread": "74", "side": "right"})

def seat(payload):
    status, body, _ = visitor.request("/presence", json.dumps(payload).encode())
    return status, body


first = {"videoId": "v1", "visitorId": "visitor-aaaaaaaa"}
second = {"videoId": "v1", "visitorId": "visitor-bbbbbbbb"}
status, body = seat(first)
check("presence: alone in the hall", status == 200 and json.loads(body)["occupants"] == [], body)
status, body = seat(second)
others = json.loads(body).get("occupants", [])
check("presence: sees the other visitor", status == 200 and len(others) == 1 and others[0]["seat"] != 19, body)
seat({**first, "leave": True})
check("presence: leaving frees the seat", json.loads(seat(second)[1])["occupants"] == [])
check("presence: unknown video", seat({"videoId": "nope", "visitorId": "visitor-aaaaaaaa"})[0] == 404)
check("presence: bad input", seat({"videoId": "v1", "visitorId": "x"})[0] == 400)
for path in ("/assets/js/cinema3d.js", "/assets/models/hall.glb"):
    check(f"asset {path}", visitor.get(path)[0] == 200)

for path, needle in (("/robots.txt", "Sitemap: http://127.0.0.1:8080/sitemap.xml"),
                     ("/sitemap.xml", "/articles/first-light</loc>"),
                     ("/feed.xml", "<item>")):
    status, body, _ = visitor.get(path)
    check(f"seo {path}", status == 200 and needle in body, body)
    if path.endswith(".xml"):
        try:
            ElementTree.fromstring(body.encode())
            check(f"{path} is valid XML", True)
        except ElementTree.ParseError as error:
            check(f"{path} is valid XML", False, str(error))

guesser = Client()
guess_token = guesser.csrf("/admin/login")
for _ in range(9):
    body = guesser.form("/admin/login", {"_csrf": guess_token, "email": ADMIN[0], "password": "guess-guess-1"})[1]
check("password guessing is throttled", "تلاش ناموفق زیاد" in body, body)

if failures:
    raise SystemExit(f"{len(failures)} check(s) failed: {failures}")
