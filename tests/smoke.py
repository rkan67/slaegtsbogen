"""Integration checks against a temporary PHP server. Requires PHP with SQLite."""
from pathlib import Path
import base64
import http.cookiejar
import json
import re
import secrets
import shutil
import socket
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parents[1]

def opener():
    return urllib.request.build_opener(
        urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar())
    )

def request(client, base, path, body=None, headers=None, status=200):
    req = urllib.request.Request(base + path, data=body, headers=headers or {})
    try:
        with client.open(req, timeout=10) as r:
            code, result = r.status, r.read()
    except urllib.error.HTTPError as error:
        code, result = error.code, error.read()
    assert code == status, (path, code, status, result[:250])
    return result

def login(client, base, name, password):
    form = request(client, base, "/index.php").decode()
    token = re.search(r'name="csrf" value="([^"]+)"', form).group(1)
    body = urllib.parse.urlencode(dict(action="login", username=name,
                                      password=password, csrf=token)).encode()
    html = request(client, base, "/index.php", body,
                   {"Content-Type": "application/x-www-form-urlencoded"}).decode()
    return re.search(r'name="csrf-token" content="([^"]+)"', html).group(1)

def json_request(client, base, path, token, obj, status=200):
    return json.loads(request(client, base, path, json.dumps(obj).encode(),
                              {"Content-Type": "application/json",
                               "X-CSRF-Token": token}, status))

