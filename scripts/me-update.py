"""Offline release switch. Run as the dedicated installation owner, outside the web root."""
import argparse
import datetime
import fcntl
import hashlib
import json
import os
from pathlib import Path
import re
import shutil
import stat
import secrets
import sqlite3
import subprocess
import tempfile
import zipfile

os.umask(0o077)
parser = argparse.ArgumentParser()
parser.add_argument("root", type=Path)
parser.add_argument("action", choices=["apply", "rehearse", "restore", "backup", "discover", "list", "verify", "preview", "cleanup", "protect", "unprotect"])
parser.add_argument("target", nargs="?", default="", help="version, requested, or snapshot directory name")
parser.add_argument("--offline", required=True, action="store_true", help="confirm traffic and workers are stopped")
args = parser.parse_args()
root = args.root.resolve(strict=True)
app, web = root/"nexvary_me", root/"public_html"
vault = root/"me-backups"
runner = Path(__file__).resolve().parent
if any(p.is_symlink() for p in [app, web, vault, root/"me-releases", root/"me-trust.pub"]):
    raise SystemExit("Use a dedicated installation with real directories")
vault.mkdir(exist_ok=True, mode=0o700)
if (vault.stat().st_mode & 0o077 or (vault/".lock").is_symlink()
        or (root/"me-history.jsonl").is_symlink() or "public_html" in root.parts):
    raise SystemExit("Require a private installation outside public_html")
lock = (vault/".lock").open("a+")
fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
now = lambda: datetime.datetime.now(datetime.timezone.utc).isoformat()
def record(event, target):
    with (root/"me-history.jsonl").open("a") as log:
        log.write(json.dumps(dict(time=now(), event=event, target=target))+"\n")
        log.flush()
        os.fsync(log.fileno())

def manager(action, identifier="", *params):
    return json.loads(subprocess.check_output(
        ["php", str(runner/"me-vault.php"), str(root), action, identifier, *params],
        stdin=lock, text=True))

if args.action in {"discover", "list", "verify", "preview", "cleanup", "protect", "unprotect"}:
    if args.action == "cleanup" and ((vault/"operation").exists() or (vault/"operation").is_symlink()):
        raise SystemExit("Resolve interrupted operation first")
    print(json.dumps(manager(args.action, args.target)))
    raise SystemExit(0)

# Refuse additional work before any extraction or migration. Retain all evidence.
if (vault/"operation").exists() or (vault/"operation").is_symlink():
    raise SystemExit("Inspect unfinished operation before continuing")
history = root/"me-history.jsonl"
if history.exists() and (not history.is_file() or history.stat().st_size >= 4*1024*1024):
    raise SystemExit("Archive the private update history before continuing")
if sum(1 for item in vault.iterdir() if item.name.startswith(("tmp", "snapshot-", "quarantine", "rehearsal-"))) >= 4:
    raise SystemExit("Recovery storage requires review. Preserve interrupted and historical snapshots.")

def php(code, *params):
    return subprocess.check_output(["php","-r",code,*params],cwd=app,text=True).strip()

boot = """require "vendor/autoload.php";$app=require "bootstrap/app.php";
$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
if(!config("nexvary.personal") || !config("app.key"))exit(1);
"""
def database():
    return json.loads(php(boot+'echo json_encode(config("database.connections.".config("database.default")),JSON_THROW_ON_ERROR);'))

db = database()
driver = db["driver"]
if driver not in ("sqlite","mysql","mariadb"):
    raise SystemExit("Unsupported database")
if driver=="sqlite":
    file = Path(db["database"]).resolve(strict=True)
    if not file.is_file() or any(Path(str(file)+suffix).exists() for suffix in ["-wal","-shm","-journal"]):
        raise SystemExit("Close writers and checkpoint SQLite first")
