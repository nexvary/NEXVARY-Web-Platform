"""Exercise the external preflight against the real, unchanged personal archives."""
import os
from pathlib import Path
import stat
import subprocess
import sys
import tempfile
import zipfile

repo = Path(__file__).resolve().parents[2]
dist = repo / "docs/personal-site/dist"
os.umask(0o077)
if not __debug__ or not os.geteuid():
    raise SystemExit("Use an unprivileged user with assertions enabled")

for version in ("1.0.0-rc.6.41", "1.0.0-rc.6.42"):
    base = dist / ("NEXVARY-ME-" + version)
    with tempfile.TemporaryDirectory() as temp:
        root = Path(temp).resolve()
        with zipfile.ZipFile(str(base) + ".zip") as archive:
            archive.extractall(root)
        web = root / "public_html"
        private = root / "nexvary_me/.env"
        private.write_text("test-only")
        (root / "me-backups").mkdir()
        command = [sys.executable, str(repo / "scripts/me-public-modes.py"),
                   str(root), version, str(base) + ".files.json"]

        def check(ok, apply=True):
            result = subprocess.run(command + (["--apply-offline"] if apply else []),
                                    capture_output=True, text=True)
            assert (result.returncode == 0) == ok, result

        check(False, False)
        unknown = web / ".env"
        unknown.write_text("forbidden")
        check(False)
        unknown.unlink()
        unknown.symlink_to(private)
        check(False)
        unknown.unlink()
        index = web / "index.php"
        original = index.read_bytes()
        index.write_bytes(original + b" ")
        check(False)
        index.write_bytes(original)
        alias = root / "alias"
        os.link(index, alias)
        check(False)
        alias.unlink()
        assert stat.S_IMODE(index.stat().st_mode) == 0o600
        check(True)
        check(True, False)
        for item in [web, *web.rglob("*")]:
            assert stat.S_IMODE(item.stat().st_mode) == (0o755 if item.is_dir() else 0o644)
        assert private.read_text() == "test-only" and private.stat().st_mode & 0o077 == 0
        assert (root / "me-backups").stat().st_mode & 0o077 == 0
        print(version, "restricted extraction, refusal cases and idempotent repair passed")