def main():
    admin_pw = secrets.token_urlsafe(24)
    reader_pw = secrets.token_urlsafe(24)
    editor_pw = secrets.token_urlsafe(24)
    hashed = subprocess.check_output(
        ["php", "-r", "echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);"],
        input=admin_pw.encode()
    ).decode()
    with tempfile.TemporaryDirectory(prefix="slaegtsbogen-test-") as tmp:
        tmp = Path(tmp)
        shutil.copytree(ROOT / "public", tmp / "public")
        shutil.copy2(ROOT / "bootstrap.php", tmp)
        shutil.copy2(ROOT / "tree-store.php", tmp)
        shutil.copy2(ROOT / "validation.php", tmp)

        (tmp / "data").mkdir()
        (tmp / "config.php").write_text(
            "<?php return ['password_hash'=>'" + hashed +
            "','password'=>'','database'=>__DIR__.'/data/tree.sqlite',"
            "'require_https'=>false,'behind_https_proxy'=>false];"
        )
        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            port = sock.getsockname()[1]
        base = f"http://127.0.0.1:{port}"
        with (tmp / "server.log").open("w+") as log:
            server = subprocess.Popen(
                ["php", "-d", "opcache.enable=1", "-d", "opcache.enable_cli=1",
                 "-d", "opcache.validate_timestamps=0", "-d", "opcache.file_update_protection=0",
                 "-S", f"127.0.0.1:{port}", "-t", "public"],
                cwd=tmp, stdout=log, stderr=log
            )
            try:
                for _ in range(50):
                    try:
                        with urllib.request.urlopen(base+"/index.php", timeout=1):
                            break
                    except OSError:
                        time.sleep(.1)
                else:
                    raise RuntimeError("PHP server did not start")
                anonymous = opener()
                request(anonymous, base, "/api.php", status=401)
                admin = opener()
                csrf = login(admin, base, "admin", admin_pw)
                state = json.loads(request(admin, base, "/api.php"))
                assert state["revision"] == 0
                tree = state["tree"]
                tree["people"] = [{
                    "id": "test1", "name": "Fiktiv Testperson", "gender": "",
                    "birth": "1900", "death": "", "place": "", "deathPlace": "",
                    "occupation": "", "notes": "", "parents": [], "partners": [],
                    "created": "2027-01-01"
                }]
                tree["root"] = "test1"
                saved = json_request(admin, base, "/api.php", csrf,
                                     {"revision": 0, "tree": tree})
                assert saved["revision"] == 1
                json_request(admin, base, "/ai.php", csrf,
                             {"task":"extract","text":"Fiktivt testmateriale","media":"","consent":True}, 503)
                invalid = json.loads(json.dumps(tree))
                invalid["people"].append(dict(tree["people"][0], id="test2", parents=["test1"]))
                invalid["people"][0]["parents"] = ["test2"]
                json_request(admin, base, "/api.php", csrf,
                             {"revision":1, "tree":invalid}, 422)
                json_request(admin, base, "/api.php", csrf,
                             {"revision": 0, "tree": tree}, 409)
                json_request(admin, base, "/api.php", "bad-token",
                             {"revision": 1, "tree": tree}, 403)
                history = json.loads(request(admin, base, "/api.php?history=1"))
                assert int(history["history"][0]["revision"]) == 0
                for name, password, role in (("reader", reader_pw, "reader"), ("editor", editor_pw, "editor")):
                    json_request(admin, base, "/users.php", csrf,
                                 dict(action="save", username=name,
                                      password=password, role=role))
                # No access is given until administrator explicitly grants it.
                for name, role in (("reader", "reader"), ("editor", "editor")):
                    json_request(admin, base, "/trees.php", csrf,
                                 dict(action="grant", id=1, username=name, role=role))
                separate = json_request(admin, base, "/trees.php", csrf,
                                        dict(action="create", id=0, name="Andet træ"))["id"]
                separate_url = f"/api.php?tree={separate}"
                other_state = json.loads(request(admin, base, separate_url))
                assert other_state["revision"] == 0 and not other_state["tree"]["people"]
                reader = opener()
                rc = login(reader, base, "reader", reader_pw)
                read_state = json.loads(request(reader, base, "/api.php"))
                assert read_state["tree"]["root"] == "test1"
                json_request(reader, base, "/api.php", rc,
                             {"revision": 1, "tree": tree}, 403)
                request(reader, base, "/users.php", status=403)
                json_request(reader, base, "/ai.php", rc,
                             {"task":"extract","text":"Fiktivt testmateriale","media":"","consent":True}, 403)
                request(reader, base, "/api.php?history=1", status=403)
                request(reader, base, "/media.php", b"", {"X-CSRF-Token": rc}, 403)
                request(reader, base, separate_url, status=403)
                request(reader, base, f"/media.php?tree={separate}&id={'a'*32}", status=403)
                editor = opener()
                ec = login(editor, base, "editor", editor_pw)
                tree["people"][0]["notes"] = "Fiktivt testnotat"
                saved = json_request(editor, base, "/api.php", ec,
                                     {"revision": 1, "tree": tree})
                assert saved["revision"] == 2
                request(editor, base, "/users.php", status=403)
                request(editor, base, separate_url, status=403)
                json_request(editor, base, separate_url, ec,
                             {"revision": 0, "tree": tree}, 403)
                # A tiny valid PNG, uploaded via multipart and retrieved privately.
                png = base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aI9sAAAAASUVORK5CYII=")
                boundary = secrets.token_hex(16)
                body = (f'--{boundary}\r\nContent-Disposition: form-data; name="file"; filename="test.png"\r\n'
                        'Content-Type: image/png\r\n\r\n').encode() + png + f"\r\n--{boundary}--\r\n".encode()
                uploaded = json.loads(request(editor, base, "/media.php", body,
                                  {"Content-Type": f"multipart/form-data; boundary={boundary}",
                                   "X-CSRF-Token": ec}, 201))
                assert request(editor, base, "/media.php?id="+uploaded["id"]) == png
                request(anonymous, base, "/media.php?id="+uploaded["id"], status=401)
                request(admin, base, f"/media.php?tree={separate}&id="+uploaded["id"], status=404)
                json_request(admin, base, "/trees.php", csrf,
                             dict(action="grant", id=separate, username="reader", role="reader"))
                request(reader, base, separate_url)
                request(reader, base, f"/media.php?tree={separate}&id="+uploaded["id"], status=404)
                json_request(admin, base, "/trees.php", csrf,
                             dict(action="revoke", id=separate, username="reader"))
                request(reader, base, separate_url, status=403)
                copied = json_request(admin, base, "/trees.php", csrf,
                                      dict(action="copy_person", id=1, target=separate, person="test1"))
                assert copied["id"] == separate
                target_tree = json.loads(request(admin, base, separate_url))["tree"]
                assert target_tree["people"][0]["name"] == "Fiktiv Testperson"
                assert target_tree["people"][0]["id"] != "test1"
                backup = request(admin, base, "/backup.php",
                                 urllib.parse.urlencode({"csrf": csrf}).encode(),
                                 {"Content-Type": "application/x-www-form-urlencoded"})
                assert backup.startswith(b"SQLite format 3\x00")
                json_request(admin, base, "/users.php", csrf,
                             dict(action="disable", username="reader"))
                request(reader, base, "/api.php", status=401)
                new_pw = secrets.token_urlsafe(24)
                new_hash = subprocess.check_output(
                    ["php","-r","echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);"],
                    input=new_pw.encode()).decode()
                config_file=tmp / "config.php"
                config_file.write_text(config_file.read_text().replace(hashed,new_hash))
                request(admin, base, "/api.php", status=401)
                login(admin, base, "admin", new_pw)
                request(admin, base, "/api.php")
                print("PASS: login, CSRF, revision conflicts, cycles, AI access, roles, media, backup, account and password revocation.")
            except Exception:
                log.seek(0)
                print(log.read())
                raise
            finally:
                server.terminate()
                try:
                    server.wait(timeout=5)
                except subprocess.TimeoutExpired:
                    server.kill()
                    server.wait()

if __name__ == "__main__":
    main()
