"""QA-04 decisions. No host requests, publisher keys or live installation."""
import errno
import fcntl
import hashlib
import io
import json
import os
from pathlib import Path
import runpy
import subprocess
import sys
import tempfile
import time
from types import SimpleNamespace
import unittest
from unittest.mock import patch
import zipfile

REPO = Path(__file__).resolve().parents[2]
gate = runpy.run_path(str(REPO / "scripts/me-host-gate.py"))["main"].__globals__
p = gate["P"]
uid = os.geteuid()
if not uid or not __debug__:
    raise SystemExit("Use a non-root isolated account with assertions enabled")

doc = Path("/fixture/public_html")
web = dict(hostname=p.HOST, docroot=str(doc), uid=uid, private_access=True,
           extensions=sorted(p.EXTENSIONS), php="8.4", server="apache", sapi="fpm-fcgi",
           memory_bytes=1024**3, execution_seconds=120, upload_bytes=4096, post_bytes=8192,
           limits_rehearsed=True)
row = dict(vhost=p.HOST, documentroot=str(doc), version="ea-php84", php_fpm=1)
domain = dict(servername=p.HOST, documentroot=str(doc))
disk = dict(id="diskusage", count=100, max=200, units="bytes")
meterless = dict(id="diskusage", count="1.6 GB", max="unlimited", units="MB")
account = dict(bytes_used=100, byte_limit=None, inodes_used=2, inode_limit=12)
grant = dict(plan="unmetered", medium="account-entitlement", policy_ok=True, all_limits_checked=True, exclusive=True,
             through_recovery=True, enforced=True, guaranteed_bytes=100)
request = dict(hostname=p.HOST, uid=uid, docroot=str(doc), nonce="one", release=gate["PIN"], device=1)
recovery = dict(independent_backup_verified=True, restore_verified=True, rollback_history_verified=True,
                private_paths_denied=True, writers_quiesced=True, offline=True, capacity_guard_active=True,
                database_reserve_verified=True, temporary_space_verified=True, retention_verified=True)