else:
    if not re.fullmatch(r"[A-Za-z0-9_]+",db["database"]):
        raise SystemExit("Invalid database")
    auth=["--no-defaults","--user="+db["username"]]
    auth += ["--socket="+db["unix_socket"]] if db.get("unix_socket") else ["--host="+db["host"],"--port="+str(db["port"])]
    env=dict(os.environ,MYSQL_PWD=str(db.get("password") or ""))
    binary = ("mariadb" if driver == "mariadb" else "mysql")
    client=[shutil.which(binary) or shutil.which("mariadb") or "mysql",*auth,db["database"]]
    dump = shutil.which("mariadb-dump" if driver=="mariadb" else "mysqldump") or shutil.which("mariadb-dump") or "mysqldump"
    def tables():
        return subprocess.check_output(client+["-NBe","SHOW TABLES"],env=env,text=True).splitlines()

def digest(path):
    with path.open("rb") as stream:
        return hashlib.file_digest(stream,"sha256").hexdigest()

def tree_hash(path, metadata=None):
    entries = {}
    for name in ("nexvary_me","public_html","tables"):
        base = (metadata if metadata and name=="tables" else path)/name
        for f in ([base] if name=="tables" else base.rglob("*")):
            if f.is_symlink():
                raise RuntimeError("Symlinks in backup are unsupported")
            if f.is_file():
                entries[name if name=="tables" else str(f.relative_to(path))] = digest(f)
    return hashlib.sha256(json.dumps(entries,sort_keys=True).encode()).hexdigest()

def snapshot_inventory(path):
    result = {}
    for item in path.rglob("*"):
        if item.is_symlink() or not (item.is_file() or item.is_dir()):
            raise RuntimeError("Unsafe snapshot member")
        result[item.relative_to(path)] = digest(item) if item.is_file() else None
    return result

def snapshot():
    path=Path(tempfile.mkdtemp(prefix="snapshot-",dir=vault))
    if driver=="sqlite":
        shutil.copy2(file,path/"db")
        with sqlite3.connect((path/"db").as_uri()+"?mode=ro", uri=True) as connection:
            if connection.execute("PRAGMA integrity_check").fetchall() != [("ok",)]:
                raise RuntimeError("SQLite integrity check failed")
    else:
        (path/"tables").write_text(json.dumps(tables()))
        with (path/"db").open("wb") as out:
            subprocess.run([dump,*auth,"--single-transaction","--quick","--no-tablespaces","--hex-blob",db["database"]],env=env,stdout=out,check=True)
    if not (path/"db").stat().st_size:
        raise RuntimeError("Empty database backup")
    for name in ("me-trust.pub", "me-history.jsonl"):
        if (root/name).is_file():
            shutil.copy2(root/name,path/name)
    def transient(parent, names):
        parent = Path(parent)
        excluded = {app/"storage/app": {"updates", "backup-manager"},
                    app/"storage/framework": {"views", "cache", "sessions"},
                    app/"storage": {"logs"}, app/"bootstrap": {"cache"}}
        return excluded.get(parent, set()).intersection(names)
    for src in [app,web]:
        shutil.copytree(src,path/src.name,symlinks=True,ignore=transient)
    for folder in ("storage/logs", "storage/framework/views", "storage/framework/cache/data",
                   "storage/framework/sessions", "bootstrap/cache"):
        (path/app.name/folder).mkdir(parents=True, exist_ok=True)
    (path/"manifest").write_text(json.dumps(dict(driver=driver,name=db["database"],tree=tree_hash(path),sha256=digest(path/"db"))))
    if args.action == "rehearse":
        record("rehearsal-started", path.name)
    else:
        identifier = secrets.token_hex(12)
        manager("create", identifier, path.name, current, args.target or current)
        print(identifier, flush=True)
    members = snapshot_inventory(path)
    if args.action != "rehearse":
        with tempfile.TemporaryDirectory(dir=vault) as scratch:
            manager("extract", identifier, Path(scratch).name)
            if snapshot_inventory(Path(scratch)/"snapshot") != members:
                raise RuntimeError("Snapshot extraction mismatch")
    return path, members, identifier if args.action != "rehearse" else None

