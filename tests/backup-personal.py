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
    for i in range(1, 31):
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
        if i == 30:
            before = count()
            for _ in range(20):
                run("rehearse", str(i))
                assert (web/"index.php").read_text() == "29"
                assert count() == before
            print("20 rehearsals", before, count())
        run("apply", str(i))
        assert (web/"index.php").read_text() == str(i)
        if i in (2, 30):
            print(i, measure())
    rows = json.loads(run("list"))
    assert len(rows) == 2
    run("protect", next(iter(rows)))
    rows = json.loads(run("list"))
    baseline = measure()
    (root/"fail").touch()
    for attempt in range(30):
        failed = subprocess.run(["python3", runner, root, "apply", "30", "--offline"],
                                env=env, text=True, capture_output=True)
        assert failed.returncode and "exit status 42" in failed.stderr, failed.stderr
        assert measure() == baseline
        assert json.loads(run("list")) == rows
        for key, row in rows.items():
            archive = root/"me-backups/vault-v1"/(key+".zip")
            assert hashlib.sha256(archive.read_bytes()).hexdigest() == row["sha256"]
        assert (web/"index.php").read_text() == "30"
    (root/"fail").unlink()
    print("30 failures", baseline, measure(), {k:v["sha256"] for k,v in rows.items()})
    for key in rows:
        run("verify", key)
    run("restore", list(rows)[1])
    assert (web/"index.php").read_text() == "29"
    run("restore", next(iter(rows)))
    assert (web/"index.php").read_text() == "28"
    assert (app/"storage/media").read_text() == "kept"
    assert (app/".env").read_text() == "private"
    print("Restored older personal archive")
    print("final", measure())
    for n in range(4):
        (root/"me-backups"/f"tmp-interrupted-{n}").mkdir()
    blocked = measure()
    for n in range(20):
        result = subprocess.run(["python3", runner, root, "rehearse", "30", "--offline"], env=env, capture_output=True)
        assert result.returncode and b"Recovery storage requires review" in result.stderr
        assert measure() == blocked
    print("20 blocked rehearsals retained identical workspace counts and bytes")
