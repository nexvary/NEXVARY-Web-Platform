"""Read-only RC6.41 cPanel gate, with a separate explicit offline apply mode."""
import argparse
import fcntl
import json
import os
from pathlib import Path
import runpy
import shutil
import subprocess
import sys
import time
from types import SimpleNamespace

HERE = Path(__file__).resolve().parent
PIN = "78c9224b01131c49b73b2ac30659c9cfd8c9da4ed6a885a5201f139765932b51"


def require(ok, reason):
    if not ok:
        raise SystemExit("BLOCKED: " + reason)


UAPI_PATHS = (Path("/bin/uapi"), Path("/usr/local/cpanel/bin/uapi"))
DOMAIN = "me.nexvary.com"


def system_tool(path):
    # Never resolve a privileged source of evidence through the user's PATH.
    try:
        real = path.resolve(strict=True)
        for entry in (real, *real.parents, *path.parents):
            st = entry.stat()
            if st.st_uid != 0 or st.st_mode & 0o022:
                return False
        return real.is_file() and os.access(real, os.X_OK)
    except (OSError, RuntimeError):
        return False


def query(*args):
    for path in UAPI_PATHS:
        if not system_tool(path):
            continue
        try:
            proc = subprocess.run([str(path), "--output=json", *args], capture_output=True,
                                  timeout=15, env={"PATH": "/usr/local/bin:/usr/bin:/bin",
                                                   "HOME": str(Path.home()), "LC_ALL": "C"})
        except OSError:
            continue
        # Only an unavailable launcher warrants another path. Never retry a
        # structured rejection through a second client.
        if proc.returncode and not proc.stdout.strip():
            continue
        require(proc.returncode == 0, "UAPI process failed")
        require(len(proc.stdout) <= 2 * 1024 * 1024, "oversized UAPI response")
        result = json.loads(proc.stdout, object_pairs_hook=P.unique)["result"]
        require(isinstance(result, dict) and type(result.get("status")) is int, "invalid UAPI status")
        if (args == ("LangPHP", "php_get_vhost_versions") and result.get("status") == 0
                and result.get("data") is None
                and result.get("errors") in (["You do not have the feature multiphp"],
                                              ["You do not have the feature “multiphp”."])):
            return None
        require(result.get("status") == 1 and not result.get("errors")
                and result.get("data") is not None, "UAPI query failed")
        return result["data"]
    raise SystemExit("BLOCKED: no usable system UAPI client")


def number(value):
    return type(value) in (str, int) and str(value).isascii() and str(value).isdigit()


def check_vhost(versions, docroot):
    require(isinstance(versions, list) and all(isinstance(v, dict) for v in versions),
            "invalid vhost data")
    hosts = [row for row in versions if row.get("vhost") == DOMAIN]
    require(len(hosts) == 1 and hosts[0].get("version") == "ea-php84"
            and str(hosts[0].get("php_fpm")) == "1"
            and hosts[0].get("documentroot") == str(docroot), "vhost, PHP-FPM or document root")


def live_vhost(docroot):
    versions = query("LangPHP", "php_get_vhost_versions")
    if versions is None:
        # A selector default and CLI version cannot identify the web handler.
        domain = query("DomainInfo", "single_domain_data", "domain=" + DOMAIN)
        require(isinstance(domain, dict) and domain.get("servername") == DOMAIN
                and domain.get("documentroot") == str(docroot), "domain mapping unavailable")
        require(domain.get("phpversion") == "ea-php84" and str(domain.get("php_fpm")) == "1",
                "MultiPHP unavailable and domain lacks explicit PHP 8.4/FPM evidence")
        versions = [dict(vhost=DOMAIN, version=domain["phpversion"],
                         php_fpm=domain["php_fpm"], documentroot=domain["documentroot"])]
    check_vhost(versions, docroot)


def check_metric(rows, label, minimum):
    require(len(rows) == 1, "missing or duplicate " + label)
    row = rows[0]
    if label == "diskusage":
        require(row.get("units") in ("bytes", "B"), "unknown quota units")
    used, total = row.get("count"), row.get("max")
    require(number(used) and number(total) and int(total) - int(used) >= minimum,
            "unknown or low " + label)