def restore(path):
    manifest=json.loads((path/"manifest").read_text())
    if manifest!=dict(driver=driver,name=db["database"],tree=tree_hash(path),sha256=digest(path/"db")):
        raise RuntimeError("Snapshot mismatch")
    if not all((path/d.name).is_dir() for d in (web,app)):
        raise RuntimeError("Incomplete snapshot")
    with tempfile.TemporaryDirectory(dir=vault) as temp:
        for dest in (app,web):
            copy=Path(temp)/dest.name
            shutil.copytree(path/dest.name,copy,symlinks=True)
            if dest == web:
                copy.chmod(0o755)
                for entry in copy.rglob("*"):
                    entry.chmod(0o755 if entry.is_dir() else 0o644)
            if dest.exists():
                dest.rename(Path(temp)/("previous-"+dest.name))
            copy.rename(dest)
    if driver=="sqlite":
        shutil.copy2(path/"db",file)
    else:
        extra=set(tables())-set(json.loads((path/"tables").read_text()))
        if extra:
            quoted=",".join("`"+name.replace("`","``")+"`" for name in extra)
            subprocess.run(client+["-e","SET FOREIGN_KEY_CHECKS=0; DROP TABLE "+quoted],env=env,check=True)
        with (path/"db").open("rb") as stream:
            subprocess.run(client,env=env,stdin=stream,check=True)
    if driver == "sqlite" and digest(file) != manifest["sha256"]:
        raise RuntimeError("Restored database digest differs")
    if driver != "sqlite" and sorted(tables()) != sorted(json.loads((path/"tables").read_text())):
        raise RuntimeError("Restored table inventory differs")
    if tree_hash(root, path) != manifest["tree"]:
        raise RuntimeError("Restored files differ")
    record("restored",path.name)

current="1.0.0-rc.3"
if (app/"app/Support/PersonalRelease.php").exists():
    current=php('require "vendor/autoload.php"; echo App\\Support\\PersonalRelease::VERSION;')
operation = vault/"operation"
if operation.exists() or operation.is_symlink():
    raise SystemExit("Inspect unfinished operation before continuing")

def begin():
    with operation.open("x") as out:
        out.write(args.action)
        out.flush()
        os.fsync(out.fileno())

def finish(snapshot_data, recovered=False):
    path, members, identifier = snapshot_data
    if path.parent != vault or not path.name.startswith("snapshot-") or path.is_symlink():
        raise RuntimeError("Invalid transient snapshot")
    # Only this process's freshly generated private snapshot can reach here.
    if snapshot_inventory(path) != members:
        raise RuntimeError("Retaining changed snapshot")
    for name in sorted(members, key=lambda n: len(n.parts), reverse=True):
        entry = path/name
        if entry.is_symlink():
            raise RuntimeError("Snapshot changed")
        if members[name] is None:
            entry.rmdir()
        else:
            entry.unlink()
    path.rmdir()
    if recovered and identifier:
        manager("retire-attempt", identifier)
    operation.unlink()
    if not recovered and args.action != "rehearse":
        record("retention", manager("cleanup"))

if args.action == "backup":
    begin()
    finish(snapshot())
    raise SystemExit(0)

if args.action == "restore":
    with tempfile.TemporaryDirectory(dir=vault) as scratch:
        if re.fullmatch(r"[a-f0-9]{24}", args.target):
            manager("extract", args.target, Path(scratch).name)
            path = Path(scratch)/"snapshot"
        elif re.fullmatch(r"snapshot-[a-z0-9_]+",args.target):
            path = vault/args.target
        else:
            raise SystemExit("Invalid snapshot")
        if path.is_symlink() or not (path/"manifest").is_file() or any(f.is_symlink() for f in path.rglob("*")):
            raise SystemExit("Unknown snapshot")
        begin()
        safety = snapshot()
        try:
            restore(path)
        except BaseException:
            restore(safety[0])
            record("restore-failed", args.target)
            raise
        finish(safety)
    raise SystemExit(0)

request=app/"storage/app/private/update-request.json"
version=args.target
if version=="requested":
    pending=json.loads(request.read_text())
    version=pending["version"]
check=runner/"PersonalRelease.php"
if not check.exists():
    check=runner.parent/"app/Support/PersonalRelease.php"
verified=json.loads(php('require $argv[1];echo json_encode(App\\Support\\PersonalRelease::verify($argv[2],$argv[3],$argv[4]));',str(check),str(root),version,current))
if args.target=="requested" and pending["sha256"]!=verified["sha256"]:
    raise SystemExit("Reapproval required")
