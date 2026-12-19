import hashlib
import json
import os
from pathlib import Path
import subprocess
import sys
import tempfile

if not os.geteuid() or not __debug__:
    raise SystemExit("Run unprivileged with assertions enabled")
script = Path(__file__).resolve().parents[2] / "scripts/me-restore-history.py"
with tempfile.TemporaryDirectory() as directory:
    root = Path(directory).resolve()
    vault = root / "me-backups"
    vault.mkdir(mode=0o700)
    (vault / ".lock").touch()
    release = root / "nexvary_me/app/Support/PersonalRelease.php"
    release.parent.mkdir(parents=True)
    history = root / "me-history.jsonl"
    target = {"bytes": 700, "ids": ["example"], "inodes": 1}
    raw = b'{"event":"restored","target":"snapshot"}\n' + json.dumps(
        {"event": "retention", "target": target}).encode() + b"\n"
    history.write_bytes(raw)

    def check(expected):
        result = subprocess.run([sys.executable, script, root, "--offline"], capture_output=True)
        assert (result.returncode == 0) == expected, result

    release.write_text("const VERSION = '1.0.0-rc.6.42'")
    check(False)
    release.write_text("const VERSION = '1.0.0-rc.6.41'")
    (vault / "operation").touch()
    check(False)
    assert history.read_bytes() == raw
    (vault / "operation").unlink()
    check(True)
    check(True)
    backup = root / ("me-history-" + hashlib.sha256(raw).hexdigest() + ".jsonl")
    assert backup.read_bytes() == raw and backup.stat().st_mode & 0o077 == 0
    first, last = history.read_bytes().splitlines()
    assert first == raw.splitlines()[0]
    assert json.loads(last) == {"event": "retention", "target": "700 B", "retention": target}
    print("History guards, preservation, compatible rendering and repeat run passed")
