"""Pure QA-04 decisions and authenticated local evidence transport. Python 3.11+."""
import hashlib
import json
import os
from pathlib import Path
import re
import secrets
import socket
import stat
import struct
import time
import zipfile

HOST = "me.nexvary.com"
VERSION = "1.0.0-rc.6.42"
MANIFEST = "26e0fb21a3318a1585b5aff215db9463e20deb7cb558e6a4dc6d8e1fd96c5774"
INVENTORY = "284a1f0a9415beb2dc66d57ec9984c522402870c86217bdbb2a91361b954c67c"
PUBLISHER = "3e58f7436953d53594b7294ecc8b6cb249532eaf96eaab425b7cad3a78bc16d6"
EXTENSIONS = frozenset("""
    ctype curl date dom fileinfo filter gd hash iconv json libxml mbstring openssl
    pcre pdo pdo_mysql session sodium tokenizer xml zip
""".split())
SOCKET = Path("/run/nexvary/qa04.sock")
MIB = 1024**2


class Refusal(Exception):
    def __init__(self, reason, status="BLOCKED"):
        super().__init__(reason)
        self.status = status


def need(ok, reason, status="BLOCKED"):
    if not ok:
        raise Refusal(reason, status)


def unique(pairs):
    result = {}
    for name, value in pairs:
        need(name not in result, "duplicate evidence field")
        result[name] = value
    return result


def integer(value):
    need(type(value) in (str, int) and re.fullmatch(r"[0-9]{1,20}", str(value)),
         "missing or invalid unsigned integer")
    return int(value)


def secure_file(path, private=False, directory=False):
    st = path.lstat()
    kind = stat.S_ISDIR(st.st_mode) if directory else stat.S_ISREG(st.st_mode) and st.st_nlink == 1
    need(kind and path.resolve(strict=True) == path and st.st_uid == os.geteuid(),
         "unsafe type, link, owner or path", "FAIL")
    need(not st.st_mode & (0o7077 if private else 0o7022), "unsafe permissions", "FAIL")
    return st


def broker(root, pin):
    """Optional provider integration. No user-selectable endpoint or evidence file."""
    if not os.path.lexists(SOCKET):
        return {}
    for path in (*SOCKET.parents, SOCKET):
        st = path.lstat()
        kind = stat.S_ISSOCK if path == SOCKET else stat.S_ISDIR
        need(kind(st.st_mode) and st.st_uid == 0 and not st.st_mode & 0o022,
             "untrusted provider endpoint")
    started = time.monotonic()
    request = dict(nonce=secrets.token_hex(32), uid=os.geteuid(), hostname=HOST,
                   docroot=str(root / "public_html"), device=root.stat().st_dev, release=pin)
    with socket.socket(socket.AF_UNIX, socket.SOCK_STREAM) as sock:
        sock.settimeout(3)
        sock.connect(str(SOCKET))
        _, uid, _ = struct.unpack("3i", sock.getsockopt(socket.SOL_SOCKET, socket.SO_PEERCRED, 12))
        need(uid == 0, "untrusted provider peer")
        sock.sendall(json.dumps(request).encode() + b"\n")
        reply = bytearray()
        while not reply.endswith(b"\n"):
            remaining = 5 - (time.monotonic() - started)
            need(remaining > 0 and len(reply) < 32768, "invalid provider frame")
            sock.settimeout(remaining)
            data = sock.recv(4096)
            need(data, "incomplete provider frame")
            reply.extend(data)
        need(len(reply) <= 32768, "oversized provider frame")
    record = json.loads(reply, object_pairs_hook=unique)
    bind(record, request, time.time())
    return record


def bind(record, request, now):
    need(isinstance(record, dict) and all(type(record.get(k)) is type(v) and record[k] == v
                                          for k, v in request.items()), "provider binding mismatch")
    need(0 <= now - integer(record.get("sampled")) <= 30, "stale provider evidence")