with tempfile.TemporaryDirectory(dir=vault) as scratch:
    stage=Path(scratch)
    archive=stage/"payload.zip"
    shutil.copyfile(root/"me-releases"/("NEXVARY-ME-"+version+".zip"),archive)
    if digest(archive)!=verified["sha256"]:
        raise RuntimeError("Archive changed")
    inventory=(root/"me-releases"/("NEXVARY-ME-"+version+".files.json")).read_bytes()
    if hashlib.sha256(inventory).hexdigest()!=verified["files_sha256"]:
        raise RuntimeError("Inventory changed")
    with zipfile.ZipFile(archive) as z:
        if sum(info.file_size for info in z.infolist())>512*1024*1024:
            raise RuntimeError("Archive too large")
        actual={}
        for entry in z.infolist():
            p=Path(entry.filename)
            if not p.parts or p.parts[0] not in ("nexvary_me","public_html","INSTALL.md") or ".." in p.parts or "\\" in entry.filename or stat.S_ISLNK(entry.external_attr>>16) or p.name==".env":
                raise RuntimeError("Unsafe archive member")
            if not entry.is_dir():
                if str(p) in actual:
                    raise RuntimeError("Duplicate archive member")
                with z.open(entry) as stream:
                    actual[str(p)] = hashlib.file_digest(stream,"sha256").hexdigest()
        if actual!=json.loads(inventory):
            raise RuntimeError("File digest mismatch")
        z.extractall(stage)
    new=stage/app.name
    for required in [new/"artisan",new/"vendor/autoload.php",stage/web.name/"index.php"]:
        if not required.is_file():
            raise RuntimeError("Incomplete release")
    for name in ("uploads", "media"):
        if (web/name).exists():
            if (web/name).is_symlink() or (stage/web.name/name).exists():
                raise RuntimeError("Protected media conflict")
            shutil.copytree(web/name, stage/web.name/name, symlinks=True)
    shutil.copy2(app/".env",new/".env")
    shutil.copytree(app/"storage",new/"storage",dirs_exist_ok=True,symlinks=True)
    if driver=="sqlite" and file.is_relative_to(app):
        target=new/file.relative_to(app)
        target.parent.mkdir(exist_ok=True,parents=True)
        shutil.copy2(file,target)
    if (app/"storage/framework/down").exists():
        raise RuntimeError("Already in application maintenance mode")
    for entry in (stage/web.name).rglob("*"):
        if entry.is_symlink():
            raise RuntimeError("Public link refused")
        entry.chmod(0o755 if entry.is_dir() else 0o644)
    (stage/web.name).chmod(0o755)
    begin()
    data=snapshot()
    backup=data[0]
    record("backup",backup.name)
    try:
        subprocess.run(["php","artisan","down","--retry=60"],cwd=app,check=True)
        shutil.copy2(app/"storage/framework/down",new/"storage/framework/down")
        for dest in (app,web):
            dest.rename(stage/("old-"+dest.name))
            (stage/dest.name).rename(dest)
        if database()!=db or php('require "vendor/autoload.php"; echo App\\Support\\PersonalRelease::VERSION;')!=version:
            raise RuntimeError("Incompatible database or runtime")
        for command in [["migrate","--force"],["config:cache"],["view:cache"]]:
            subprocess.run(["php","artisan",*command],cwd=app,check=True)
        php(boot+'Illuminate\\Support\\Facades\\DB::table("users")->count(); if(!Illuminate\\Support\\Facades\\Route::has("personal.home"))exit(1);')
        if args.action=="rehearse":
            restore(backup)
            record("rehearsed",version)
        else:
            subprocess.run(["php","artisan","up"],cwd=app,check=True)
            request.unlink(missing_ok=True)
            record("installed",version)
    except BaseException:
        restore(backup)
        record("failed",version)
        php(boot+'Illuminate\\Support\\Facades\\DB::table("users")->count(); if(!Illuminate\\Support\\Facades\\Route::has("personal.home"))exit(1);')
        finish(data, recovered=True)
        raise
    finish(data)
