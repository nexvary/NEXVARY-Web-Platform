"""Read-only RC6.41 cPanel gate, with a separate explicit offline apply mode."""
import argparse
import json
import os
from pathlib import Path
import shutil
import subprocess
import sys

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
        result = json.loads(proc.stdout)["result"]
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
    if (PHP_MAJOR_VERSION !== 8 || PHP_MINOR_VERSION !== 4) exit(2);
    foreach (['gd','pdo_mysql','zip','mbstring','openssl','fileinfo','curl','xml','sodium'] as $ext)
        if (!extension_loaded($ext)) exit(3);
    require 'vendor/autoload.php';
    $e = Dotenv\Dotenv::parse(file_get_contents('.env'));
    if (($e['NEXVARY_SITE_MODE']??'') !== 'personal' || ($e['APP_URL']??'') !== 'https://me.nexvary.com'
        || ($e['DB_DATABASE']??'') !== $argv[1] || ($e['DB_CONNECTION']??'') !== 'mysql'
        || !empty($e['DB_URL']) || !empty($e['DB_SOCKET'])
        || !in_array($e['DB_HOST']??'', ['localhost','127.0.0.1'], true)) exit(4);
    $host=$e['DB_HOST'];
    $port=(int)($e['DB_PORT']??3306);
    if (is_file('bootstrap/cache/config.php')) {
        $config=require 'bootstrap/cache/config.php';
        $db=$config['database']['connections']['mysql'];
        if (!$config['nexvary']['personal'] || $config['database']['default']!=='mysql'
            || $db['database']!==$argv[1] || $db['host']!==$host || (int)$db['port']!==$port
            || !empty($db['url']) || !empty($db['unix_socket']) || $db['username']!==$e['DB_USERNAME']) exit(5);
    }
    $db=new PDO("mysql:host=$host;port=$port;dbname=".$argv[1],$e['DB_USERNAME'],$e['DB_PASSWORD']);
    $db->exec("START TRANSACTION READ ONLY");
    foreach (['users','content_blocks','migrations'] as $table) $db->query("SELECT 1 FROM $table LIMIT 1");
    echo (int)$db->query("SELECT SUM(data_length+index_length) FROM information_schema.tables WHERE table_schema=DATABASE()")->fetchColumn();
    $db->exec("ROLLBACK");
} catch (Throwable $e) { exit(6); }
"""


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("root", type=Path)
    parser.add_argument("inventory", type=Path)
    parser.add_argument("database")
    parser.add_argument("--apply-requested-offline", action="store_true")
    args = parser.parse_args()
    root = args.root
    app = root / "nexvary_me"
    require(sys.version_info >= (3, 11) and os.geteuid() != 0, "non-root Python 3.11+ required (CloudLinux: /opt/alt/python311/bin/python3.11)")
    require(args.database.isascii() and args.database.replace("_", "").isalnum(), "invalid database name")
    subprocess.run([sys.executable, HERE / "me-public-modes.py", root, "1.0.0-rc.6.41",
                    args.inventory], check=True)
    vault = root / "me-backups"
    for path in [root, app, app / "storage", app / "bootstrap/cache", vault]:
        require(path.is_dir() and path.resolve() == path and path.stat().st_dev == root.stat().st_dev
                and os.access(path, os.W_OK | os.X_OK), "unsafe or unavailable directories")
    require(not os.path.lexists(vault / "operation"), "unfinished operation")
    key = root / "me-backup.key"
    require(key.is_file() and key.stat().st_size >= 32, "backup key unavailable")
    require((root / "me-trust.pub").read_text().strip() ==
            "1208d43b7c188ba556d3d6555b2cf70f8f9df23705a3b4c7f0fc2fd9f61447f7", "publisher mismatch")
    require((shutil.which("mysql") or shutil.which("mariadb")) and
            (shutil.which("mysqldump") or shutil.which("mariadb-dump")), "missing database tools")
    size = int(subprocess.check_output(["php", "-d", "display_errors=0", "-d", "log_errors=0",
                                        "-r", PHP, args.database], cwd=app, timeout=30))
    require(size > 0, "unknown database size")
    count = 0
    for directory, dirs, files in os.walk(app, onerror=fail):
        for name in dirs + files:
            path = Path(directory) / name
            require(not path.is_symlink() and (path.is_file() or path.is_dir()), "unexpected app entry")
            size += path.stat().st_size
            count += 1
    # Operational reserve for stage, dump, snapshot, extraction and recovery.
    needed, entries = 6 * size + 512 * 1024**2, 6 * count + 20000
    fs = os.statvfs(root)
    require(fs.f_bavail * fs.f_frsize >= needed and fs.f_favail >= entries, "filesystem capacity")
    live_account(root / "public_html", needed, entries)
    print("Host checks passed. Reserve", needed, "bytes and", entries, "entries")
    if args.apply_requested_offline:
        pending = json.loads((app / "storage/app/private/update-request.json").read_bytes())
        require(pending.get("version") == "1.0.0-rc.6.42" and pending.get("sha256") == PIN,
                "missing approved request")
        subprocess.run([sys.executable, HERE / "me-update.py", root, "apply", "requested", "--offline"], check=True)


def fail(error):
    raise error


if __name__ == "__main__":
    try:
        main()
    except (OSError, ValueError, KeyError, TypeError, subprocess.SubprocessError):
        raise SystemExit("BLOCKED: incomplete host, PHP, database or account evidence")
