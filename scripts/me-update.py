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
import subprocess
import tempfile
import zipfile

os.umask(0o077)
parser = argparse.ArgumentParser()
parser.add_argument("root", type=Path)
parser.add_argument("action", choices=["apply", "rehearse", "restore"])
parser.add_argument("target", help="version, requested, or snapshot directory name")
parser.add_argument("--offline", required=True, action="store_true", help="confirm traffic and workers are stopped")
args = parser.parse_args()
root = args.root.resolve(strict=True)
app, web = root/"nexvary_me", root/"public_html"
vault = root/"me-backups"
runner = Path(__file__).resolve().parent
if any(p.is_symlink() for p in [app, web, vault, root/"me-releases", root/"me-trust.pub"]):
    raise SystemExit("Use a dedicated installation with real directories")
vault.mkdir(exist_ok=True, mode=0o700)
lock = (vault/".lock").open("a")
fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
now = lambda: datetime.datetime.now(datetime.timezone.utc).isoformat()
def record(event, target):
    with (root/"me-history.jsonl").open("a") as log:
        log.write(json.dumps(dict(time=now(), event=event, target=target))+"\n")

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
    client=[shutil.which("mariadb") or "mysql",*auth,db["database"]]
    def tables():
        return subprocess.check_output(client+["-NBe","SHOW TABLES"],env=env,text=True).splitlines()

def digest(path):
    with path.open("rb") as stream:
        return hashlib.file_digest(stream,"sha256").hexdigest()

def tree_hash(path):
    entries = {}
    for name in ("nexvary_me","public_html","tables"):
        base = path/name
        for f in ([base] if name=="tables" else base.rglob("*")):
            if f.is_symlink():
                raise RuntimeError("Symlinks in backup are unsupported")
            if f.is_file():
                entries[str(f.relative_to(path))] = digest(f)
    return hashlib.sha256(json.dumps(entries,sort_keys=True).encode()).hexdigest()

def snapshot():
    path=Path(tempfile.mkdtemp(prefix="snapshot-",dir=vault))
    if driver=="sqlite":
        shutil.copy2(file,path/"db")
    else:
        (path/"tables").write_text(json.dumps(tables()))
        with (path/"db").open("wb") as out:
            subprocess.run([shutil.which("mariadb-dump") or "mysqldump",*auth,"--single-transaction","--hex-blob",db["database"]],env=env,stdout=out,check=True)
    for src in [app,web]:
        shutil.copytree(src,path/src.name,symlinks=True)
    (path/"manifest").write_text(json.dumps(dict(driver=driver,name=db["database"],tree=tree_hash(path),sha256=digest(path/"db"))))
    print(path.name,flush=True)
    return path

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
    record("restored",path.name)

if args.action=="restore":
    if not re.fullmatch(r"snapshot-[a-z0-9_]+",args.target):
        raise SystemExit("Invalid snapshot")
    path=vault/args.target
    if path.is_symlink() or not (path/"manifest").is_file():
        raise SystemExit("Unknown snapshot")
    snapshot()
    restore(path)
    raise SystemExit(0)

current="1.0.0-rc.3"
if (app/"app/Support/PersonalRelease.php").exists():
    current=php('require "vendor/autoload.php"; echo App\\Support\\PersonalRelease::VERSION;')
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
    shutil.copy2(app/".env",new/".env")
    shutil.copytree(app/"storage",new/"storage",dirs_exist_ok=True,symlinks=True)
    if driver=="sqlite" and file.is_relative_to(app):
        target=new/file.relative_to(app)
        target.parent.mkdir(exist_ok=True,parents=True)
        shutil.copy2(file,target)
    if (app/"storage/framework/down").exists():
        raise RuntimeError("Already in application maintenance mode")
    backup=snapshot()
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
        raise