def check_account(stats, versions, docroot, needed, entries):
    check_vhost(versions, docroot)
    for label, minimum in (("diskusage", needed), ("fileusage", entries)):
        check_metric([row for row in stats if row.get("id") == label], label, minimum)


def live_quotas(needed, entries):
    stats = query("StatsBar", "get_stats", "display=fileusage|diskusage")
    require(isinstance(stats, list) and all(isinstance(r, dict) for r in stats), "invalid stats")
    local = None
    problems = []
    for label, minimum, used, limit in (("diskusage", needed, "bytes_used", "byte_limit"),
                                        ("fileusage", entries, "inodes_used", "inode_limit")):
        rows = [r for r in stats if r.get("id") == label]
        try:
            require(len(rows) <= 1, "duplicate " + label)
            # A formatted unlimited disk or missing file counter needs its
            # own independent, finite account limit. Never use statvfs here.
            if ((label == "fileusage" and not rows) or
                    (label == "diskusage" and rows and rows[0].get("max") == "unlimited")):
                if local is None:
                    local = query("Quota", "get_local_quota_info")
                require(isinstance(local, dict), "invalid local quota response")
                rows = [dict(count=local.get(used), max=local.get(limit), units="bytes")]
            check_metric(rows, label, minimum)
        except SystemExit as exc:
            problems.append(str(exc).removeprefix("BLOCKED: "))
    require(not problems, ", ".join(problems))


def live_account(docroot, needed, entries):
    """Legacy mapping diagnostics only. Never decides release authorization."""
    failures = []
    for name, fn, args in (("web", live_vhost, (docroot,)),
                           ("quota", live_quotas, (needed, entries))):
        try:
            fn(*args)
        except SystemExit as exc:
            failures.append(name + " " + str(exc).removeprefix("BLOCKED: "))
        except (OSError, ValueError, KeyError, TypeError, AttributeError, subprocess.SubprocessError):
            failures.append(name + " incomplete UAPI evidence")
    require(not failures, " | ".join(failures))


# Parse the installed environment without booting Laravel, starting a session or migrating.
PHP = r"""
try {
    if (PHP_SAPI !== 'cli' || PHP_MAJOR_VERSION !== 8 || PHP_MINOR_VERSION !== 4) exit(2);
    foreach (['ctype','curl','date','dom','fileinfo','filter','gd','hash','iconv','json','libxml','mbstring','openssl','pcre','pdo','pdo_mysql','session','sodium','tokenizer','xml','zip'] as $ext)
        if (!extension_loaded($ext)) exit(3);
    require 'vendor/autoload.php';
    $e = Dotenv\Dotenv::parse(file_get_contents('.env'));
    if (($e['NEXVARY_SITE_MODE']??'') !== 'personal' || ($e['APP_URL']??'') !== 'https://me.nexvary.com'
        || ($e['DB_DATABASE']??'') !== $argv[1] || ($e['DB_CONNECTION']??'') !== 'mysql'
        || !empty($e['DB_URL']) || !empty($e['DB_SOCKET'])
        || !in_array($e['DB_HOST']??'', ['localhost','127.0.0.1'], true)) exit(4);
    $host=$e['DB_HOST'];
    $rawPort=(string)($e['DB_PORT']??'3306');
    if (!ctype_digit($rawPort) || (int)$rawPort < 1 || (int)$rawPort > 65535) exit(4);
    $port=(int)$rawPort;
    if (is_file('bootstrap/cache/config.php')) {
        $config=require 'bootstrap/cache/config.php';
        $db=$config['database']['connections']['mysql'];
        if (!$config['nexvary']['personal'] || $config['database']['default']!=='mysql'
            || $db['database']!==$argv[1] || $db['host']!==$host || (int)$db['port']!==$port
            || !empty($db['url']) || !empty($db['unix_socket']) || $db['username']!==$e['DB_USERNAME']) exit(5);
    }
    $db=new PDO("mysql:host=$host;port=$port;dbname=".$argv[1],$e['DB_USERNAME'],$e['DB_PASSWORD']);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("START TRANSACTION READ ONLY");
    if ($db->query("SELECT DATABASE()")->fetchColumn() !== $argv[1]) exit(7);
    foreach (['users','content_blocks','migrations'] as $table) $db->query("SELECT 1 FROM $table LIMIT 1");
    echo (int)$db->query("SELECT SUM(data_length+index_length) FROM information_schema.tables WHERE table_schema=DATABASE()")->fetchColumn();
    $db->exec("ROLLBACK");
} catch (Throwable $e) { exit(6); }
"""


