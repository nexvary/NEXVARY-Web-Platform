"""Read-only RC6.41 cPanel gate, with a separate explicit offline apply mode."""
import argparse
import hashlib
import json
import os
from pathlib import Path
import shutil
import subprocess
import sys

HERE = Path(__file__).resolve().parent
UAPI = "/usr/local/cpanel/bin/uapi"
PIN = "78c9224b01131c49b73b2ac30659c9cfd8c9da4ed6a885a5201f139765932b51"


def require(ok, reason):
    if not ok:
        raise SystemExit("BLOCKED: " + reason)


def query(*args):
    data = subprocess.check_output([UAPI, "--output=json", *args], timeout=15)
    result = json.loads(data)["result"]
    require(result["status"] == 1, "cPanel query failed")
    return result["data"]


def check_account(stats, versions, docroot, needed, entries):
    hosts = [row for row in versions if row.get("vhost") == "me.nexvary.com"]
    require(len(hosts) == 1 and hosts[0].get("version") == "ea-php84"
            and str(hosts[0].get("php_fpm")) == "1"
            and hosts[0].get("documentroot") == str(docroot), "vhost, PHP-FPM or document root")
    for label, minimum in [("diskusage", needed), ("fileusage", entries)]:
        rows = [row for row in stats if row.get("id") == label]
        require(len(rows) == 1, "missing account metric " + label)
        row = rows[0]
        if label == "diskusage":
            require(row.get("units") in ("bytes", "B"), "unknown quota units")
        used, total = str(row.get("count")), str(row.get("max"))
        require(used.isascii() and used.isdigit() and total.isascii() and total.isdigit()
                and int(total) - int(used) >= minimum, "unknown or low " + label)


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
    require(sys.version_info >= (3, 11) and os.geteuid() != 0, "Python 3.11+ and non-root owner required")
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
    check_account(query("StatsBar", "get_stats", "display=fileusage|diskusage"),
                  query("LangPHP", "php_get_vhost_versions"), root / "public_html", needed, entries)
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
