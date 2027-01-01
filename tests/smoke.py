#!/usr/bin/env python3
"""Exercise the actual account flow against a running local PHP server.

Use an isolated test database. A fresh synthetic test account is created.
"""
import http.cookiejar
import re
import secrets
import sys
import urllib.error
import urllib.parse
import urllib.request

BASE = (sys.argv[1] if len(sys.argv) > 1 else "http://127.0.0.1:8000").rstrip("/")
if urllib.parse.urlsplit(BASE).hostname not in ("localhost", "127.0.0.1", "::1"):
    raise SystemExit("Run the smoke test against a local development server only.")

jar = http.cookiejar.CookieJar()
opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))


def request(path, fields=None):
    data = None if fields is None else urllib.parse.urlencode(fields).encode()
    req = urllib.request.Request(BASE + "/" + path, data=data)
    try:
        response = opener.open(req, timeout=10)
    except urllib.error.HTTPError as exc:
        response = exc
    with response:
        return response.status, response.geturl(), response.read().decode("utf-8")


def token(html):
    match = re.search(r'name="csrf_token" value="([a-f0-9]{64})"', html)
    assert match, "Missing CSRF token"
    return match.group(1)


def session_id():
    return next(cookie.value for cookie in jar if cookie.name == "PHPSESSID")


status, url, html = request("home.html")
assert status == 200 and 'href="register.php"' in html and 'href="login.php"' in html
status, url, html = request("dashboard.php")
assert status == 200 and url.endswith("/login.php"), "Anonymous dashboard was not redirected"
status, url, html = request("register.php")
assert status == 200 and "Create Account" in html
csrf = token(html)
before_login = session_id()
suffix = secrets.token_hex(6)
username = "smoke_" + suffix
email = username + "@example.test"
password = "Test-only-" + secrets.token_hex(10)
registration = dict(username=username, email=email, password=password, confirm_password=password)

status, url, html = request("register.php", registration)
assert status == 403 and "form expired" in html
status, url, html = request("register.php", dict(registration, csrf_token=csrf, confirm_password="different"))
assert status == 200 and "Passwords do not match" in html
status, url, html = request("register.php", dict(registration, csrf_token=csrf))
assert status == 200 and url.endswith("/login.php") and "Account created" in html
status, url, html = request("register.php", dict(registration, csrf_token=csrf))
assert status == 200 and "already exists" in html
status, url, html = request("login.php")
csrf = token(html)
status, url, html = request("login.php", dict(identity=email, password="invalid", csrf_token=csrf))
assert status == 200 and url.endswith("/login.php") and "Invalid username/email or password" in html
status, url, html = request("login.php", dict(identity=email, password=password, csrf_token=csrf))
assert status == 200 and url.endswith("/dashboard.php") and username in html
assert session_id() != before_login, "Session ID did not rotate after login"
csrf = token(html)
status, url, html = request("logout.php")
assert status == 405
status, url, html = request("logout.php", {"csrf_token": "not-a-valid-token"})
assert status == 403
status, url, html = request("logout.php", {"csrf_token": csrf})
assert status == 200 and url.endswith("/login.php")
status, url, html = request("dashboard.php")
assert status == 200 and url.endswith("/login.php"), "Logged-out dashboard was accessible"
csrf = token(html)
status, url, html = request("login.php", dict(identity=username, password=password, csrf_token=csrf))
assert status == 200 and url.endswith("/dashboard.php") and username in html
status, url, html = request("logout.php", {"csrf_token": token(html)})
assert status == 200 and url.endswith("/login.php")
print("PASS: home navigation, authorization, CSRF, registration, duplicate handling, email and username login, session rotation and logout.")
