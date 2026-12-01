"""Exercise simultaneous redemptions in independent PHP processes against one SQLite file."""

import base64
import concurrent.futures
import os
from pathlib import Path
import secrets
import sqlite3
import subprocess
from tempfile import TemporaryDirectory
import time
import unittest


PROJECT = Path(__file__).resolve().parents[2]
BOOT = r"""
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$messages = $app->make(App\MailCenter\Confidential\ConfidentialMessages::class);
"""


class ConfidentialRaceTest(unittest.TestCase):
    def test_only_one_process_obtains_the_message(self):
        with TemporaryDirectory() as directory, concurrent.futures.ThreadPoolExecutor(max_workers=8) as pool:
            root = Path(directory)
            db = root / "fixture.sqlite"
            db.touch()
            env = {
                **os.environ,
                "APP_ENV": "testing",
                "APP_KEY": "base64:" + base64.b64encode(secrets.token_bytes(32)).decode(),
                "NEXVARY_EDITION": "mail-center",
                "NEXVARY_MAIL_DATABASE": str(db),
                "NEXVARY_MAIL_CONFIDENTIAL": "true",
                "DB_CONNECTION": "sqlite",
                "DB_URL": "",
                "SESSION_DRIVER": "array",
                "CACHE_STORE": "array",
                "QUEUE_CONNECTION": "sync",
                "FIXTURE_DIR": directory,
            }

            def php(code, stdin=""):
                return subprocess.run(
                    ["php", "-r", BOOT + code], cwd=PROJECT, env=env, input=stdin,
                    text=True, capture_output=True, check=True, timeout=20,
                ).stdout

            subprocess.run(
                ["php", "artisan", "migrate", "--force", "--no-interaction"],
                cwd=PROJECT, env=env, check=True, stdout=subprocess.DEVNULL, timeout=20,
            )
            token = php(r"""
$owner = App\Models\User::query()->create([
    'name' => 'Fixture', 'email' => 'race@example.test', 'password' => 'fixture-only',
    'role' => 'owner', 'is_admin' => true,
]);
echo $messages->create($owner->id, 'Fixture', 'Synthetic content', 900, true, 1, password: 'fixture-only-reader-password')['token'];
""")
            worker = r"""
$key = trim(stream_get_contents(STDIN));
$root = getenv('FIXTURE_DIR');
touch($root.'/worker-'.getmypid());
$until = microtime(true) + 10;
while (! is_file($root.'/start')) {
    if (microtime(true) >= $until) { throw new RuntimeException('Missing start signal'); }
    clearstatcache();
    usleep(1000);
}
$request = Illuminate\Http\Request::create('https://localhost/confidential/read', 'POST');
$record = static fn (int $id) => App\Support\SecurityAudit::record($request, 'mail.confidential.opened', ['message_id' => $id]);
echo $messages->redeem($key, 'fixture-only-reader-password', $record) === null ? 'closed' : 'opened';
"""
            workers = [pool.submit(php, worker, token) for _ in range(8)]
            deadline = time.monotonic() + 8
            while len(list(root.glob("worker-*"))) < len(workers):
                self.assertLess(time.monotonic(), deadline, "workers did not reach the barrier")
                time.sleep(0.01)
            (root / "start").touch()
            self.assertCountEqual([item.result() for item in workers], ["opened"] + ["closed"] * 7)
            with sqlite3.connect(db) as connection:
                events = connection.execute(
                    "SELECT metadata FROM security_audit_events WHERE event = ?", ("mail.confidential.opened",)
                ).fetchall()
            self.assertEqual(events, [('{"message_id":1}',)])


if __name__ == "__main__":
    unittest.main()
