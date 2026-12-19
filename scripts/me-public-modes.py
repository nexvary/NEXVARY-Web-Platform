"""Offline RC6.41/42 public tree preflight. Run as the installation owner."""
import argparse
import hashlib
import json
import os
from pathlib import Path
import stat

PINS = {
    "1.0.0-rc.6.41": "d9c76b99fab809a08e738630e58ead113eb2c8766ea0a5fd4c6867deeccc8407",
    "1.0.0-rc.6.42": "284a1f0a9415beb2dc66d57ec9984c522402870c86217bdbb2a91361b954c67c",
}


def require(ok, message):
    if not ok:
        raise SystemExit(message)


def inspect(path, directory, private=False):
    st = path.lstat()
    valid = stat.S_ISDIR(st.st_mode) if directory else (
        stat.S_ISREG(st.st_mode) and st.st_nlink == 1)
    require(valid and st.st_uid == os.geteuid(), f"Unsafe type or owner: {path}")
    require(not st.st_mode & (0o7077 if private else 0o7022), f"Unsafe mode: {path}")
    return st


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("root", type=Path)
    parser.add_argument("version", choices=PINS)
    parser.add_argument("inventory", type=Path)
    parser.add_argument("--apply-offline", action="store_true")
    args = parser.parse_args()
    root = args.root
    require(os.geteuid() != 0 and root == root.resolve(strict=True)
            and "public_html" not in root.parts and root != Path("/"),
            "Require a canonical private installation path and non-root owner")
    inspect(root, True)
    raw = args.inventory.read_bytes()
    require(hashlib.sha256(raw).hexdigest() == PINS[args.version], "Inventory mismatch")
    files = {root / name: digest for name, digest in json.loads(raw).items()
             if name.startswith("public_html/")}
    web = root / "public_html"
    app = root / "nexvary_me"
    inspect(app, True, True)
    inspect(app / ".env", False, True)
    inspect(app / "storage", True, True)
    for name in ("me-backups", "me-releases", "me-backup.key"):
        path = root / name
        if os.path.lexists(path):
            inspect(path, name != "me-backup.key", True)
    release = app / "app/Support/PersonalRelease.php"
    require(f"const VERSION = '{args.version}'" in release.read_text(), "Version mismatch")
    directories = {web}
    for path in files:
        directories.update(p for p in path.parents if p.is_relative_to(web))
    plan = []
    for path in sorted(directories, key=lambda p: len(p.parts)):
        st = inspect(path, True)
        require(set(path.iterdir()) <= files.keys() | directories, f"Unexpected entry: {path}")
        plan.append((path, st, 0o755))
    for path, digest in files.items():
        st = inspect(path, False)
        require(hashlib.sha256(path.read_bytes()).hexdigest() == digest, f"Changed: {path}")
        plan.append((path, st, 0o644))
    changes = [(p, s, m) for p, s, m in reversed(plan) if stat.S_IMODE(s.st_mode) != m]
    print(args.version, len(files), "files", len(directories), "directories", len(changes), "changes")
    require(not changes or args.apply_offline, "Mode mismatch. Keep traffic offline.")
    for path, original, mode in changes:
        fd = os.open(path, os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK)
        try:
            current = os.fstat(fd)
            require(os.path.samestat(original, current) and current.st_nlink == original.st_nlink
                    and current.st_uid == os.geteuid(), f"Changed during preflight: {path}")
            os.fchmod(fd, mode)
        finally:
            os.close(fd)


if __name__ == "__main__":
    main()