class Policy(unittest.TestCase):
    def setUp(self):
        folder = tempfile.TemporaryDirectory()
        self.addCleanup(folder.cleanup)
        self.root = Path(folder.name).resolve()

    def reject(self, func, *args):
        with self.assertRaises(p.Refusal):
            func(*args)

    def test_01_fpm(self):
        handler = p.mapping([row], domain, doc)
        p.qualified(p.runtime(web, doc, uid, handler, "8.4"))

    def test_02_lsapi_detected_not_qualified(self):
        ls = dict(web, server="litespeed", sapi="litespeed")
        stack = p.runtime(ls, doc, uid, "non-fpm", "8.4")
        self.assertEqual(stack[1], "litespeed")
        with self.assertRaises(p.Refusal) as exc:
            p.qualified(stack)
        self.assertEqual(exc.exception.status, "UNSUPPORTED")

    def test_03_earlier_package(self):
        self.reject(p.mapping, [dict(row, version="ea-php83")], domain, doc)

    def test_04_unsupported_major(self):
        self.reject(p.runtime, dict(web, php="9.0"), doc, uid, None, "9.0")

    def test_05_cli_mismatch(self):
        self.reject(p.runtime, web, doc, uid, None, "8.3")

    def test_06_no_multiphp(self):
        self.assertEqual(p.mapping(None, dict(domain, phpversion="8.4", php_fpm=1), doc), "fpm-fcgi")

    def test_07_no_domain_fields(self):
        self.reject(p.mapping, None, {}, doc)
        self.reject(p.runtime, {}, doc, uid, None, "8.4")

    def test_08_bound_alternative(self):
        p.bind(dict(request, sampled=95), request, 100)
        self.assertIsNone(p.mapping(None, domain, doc))
        p.qualified(p.runtime(web, doc, uid, None, "8.4"))

    def test_09_wrong_domain(self):
        self.reject(p.runtime, dict(web, hostname="other.invalid"), doc, uid, None, "8.4")

    def test_10_wrong_root(self):
        self.reject(p.mapping, [row], dict(domain, documentroot="/other"), doc)

    def test_11_ambiguous_host(self):
        self.reject(p.mapping, [row, row], domain, doc)

    def test_12_conflicting_evidence(self):
        self.reject(p.mapping, [row], dict(domain, php_fpm=0), doc)
        self.reject(p.runtime, web, doc, uid, "non-fpm", "8.4")

    def test_13_unknown_sapi(self):
        self.reject(p.runtime, dict(web, sapi="cgi-fcgi"), doc, uid, None, "8.4")

    def test_14_extensions(self):
        for name in p.EXTENSIONS:
            self.reject(p.runtime, dict(web, extensions=list(p.EXTENSIONS - {name})), doc, uid, None, "8.4")

    def test_15_worker_identity(self):
        for change in (dict(uid=0), dict(private_access=False), dict(limits_rehearsed=False)):
            self.reject(p.runtime, dict(web, **change), doc, uid, None, "8.4")

    def test_16_source_replay(self):
        for key in request:
            self.reject(p.bind, dict(request, sampled=95) | {key: "wrong"}, request, 100)
        self.reject(p.bind, dict(request, sampled=1), request, 100)
        fake = self.root / "fake"
        fake.touch()
        with patch.dict(p.broker.__globals__, SOCKET=fake):
            self.reject(p.broker, self.root, gate["PIN"])

    def test_17_fixed_exact_boundary(self):
        self.assertEqual(p.disk([disk], {}, {}, 100), "FIXED_QUOTA")

    def test_18_fixed_short(self):
        self.reject(p.disk, [disk], {}, {}, 101)

    def test_19_account_guarantee_simulated(self):
        self.assertIn("VERIFIED_UNMETERED", p.disk([meterless], account, grant, 100))
        self.reject(p.disk, [meterless], account, grant, 101)

    def test_20_unmetered_no_lease(self):
        for key in grant:
            self.reject(p.disk, [meterless], account, {k:v for k,v in grant.items() if k != key}, 100)

    def test_21_null_not_unlimited(self):
        self.reject(p.disk, [dict(disk, max=None)], account, grant, 100)

    def test_22_shared_space_only(self):
        self.reject(p.disk, [meterless], account, dict(plan="unmetered", free_bytes=10**14), 100)

    def test_23_low_filesystem(self):
        fs = os.statvfs(self.root)
        self.reject(p.filesystem, self.root, [self.root], fs.f_blocks * fs.f_frsize + 1, 1)

    def test_24_inode_source(self):
        p.inodes([], account, 10)

    def test_25_low_inodes(self):
        self.reject(p.inodes, [], account, 11)
        self.reject(p.filesystem, self.root, [self.root], 1, os.statvfs(self.root).f_files + 1)

    def test_26_no_inode_limit(self):
        self.reject(p.inodes, [], dict(account, inode_limit=None), 10)

    def test_27_units(self):
        self.reject(p.disk, [dict(disk, units="GB")], {}, {}, 1)
        self.reject(p.inodes, [dict(disk, id="fileusage")], {}, 1)

    def test_28_unsigned(self):
        for value in (-1, False, 0.5, "+10", "１", "12 MB", " 1"):
            self.reject(p.integer, value)

    def test_29_cross_source_conflict(self):
        self.reject(p.disk, [disk], dict(account, byte_limit=201), {}, 1)
        self.reject(p.disk, [meterless], dict(account, byte_limit=200), grant, 1)
        self.reject(p.inodes, [dict(id="fileusage", count=1, max=13)], account, 2)

    def test_30_reserve_changed_before_handoff(self):
        target = self.root / "nexvary_me/storage/app/private/update-request.json"
        target.parent.mkdir(parents=True)
        target.write_text(json.dumps(dict(version=p.VERSION, sha256=gate["PIN"])))
        target.chmod(0o600)
        with patch.object(sys, "argv", ["gate", str(self.root), "inventory", "fixture",
                                       "--apply-requested-offline"]), \
                patch.dict(gate, assess=unittest.mock.Mock(side_effect=[(101, 10), (103, 10)])), \
                patch.object(subprocess, "run") as runner, self.assertRaises(SystemExit):
            gate["main"]()
        runner.assert_not_called()

    def test_31_separate_mount(self):
        other = SimpleNamespace(stat=lambda: SimpleNamespace(st_dev=-1))
        self.reject(p.filesystem, self.root, [other], 10, 2)

    def fault(self, code):
        report = []
        def fail():
            raise OSError(code, "private diagnostic")
        gate["probe"](report, "staging", "stage", "mock", "ready", "review", fail)
        self.assertEqual(report[0]["status"], "BLOCKED")
        self.assertNotIn("private diagnostic", json.dumps(report))

    def test_32_enospc(self):
        self.fault(errno.ENOSPC)

    def test_33_edquot(self):
        self.fault(errno.EDQUOT)

    def test_34_wrong_owner(self):
        with patch("os.geteuid", return_value=uid+1):
            self.reject(p.secure_file, self.root, True, True)

    def test_35_unsafe_mode(self):
        self.root.chmod(0o750)
        self.reject(p.secure_file, self.root, True, True)

    def test_36_symlink(self):
        link = self.root / "link"
        link.symlink_to(self.root)
        self.reject(p.secure_file, link, False, True)

    def test_37_hard_link(self):
        original = self.root / "original"
        original.touch()
        os.link(original, self.root / "alias")
        self.reject(p.secure_file, original)

    def tree(self):
        for d in ("nexvary_me", "nexvary_me/storage", "nexvary_me/bootstrap",
                  "nexvary_me/bootstrap/cache", "public_html", "me-backups"):
            (self.root / d).mkdir(mode=0o700)
        for name in (".env", "me-backup.key", "me-trust.pub"):
            f = self.root / ("nexvary_me" if name == ".env" else ".") / name
            f.write_text(gate["PUBLISHER_KEY"] if name.endswith("pub") else "fixture" * 6)
            f.chmod(0o600)
        gate["private_tree"](self.root)

    def test_38_missing_vault(self):
        self.tree()
        (self.root / "me-backups").rmdir()
        with self.assertRaises(FileNotFoundError):
            gate["private_tree"](self.root)

    def test_39_key_mode(self):
        self.tree()
        (self.root / "me-backup.key").chmod(0o640)
        self.reject(gate["private_tree"], self.root)

    def test_40_db_rejection_redacted(self):
        args = SimpleNamespace(root=self.root, database="fixture")
        with patch.dict(gate, executable=lambda *a: "/fixture"), patch.object(
                subprocess, "check_output", side_effect=subprocess.CalledProcessError(4, "private")):
            report = []
            gate["probe"](report, "db", "identity", "PDO", "match", "verify", lambda: gate["database"](args))
            self.assertEqual(report[0]["status"], "BLOCKED")
            self.assertNotIn("private", json.dumps(report))

    def test_41_missing_backup(self):
        self.reject(p.recovery, dict(recovery, independent_backup_verified=False))

    def fixture(self, modified=False, partial=False):
        prefix = self.root / "me-releases"
        prefix.mkdir(mode=0o700)
        def file(suffix):
            return prefix / ("NEXVARY-ME-" + p.VERSION + suffix)
        with zipfile.ZipFile(file(".zip"), "w") as bundle:
            bundle.writestr("public_html/index.php", b"fixture")
        inventory = {"public_html/index.php": hashlib.sha256(b"fixture").hexdigest()}
        if partial:
            inventory["public_html/missing"] = "missing"
        file(".files.json").write_text(json.dumps(inventory))
        file(".sig").write_bytes(b"placeholder")
        pin = p.digest(file(".zip"))
        inv = p.digest(file(".files.json"))
        file(".json").write_text(json.dumps(dict(version=p.VERSION, sha256=pin,
            files_sha256=inv, signer_sha256=p.PUBLISHER, **{"from":["1.0.0-rc.6.41"]})))
        if modified:
            with file(".zip").open("ab") as f:
                f.write(b"unexpected")
        self.enterContext(patch.dict(p.package.__globals__, MANIFEST=p.digest(file(".json")), INVENTORY=inv))
        return pin

    def test_42_archive_tampering(self):
        self.reject(p.package, self.root, self.fixture(modified=True), lambda *a: True)

    def test_43_signature_failure(self):
        pin = self.fixture()
        self.reject(p.package, self.root, pin, lambda *a: False)

    def test_44_wrong_pin(self):
        self.fixture()
        self.reject(p.package, self.root, "0"*64, lambda *a: True)

    def test_45_interrupted_operation(self):
        self.tree()
        (self.root / "me-backups/operation").touch()
        self.reject(gate["private_tree"], self.root)

    def test_46_rollback_unproven(self):
        self.reject(p.recovery, dict(recovery, restore_verified=False))

    def test_47_concurrent_writer(self):
        self.reject(p.recovery, dict(recovery, writers_quiesced=False))
        self.tree()
        lock = self.root / "me-backups/.lock"
        lock.touch(mode=0o600)
        with lock.open("rb") as first:
            fcntl.flock(first, fcntl.LOCK_EX | fcntl.LOCK_NB)
            self.reject(gate["private_tree"], self.root)
        gate["private_tree"](self.root)

    def test_48_private_exposure(self):
        self.reject(p.recovery, dict(recovery, private_paths_denied=False))

    def test_49_audit_history(self):
        self.reject(p.recovery, dict(recovery, rollback_history_verified=False))
        self.tree()
        log = self.root / "me-history.jsonl"
        log.write_bytes(b"fixture")
        log.chmod(0o600)
        gate["private_tree"](self.root)
        self.assertEqual(log.read_bytes(), b"fixture")

    def test_50_duplicate_json(self):
        self.reject(p.unique,
                    [("status", 1), ("status", 0)])

    def test_51_uapi_timeout(self):
        with patch.dict(gate, system_tool=lambda path: True), patch.object(
                subprocess, "run", side_effect=subprocess.TimeoutExpired("private", 15)):
            report = []
            gate["probe"](report, "uapi", "data", "UAPI", "valid", "review", gate["account_data"])
            self.assertEqual(report[0]["status"], "BLOCKED")

    def test_52_missing_executable(self):
        with patch("shutil.which", return_value=None):
            self.reject(gate["executable"], "php")

    def test_53_untrusted_client(self):
        tool = self.root / "php"
        tool.touch(mode=0o700)
        with patch("shutil.which", return_value=str(tool)):
            self.reject(gate["executable"], "php")

    def test_54_duplicate_record(self):
        self.reject(p.disk, [disk, disk], {}, {}, 10)

    def test_55_provider_shape(self):
        self.assertIsNone(p.mapping(None, domain, doc))
        self.reject(p.runtime, None, doc, uid, None, "8.4")
        self.reject(p.disk, [meterless], account, {}, 10)
        p.inodes([meterless], account, 10)

    def test_56_read_only(self):
        self.tree()
        before = set(self.root.rglob("*"))
        output = io.StringIO()
        with patch.object(sys, "argv", ["gate", str(self.root), "inventory", "fixture", "--json"]), \
                patch.object(sys, "stdout", output), patch.dict(gate, query=lambda *a: None), \
                patch.object(subprocess, "run", side_effect=OSError("private")) as runner, \
                self.assertRaises(SystemExit):
            gate["main"]()
        self.assertEqual(json.loads(output.getvalue())["status"], "BLOCKED")
        self.assertNotIn(str(self.root), output.getvalue())
        self.assertEqual(set(self.root.rglob("*")), before)
        self.assertEqual(runner.call_count, 1)
        self.assertNotIn("--offline", runner.call_args.args[0])

    def test_no_sparse_or_small_file_guarantee(self):
        for medium in ("sparse", "write-test", "shared-free", "manual"):
            self.reject(p.disk, [meterless], account, dict(grant, medium=medium), 1)

    def test_reject_unpinned_dependencies(self):
        inventory = self.root / "inventory"
        inventory.write_text("{}")
        self.reject(p.installed_code, self.root, inventory)

    def test_snapshot_backlog(self):
        self.tree()
        for n in range(4):
            (self.root / "me-backups" / ("snapshot-" + str(n))).mkdir()
        self.reject(gate["private_tree"], self.root)

    def test_inventory_incomplete(self):
        self.reject(p.package, self.root, self.fixture(partial=True), lambda *a: True)

    def test_full_read_only_assessment_with_synthetic_trusted_inputs(self):
        self.tree()
        args = SimpleNamespace(root=self.root, inventory=self.root / "inventory", database="fixture")
        public_root = str(self.root / "public_html")
        evidence = dict(web=dict(web, docroot=public_root), sampled=int(time.time()), recovery=recovery)
        responses = {"DomainInfo": dict(domain, documentroot=public_root),
                     "LangPHP": [dict(row, documentroot=public_root)],
                     "StatsBar": [dict(disk, max=10**10)],
                     "Quota": dict(bytes_used=100, byte_limit=10**10, inodes_used=1, inode_limit=100000)}
        with patch.dict(gate, query=lambda module, *a: responses[module],
                        database=lambda args: 128, public=lambda args: "verified"), \
                patch.object(p, "broker", return_value=evidence), \
                patch.object(p, "installed_code", return_value="verified"), \
                patch.object(p, "package", return_value=(2048, 4096, 10)), \
                patch.object(p, "filesystem", return_value="verified"), \
                patch.object(subprocess, "run") as runner:
            report = []
            gate["assess"](args, report)
            self.assertTrue(all(item["status"] == "PASS" for item in report), report)
            responses["Quota"]["byte_limit"] = None
            report = []
            gate["assess"](args, report)
            self.assertEqual([item["id"] for item in report if item["status"] != "PASS"], ["diskusage"])
            runner.assert_not_called()

    def test_reserve_floor(self):
        size, count = p.reserve(100, 50, 20, 200, 500, 60, 4096)
        self.assertGreater(size, 6 * 120 + 512 * 1024**2)
        self.assertGreater(count, 6 * 50 + 20000)


if __name__ == "__main__":
    unittest.main()