SAFE_PATH = "/usr/local/bin:/usr/bin:/bin"
CLEAN = {"PATH": SAFE_PATH, "LC_ALL": "C"}
POLICY = runpy.run_path(str(HERE / "me-host-policy.py"))
P = SimpleNamespace(**{k: v for k, v in POLICY.items() if not k.startswith("_")})
PUBLISHER_KEY = "1208d43b7c188ba556d3d6555b2cf70f8f9df23705a3b4c7f0fc2fd9f61447f7"


def executable(*names):
    for name in names:
        path = shutil.which(name, path=SAFE_PATH)
        if path and system_tool(Path(path)):
            return path
    raise P.Refusal("missing or untrusted executable")


def verify_signature(manifest, signature):
    code = r"""
    $s = trim(file_get_contents($argv[2]));
    if (!preg_match('/^[a-f0-9]{128}$/D', $s)) exit(1);
    exit(sodium_crypto_sign_verify_detached(hex2bin($s),file_get_contents($argv[1]),
        hex2bin($argv[3])) ? 0 : 1);
    """
    return subprocess.run([executable("php"), "-d", "log_errors=0", "-r", code, manifest, signature, PUBLISHER_KEY],
                          env=CLEAN, timeout=15, capture_output=True).returncode == 0


def public(args):
    subprocess.run([sys.executable, HERE / "me-public-modes.py", args.root, "1.0.0-rc.6.41",
                    args.inventory], check=True, timeout=90, capture_output=True, env=CLEAN)
    return "installed public inventory verified"


def private_tree(root):
    app, vault = root / "nexvary_me", root / "me-backups"
    P.secure_file(root, directory=True)
    for path in [root, app, app / "storage", app / "bootstrap/cache", vault]:
        if path != root:
            P.secure_file(path, True, True)
        P.need(path.stat().st_dev == root.stat().st_dev and os.access(path, os.W_OK | os.X_OK),
               "missing same-device access")
    P.need(not os.path.lexists(vault / "operation"), "unfinished operation")
    key = P.secure_file(root / "me-backup.key", True)
    P.need(key.st_size >= 32 and key.st_mode & 0o777 == 0o600, "invalid backup key")
    trust = root / "me-trust.pub"
    P.secure_file(trust)
    require(trust.read_text().strip() == PUBLISHER_KEY ==
            "1208d43b7c188ba556d3d6555b2cf70f8f9df23705a3b4c7f0fc2fd9f61447f7", "publisher mismatch")
    P.secure_file(app / ".env", True)
    for path in (vault / ".lock", root / "me-history.jsonl"):
        if os.path.lexists(path):
            P.secure_file(path, True)
    history = root / "me-history.jsonl"
    P.need(not history.exists() or history.stat().st_size < 4 * 1024**2, "audit history full")
    transient = ("tmp", "snapshot-", "quarantine", "rehearsal-")
    P.need(sum(entry.name.startswith(transient) for entry in vault.iterdir()) < 4,
           "recovery storage needs review")
    if (vault / ".lock").exists():
        with (vault / ".lock").open("rb") as guard:
            try:
                fcntl.flock(guard, fcntl.LOCK_SH | fcntl.LOCK_NB)
            except BlockingIOError:
                raise P.Refusal("another operation holds the vault lock") from None
    size = count = 0
    for tree in (app, root / "public_html"):
        P.secure_file(tree, directory=True)
        for directory, dirs, files in os.walk(tree, onerror=fail):
            for names, isdir in ((dirs, True), (files, False)):
                for name in names:
                    st = P.secure_file(Path(directory) / name, directory=isdir)
                    P.need(st.st_dev == root.stat().st_dev, "nested filesystem", "UNSUPPORTED")
                    size += max(st.st_size, st.st_blocks * 512)
                    count += 1
    return size, count


