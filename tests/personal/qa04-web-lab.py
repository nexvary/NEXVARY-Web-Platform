"""Optional offline Docker worker survey. No remote targets, source trees or credentials."""
import argparse
import json
import os
from pathlib import Path
import re
import runpy
import shutil
import subprocess
import tempfile

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument("stack", choices=("apache-fpm", "openlitespeed"))
parser.add_argument("image", help="reviewed local image ID sha256:<64 lowercase hex chars>")
args = parser.parse_args()
if not re.fullmatch(r"sha256:[0-9a-f]{64}", args.image) or os.geteuid() == 0:
    parser.error("Require a pinned image and an unprivileged operator")
docker = shutil.which("docker")
if not docker:
    raise SystemExit("UNVERIFIED: Docker unavailable")
policy = runpy.run_path(str(Path(__file__).resolve().parents[2] / "scripts/me-host-policy.py"))
# The container must already be configured to serve /srv/qa04 on loopback:8080.
# This script is generated in a disposable folder, never in the application.
probe = r"""<?php
header('Content-Type: application/json');
echo json_encode([
    'hostname'=>$_SERVER['HTTP_HOST'], 'docroot'=>realpath($_SERVER['DOCUMENT_ROOT']),
    'php'=>PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION, 'sapi'=>PHP_SAPI,
    'uid'=>posix_geteuid(), 'server'=>$_SERVER['SERVER_SOFTWARE'],
    'extensions'=>array_map('strtolower',get_loaded_extensions()),
    'limits'=>array_map('ini_get',['memory_limit','max_execution_time','upload_max_filesize','post_max_size'])
], JSON_THROW_ON_ERROR);
"""
env = {"PATH": "/usr/local/bin:/usr/bin:/bin", "HOME": str(Path.home())}


def call(*argv, timeout=20):
    return subprocess.check_output([docker, "--host=unix:///var/run/docker.sock", *argv],
                                   env=env, stderr=subprocess.DEVNULL, timeout=timeout, text=True).strip()


with tempfile.TemporaryDirectory() as name:
    root = Path(name)
    (root / "index.php").write_text(probe)
    cid = call("run", "-d", "--pull=never", "--network=none", "--read-only", "--cap-drop=ALL",
               "--user", str(os.geteuid()) + ":" + str(os.getegid()),
               "--security-opt=no-new-privileges", "--pids-limit=96", "--memory=512m",
               "--tmpfs=/tmp:rw,noexec,nosuid,size=64m", "--tmpfs=/run:rw,nosuid,size=16m",
               "--mount", f"type=bind,src={root},dst=/srv/qa04,readonly", args.image)
    if not re.fullmatch("[0-9a-f]{64}", cid):
        raise SystemExit("Invalid isolated container ID")
    try:
        response = call("exec", cid, "curl", "--noproxy", "*", "--fail", "--silent",
                        "--max-time", "3", "--retry", "6", "--retry-connrefused",
                        "--retry-max-time", "20", "-H", "Host: qa04.invalid",
                        "http://127.0.0.1:8080/index.php", timeout=30)
        result = json.loads(response, object_pairs_hook=policy["unique"])
        server, sapi = (("apache", "fpm-fcgi") if args.stack == "apache-fpm"
                        else ("litespeed", "litespeed"))
        if not (result["hostname"] == "qa04.invalid" and result["docroot"] == "/srv/qa04"
                and result["php"] == "8.4" and result["uid"] == os.geteuid()
                and result["sapi"] == sapi and server in result["server"].lower()
                and policy["EXTENSIONS"].issubset(result["extensions"])
                and len(result["limits"]) == 4 and all(result["limits"])):
            raise SystemExit("FAIL: runtime evidence mismatch")
        print("Worker probe PASS", args.stack, sapi, "8.4. No release or production qualification.")
    finally:
        call("rm", "-f", cid)