def mapping(versions, domain, docroot):
    """Absence is distinct from conflicting data. Neither implies FPM."""
    values = []
    if versions is not None:
        need(isinstance(versions, list) and all(isinstance(v, dict) for v in versions),
             "malformed virtual host list")
        rows = [v for v in versions if v.get("vhost") == HOST]
        need(len(rows) == 1, "missing or ambiguous virtual host")
        values.append((rows[0], "vhost", "version"))
    if domain is not None:
        values.append((domain, "servername", "phpversion"))
    need(values, "missing domain mapping", "UNVERIFIED")
    handlers = set()
    for row, key, version in values:
        need(isinstance(row, dict) and row.get(key) == HOST and
             row.get("documentroot") == str(docroot), "domain or root mismatch", "FAIL")
        if version in row:
            need(row[version] in ("ea-php84", "alt-php84", "8.4"), "unsupported PHP mapping", "FAIL")
        if "php_fpm" in row:
            flag = integer(row["php_fpm"])
            need(flag in (0, 1), "invalid FPM flag")
            handlers.add("fpm-fcgi" if flag else "non-fpm")
    need(len(handlers) <= 1, "conflicting handlers", "FAIL")
    return next(iter(handlers), None)


def runtime(web, docroot, uid, handler, cli):
    need(web, "missing domain-bound Web SAPI and extensions", "UNVERIFIED")
    need(web.get("hostname") == HOST and web.get("docroot") == str(docroot),
         "web hostname or root mismatch", "FAIL")
    need(integer(web.get("uid")) == uid and uid != 0 and web.get("private_access") is True,
         "invalid web execution identity or access", "FAIL")
    need(web.get("php") == cli == "8.4", "Web and CLI must both be PHP 8.4", "FAIL")
    sapi = web.get("sapi")
    need(sapi in ("fpm-fcgi", "litespeed"), "unknown web SAPI", "UNSUPPORTED")
    need(handler is None or (handler == "fpm-fcgi") == (sapi == "fpm-fcgi"),
         "conflicting handler evidence", "FAIL")
    extensions = web.get("extensions")
    need(isinstance(extensions, list) and EXTENSIONS.issubset(extensions),
         "missing required web extensions", "FAIL")
    for name in ("memory_bytes", "execution_seconds", "upload_bytes", "post_bytes"):
        need(integer(web.get(name)) > 0, "unknown web limits")
    need(web.get("limits_rehearsed") is True, "web limits need workload qualification")
    return web.get("server"), sapi


def qualified(stack):
    need(stack == ("apache", "fpm-fcgi"), "stack lacks signed upgrade and rollback lab evidence",
         "UNSUPPORTED")


def metric(rows, label):
    found = [r for r in rows if r.get("id") == label]
    need(len(found) <= 1, "duplicate " + label)
    return found[0] if found else {}


def available(used, total, required):
    used, total = integer(used), integer(total)
    need(total >= used and total - used >= required, "inconsistent or insufficient capacity", "FAIL")
    return total - used


def inodes(rows, local, required):
    row = metric(rows, "fileusage")
    if row:
        need(row.get("units") in (None, "", "files", "inodes", "count"), "unknown inode units")
        available(row.get("count"), row.get("max"), required)
        if "inode_limit" in local:
            need(integer(row["max"]) == integer(local["inode_limit"]), "conflicting inode limits")
    if not row or "inode_limit" in local or "inodes_used" in local:
        available(local.get("inodes_used"), local.get("inode_limit"), required)
    return "numeric inode headroom verified"


def disk(rows, local, proof, required):
    row = metric(rows, "diskusage")
    maximum = row.get("max")
    if maximum == "unlimited":
        need(local.get("byte_limit") in (None, "unlimited"), "UNKNOWN_QUOTA: conflicting limits")
        need(proof.get("plan") == "unmetered", "UNKNOWN_QUOTA: no provider plan confirmation")
        integer(local.get("bytes_used"))
        need(proof.get("medium") == "account-entitlement", "unsupported reservation mechanism")
        need(all(proof.get(k) is True for k in ("policy_ok", "all_limits_checked",
                                               "exclusive", "through_recovery", "enforced")),
             "VERIFIED_UNMETERED: missing enforced account guarantee")
        need(integer(proof.get("guaranteed_bytes")) >= required, "insufficient guaranteed bytes")
        return "VERIFIED_UNMETERED with account guarantee"
    need(maximum is not None and proof.get("plan") in (None, "fixed"),
         "UNKNOWN_QUOTA: missing or conflicting disk evidence")
    need(row.get("units") in ("B", "bytes"), "unknown disk units")
    available(row.get("count"), maximum, required)
    if "byte_limit" in local or "bytes_used" in local:
        need(integer(local.get("byte_limit")) == integer(maximum), "conflicting disk limits")
        available(local.get("bytes_used"), local["byte_limit"], required)
    return "FIXED_QUOTA"