def database(args):
    executable("mysql", "mariadb")
    executable("mysqldump", "mariadb-dump")
    php = executable("php")
    size = subprocess.check_output([php, "-d", "display_errors=0", "-d", "log_errors=0",
                                    "-r", PHP, args.database], cwd=args.root / "nexvary_me",
                                   env=CLEAN, stderr=subprocess.DEVNULL, timeout=30)
    P.need(size.isdigit() and int(size) > 0, "invalid database size")
    return int(size)


def probe(report, code, description, source, expected, remedy, fn):
    item = dict(id=code, description=description, source=source, expected=expected,
                remediation=remedy, status="PASS", reason="", observed="verified")
    report.append(item)
    try:
        value = fn()
        if isinstance(value, str):
            item["observed"] = value
        item["remediation"] = ""
        return value
    except P.Refusal as exc:
        item.update(status=exc.status, reason=str(exc))
    except (Exception, SystemExit):
        item.update(status="BLOCKED", reason="unavailable, invalid or rejected evidence")
    item["observed"] = "not established"
    return None


def domain_mapping(root):
    versions = query("LangPHP", "php_get_vhost_versions")
    domain = query("DomainInfo", "single_domain_data", "domain=" + DOMAIN)
    P.need(isinstance(domain, dict), "missing domain record")
    return (P.mapping(versions, domain, root / "public_html"),)


def account_data():
    rows = query("StatsBar", "get_stats", "display=fileusage|diskusage")
    local = query("Quota", "get_local_quota_info")
    P.need(isinstance(rows, list) and all(isinstance(r, dict) for r in rows)
           and isinstance(local, dict), "invalid account records")
    return rows, local


def assess(args, report):
    root = args.root
    def run(*fields):
        return probe(report, *fields)

    installed = run("public", "Installed RC6.41", "pinned inventory", "exact public tree",
                    "Review public tree offline", lambda: public(args))
    tree = run("private", "Private paths and trust", "lstat", "safe owner, modes, vault and key",
               "Review installation isolation", lambda: private_tree(root))
    mapping = run("domain", "Domain mapping", "LangPHP and DomainInfo", "one matching canonical root",
                  "Request authoritative virtual host data", lambda: domain_mapping(root))
    code = run("dependencies", "Installed dependency integrity", "RC6.41 private inventory",
               "exact Composer tree", "Review installed vendor files against immutable inventory",
               lambda: P.installed_code(root, args.inventory) if tree and installed else missing())
    provider = run("provider", "Live attestation", "local root peer", "fresh bound response",
                   "Obtain hosting operator integration", lambda: P.broker(root, PIN))
    if provider == {}:
        report[-1].update(status="UNVERIFIED", observed="no provider endpoint",
                          reason="no authenticated runtime or recovery evidence",
                          remediation="Request provider-backed evidence")
    evidence = provider or {}
    if evidence and not isinstance(evidence, dict):
        raise P.Refusal("provider response structure")
    cache = root / "nexvary_me/bootstrap/cache/config.php"

    def db_check():
        if not code:
            return missing()
        if os.path.lexists(cache):
            P.secure_file(cache, True)
            P.need(evidence.get("verified_cache_sha256") == P.digest(cache),
                   "cached executable configuration lacks an independent integrity receipt")
        return database(args)

    db = run("database", "PHP CLI and database", "PHP CLI, read-only PDO", "8.4, extensions, DB identity",
             "Verify CLI and database mapping privately",
             db_check)
    stack = run("web", "Web runtime", "domain and attested worker", "matching PHP 8.4, UID, extensions",
                "Verify actual domain worker independently of selector defaults",
                lambda: P.runtime(evidence.get("web"), root / "public_html", os.geteuid(),
                                  mapping[0] if mapping else None, "8.4" if db else None))
    run("handler", "Handler qualification", "signed lab coverage", "qualified server and SAPI",
        "Complete signed stack rehearsal", lambda: P.qualified(stack) if stack else missing())
    pkg = run("package", "Release authenticity", "pinned manifest, signature, ZIP, inventory",
              "RC6.42 signature and exact files", "Verify complete private distribution offline",
              lambda: P.package(root, PIN, verify_signature) if tree else missing())
    reserve = run("reserve", "Worst-case allowance", "tree, DB, ZIP and block size",
                  "complete sizing inputs", "Measure every component before switching",
                  lambda: P.reserve(*tree, db, *pkg, os.statvfs(root).f_frsize)
                  if tree and db and pkg else missing())
    run("filesystem", "Filesystem reserve", "statvfs", "bytes and inodes on same device",
        "Ensure capacity on all paths",
        lambda: P.filesystem(root, [root, root / "nexvary_me", root / "public_html",
                                    root / "me-releases", root / "me-backups"], *reserve)
        if reserve else missing())
    account = run("account", "Account metrics", "StatsBar and Quota", "structured records",
                  "Check account API availability", account_data)
    run("diskusage", "Account storage", "UAPI and provider", "fixed or guaranteed reserve",
        "Get numeric account capacity or enforced recovery guarantee",
        lambda: P.disk(*account, evidence.get("capacity", {}), reserve[0])
        if account and reserve else missing())
    run("fileusage", "Account inodes", "UAPI", "finite count headroom",
        "Confirm current inode allowance", lambda: P.inodes(*account, reserve[1])
        if account and reserve else missing())
    run("recovery", "Rollback readiness", "operator attestation", "tested backup and offline guard",
        "Verify off-host restore and lock writers", lambda: P.recovery(evidence.get("recovery", {})))
    if evidence:
        run("freshness", "End-of-pass freshness", "provider clock", "age at most 30 seconds",
            "Refresh the provider sample", lambda: fresh(evidence))
    return reserve


