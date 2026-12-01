"""Exercise the agent launcher without starting an updater or sending mail."""

import fcntl
import os
from pathlib import Path
import subprocess
from tempfile import TemporaryDirectory
import unittest


LAUNCHER = Path(__file__).resolve().parents[2] / "deploy/mail-center/scheduler.php"


class SchedulerLockTest(unittest.TestCase):
    def test_lock_recovery_failure_and_success(self):
        with TemporaryDirectory() as directory:
            root = Path(directory)
            release = root / "releases" / ("a" * 32)
            for path in ("control", "shared/storage/framework", release / "vendor", release / "bootstrap"):
                (root / path).mkdir(parents=True)
            (root / "current").symlink_to(release)
            lock_path = root / "control/runtime.lock"
            lock_path.touch()
            journal = root / "control/transaction.json"
            heartbeat = root / "shared/storage/framework/scheduler-heartbeat"
            (release / "vendor/autoload.php").write_text(
                "<?php namespace Symfony\\Component\\Console\\Input; class ArrayInput { "
                "public function __construct(public array $arguments) {} }"
            )
            (release / "bootstrap/app.php").write_text("""<?php
return new class {
    private $listener;
    public function make($service) { return $this; }
    public function listen($event, $listener) { $this->listener = $listener; }
    public function handleCommand($input) {
        if ($input->arguments !== ['command' => 'schedule:run', '--no-interaction' => true]
            || realpath(__DIR__.'/..') !== getcwd()) {
            throw new RuntimeException('Incorrect application entry point.');
        }
        $instance = fopen(getenv('MAIL_DEPLOY_ROOT').'/shared/storage/framework/scheduler.lock', 'rb');
        if (flock($instance, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Scheduler ran without the exclusive scheduler instance lock.');
        }
        $lock = fopen(getenv('MAIL_DEPLOY_ROOT').'/control/runtime.lock', 'rb');
        if (flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Scheduler ran without the shared runtime lock.');
        }
        file_put_contents(getenv('MAIL_DEPLOY_ROOT').'/ran', 'x', FILE_APPEND);
        if (getenv('FAIL_SCHEDULE') === '1') {
            ($this->listener)();
        }
        return 0;
    }
};
""")
            def run(fail=False):
                return subprocess.run(
                    ["php", str(LAUNCHER)],
                    env={**os.environ, "MAIL_DEPLOY_ROOT": directory, "FAIL_SCHEDULE": str(int(fail))},
                    check=False,
                ).returncode

            with lock_path.open("rb") as lock:
                fcntl.flock(lock, fcntl.LOCK_EX)
                self.assertEqual(run(), 0)
            with heartbeat.with_name('scheduler.lock').open('ab') as instance:
                fcntl.flock(instance, fcntl.LOCK_EX)
                self.assertEqual(run(), 0)
            journal.touch()
            self.assertEqual(run(), 0)
            journal.unlink()
            self.assertFalse((root / "ran").exists())
            self.assertFalse(heartbeat.exists())

            self.assertEqual(run(fail=True), 1)
            self.assertFalse(heartbeat.exists())
            self.assertEqual(run(), 0)
            self.assertEqual((root / "ran").read_text(), "xx")
            self.assertTrue(heartbeat.read_text().endswith("+00:00\n"))
            self.assertEqual(heartbeat.stat().st_mode & 0o777, 0o660)


if __name__ == "__main__":
    unittest.main()