def reserve(current, count, db, archive, expanded, members, block):
    # Include old and new trees, dump expansion, encrypted and transient copies.
    need(all(type(n) is int and n > 0 for n in (current, count, db, archive, expanded, members, block)),
         "incomplete capacity inputs")
    tree = current + count * block
    stage = expanded + members * block
    peak = 6 * (tree + 3 * db) + 2 * (archive + stage) + 512 * MIB
    return peak, 6 * count + 2 * members + 20000


def filesystem(root, paths, required, entries):
    device = root.stat().st_dev
    for path in paths:
        need(path.stat().st_dev == device, "cross-device stage or recovery", "UNSUPPORTED")
        fs = os.statvfs(path)
        need(fs.f_frsize > 0 and 0 <= fs.f_bavail <= fs.f_blocks and
             0 <= fs.f_favail <= fs.f_files and fs.f_files > 0, "unknown filesystem capacity")
        need(fs.f_bavail * fs.f_frsize >= required and fs.f_favail >= entries,
             "insufficient filesystem bytes or entries", "FAIL")
    return "same-device reserve available"


def installed_code(root, inventory):
    """Check the historical vendor tree before loading Composer code."""
    need(digest(inventory) == "d9c76b99fab809a08e738630e58ead113eb2c8766ea0a5fd4c6867deeccc8407",
         "installed inventory mismatch", "FAIL")
    entries = json.loads(inventory.read_bytes(), object_pairs_hook=unique)
    prefix = "nexvary_me/vendor/"
    expected = {n: h for n, h in entries.items() if n.startswith(prefix)}
    actual = {}
    def on_error(error):
        raise error
    for folder, _, files in os.walk(root / prefix, onerror=on_error):
        for name in files:
            path = Path(folder) / name
            secure_file(path)
            actual[str(path.relative_to(root))] = digest(path)
    need(expected and actual == expected, "installed dependencies differ", "FAIL")
    return "pinned Composer dependencies"


def digest(path):
    with path.open("rb") as stream:
        return hashlib.file_digest(stream, "sha256").hexdigest()


def package(root, pin, verify):
    prefix = root / "me-releases" / ("NEXVARY-ME-" + VERSION)
    manifest, inventory, archive, signature = [Path(str(prefix) + ext)
                                               for ext in (".json", ".files.json", ".zip", ".sig")]
    secure_file(prefix.parent, True, True)
    for path in (manifest, inventory, archive, signature):
        secure_file(path)
    need(digest(manifest) == MANIFEST and digest(inventory) == INVENTORY and digest(archive) == pin,
         "package digest mismatch", "FAIL")
    data = json.loads(manifest.read_bytes(), object_pairs_hook=unique)
    need(data["version"] == VERSION and data["from"] == ["1.0.0-rc.6.41"]
         and data["sha256"] == pin and data["files_sha256"] == INVENTORY
         and data["signer_sha256"] == PUBLISHER, "release identity mismatch", "FAIL")
    need(verify(manifest, signature), "invalid detached signature", "FAIL")
    with zipfile.ZipFile(archive) as z:
        members = z.infolist()
        expanded = sum(m.file_size for m in members)
        need(0 < expanded <= 512 * MIB, "archive exceeds extraction limit")
        expected = json.loads(inventory.read_bytes(), object_pairs_hook=unique)
        actual, directories = {}, set()
        for member in members:
            p = Path(member.filename)
            need(p.parts and p.parts[0] in ("public_html", "nexvary_me", "INSTALL.md")
                 and ".." not in p.parts and "\\" not in member.filename and p.name != ".env"
                 and not stat.S_ISLNK(member.external_attr >> 16), "invalid archive entry")
            directories.update(p.parents)
            if member.is_dir():
                directories.add(p)
                continue
            need(str(p) not in actual, "duplicate archive entry")
            with z.open(member) as stream:
                actual[str(p)] = hashlib.file_digest(stream, "sha256").hexdigest()
        need(expected == actual, "file inventory mismatch", "FAIL")
    return archive.stat().st_size, expanded, len(actual) + len(directories)


def recovery(proof):
    need(all(proof.get(k) is True for k in (
        "independent_backup_verified", "restore_verified", "rollback_history_verified",
        "private_paths_denied", "writers_quiesced", "offline", "capacity_guard_active",
        "database_reserve_verified", "temporary_space_verified", "retention_verified")),
        "incomplete recovery or isolation evidence")
    return "provider-backed recovery controls verified"