def fresh(evidence):
    P.need(0 <= time.time() - P.integer(evidence["sampled"]) <= 30, "expired host evidence")
    return "fresh"


def missing():
    raise P.Refusal("prerequisite not verified", "UNVERIFIED")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("root", type=Path)
    parser.add_argument("inventory", type=Path)
    parser.add_argument("database")
    parser.add_argument("--json", action="store_true")
    parser.add_argument("--apply-requested-offline", action="store_true")
    args = parser.parse_args()
    root = args.root
    require(sys.version_info >= (3, 11) and os.geteuid() != 0, "non-root Python 3.11+ required")
    require(args.database.isascii() and args.database.replace("_", "").isalnum(), "invalid database name")
    require(not (args.json and args.apply_requested_offline), "JSON is read-only")
    report = []
    reserve = assess(args, report)
    failed = [item for item in report if item["status"] != "PASS"]
    if args.json:
        print(json.dumps(dict(status="BLOCKED" if failed else "PASS", checks=report, reserve=reserve)))
    if failed:
        if not args.json:
            for item in failed:
                print(item["id"], item["status"], item["reason"], item["remediation"], file=sys.stderr)
        raise SystemExit("BLOCKED: web and quota preflight incomplete: " +
                         ", ".join(item["id"] for item in failed))
    if args.apply_requested_offline:
        request = root / "nexvary_me/storage/app/private/update-request.json"
        P.secure_file(request, True)
        original = request.read_bytes()
        pending = json.loads(original, object_pairs_hook=P.unique)
        require(pending.get("version") == P.VERSION and pending.get("sha256") == PIN,
                "missing approved request")
        repeat = []
        require(assess(args, repeat) == reserve and all(r["status"] == "PASS" for r in repeat),
                "changed capacity or host evidence")
        P.secure_file(request, True)
        require(request.read_bytes() == original, "changed request")
        # Do not kill an in-flight restore. Time limits apply to observer commands only.
        subprocess.run([sys.executable, HERE / "me-update.py", root, "apply", "requested", "--offline"],
                       check=True, env=CLEAN)
    if not args.json:
        print("Host checks passed. Reserve", reserve[0], "bytes and", reserve[1], "entries")


def fail(error):
    raise error


if __name__ == "__main__":
    try:
        main()
    except Exception:
        raise SystemExit("BLOCKED: incomplete host, PHP, database or account evidence") from None
