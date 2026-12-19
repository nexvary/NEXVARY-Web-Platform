"""Preserve the complete log and make retention entries readable by RC6.41."""
import argparse
import fcntl
import hashlib
import json
import os
from pathlib import Path
import stat
import tempfile

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument("root", type=Path)
parser.add_argument("--offline", action="store_true", required=True)
root = parser.parse_args().root
os.umask(0o077)
if not os.geteuid() or root != root.resolve(strict=True) or root.stat().st_uid != os.geteuid():
    raise SystemExit("Run offline as installation owner on a canonical root")
vault = root / "me-backups"
history = root / "me-history.jsonl"
for path in [root, vault, vault / ".lock", history]:
    st = path.lstat()
    if st.st_uid != os.geteuid() or st.st_mode & 0o022 or not (
        stat.S_ISDIR(st.st_mode) if path in [root, vault] else
        stat.S_ISREG(st.st_mode) and st.st_nlink == 1
    ):
        raise SystemExit("Unsafe history or lock path")
if vault.stat().st_mode & 0o077:
    raise SystemExit("Require a private vault")
with (vault / ".lock").open("r+b") as lock:
    fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
    if os.path.lexists(vault / "operation") or history.stat().st_size > 4194304:
        raise SystemExit("Review unfinished operation or oversized history")
    app = root / "nexvary_me"
    release = app / "app/Support/PersonalRelease.php"
    if release.resolve() != release or "const VERSION = '1.0.0-rc.6.41'" not in release.read_text():
        raise SystemExit("Only for restored RC6.41")
    raw = history.read_bytes()
    lines = raw.splitlines(keepends=True)
    for i, line in enumerate(lines):
        event = json.loads(line)
        target = event["target"]
        if event["event"] == "retention" and isinstance(target, dict):
            if "retention" in event or type(target.get("bytes")) is not int:
                raise SystemExit("Unexpected retention schema")
            event["retention"] = target
            event["target"] = str(target["bytes"]) + " B"
            lines[i] = json.dumps(event).encode() + b"\n"
        elif not isinstance(target, (str, int)):
            raise SystemExit("Unexpected history schema")
    updated = b"".join(lines)
    if updated != raw:
        archive = root / ("me-history-" + hashlib.sha256(raw).hexdigest() + ".jsonl")
        with archive.open("xb") as out:
            out.write(raw)
            out.flush()
            os.fsync(out.fileno())
        if archive.read_bytes() != raw:
            raise SystemExit("Archive mismatch")
        with tempfile.NamedTemporaryFile(dir=root, delete=False) as out:
            out.write(updated)
            out.flush()
            os.fsync(out.fileno())
        if history.read_bytes() != raw:
            raise SystemExit("History changed")
        os.replace(out.name, history)
        print("Original preserved", archive.name)
