"""Run from backend. Builds Next and tests the real cookie/CSRF flow on loopback."""
import base64
import http.cookiejar
import json
import os
import sys
import re
from pathlib import Path
import secrets
import socket
import shutil
import subprocess
import tempfile
import time
import urllib.request
from contextlib import contextmanager, ExitStack


@contextmanager
def server(args, cwd, env, port):
    with socket.socket() as probe:
        probe.bind(("127.0.0.1", port))
    process = subprocess.Popen(args, cwd=cwd, env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    try:
        for _ in range(100):
            if process.poll() is not None:
                raise RuntimeError("Server stopped during startup")
            with socket.socket() as probe:
                if probe.connect_ex(("127.0.0.1", port)) == 0:
                    break
            time.sleep(.1)
        yield
    finally:
        if args[0] == "mysqld":
            client = ["--no-defaults", "--host=127.0.0.1", "--port=" + str(port), "--user=root"]
            current = subprocess.check_output(["mysql", *client, "-N", "-r", "-e", "SELECT @@datadir"], text=True)
            if Path(current.strip()).resolve() != Path(args[2].split("=", 1)[1]):
                raise RuntimeError("Unexpected test server")
            subprocess.run(["mysqladmin", *client, "shutdown"], check=True)
            time.sleep(2)
        else:
            process.terminate()
        process.wait(timeout=10)


if Path("bootstrap/cache/config.php").exists() or not Path("artisan").exists():
    raise RuntimeError("Requires backend working directory without cached config")

with tempfile.TemporaryDirectory(dir="storage/framework/testing") as folder, tempfile.TemporaryDirectory(dir="../frontend", prefix=".smoke-") as webdir, ExitStack() as stack:
    db = Path(folder, "test.sqlite").resolve()
    db.touch()
    password = secrets.token_hex(20)
    env = dict(os.environ, APP_ENV="integration", APP_DEBUG="false", SESSION_DRIVER="database",
               APP_KEY="base64:" + base64.b64encode(os.urandom(32)).decode(),
               DB_CONNECTION="sqlite", DB_DATABASE=str(db), DB_URL="null", CACHE_STORE="array",
               PLATFORM_SHARED_MYSQL="false", PLATFORM_HOST="null", PLATFORM_DOMAIN="null", PLATFORM_PROXY_KEY="null",
               SESSION_DOMAIN="null", SESSION_SECURE_COOKIE="false", SESSION_CONNECTION="sqlite",
               TEST_PASSWORD=password, MAIL_MAILER="array", QUEUE_CONNECTION="sync")
    shared = "--mysql" in sys.argv
    if shared:
        port = 33189
        data = Path(folder, "mysql").resolve()
        mysql = ["mysqld", "--no-defaults", "--datadir=" + str(data)]
        subprocess.run(mysql + ["--initialize-insecure"], check=True)
        stack.enter_context(server(mysql + ["--console", "--bind-address=127.0.0.1", "--port=" + str(port), "--mysqlx=OFF",
                                           "--secure-file-priv=NULL"], ".", env, port))
        env.update(DB_CONNECTION="mysql", SESSION_CONNECTION="mysql", DB_DATABASE="office_test_" + secrets.token_hex(6),
                   DB_HOST="127.0.0.1", DB_PORT=str(port), DB_USERNAME="root", DB_PASSWORD="(empty)", DB_SOCKET="(empty)",
                   TEST_DATADIR=str(data), PLATFORM_DOMAIN="localhost", PLATFORM_SHARED_MYSQL="true",
                   PLATFORM_PROXY_KEY=secrets.token_hex(32), PLATFORM_VERIFIED_DOMAINS="verified.example.test", EXISTING_OFFICE_ID="null")
        subprocess.run(["php", "tests/mysql_fixture.php"], env=env, check=True)
        if "--db-only" in sys.argv:
            sys.exit(0)
    setup = r"""
    require 'vendor/autoload.php';
    $app = require 'bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    if (DB::connection()->getDriverName() !== 'sqlite' ||
        DB::connection()->getDatabaseName() !== getenv('DB_DATABASE')) exit(2);
    if (Artisan::call('migrate', ['--force' => true])) exit(3);
    App\Models\User::create(['name'=>'Fixture Admin','email'=>'office@example.test',
        'password'=>getenv('TEST_PASSWORD'),'is_active'=>true,'role'=>'admin']);
    """
    if not shared:
        subprocess.run(["php", "-r", setup], env=env, check=True)
    del env["TEST_PASSWORD"]
    staging = Path(webdir).resolve()
    source = Path("../frontend").resolve()
    for name in ["src", "public"]:
        shutil.copytree(source / name, staging / name)
    for name in ["tsconfig.json", "package.json", "postcss.config.mjs", "eslint.config.mjs", "next.config.ts", "next-env.d.ts"]:
        shutil.copyfile(source / name, staging / name)
    shutil.copyfile(source / "smoke-office.mjs", staging / "smoke-office.mjs")
    web = dict(os.environ, API_URL="http://127.0.0.1:3188", PLATFORM_PROXY_KEY="", PLATFORM_DOMAIN="", PLATFORM_SHARED_MYSQL="false")
    if shared:
        web.update(PLATFORM_SHARED_MYSQL="true", PLATFORM_DOMAIN=env["PLATFORM_DOMAIN"], PLATFORM_PROXY_KEY=env["PLATFORM_PROXY_KEY"])
    with server(["php", "-S", "127.0.0.1:3188", "-t", "public", "public/index.php"], ".", env, 3188):
        def run(*args):
            subprocess.run(["node", *args], cwd=staging, env=web, check=True)
        run("../node_modules/typescript/bin/tsc", "--noEmit")
        run("../node_modules/next/dist/bin/next", "build")
        if not shared:
            run("smoke-office.mjs")
        with server(["node", "../node_modules/next/dist/bin/next", "start", "-H", "127.0.0.1", "-p", "3187"],
                    staging, web, 3187):
            jar = http.cookiejar.CookieJar()
            client = urllib.request.build_opener(urllib.request.ProxyHandler({}),
                                                  urllib.request.HTTPCookieProcessor(jar))
            def request(path, body=None, token="", host="localhost"):
                if not shared:
                    host = "127.0.0.1"
                req = urllib.request.Request("http://" + host + ":3187" + path,
                    data=json.dumps(body).encode() if body is not None else None,
                    headers={"Accept":"text/html" if path in ["/", "/dashboard"] else "application/json", "Content-Type":"application/json", "X-CSRF-TOKEN":token})
                with client.open(req, timeout=20) as response:
                    return response.read()
            def office(prefix, host, owner):
                def send(path, *args):
                    return request(prefix + path, *args, host=host)
                assert b'current-password' in send("/login")
                token = json.loads(send("/office-api/session"))["token"]
                credentials = {"email":"office@example.test", "password":password}
                login = json.loads(send("/office-api/login", credentials, token))
                assert login["name"] == owner
                assert owner.encode() in send("/office")
                assert json.loads(send("/office-api/vehicles"))["total"] == 0
                if shared:
                    assert json.loads(send("/office-api/leads"))["rows"][0]["name"] == owner
                    assert owner.encode() in send("/")
                    admin = send("/admin")
                    assert b'wire:' in admin
                    assert (prefix + "/livewire/update").encode() in admin, "Missing scoped Livewire endpoint"
                send("/office-api/logout", {}, login["token"])
                assert json.loads(send("/office-api/session"))["name"] is None
                print(owner, "login, dashboard, inventory and logout passed")
            if shared:
                login_page = request("/")
                assert b'name="otp"' in login_page
                csrf = re.search(rb'name="_token" value="([^"]+)"', login_page)[1].decode()
                otp = subprocess.check_output(["php", "-r", r"""require 'vendor/autoload.php';
                    $app=require 'bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
                    echo (new PragmaRX\Google2FA\Google2FA())->getCurrentOtp(decrypt(DB::table('operators')->value('mfa_secret')));"""], env=env).decode()
                assert b'Fixture A' in request("/", {"action":"login", "email":"operator@example.test",
                                               "password":password, "otp":otp}, csrf)
                assert b'/alpha/login' in request("/dashboard")
                panel = request("/dashboard")
                page = request("/dashboard?office=1")
                assert b'name="font_family"' in page and b'/alpha"' in page
                assert b'Fixture A' in request("/alpha")
                assert b'Fixture B' in request("/", host="127.0.0.1")
                csrf = re.search(rb'name="_token" value="([^"]+)"', page)[1].decode()
                request("/dashboard", {"action":"appearance", "domain":"office-alpha.localhost",
                        "design":"modern", "font_family":"Tajawal", "primary_color":"#984512",
                        "accent_color":"#567123", "background_color":"#ffeedc", "dark_background_color":"#181512"}, csrf)
                assert b'Tajawal' in request("/alpha")
                assert b'Tajawal' not in request("/", host="127.0.0.1")
                print("Super Admin, public links and isolated office styles passed")
                office("/alpha", "localhost", "Fixture A")
                assert len([c for c in jar if c.name.startswith("local_aqar_")]) == 2
                assert b"/alpha/login" in request("/dashboard"), "Mounted office affected panel session"
                office("", "127.0.0.1", "Fixture B")
                panel = request("/dashboard")
                assert b"/alpha/login" in panel, "Office login affected Super Admin session"
                csrf = re.search(rb'name="_token" value="([^"]+)"', panel)[1].decode()
                change = {"action":"address", "domain":"office-alpha.localhost", "password":password,
                          "address":"custom", "custom":"verified.example.test"}
                assert b"verified.example.test/login" in request("/dashboard", change, csrf)
                assert b"/renewed/login" in request("/dashboard", dict(change, address="path",
                    domain="verified.example.test", slug="renewed"), csrf)
                assert b"Fixture A" in request("/renewed/")
                print("Verified domain reassignment passed")
            else:
                office("", "127.0.0.1", "Fixture Admin")
