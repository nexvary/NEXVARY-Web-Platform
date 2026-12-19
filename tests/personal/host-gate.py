"""Offline cPanel response fixtures, with no update execution."""
import json
from pathlib import Path
import re
import runpy
import subprocess
import sys
import tempfile
from types import SimpleNamespace
import unittest
from unittest.mock import patch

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


gate = check.__globals__
native = dict(servername=host["vhost"], documentroot=str(root), phpversion="ea-php84", php_fpm=1)
display = dict(id="diskusage", count="1.6 GB", max="unlimited", units="MB")
quota = dict(bytes_used=100, byte_limit=200, inodes_used=20, inode_limit=30)


class Hosting(unittest.TestCase):
    def run_gate(self, stats=(display,), local=quota, domain=native, versions=None):
        def respond(module, function, *args):
            if module == "LangPHP":
                return versions
            if module == "DomainInfo":
                self.assertEqual((function, *args), ("single_domain_data", "domain=me.nexvary.com"))
                return domain
            if module == "StatsBar":
                return list(stats)
            self.assertEqual((module, function), ("Quota", "get_local_quota_info"))
            return local

        with patch.dict(gate, query=respond):
            gate["live_account"](root, 100, 10)

    def test_exact_boundaries(self):
        self.run_gate()
        self.run_gate([disk, files], None, None, [host])
        self.run_gate([disk], dict(inodes_used="20", inode_limit="30"))

    def test_host_response_blocks_both(self):
        with self.assertRaisesRegex(SystemExit, r"web .*quota "):
            self.run_gate(local=dict(quota, byte_limit="unlimited"),
                          domain=dict(servername=host["vhost"], documentroot=str(root)))

    def test_cloudlinux_recovers_inodes_but_not_null_byte_limit(self):
        # Host response shape, with synthetic account values.
        with self.assertRaises(SystemExit) as exc:
            self.run_gate(local=dict(quota, byte_limit=None),
                          domain=dict(servername=host["vhost"], documentroot=str(root)))
        self.assertIn("PHP 8.4/FPM", str(exc.exception))
        self.assertIn("diskusage", str(exc.exception))
        self.assertNotIn("fileusage", str(exc.exception))

    def test_missing_or_conflicting_mapping(self):
        for k, bad in (("servername", "example.test"), ("documentroot", "/other"),
                       ("phpversion", "ea-php83"), ("php_fpm", 0), ("php_fpm", True)):
            for v in (bad, None):
                with self.subTest(field=k, value=v), self.assertRaises(SystemExit):
                    self.run_gate(domain=dict(native, **{k:v}))
        for versions in ([], [host, host], [dict(host, php_fpm=0)]):
            with self.assertRaises(SystemExit):
                self.run_gate(versions=versions)

    def test_unknown_account_never_uses_filesystem_free(self):
        for field in quota:
            for v in (None, True, -1, 0.5, "unlimited", "12 MB", "１", "25 "):
                with self.subTest(field=field, value=v), self.assertRaises(SystemExit):
                    self.run_gate(local=dict(quota, **{field:v}))
        for local in (None, [], {}, dict(quota, byte_limit=199), dict(quota, inode_limit=29),
                      dict(quota, inode_limit=0), dict(quota, byte_limit=0)):
            with self.assertRaises(SystemExit):
                self.run_gate(local=local)

    def test_no_fallback_over_low_ambiguous_or_duplicate_limits(self):
        for stats in ([], [files], [display, display], [disk, files, files], [dict(disk, max=199)],
                      [disk, dict(files, count=21)], [dict(disk, units="GB")],
                      [dict(disk, max="unknown")], [None]):
            with self.assertRaises(SystemExit):
                self.run_gate(stats)

    def test_main_never_delegates_on_missing_host_evidence(self):
        with tempfile.TemporaryDirectory() as folder:
            base = Path(folder).resolve()
            for path in ("nexvary_me/storage", "nexvary_me/bootstrap/cache", "me-backups"):
                (base / path).mkdir(parents=True)
            (base / "me-backup.key").write_bytes(bytes(32))
            source = Path(gate["__file__"]).read_text()
            pin = re.search(r'"([0-9a-f]{64})", "publisher mismatch"', source).group(1)
            (base / "me-trust.pub").write_text(pin)
            argv = ["gate", str(base), "inventory", "fixture_db", "--apply-requested-offline"]
            with patch.object(sys, "argv", argv), patch.object(subprocess, "run") as run, \
                    patch.object(subprocess, "check_output", return_value=b"100"), \
                    patch("shutil.which", return_value="/bin/fixture"), \
                    patch("os.statvfs", return_value=SimpleNamespace(
                        f_bavail=10**9, f_frsize=1, f_favail=100000)), \
                    patch.dict(gate, query=lambda *a: None):
                with self.assertRaisesRegex(SystemExit, r"web .*quota "):
                    gate["main"]()
                self.assertEqual(run.call_count, 1)
                self.assertEqual(run.call_args.args[0][1].name, "me-public-modes.py")

    def test_untrusted_program_and_invalid_json(self):
        with tempfile.TemporaryDirectory() as folder:
            fake = Path(folder) / "uapi"
            fake.touch(mode=0o700)
            self.assertFalse(gate["system_tool"](fake))
        result = subprocess.CompletedProcess([], 0, b"unparseable private response")
        with patch.dict(gate, system_tool=lambda p: True), patch.object(
                subprocess, "run", return_value=result):
            with self.assertRaisesRegex(SystemExit, r"web incomplete .*quota incomplete"):
                gate["live_account"](root, 100, 10)

    def test_launcher(self):
        result = subprocess.CompletedProcess([], 0, b'{"result":{"status":1,"data":[]}}')
        failed = subprocess.CompletedProcess([], 2, b"", b"private")
        with patch.dict(gate, system_tool=lambda p: True), patch.object(
                subprocess, "run", side_effect=[failed, result]) as run:
            self.assertEqual(gate["query"]("StatsBar", "get_stats"), [])
            self.assertEqual([c.args[0][0] for c in run.call_args_list],
                             ["/bin/uapi", "/usr/local/cpanel/bin/uapi"])
        with patch.dict(gate, system_tool=lambda p: False), patch.object(subprocess, "run") as run:
            with self.assertRaises(SystemExit):
                gate["query"]("StatsBar", "get_stats")
            run.assert_not_called()
        self.assertFalse(gate["system_tool"](Path(__file__)))

    def test_rejections_are_not_retried(self):
        for reason in ("You do not have the feature multiphp", "private error"):
            data = dict(status=0, errors=[reason], data=None)
            result = subprocess.CompletedProcess([], 0, json.dumps(dict(result=data)).encode())
            with patch.dict(gate, system_tool=lambda p: True), patch.object(
                    subprocess, "run", return_value=result) as run:
                if reason.endswith("multiphp"):
                    self.assertIsNone(gate["query"]("LangPHP", "php_get_vhost_versions"))
                else:
                    with self.assertRaisesRegex(SystemExit, "^BLOCKED: UAPI query failed$"):
                        gate["query"]("LangPHP", "php_get_vhost_versions")
                self.assertEqual(run.call_count, 1)

    def test_malformed_or_timeout_redacted(self):
        for error in (ValueError("private"), subprocess.TimeoutExpired("private", 15)):
            with patch.dict(gate, query=lambda *args: (_ for _ in ()).throw(error)):
                with self.assertRaises(SystemExit) as exc:
                    gate["live_account"](root, 100, 10)
                self.assertNotIn("private", str(exc.exception))


if __name__ == "__main__":
    unittest.main()
