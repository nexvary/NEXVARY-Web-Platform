"""Exercise the offline switch with a disposable SQLite installation and stub PHP application."""
from pathlib import Path
import hashlib
import json
import os
import shutil
import sqlite3
import subprocess
import tempfile
import zipfile

runner = Path(__file__).resolve().parents[1]/"scripts/me-update.py"
import signal, sys, runpy
if not __debug__:
    raise RuntimeError("Run with assertions enabled")
for point in ['old-nexvary_me','new-nexvary_me','old-public_html','new-public_html','migrate','config:cache','view:cache','up','restore-app','restore-web']:
  with tempfile.TemporaryDirectory() as temp:
    root = Path(temp)
    app = root/"nexvary_me"
    web = root/"public_html"
    releases = root/"me-releases"
    for d in [app/"storage/framework", app/"app/Support", app/"vendor", web, releases]:
        d.mkdir(parents=True)
    (root/"me-backup.key").write_bytes(os.urandom(32))
    (root/"me-backup.key").chmod(0o600)
    (app/".env").write_text("private")
    (app/"storage/media").write_text("kept")
    (app/"artisan").write_text("test")
    (app/"app/Support/PersonalRelease.php").write_text("0")
    (app/"vendor/autoload.php").write_text("0")
    (web/"index.php").write_text("0")
    with sqlite3.connect(root/"data.sqlite") as db:
        db.execute("create table users(id integer)")
    php = shutil.which("php")
    (root/"php").write_text("""#!/bin/sh
case "$1" in
  *me-vault.php) exec "$TEST_PHP" "$@" ;;
  artisan) case "$2" in migrate) if test -f ../fail; then exit 42; fi ;; down) touch storage/framework/down ;; up) unlink storage/framework/down ;; esac ;;
  -r) case "$2" in
    *'::verify('*) cat ../verified ;;
    *'::VERSION'*) cat app/Support/PersonalRelease.php ;;
    *'database.connections.'*) cat ../connection ;;
  esac ;;
esac
""")
    (root/"php").chmod(0o700)
    (root/"connection").write_text(json.dumps(dict(driver="sqlite",database=str(root/"data.sqlite"))))
    env = dict(os.environ, TEST_PHP=php, PATH=str(root)+":"+os.environ["PATH"])

    def run(action, target=""):
        return subprocess.check_output(["python3", runner, root, action, target, "--offline"], env=env, text=True)

    def count():
        return len(list((root/"me-backups").rglob("*")))

    def measure():
        return count(), sum(f.stat().st_size for f in (root/"me-backups").rglob("*") if f.is_file())

    print("start", measure())
    for i in range(1, 4):
        prefix = releases/f"NEXVARY-ME-{i}"
        archive = prefix.with_suffix(".zip")
        entries = {}
        with zipfile.ZipFile(archive, "w") as z:
            for name in ["nexvary_me/artisan","nexvary_me/vendor/autoload.php",
                         "nexvary_me/app/Support/PersonalRelease.php","public_html/index.php"]:
                z.writestr(name, str(i))
                entries[name] = hashlib.sha256(str(i).encode()).hexdigest()
        inventory = prefix.with_suffix(".files.json")
        inventory.write_text(json.dumps(entries))
        (root/"verified").write_text(json.dumps(dict(sha256=hashlib.sha256(archive.read_bytes()).hexdigest(),
                                                     files_sha256=hashlib.sha256(inventory.read_bytes()).hexdigest())))

        if i < 3:
            run("apply",str(i))
    rows=json.loads(run("list"))
    assert len(rows)==2
    vault=root/"me-backups"
    if point.startswith("restore"):
        (root/"fail").touch()
    sys.stdout.flush()
    pid=os.fork()
    if not pid:
        os.environ.update(env)
        def audit(event,args):
            if event=="os.rename":
                src,dest=map(Path,args[:2])
                if dest.name==point or (dest in (app,web) and "new-"+dest.name==point):
                    os.kill(os.getpid(),signal.SIGKILL)
                if (point=="restore-app" and dest.name=="previous-nexvary_me") or (point=="restore-web" and dest.name=="previous-public_html"):
                    os.kill(os.getpid(),signal.SIGKILL)
            if event=="subprocess.Popen" and args[1][1:3]==["artisan",point]:
                os.kill(os.getpid(),signal.SIGKILL)
        sys.addaudithook(audit)
        sys.argv=[str(runner),str(root),"apply","3","--offline"]
        runpy.run_path(str(runner),run_name="__main__")
        sys.exit(2)
    _,status=os.waitpid(pid,0)
    assert os.WIFSIGNALED(status) and os.WTERMSIG(status)==signal.SIGKILL,point
    assert (vault/"operation").exists()
    prior=measure()
    for n in range(3):
        r=subprocess.run(["python3",runner,root,"cleanup","--offline"],env=env,capture_output=True)
        assert r.returncode and b"Resolve interrupted operation" in r.stderr and prior==measure()
    for key,row in rows.items():
        assert hashlib.sha256((vault/"vault-v1"/(key+".zip")).read_bytes()).hexdigest()==row["sha256"]
        with (vault/".lock").open("a+") as lock:
            out=Path(tempfile.mkdtemp(dir=vault))
            subprocess.run([php,runner.parent/"me-vault.php",root,"extract",key,out.name],stdin=lock,stdout=subprocess.DEVNULL,check=True)
            assert (out/"snapshot/nexvary_me/storage/media").read_text()=="kept"
            with sqlite3.connect(out/"snapshot/db") as db:
                assert db.execute("pragma integrity_check").fetchone()==("ok",)
    print("PASS",point)
