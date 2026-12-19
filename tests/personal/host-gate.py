"""Offline cPanel response fixtures, with no update execution."""
import runpy
from pathlib import Path

check = runpy.run_path(str(Path(__file__).resolve().parents[2] / "scripts/me-host-gate.py"))["check_account"]
root = Path("/home/fixture/personal/public_html")
host = dict(vhost="me.nexvary.com", version="ea-php84", documentroot=str(root), php_fpm=1)
disk = dict(id="diskusage", count=100, max=200, units="bytes")
files = dict(id="fileusage", count=20, max=30)
check([disk, files], [host], root, 100, 10)
cases = [
    ([], [host]), ([disk], [host]), ([files], [host]), ([disk, files], []),
    ([disk, files], [host, host]), ([disk, files], [dict(host, php_fpm=0)]),
    ([disk, files], [dict(host, version="ea-php83")]),
    ([disk, files], [dict(host, documentroot="/home/fixture/public_html")]),
    ([dict(disk, units="MB"), files], [host]), ([dict(disk, max=199), files], [host]),
    ([disk, dict(files, max=29)], [host]), ([disk, dict(files, max="unknown")], [host]),
]
for stats, hosts in cases:
    try:
        check(stats, hosts, root, 100, 10)
    except SystemExit as exc:
        if not str(exc).startswith("BLOCKED"):
            raise
    else:
        raise RuntimeError("Accepted incomplete or incompatible host")
print("One compatible and", len(cases), "blocked account fixtures passed")
