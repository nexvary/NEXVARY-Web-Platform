"""Disposable local MySQL identity rehearsal. No existing sockets, data or app boot."""
from pathlib import Path
import hashlib
import os
import runpy
import shutil
import subprocess
import tempfile
import time
import zipfile

repo = Path(__file__).resolve().parents[2]
gate = runpy.run_path(str(repo / "scripts/me-host-gate.py"))
archive = repo / "docs/personal-site/dist/NEXVARY-ME-1.0.0-rc.6.41.zip"
if not __debug__ or not os.geteuid():
    raise SystemExit("Unprivileged lab account required")
if not all(shutil.which(x) for x in ("php", "mysqld", "mysql")):
    raise SystemExit(77)
with archive.open("rb") as stream:
    assert hashlib.file_digest(stream, "sha256").hexdigest() == (
        "f0d48be0efb6a8de55690e201877fcaa846c100aa03177746dcd103e8f703c85")
os.umask(0o077)
with tempfile.TemporaryDirectory(prefix="qa04-", dir="/tmp") as sandbox:
    root = Path(sandbox)
    env = {"PATH": os.environ["PATH"], "HOME": sandbox, "TMPDIR": sandbox}
    opts = dict(cwd=root, env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    socket = str(root / "db.sock")
    server = ["mysqld", "--no-defaults", "--datadir=" + str(root / "db"), "--skip-networking",
              "--mysqlx=OFF", "--secure-file-priv=NULL", "--socket=" + socket,
              "--pid-file=" + str(root / "pid"), "--log-error=" + str(root / "diagnostics")]
    client = ["mysql", "--no-defaults", "--protocol=SOCKET", "--socket=" + socket, "-uroot", "-NBe"]
    subprocess.run(server + ["--initialize-insecure"], **opts, check=True, timeout=60)
    proc = subprocess.Popen(server, **opts)
    try:
        for _ in range(100):
            if proc.poll() is not None:
                raise RuntimeError("Disposable MySQL stopped")
            if subprocess.run(client + ["SELECT 1"], **opts, timeout=3).returncode == 0:
                break
            time.sleep(0.2)
        else:
            raise RuntimeError("Disposable MySQL not ready")
        sql = "CREATE DATABASE qa04; USE qa04; " + " ".join(
            f"CREATE TABLE {table} (id INT PRIMARY KEY); INSERT INTO {table} VALUES (1);"
            for table in ("users", "content_blocks", "migrations"))
        subprocess.run(client + [sql], **opts, timeout=10, check=True)
        with zipfile.ZipFile(archive) as z:
            for name in z.namelist():
                if name.startswith("nexvary_me/"):
                    z.extract(name, root)
        gate["P"].installed_code(root, archive.with_suffix(".files.json"))
        app = root / "nexvary_me"
        (app / ".env").write_text(
            "NEXVARY_SITE_MODE=personal\nAPP_URL=https://me.nexvary.com\nDB_DATABASE=qa04\n"
            "DB_CONNECTION=mysql\nDB_HOST=localhost\nDB_USERNAME=root\nDB_PASSWORD=\n")
        for name, code in (("wrong", 4), ("qa04", 0)):
            cmd = ["php", "-d", "pdo_mysql.default_socket=" + socket, "-d", "log_errors=0",
                   "-d", "display_errors=0", "-r", gate["PHP"], name]
            result = subprocess.run(cmd, env=env, cwd=app, timeout=20, capture_output=True)
            assert result.returncode == code, ("unexpected database probe result", result.returncode)
            if code == 0:
                assert result.stdout.isdigit() and int(result.stdout) > 0
        print("Disposable MySQL identity accepted and wrong database refused")
    finally:
        proc.terminate()
        try:
            proc.wait(timeout=15)
        except subprocess.TimeoutExpired:
            proc.kill()
            proc.wait()
